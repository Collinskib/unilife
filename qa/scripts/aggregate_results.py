#!/usr/bin/env python3
"""Aggregate normalized UniLife QA suite results into one machine-readable report."""
from __future__ import annotations

import argparse
import json
import os
from datetime import datetime, timezone
from pathlib import Path


def utc_now() -> str:
    return datetime.now(timezone.utc).isoformat().replace("+00:00", "Z")


def empty_suite(suite: str, reason: str) -> dict:
    return {
        "suite": suite,
        "status": "inconclusive",
        "environment": "unknown",
        "summary": {"total": 1, "passed": 0, "failed": 0, "skipped": 0, "inconclusive": 1},
        "failures": [{
            "id": f"missing-{suite}",
            "title": f"{suite.title()} results missing",
            "severity": "medium",
            "platform": {"backend": "backend", "mobile": "mobile"}.get(suite, "web"),
            "feature": "test-infrastructure",
            "reproduction_steps": ["Inspect the GitHub Actions job artifact upload for this suite."],
            "expected": "Every suite uploads a normalized result JSON file, even when its tests fail.",
            "actual": reason,
            "evidence": [],
            "fingerprint": f"missing-{suite}",
            "confidence": 0.95,
            "infrastructure": True,
        }],
    }


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--reports-dir", default="qa/reports")
    parser.add_argument("--output", default="qa/reports/aggregate.json")
    parser.add_argument("--expect", nargs="*", default=["production", "backend", "website", "mobile", "exploratory"])
    args = parser.parse_args()

    reports_dir = Path(args.reports_dir)
    suites = []
    for path in sorted(reports_dir.glob("**/*-results.json")):
        try:
            data = json.loads(path.read_text())
            data["artifact"] = str(path)
            suites.append(data)
        except json.JSONDecodeError as exc:
            suites.append(empty_suite(path.stem.replace("-results", ""), f"Malformed result JSON: {exc}"))

    present = {suite.get("suite") for suite in suites}
    for expected in args.expect:
        if expected not in present:
            suites.append(empty_suite(expected, "No normalized result file was uploaded for this suite."))

    totals = {"total": 0, "passed": 0, "failed": 0, "skipped": 0, "inconclusive": 0}
    failures = []
    for suite in suites:
        for key in totals:
            totals[key] += int((suite.get("summary") or {}).get(key, 0))
        for item in suite.get("failures", []):
            item = dict(item)
            item["suite"] = suite.get("suite")
            item["environment"] = suite.get("environment")
            failures.append(item)

    def health(platform: str) -> str:
        related = [f for f in failures if f.get("platform") == platform and not f.get("infrastructure")]
        infra = [f for f in failures if f.get("platform") == platform and f.get("infrastructure")]
        if any(f.get("severity") in {"critical", "high"} for f in related):
            return "issues detected"
        if related:
            return "minor issues"
        if infra:
            return "inconclusive"
        return "operational"

    status = "passed"
    if totals["failed"]:
        status = "failed"
    elif totals["inconclusive"]:
        status = "inconclusive"

    aggregate = {
        "generated_at": utc_now(),
        "commit_sha": os.environ.get("GITHUB_SHA", ""),
        "ref": os.environ.get("GITHUB_REF", ""),
        "run_url": os.environ.get("QA_RUN_URL", ""),
        "status": status,
        "summary": totals,
        "platform_health": {
            "website": health("web"),
            "backend": health("backend"),
            "android": health("mobile"),
        },
        "suites": suites,
        "failures": failures,
    }
    output = Path(args.output)
    output.parent.mkdir(parents=True, exist_ok=True)
    output.write_text(json.dumps(aggregate, indent=2) + "\n")
    print(json.dumps({"status": status, **totals}))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
