#!/usr/bin/env python3
"""Convert PHPUnit/Playwright/Maestro JUnit XML into UniLife's normalized QA result JSON."""
from __future__ import annotations

import argparse
import hashlib
import json
import os
import sys
import xml.etree.ElementTree as ET
from datetime import datetime, timezone
from pathlib import Path


def utc_now() -> str:
    return datetime.now(timezone.utc).isoformat().replace("+00:00", "Z")


def fingerprint(*parts: str) -> str:
    return hashlib.sha1("|".join(parts).encode()).hexdigest()[:16]


def severity_for(name: str, message: str, suite: str) -> str:
    text = f"{name} {message}".lower()
    if any(word in text for word in ("authorization", "forbidden", "security", "xss", "csrf", "private", "isolation")):
        return "critical"
    if suite in {"backend", "mobile"} or any(word in text for word in ("login", "authentication", "api", "500", "fatal")):
        return "high"
    return "medium"


def platform_for(suite: str) -> str:
    return {"backend": "backend", "mobile": "mobile", "website": "web", "exploratory": "web", "production": "web"}.get(suite, "backend")


def testcase_name(case: ET.Element) -> str:
    classname = case.attrib.get("classname", "").strip()
    name = case.attrib.get("name", "unnamed test").strip()
    return f"{classname}::{name}" if classname and classname not in name else name


def text_of(node: ET.Element | None) -> str:
    if node is None:
        return ""
    return "".join(node.itertext()).strip()


def root_cause(details: str) -> str:
    lines = [line.strip() for line in details.splitlines() if line.strip()]
    for line in lines:
        if "Exception:" in line or "Error:" in line:
            return line[:240]
    if lines and "::" in lines[0] and len(lines) > 1:
        return lines[1][:240]
    return (lines[0] if lines else "test failed")[:240]


def is_infrastructure_cause(details: str) -> bool:
    text = details.lower()
    return any(pattern in text for pattern in (
        "missingappkeyexception",
        "no application encryption key has been specified",
        "could not find driver",
        "vite manifest not found",
    ))


def collapse_systemic_failures(failures: list[dict], suite: str) -> list[dict]:
    grouped: dict[str, list[dict]] = {}
    for failure in failures:
        grouped.setdefault(root_cause(str(failure.get("actual", ""))), []).append(failure)

    collapsed = []
    for cause, items in grouped.items():
        if len(items) < 3:
            collapsed.extend(items)
            continue

        first = dict(items[0])
        fp = fingerprint(suite, "systemic", cause)
        affected = [item.get("title", "unknown test").split(": ", 1)[-1] for item in items]
        detailed_cause = "\n".join(str(item.get("actual", "")) for item in items[:3])
        infrastructure = is_infrastructure_cause(cause) or is_infrastructure_cause(detailed_cause)
        first.update({
            "id": fp,
            "title": f"{suite.title()} systemic failure affected {len(items)} tests: {cause[:110]}",
            "severity": "medium" if infrastructure else first.get("severity", "medium"),
            "feature": "test-infrastructure" if infrastructure else first.get("feature", suite),
            "reproduction_steps": [
                f"Run the {suite} automated test suite in the same isolated environment.",
                "Investigate the shared root cause before treating the affected tests as independent bugs.",
            ],
            "actual": cause + "\n\nAffected tests:\n" + "\n".join(f"- {name}" for name in affected[:30]),
            "fingerprint": fp,
            "confidence": 0.9,
        })
        if infrastructure:
            first["infrastructure"] = True
        collapsed.append(first)
    return collapsed


def convert(junit_path: Path, suite: str, environment: str, output: Path, evidence_dir: str | None = None) -> dict:
    tree = ET.parse(junit_path)
    root = tree.getroot()
    cases = list(root.iter("testcase"))
    total = passed = skipped_count = failed = 0
    failures = []

    for case in cases:
        total += 1
        name = testcase_name(case)
        failure_nodes = list(case.findall("failure")) + list(case.findall("error"))
        skipped = case.find("skipped")
        if failure_nodes:
            failed += 1
            details = "\n".join(filter(None, [text_of(node) or node.attrib.get("message", "") for node in failure_nodes]))[:4000]
            first_line = details.splitlines()[0] if details else "test failed"
            fp = fingerprint(suite, name, root_cause(details))
            evidence = []
            if evidence_dir:
                evidence.append(evidence_dir)
            failures.append({
                "id": fp,
                "title": f"{suite.title()} test failed: {name}",
                "severity": severity_for(name, details, suite),
                "platform": platform_for(suite),
                "feature": case.attrib.get("classname", suite).split("\\")[-1].split(".")[0],
                "reproduction_steps": [
                    f"Run the {suite} automated test suite in the same isolated environment.",
                    f"Inspect test case {name}.",
                ],
                "expected": "The automated test assertion passes.",
                "actual": details or first_line,
                "evidence": evidence,
                "fingerprint": fp,
                "confidence": 0.72,
            })
        elif skipped is not None:
            skipped_count += 1
        else:
            passed += 1

    failures = collapse_systemic_failures(failures, suite)
    status = "failed" if failed else "passed"
    if total == 0:
        status = "inconclusive"

    result = {
        "suite": suite,
        "status": status,
        "environment": environment,
        "started_at": utc_now(),
        "commit_sha": os.environ.get("GITHUB_SHA", ""),
        "summary": {"total": total, "passed": passed, "failed": failed, "skipped": skipped_count, "inconclusive": 1 if total == 0 else 0},
        "failures": failures,
    }
    output.parent.mkdir(parents=True, exist_ok=True)
    output.write_text(json.dumps(result, indent=2) + "\n")
    return result


def inconclusive(suite: str, environment: str, output: Path, reason: str) -> dict:
    fp = fingerprint(suite, "inconclusive", reason)
    result = {
        "suite": suite,
        "status": "inconclusive",
        "environment": environment,
        "started_at": utc_now(),
        "commit_sha": os.environ.get("GITHUB_SHA", ""),
        "summary": {"total": 1, "passed": 0, "failed": 0, "skipped": 0, "inconclusive": 1},
        "failures": [{
            "id": fp,
            "title": f"{suite.title()} suite was inconclusive",
            "severity": "medium",
            "platform": platform_for(suite),
            "feature": "test-infrastructure",
            "reproduction_steps": ["Inspect the QA workflow job logs for this suite."],
            "expected": "The suite executes and emits JUnit results.",
            "actual": reason,
            "evidence": [],
            "fingerprint": fp,
            "confidence": 0.95,
            "infrastructure": True,
        }],
    }
    output.parent.mkdir(parents=True, exist_ok=True)
    output.write_text(json.dumps(result, indent=2) + "\n")
    return result


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("junit")
    parser.add_argument("--suite", required=True, choices=["backend", "website", "mobile", "exploratory", "production"])
    parser.add_argument("--environment", default="ci-isolated")
    parser.add_argument("--output", required=True)
    parser.add_argument("--evidence-dir", default=None)
    parser.add_argument("--missing-reason", default="JUnit output was not produced")
    args = parser.parse_args()

    junit = Path(args.junit)
    output = Path(args.output)
    if junit.exists():
        result = convert(junit, args.suite, args.environment, output, args.evidence_dir)
    else:
        result = inconclusive(args.suite, args.environment, output, args.missing_reason)
    print(json.dumps(result["summary"]))
    return 0 if result["status"] == "passed" else 1


if __name__ == "__main__":
    sys.exit(main())
