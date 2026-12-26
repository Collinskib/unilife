#!/usr/bin/env python3
"""Write an explicit skipped/inconclusive suite result instead of silently omitting coverage."""
from __future__ import annotations

import argparse
import hashlib
import json
import os
from datetime import datetime, timezone
from pathlib import Path

parser = argparse.ArgumentParser()
parser.add_argument("--suite", required=True)
parser.add_argument("--reason", required=True)
parser.add_argument("--output", required=True)
parser.add_argument("--environment", default="ci-isolated")
parser.add_argument("--inconclusive", action="store_true")
args = parser.parse_args()

status = "inconclusive" if args.inconclusive else "skipped"
fp = hashlib.sha1(f"{args.suite}|missing|{args.reason}".encode()).hexdigest()[:16]
result = {
    "suite": args.suite,
    "status": status,
    "environment": args.environment,
    "started_at": datetime.now(timezone.utc).isoformat().replace("+00:00", "Z"),
    "commit_sha": os.environ.get("GITHUB_SHA", ""),
    "summary": {"total": 1, "passed": 0, "failed": 0, "skipped": 0 if args.inconclusive else 1, "inconclusive": 1 if args.inconclusive else 0},
    "failures": [{
        "id": fp,
        "title": f"{args.suite.title()} coverage is {status}",
        "severity": "medium",
        "platform": "mobile" if args.suite == "mobile" else "web",
        "feature": "test-infrastructure",
        "reproduction_steps": ["Inspect the workflow job log and repository layout for this suite."],
        "expected": "The suite has the application/build inputs required to execute.",
        "actual": args.reason,
        "evidence": [],
        "fingerprint": fp,
        "confidence": 0.98,
        "infrastructure": True,
    }],
}
Path(args.output).parent.mkdir(parents=True, exist_ok=True)
Path(args.output).write_text(json.dumps(result, indent=2) + "\n")
print(json.dumps(result["summary"]))
