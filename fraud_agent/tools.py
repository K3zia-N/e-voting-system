"""Tools for the Fraud Monitoring Assistant.

Every tool here is a plain, read-oriented function so the ADK agent can
call them directly. The only tool that writes anything is
`create_fraud_alert`, which inserts a row into `fraud_alerts` for a human
admin to review. Nothing in this file blocks a login, invalidates a vote,
or modifies voter/election data - that stays a human decision, made
through the admin dashboard's normal management pages.
"""

import json
import os
from datetime import datetime, timedelta

from db import fetch_all, execute

DEFAULT_WINDOW_MINUTES = int(os.getenv("FRAUD_SCAN_WINDOW_MINUTES", "60"))


def get_recent_activity(window_minutes: int = DEFAULT_WINDOW_MINUTES, event_type: str = "") -> dict:
    """Fetch recent activity_logs rows for context.

    Args:
        window_minutes: How many minutes back to look.
        event_type: Optional exact event_type to filter by (e.g.
            "voter_login_failed"). Leave empty to return all event types.

    Returns:
        dict with a "rows" list of activity log entries (event_type,
        actor_type, actor_id, identifier, ip_address, user_agent,
        created_at), most recent first.
    """
    since = datetime.utcnow() - timedelta(minutes=window_minutes)
    if event_type:
        rows = fetch_all(
            """SELECT id, event_type, actor_type, actor_id, identifier, ip_address,
                      user_agent, details, created_at
               FROM activity_logs
               WHERE created_at >= %s AND event_type = %s
               ORDER BY created_at DESC""",
            (since, event_type),
        )
    else:
        rows = fetch_all(
            """SELECT id, event_type, actor_type, actor_id, identifier, ip_address,
                      user_agent, details, created_at
               FROM activity_logs
               WHERE created_at >= %s
               ORDER BY created_at DESC""",
            (since,),
        )
    for r in rows:
        r["created_at"] = str(r["created_at"])
    return {"window_minutes": window_minutes, "count": len(rows), "rows": rows}


def detect_multiple_login_attempts(window_minutes: int = DEFAULT_WINDOW_MINUTES, threshold: int = 5) -> dict:
    """Find identifiers (voter IDs / usernames) or IPs with repeated failed logins.

    Args:
        window_minutes: Lookback window in minutes.
        threshold: Minimum number of failed attempts in the window to be flagged.

    Returns:
        dict with "by_identifier" and "by_ip" lists of
        {identifier_or_ip, attempts, first_attempt, last_attempt, event_types}.
    """
    since = datetime.utcnow() - timedelta(minutes=window_minutes)

    by_identifier = fetch_all(
        """SELECT identifier, ip_address, COUNT(*) as attempts,
                  MIN(created_at) as first_attempt, MAX(created_at) as last_attempt
           FROM activity_logs
           WHERE created_at >= %s
             AND event_type IN ('voter_login_failed', 'admin_login_failed')
             AND identifier IS NOT NULL
           GROUP BY identifier
           HAVING attempts >= %s
           ORDER BY attempts DESC""",
        (since, threshold),
    )
    by_ip = fetch_all(
        """SELECT ip_address, COUNT(*) as attempts,
                  COUNT(DISTINCT identifier) as distinct_identifiers,
                  MIN(created_at) as first_attempt, MAX(created_at) as last_attempt
           FROM activity_logs
           WHERE created_at >= %s
             AND event_type IN ('voter_login_failed', 'admin_login_failed')
             AND ip_address IS NOT NULL
           GROUP BY ip_address
           HAVING attempts >= %s
           ORDER BY attempts DESC""",
        (since, threshold),
    )
    for r in by_identifier + by_ip:
        r["first_attempt"] = str(r["first_attempt"])
        r["last_attempt"] = str(r["last_attempt"])
    return {"window_minutes": window_minutes, "threshold": threshold,
            "by_identifier": by_identifier, "by_ip": by_ip}


def detect_unusual_voting_patterns(window_minutes: int = DEFAULT_WINDOW_MINUTES, max_seconds_between_votes: int = 3) -> dict:
    """Look for abnormally fast or clustered voting activity.

    Flags: (a) votes cast within `max_seconds_between_votes` of each other
    from different voters but the same IP (possible ballot-stuffing via one
    machine/proxy), and (b) a single voter_id appearing to vote for many
    different positions unusually quickly (possible scripted/bot submission).

    Args:
        window_minutes: Lookback window in minutes.
        max_seconds_between_votes: Threshold gap that counts as "suspiciously fast".

    Returns:
        dict with "same_ip_clusters" and "fast_sequential_votes" lists.
    """
    since = datetime.utcnow() - timedelta(minutes=window_minutes)

    votes = fetch_all(
        """SELECT id, actor_id, identifier, ip_address, created_at, details
           FROM activity_logs
           WHERE created_at >= %s AND event_type = 'vote_cast'
           ORDER BY ip_address, created_at""",
        (since,),
    )

    same_ip_clusters = {}
    fast_sequential_votes = []
    prev_by_ip = {}

    for v in votes:
        ip = v["ip_address"] or "unknown"
        prev = prev_by_ip.get(ip)
        if prev is not None:
            gap = (v["created_at"] - prev["created_at"]).total_seconds()
            if 0 <= gap <= max_seconds_between_votes and prev["identifier"] != v["identifier"]:
                key = ip
                same_ip_clusters.setdefault(key, {
                    "ip_address": ip, "voters": set(), "vote_count": 0
                })
                same_ip_clusters[key]["voters"].add(prev["identifier"])
                same_ip_clusters[key]["voters"].add(v["identifier"])
                same_ip_clusters[key]["vote_count"] += 1
            if 0 <= gap <= max_seconds_between_votes and prev["identifier"] == v["identifier"]:
                fast_sequential_votes.append({
                    "identifier": v["identifier"],
                    "ip_address": ip,
                    "gap_seconds": gap,
                    "first_at": str(prev["created_at"]),
                    "second_at": str(v["created_at"]),
                })
        prev_by_ip[ip] = v

    clusters_out = [
        {"ip_address": c["ip_address"], "distinct_voters": len(c["voters"]),
         "voters": sorted(c["voters"]), "rapid_votes": c["vote_count"]}
        for c in same_ip_clusters.values() if len(c["voters"]) >= 2
    ]

    return {
        "window_minutes": window_minutes,
        "max_seconds_between_votes": max_seconds_between_votes,
        "same_ip_clusters": clusters_out,
        "fast_sequential_votes": fast_sequential_votes,
    }


def detect_unexpected_locations(window_minutes: int = DEFAULT_WINDOW_MINUTES) -> dict:
    """Find voters/admins logging in from multiple distinct IP addresses in the window.

    This is a coarse signal (no geo-IP database is bundled) - it just
    surfaces accounts whose logins came from more IPs than normal so a
    human can decide whether that's a shared campus network, a VPN, or
    something worth investigating.

    Args:
        window_minutes: Lookback window in minutes.

    Returns:
        dict with "accounts" list of {identifier, actor_type, distinct_ips, ips, login_count}.
    """
    since = datetime.utcnow() - timedelta(minutes=window_minutes)
    rows = fetch_all(
        """SELECT identifier, actor_type, ip_address, created_at
           FROM activity_logs
           WHERE created_at >= %s
             AND event_type IN ('voter_login_success', 'admin_login_success')
             AND identifier IS NOT NULL
           ORDER BY identifier""",
        (since,),
    )
    by_identifier = {}
    for r in rows:
        key = (r["identifier"], r["actor_type"])
        by_identifier.setdefault(key, {"ips": set(), "login_count": 0})
        by_identifier[key]["ips"].add(r["ip_address"] or "unknown")
        by_identifier[key]["login_count"] += 1

    accounts = [
        {
            "identifier": ident,
            "actor_type": actor_type,
            "distinct_ips": len(data["ips"]),
            "ips": sorted(data["ips"]),
            "login_count": data["login_count"],
        }
        for (ident, actor_type), data in by_identifier.items()
        if len(data["ips"]) >= 3
    ]
    accounts.sort(key=lambda a: a["distinct_ips"], reverse=True)
    return {"window_minutes": window_minutes, "accounts": accounts}


def detect_bot_activity(window_minutes: int = DEFAULT_WINDOW_MINUTES, min_events: int = 10) -> dict:
    """Flag IPs/user-agents generating very high, evenly-spaced request volume.

    Bots and scripts tend to produce either an unnaturally high event count
    from one IP, or a suspicious/missing/repeated User-Agent string. This
    combines both signals as a starting point for investigation.

    Args:
        window_minutes: Lookback window in minutes.
        min_events: Minimum number of events from one IP to be considered.

    Returns:
        dict with "suspicious_ips" list of {ip_address, event_count,
        distinct_user_agents, user_agents, distinct_identifiers}.
    """
    since = datetime.utcnow() - timedelta(minutes=window_minutes)
    rows = fetch_all(
        """SELECT ip_address, user_agent, identifier
           FROM activity_logs
           WHERE created_at >= %s AND ip_address IS NOT NULL""",
        (since,),
    )
    by_ip = {}
    for r in rows:
        ip = r["ip_address"]
        by_ip.setdefault(ip, {"count": 0, "uas": set(), "idents": set()})
        by_ip[ip]["count"] += 1
        by_ip[ip]["uas"].add(r["user_agent"] or "(missing)")
        if r["identifier"]:
            by_ip[ip]["idents"].add(r["identifier"])

    suspicious = []
    for ip, data in by_ip.items():
        if data["count"] >= min_events:
            suspicious.append({
                "ip_address": ip,
                "event_count": data["count"],
                "distinct_user_agents": len(data["uas"]),
                "user_agents": sorted(data["uas"])[:5],
                "distinct_identifiers": len(data["idents"]),
            })
    suspicious.sort(key=lambda s: s["event_count"], reverse=True)
    return {"window_minutes": window_minutes, "min_events": min_events, "suspicious_ips": suspicious}


def create_fraud_alert(category: str, severity: str, title: str, description: str,
                        evidence_json: str = "", related_identifier: str = "") -> dict:
    """Create a fraud alert for election administrators to investigate.

    IMPORTANT: This only records an alert for human review. It never
    blocks a voter, invalidates a vote, or changes any election data.

    Args:
        category: One of "multiple_login_attempts", "unusual_voting_pattern",
            "unexpected_location", "bot_activity", "other".
        severity: One of "low", "medium", "high".
        title: Short human-readable summary (<=150 chars).
        description: A few sentences explaining what was observed and why
            it's worth a human looking at it. Be specific (counts, IPs,
            identifiers, timeframes) but avoid overstating certainty -
            this is a lead for investigation, not a verdict.
        evidence_json: Optional JSON string with the supporting data points
            (e.g. output from one of the detect_* tools).
        related_identifier: Optional voter_id / username / IP this alert is about.

    Returns:
        dict with the created alert's id.
    """
    category = category if category in {
        "multiple_login_attempts", "unusual_voting_pattern",
        "unexpected_location", "bot_activity", "other"
    } else "other"
    severity = severity if severity in {"low", "medium", "high"} else "medium"

    # Validate evidence is well-formed JSON if provided; store raw text either way.
    if evidence_json:
        try:
            json.loads(evidence_json)
        except (TypeError, ValueError):
            evidence_json = json.dumps({"raw": evidence_json})

    alert_id = execute(
        """INSERT INTO fraud_alerts (category, severity, title, description, evidence, related_identifier, status)
           VALUES (%s, %s, %s, %s, %s, %s, 'new')""",
        (category, severity, title[:150], description, evidence_json or None, related_identifier or None),
    )
    return {"alert_id": alert_id, "status": "created"}


def list_open_alerts() -> dict:
    """List existing alerts that are still 'new' or 'investigating'.

    Use this before creating a new alert to avoid raising duplicate alerts
    for the same underlying issue.

    Returns:
        dict with "alerts" list of {id, category, severity, title, related_identifier, created_at}.
    """
    rows = fetch_all(
        """SELECT id, category, severity, title, related_identifier, created_at
           FROM fraud_alerts
           WHERE status IN ('new', 'investigating')
           ORDER BY created_at DESC
           LIMIT 100"""
    )
    for r in rows:
        r["created_at"] = str(r["created_at"])
    return {"alerts": rows}
