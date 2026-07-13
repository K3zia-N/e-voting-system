# Fraud Monitoring Assistant

An [ADK](https://google.github.io/adk-docs/) (Agent Development Kit) agent that
watches the e-voting system's login and voting activity and raises alerts for
election administrators to investigate.

**What it does**
- Detects multiple/failed login attempts against one account or from one IP
- Detects unusual voting patterns (many voters voting from one IP within
  seconds, or one voter's votes submitted implausibly fast)
- Flags accounts logging in from an unusually high number of distinct
  locations in a short window
- Flags IPs generating high-volume or bot-like traffic (missing/repeated
  user agents, abnormal request counts)
- Writes findings to the `fraud_alerts` table, which shows up on the
  **Fraud Alerts** page in the admin dashboard (`fraud-monitoring.php`)

**What it deliberately does NOT do**
- It never blocks a login, invalidates a vote, or edits voter/election data.
  It has no tool capable of doing that. All response actions (locking an
  account, disqualifying a vote, contacting a voter) remain a human
  decision, made by an admin through the existing management pages,
  following your institution's own security procedures.

## How it fits together

```
voter-login.php / admin-login.php / vote.php
        │  (log_activity() in config.php)
        ▼
   activity_logs table  ──────►  fraud-agent (this folder)  ──────►  fraud_alerts table
                                                                            │
                                                                            ▼
                                                              fraud-monitoring.php (admin UI)
```

## Setup

1. Apply the schema (once, against the same database the PHP app uses):
   ```bash
   mysql -u root voting_system < ../fraud_monitoring_schema.sql
   ```

2. Install dependencies:
   ```bash
   cd fraud-agent
   python3 -m venv venv && source venv/bin/activate   # optional but recommended
   pip install -r requirements.txt
   ```

3. Configure:
   ```bash
   cp .env.example .env
   # edit .env: DB credentials + GOOGLE_API_KEY (from https://aistudio.google.com/apikey)
   ```

## Running it

**One-off scan** (what the admin dashboard's "Run Scan Now" button calls,
and what you'd put on a cron job):
```bash
python3 run_scan.py
```

**Interactively, for testing/tuning** (ADK's built-in dev UI):
```bash
adk web
```
This opens a local chat UI where you can talk to `fraud_monitoring_assistant`
directly, ask it to run a scan, and inspect exactly which tools it calls.

**On a schedule** (recommended for production), add a cron entry so alerts
appear automatically without needing the admin to click "Run Scan Now":
```
*/15 * * * * cd /path/to/fraud-agent && /usr/bin/python3 run_scan.py >> ../logs/fraud_scan.log 2>&1
```

## Files

| File | Purpose |
|---|---|
| `agent.py` | Agent definition: instructions + which tools it can call |
| `tools.py` | Detection functions (read activity_logs) + `create_fraud_alert` (the only write) |
| `db.py` | MySQL connection pooling, shared by all tools |
| `run_scan.py` | Runs one scan end-to-end and prints a summary (for cron / manual runs) |
| `.env.example` | Template for DB credentials + model config |

## Extending it

- **Real geo-IP lookups**: `detect_unexpected_locations` currently flags
  accounts with many distinct IPs; wire in a geo-IP library/service if you
  want city/country-level "impossible travel" detection.
- **Tuning thresholds**: each `detect_*` tool takes a `window_minutes` and a
  sensitivity parameter (e.g. `threshold`, `min_events`) - adjust the
  defaults in `tools.py` or have the agent pass different values for a
  stricter/looser scan.
- **Notifications**: `create_fraud_alert` only writes to the database today;
  you could add an email/Slack tool alongside it for high-severity alerts.
