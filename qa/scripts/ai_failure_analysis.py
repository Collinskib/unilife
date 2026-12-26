#!/usr/bin/env python3
"""Cost-capped AI failure analysis with deterministic heuristic fallback.

AI is invoked at most once per run, only when failures exist. The request is
compact and redacts obvious bearer/token strings before leaving the runner.
"""
from __future__ import annotations

import argparse
import json
import os
import re
import urllib.error
import urllib.request
from pathlib import Path

SECRET_RE = re.compile(r"(?i)(bearer\s+[a-z0-9._-]+|(?:api[_-]?key|token|password)=)[^\s,&]+")


def redact(text: str, limit: int = 900) -> str:
    return SECRET_RE.sub(r"\1[redacted]", str(text))[:limit]


def heuristic(failure: dict) -> dict:
    text = f"{failure.get('title', '')} {failure.get('actual', '')}".lower()
    severity = failure.get("severity", "medium")
    confidence = float(failure.get("confidence", 0.6))
    category = "functional regression"
    if any(w in text for w in ("timeout", "timed out", "network", "connection refused", "dns")):
        category = "availability or infrastructure"
        confidence = min(confidence, 0.55)
    elif any(w in text for w in ("403", "forbidden", "authorization", "private", "isolation")):
        category = "authorization or data isolation"
        severity = "critical" if severity in {"critical", "high"} else "high"
        confidence = max(confidence, 0.8)
    elif any(w in text for w in ("csrf", "xss", "script", "security header")):
        category = "security"
        severity = "high"
    elif any(w in text for w in ("undefined", "exception", "fatal", "500")):
        category = "application error"
        severity = "high" if severity == "medium" else severity

    return {
        "fingerprint": failure.get("fingerprint") or failure.get("id"),
        "category": category,
        "severity": severity,
        "confidence": round(confidence, 2),
        "analysis_source": "heuristic",
        "suggested_investigation": (
            "Reproduce in the isolated QA environment, inspect the Laravel log and browser/network trace, "
            "then add a narrow regression test before changing application code."
        ),
    }


def ai_enrich(failures: list[dict]) -> dict[str, dict]:
    base_url = os.environ.get("QA_AI_BASE_URL", "").rstrip("/")
    api_key = os.environ.get("QA_AI_API_KEY", "")
    model = os.environ.get("QA_AI_MODEL", "")
    if not (base_url and api_key and model and failures):
        return {}

    compact = [
        {
            "fingerprint": f.get("fingerprint") or f.get("id"),
            "suite": f.get("suite"),
            "platform": f.get("platform"),
            "feature": f.get("feature"),
            "title": redact(f.get("title", ""), 240),
            "actual": redact(f.get("actual", ""), 1200),
            "severity": f.get("severity"),
        }
        for f in failures[:8]
    ]
    prompt = (
        "You are triaging automated QA failures for a Laravel university social app. "
        "Return only a JSON array. For each input fingerprint, classify category, severity "
        "(critical/high/medium/low), confidence 0..1, and a concise suggested_investigation. "
        "Do not invent fixes or claim verification. Input:\n" + json.dumps(compact)
    )
    body = json.dumps({
        "model": model,
        "messages": [
            {"role": "system", "content": "Return strict JSON only. No markdown."},
            {"role": "user", "content": prompt[:6500]},
        ],
        "temperature": 0.1,
        "max_tokens": 1200,
    }).encode()
    request = urllib.request.Request(
        base_url + "/chat/completions",
        data=body,
        method="POST",
        headers={"Content-Type": "application/json", "Authorization": f"Bearer {api_key}"},
    )
    try:
        with urllib.request.urlopen(request, timeout=30) as response:
            payload = json.loads(response.read().decode())
        content = payload["choices"][0]["message"]["content"].strip()
        if content.startswith("```"):
            content = re.sub(r"^```(?:json)?|```$", "", content, flags=re.MULTILINE).strip()
        rows = json.loads(content)
        output = {}
        for row in rows if isinstance(rows, list) else []:
            fp = str(row.get("fingerprint", ""))
            if fp:
                row["analysis_source"] = "ai"
                output[fp] = row
        return output
    except (urllib.error.URLError, KeyError, json.JSONDecodeError, TimeoutError) as exc:
        return {"__error__": {"error": f"AI analysis unavailable: {type(exc).__name__}: {exc}"}}


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--aggregate", default="qa/reports/aggregate.json")
    parser.add_argument("--output", default="qa/reports/ai-analysis.json")
    args = parser.parse_args()

    path = Path(args.aggregate)
    aggregate = json.loads(path.read_text())
    failures = aggregate.get("failures", [])
    analyses = {f.get("fingerprint") or f.get("id"): heuristic(f) for f in failures}
    ai_rows = ai_enrich(failures)
    ai_error = ai_rows.pop("__error__", None)
    for fp, row in ai_rows.items():
        if fp in analyses:
            merged = {**analyses[fp], **row}
            try:
                merged["confidence"] = round(float(merged.get("confidence", analyses[fp]["confidence"])), 2)
            except (TypeError, ValueError):
                merged["confidence"] = analyses[fp]["confidence"]
            analyses[fp] = merged

    for failure in failures:
        fp = failure.get("fingerprint") or failure.get("id")
        row = analyses.get(fp)
        if not row:
            continue
        failure["severity"] = row.get("severity", failure.get("severity", "medium"))
        failure["confidence"] = row.get("confidence", failure.get("confidence", 0.6))
        failure["ai_category"] = row.get("category")
        failure["suggested_investigation"] = row.get("suggested_investigation")
        failure["analysis_source"] = row.get("analysis_source")

    aggregate["failures"] = failures
    path.write_text(json.dumps(aggregate, indent=2) + "\n")
    output = {
        "ai_configured": bool(os.environ.get("QA_AI_BASE_URL") and os.environ.get("QA_AI_API_KEY") and os.environ.get("QA_AI_MODEL")),
        "ai_error": ai_error,
        "cost_controls": {"max_failures_sent": 8, "max_prompt_chars": 6500, "max_tokens": 1200, "requests_per_run": 1 if failures else 0},
        "analyses": list(analyses.values()),
    }
    Path(args.output).write_text(json.dumps(output, indent=2) + "\n")
    print(json.dumps({"failures_analyzed": len(analyses), "ai_used": bool(ai_rows)}))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
