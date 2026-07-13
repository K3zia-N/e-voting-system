#!/usr/bin/env python3
"""Runs one Fraud Monitoring Assistant scan and prints a summary.

Intended to be run periodically, e.g. via cron every 15 minutes:

    */15 * * * * cd /path/to/fraud-agent && /usr/bin/python3 run_scan.py >> ../logs/fraud_scan.log 2>&1

It can also be triggered on demand from the admin dashboard's
"Run Scan Now" button (see fraud-monitoring.php), or run manually:

    python3 run_scan.py

The agent only ever reads activity_logs and writes fraud_alerts - see
tools.py / agent.py for the full list of guardrails.
"""

import asyncio
import sys
import uuid
from datetime import datetime

from google.adk.runners import Runner
from google.adk.sessions import InMemorySessionService
from google.genai import types

from agent import root_agent

APP_NAME = "fraud_monitor"
USER_ID = "scheduler"


async def main():
    session_service = InMemorySessionService()
    session_id = f"scan-{uuid.uuid4()}"
    await session_service.create_session(app_name=APP_NAME, user_id=USER_ID, session_id=session_id)

    runner = Runner(agent=root_agent, app_name=APP_NAME, session_service=session_service)

    prompt = (
        "Run a fraud monitoring scan over the most recent activity window. "
        "Follow your standard workflow and raise alerts for anything genuinely "
        "notable, then summarize what you found."
    )
    message = types.Content(role="user", parts=[types.Part(text=prompt)])

    print(f"[{datetime.utcnow().isoformat()}Z] Starting fraud monitoring scan...")

    final_summary = None
    async for event in runner.run_async(user_id=USER_ID, session_id=session_id, new_message=message):
        if event.is_final_response() and event.content and event.content.parts:
            final_summary = "".join(p.text or "" for p in event.content.parts)

    print(f"[{datetime.utcnow().isoformat()}Z] Scan complete.")
    if final_summary:
        print("Summary:\n" + final_summary)
    else:
        print("No summary text returned by the agent.")


if __name__ == "__main__":
    try:
        asyncio.run(main())
    except Exception as exc:  # noqa: BLE001 - top-level script, want to log and exit non-zero
        print(f"Fraud scan failed: {exc}", file=sys.stderr)
        sys.exit(1)
