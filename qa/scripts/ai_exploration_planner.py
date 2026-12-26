#!/usr/bin/env python3
"""Produce a bounded exploratory plan. AI is optional; deterministic rotation is the default."""
from __future__ import annotations

import argparse
import json
import os
import urllib.request
from datetime import datetime, timezone
from pathlib import Path

parser = argparse.ArgumentParser()
parser.add_argument("--catalog", default="qa/exploratory/scenarios/catalog.json")
parser.add_argument("--output", default="qa/reports/exploration-plan.json")
args = parser.parse_args()

catalog = json.loads(Path(args.catalog).read_text())
scenarios = catalog.get("scenarios", [])
# Deterministic daily rotation keeps coverage broad without invoking an LLM for every run.
day = datetime.now(timezone.utc).timetuple().tm_yday
selected = [scenarios[(day + i) % len(scenarios)] for i in range(min(3, len(scenarios)))] if scenarios else []
mode = "deterministic-rotation"
ai_error = None


def ai_select_scenarios() -> tuple[list[dict] | None, str | None]:
    """Optionally let an LLM prioritize committed scenarios; never accept new actions."""
    base_url = os.environ.get("QA_AI_BASE_URL", "").rstrip("/")
    api_key = os.environ.get("QA_AI_API_KEY", "")
    model = os.environ.get("QA_AI_MODEL", "")
    if not (base_url and api_key and model and scenarios):
        return None, None
    catalog = [{"id": s.get("id"), "title": s.get("title"), "severity": s.get("severity"), "mutates_data": s.get("mutates_data")} for s in scenarios]
    prompt = (
        "Select at most 3 scenario IDs for today's bounded isolated-environment exploratory QA run. "
        "Return only a JSON array of ID strings from this catalog; do not invent scenarios or actions.\n"
        + json.dumps(catalog)
    )
    body = json.dumps({
        "model": model,
        "messages": [
            {"role": "system", "content": "Return strict JSON only."},
            {"role": "user", "content": prompt[:4000]},
        ],
        "temperature": 0,
        "max_tokens": 200,
    }).encode()
    request = urllib.request.Request(
        base_url + "/chat/completions",
        data=body,
        method="POST",
        headers={"Content-Type": "application/json", "Authorization": f"Bearer {api_key}"},
    )
    try:
        with urllib.request.urlopen(request, timeout=20) as response:
            payload = json.loads(response.read().decode())
        content = payload["choices"][0]["message"]["content"].strip()
        ids = json.loads(content)
        valid = {s.get("id") for s in scenarios}
        if isinstance(ids, list):
            chosen = [s for s in scenarios if s.get("id") in ids[:3] and s.get("id") in valid]
            if chosen:
                return chosen, None
        return None, "AI planner returned no valid catalog scenario IDs"
    except Exception as exc:
        return None, f"AI planner unavailable: {type(exc).__name__}: {exc}"


ai_selected, ai_error = ai_select_scenarios()
if ai_selected:
    selected = ai_selected
    mode = "ai-assisted-scenario-selection"

plan = {
    "generated_at": datetime.now(timezone.utc).isoformat().replace("+00:00", "Z"),
    "mode": mode,
    "ai_error": ai_error,
    "environment_required": "isolated",
    "limits": {"max_actions": 20, "max_minutes": 10, "stop_on_authz_bypass": True},
    "production_permitted": False,
    "selected_scenarios": selected,
    "notes": "The first implementation executes the committed Playwright exploratory probes. AI-generated actions must be schema-validated before execution.",
}
Path(args.output).parent.mkdir(parents=True, exist_ok=True)
Path(args.output).write_text(json.dumps(plan, indent=2) + "\n")
print(json.dumps({"selected": len(selected), "mode": plan["mode"]}))
