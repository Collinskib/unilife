#!/usr/bin/env python3
"""Duplicate-aware GitHub Issues synchronization for UniLife QA failures."""
from __future__ import annotations

import argparse
import json
import os
import re
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
from datetime import datetime, timezone
from pathlib import Path

MAX_NEW_ISSUES_PER_RUN = 10

LABELS = {
    "qa-detected": ("0E8A16", "Detected by the autonomous QA system"),
    "severity:critical": ("B60205", "Critical severity"),
    "severity:high": ("D93F0B", "High severity"),
    "severity:medium": ("FBCA04", "Medium severity"),
    "severity:low": ("C5E1A5", "Low severity"),
    "platform:web": ("1D76DB", "Web platform"),
    "platform:mobile": ("5319E7", "Mobile platform"),
    "platform:backend": ("0052CC", "Backend/API platform"),
    "needs-human-review": ("D4C5F9", "Needs human investigation"),
    "regression": ("E99695", "A previously resolved failure recurred"),
    "test-infrastructure": ("EDEDED", "QA infrastructure rather than application behavior"),
}


def utc_now() -> str:
    return datetime.now(timezone.utc).isoformat().replace("+00:00", "Z")

SECRET_RE = re.compile(r"(?i)(bearer\s+[a-z0-9._-]+|(?:api[_-]?key|token|password|secret)=)[^\s,&]+")


def redact(value: object, limit: int = 5000) -> str:
    return SECRET_RE.sub(r"\1[redacted]", str(value))[:limit]


class GitHub:
    def __init__(self, token: str, repo: str, dry_run: bool = False):
        self.token = token
        self.repo = repo
        self.dry_run = dry_run
        self.api = "https://api.github.com"

    def request(self, method: str, path: str, payload: dict | None = None) -> dict | list:
        if self.dry_run and method not in {"GET"}:
            return {"dry_run": True, "method": method, "path": path, "payload": payload or {}}
        url = self.api + path
        data = json.dumps(payload).encode() if payload is not None else None
        req = urllib.request.Request(url, data=data, method=method, headers={
            "Accept": "application/vnd.github+json",
            "Authorization": f"Bearer {self.token}",
            "X-GitHub-Api-Version": "2022-11-28",
            "Content-Type": "application/json",
        })
        try:
            with urllib.request.urlopen(req, timeout=25) as response:
                raw = response.read().decode()
                return json.loads(raw) if raw else {}
        except urllib.error.HTTPError as exc:
            detail = exc.read().decode(errors="replace")[:1000]
            raise RuntimeError(f"GitHub API {method} {path} failed: HTTP {exc.code}: {detail}") from exc

    def ensure_labels(self) -> None:
        for name, (color, description) in LABELS.items():
            try:
                self.request("POST", f"/repos/{self.repo}/labels", {"name": name, "color": color, "description": description})
            except RuntimeError as exc:
                if "422" not in str(exc) and "already_exists" not in str(exc):
                    raise

    def issues_with_label(self) -> list[dict]:
        issues = []
        for page in range(1, 4):
            path = f"/repos/{self.repo}/issues?" + urllib.parse.urlencode({"state": "all", "labels": "qa-detected", "per_page": 100, "page": page})
            rows = self.request("GET", path)
            if not rows:
                break
            issues.extend([row for row in rows if "pull_request" not in row])
            if len(rows) < 100:
                break
        return issues


def issue_body(failure: dict, aggregate: dict) -> str:
    fp = failure.get("fingerprint") or failure.get("id")
    evidence = "\n".join(f"- {redact(item, 1000)}" for item in failure.get("evidence", [])) or "- See the workflow artifacts."
    steps = "\n".join(f"1. {step}" for step in failure.get("reproduction_steps", [])) or "1. Run the affected automated QA suite."
    return f"""<!-- qa-fingerprint: {fp} -->

## QA finding

| Field | Value |
| --- | --- |
| Severity | {failure.get('severity', 'medium')} |
| Platform | {failure.get('platform', 'unknown')} |
| Feature | {failure.get('feature', 'unknown')} |
| Suite | {failure.get('suite', 'unknown')} |
| Environment | {failure.get('environment', 'unknown')} |
| AI confidence | {failure.get('confidence', 'not scored')} |
| Category | {failure.get('ai_category', 'not classified')} |

## Description

{failure.get('title', 'Automated QA failure')}

## Reproduction steps

{steps}

## Expected result

{failure.get('expected', 'The test passes.')}

## Actual result

```text
{redact(failure.get('actual', ''))}
```

## Evidence

{evidence}

## Suggested investigation

{failure.get('suggested_investigation', 'Reproduce in the isolated QA environment, inspect logs/traces, and add a regression test before fixing.')}

<!-- qa-latest-occurrence:start -->
First detected by automated QA on {utc_now()}.
<!-- qa-latest-occurrence:end -->

Automation constraints: this issue was created for human review. The QA system does not modify production data, does not deploy fixes, and does not automatically close issues.
"""


def latest_occurrence_body(body: str, aggregate: dict) -> str:
    section = f"""<!-- qa-latest-occurrence:start -->
Latest automated occurrence: {utc_now()}  
Run: {aggregate.get('run_url') or 'not available'}  
Commit: `{aggregate.get('commit_sha') or 'unknown'}`
<!-- qa-latest-occurrence:end -->"""
    if "<!-- qa-latest-occurrence:start -->" in body:
        return re.sub(r"<!-- qa-latest-occurrence:start -->.*?<!-- qa-latest-occurrence:end -->", section, body, flags=re.S)
    return body + "\n\n" + section + "\n"


def labels_for(failure: dict) -> list[str]:
    labels = ["qa-detected", "needs-human-review"]
    severity = str(failure.get("severity", "medium")).lower()
    platform = str(failure.get("platform", "backend")).lower()
    if severity in {"critical", "high", "medium", "low"}:
        labels.append(f"severity:{severity}")
    if platform in {"web", "mobile", "backend"}:
        labels.append(f"platform:{platform}")
    if failure.get("infrastructure"):
        labels.append("test-infrastructure")
    return labels


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--aggregate", default="qa/reports/aggregate.json")
    parser.add_argument("--output", default="qa/reports/issue-sync.json")
    parser.add_argument("--dry-run", action="store_true")
    args = parser.parse_args()

    aggregate = json.loads(Path(args.aggregate).read_text())
    token = os.environ.get("GITHUB_TOKEN", "")
    repo = os.environ.get("GITHUB_REPOSITORY", "")
    if not repo:
        raise SystemExit("GITHUB_REPOSITORY is required")
    if not token and not args.dry_run:
        raise SystemExit("GITHUB_TOKEN is required unless --dry-run is used")

    github = GitHub(token or "dry-run", repo, args.dry_run)
    github.ensure_labels()
    existing = github.issues_with_label() if not args.dry_run else []
    by_fingerprint = {}
    for issue in existing:
        match = re.search(r"<!--\s*qa-fingerprint:\s*([a-zA-Z0-9_-]+)\s*-->", issue.get("body") or "")
        if match:
            by_fingerprint[match.group(1)] = issue

    created = updated = reopened = recurring = skipped_issue_creation = 0
    records = []
    failures = [f for f in aggregate.get("failures", []) if not f.get("infrastructure")]
    infrastructure_failures = [f for f in aggregate.get("failures", []) if f.get("infrastructure")]

    for failure in failures + infrastructure_failures:
        fp = failure.get("fingerprint") or failure.get("id")
        labels = labels_for(failure)
        issue = by_fingerprint.get(fp)
        if issue:
            body = latest_occurrence_body(issue.get("body") or issue_body(failure, aggregate), aggregate)
            patch = {"body": body, "labels": sorted(set((issue.get("labels") and [l.get("name") if isinstance(l, dict) else str(l) for l in issue.get("labels")] or []) + labels))}
            action = "updated"
            if issue.get("state") == "closed":
                patch["state"] = "open"
                patch["labels"] = sorted(set(patch["labels"] + ["regression"]))
                action = "reopened"
                reopened += 1
            else:
                recurring += 1
                updated += 1
            if not args.dry_run:
                github.request("PATCH", f"/repos/{repo}/issues/{issue['number']}", patch)
            records.append({"action": action, "fingerprint": fp, "issue": issue.get("html_url"), "number": issue.get("number"), "title": issue.get("title")})
            continue

        title = failure.get("title", "Automated QA failure")
        if created >= MAX_NEW_ISSUES_PER_RUN:
            skipped_issue_creation += 1
            records.append({"action": "skipped-issue-limit", "fingerprint": fp, "title": title})
            continue
        if len(title) > 180:
            title = title[:177] + "..."
        payload = {"title": title, "body": issue_body(failure, aggregate), "labels": labels}
        if args.dry_run:
            number = None
            url = "dry-run://issue"
        else:
            created_issue = github.request("POST", f"/repos/{repo}/issues", payload)
            number = created_issue.get("number")
            url = created_issue.get("html_url")
        created += 1
        records.append({"action": "created", "fingerprint": fp, "issue": url, "number": number, "title": title})
        time.sleep(0.2)

    output = {
        "generated_at": utc_now(),
        "dry_run": args.dry_run,
        "created": created,
        "updated": updated,
        "reopened": reopened,
        "recurring": recurring,
        "skipped_issue_creation": skipped_issue_creation,
        "known_open_failures": len([i for i in existing if i.get("state") == "open"]),
        "records": records,
    }
    Path(args.output).write_text(json.dumps(output, indent=2) + "\n")
    print(json.dumps({k: output[k] for k in ("created", "updated", "reopened", "recurring", "skipped_issue_creation")}))
    return 0


if __name__ == "__main__":
    sys.exit(main())
