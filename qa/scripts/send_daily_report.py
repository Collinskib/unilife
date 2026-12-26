#!/usr/bin/env python3
"""Render and send the fixed-administrator UniLife daily QA email.

Uses only SMTP transaction credentials supplied through GitHub Actions secrets.
When SMTP is not configured the report is still rendered as an artifact and the
send is recorded as skipped rather than silently succeeding.
"""
from __future__ import annotations

import argparse
import html
import json
import os
import smtplib
import ssl
from datetime import datetime, timezone
from email.message import EmailMessage
from pathlib import Path


def utc_now() -> str:
    return datetime.now(timezone.utc).isoformat().replace("+00:00", "Z")


def load(path: str, default):
    p = Path(path)
    if not p.exists():
        return default
    return json.loads(p.read_text())


def severity_rank(severity: str) -> int:
    return {"critical": 0, "high": 1, "medium": 2, "low": 3}.get(str(severity).lower(), 4)


def render(aggregate: dict, issues: dict) -> tuple[str, str]:
    summary = aggregate.get("summary", {})
    failures = sorted(aggregate.get("failures", []), key=lambda f: severity_rank(f.get("severity", "low")))
    records = issues.get("records", [])
    by_fp = {r.get("fingerprint"): r for r in records}
    created = [r for r in records if r.get("action") == "created"]
    reopened = [r for r in records if r.get("action") == "reopened"]

    lines = [
        "UniLife Daily QA Report",
        f"Generated: {aggregate.get('generated_at', utc_now())}",
        f"Run: {aggregate.get('run_url') or 'not available'}",
        "",
        f"Overall: {str(aggregate.get('status', 'unknown')).upper()}",
        f"Tests: {summary.get('total', 0)} total · {summary.get('passed', 0)} passed · {summary.get('failed', 0)} failed · {summary.get('inconclusive', 0)} inconclusive · {summary.get('skipped', 0)} skipped",
        "",
        "Platform health",
        f"- Website: {aggregate.get('platform_health', {}).get('website', 'unknown')}",
        f"- Backend: {aggregate.get('platform_health', {}).get('backend', 'unknown')}",
        f"- Android: {aggregate.get('platform_health', {}).get('android', 'unknown')}",
        "",
        f"GitHub Issues: {issues.get('created', 0)} new · {issues.get('recurring', 0)} recurring · {issues.get('reopened', 0)} regressions reopened",
    ]
    if created or reopened:
        lines += ["", "New or regressed findings"]
        for record in created + reopened:
            lines.append(f"- {record.get('title', 'QA finding')}: {record.get('issue', 'issue link unavailable')}")
    else:
        lines += ["", "No new bugs were detected today."]

    if failures:
        lines += ["", "Current failed or inconclusive checks"]
        for failure in failures[:15]:
            issue = by_fp.get(failure.get("fingerprint") or failure.get("id"), {})
            link = f" — {issue.get('issue')}" if issue.get("issue") else ""
            infra = " [infrastructure]" if failure.get("infrastructure") else ""
            lines.append(f"- {failure.get('severity', 'medium').upper()}{infra}: {failure.get('title', 'failure')}{link}")
        if len(failures) > 15:
            lines.append(f"- …and {len(failures) - 15} more in the full artifact report.")

    lines += [
        "",
        "Automation notes",
        "- Production checks are read-only and constrained to the committed allowlist.",
        "- Data-modifying journeys run only in the isolated QA environment.",
        "- The QA system never auto-closes issues and never deploys fixes.",
    ]
    text = "\n".join(lines) + "\n"

    rows = "".join(
        f"<tr><td>{html.escape(str(f.get('severity', 'medium')).upper())}</td><td>{html.escape(f.get('title', 'failure'))}</td><td>{html.escape(f.get('platform', ''))}</td><td>{html.escape(f.get('suite', ''))}</td></tr>"
        for f in failures[:25]
    ) or "<tr><td colspan='4'>No failed checks today.</td></tr>"
    html_body = f"""
<html><body style="font-family:-apple-system,Segoe UI,Arial,sans-serif;color:#172033;line-height:1.5">
  <h1 style="margin-bottom:0">UniLife Daily QA Report</h1>
  <p style="color:#667085">{html.escape(aggregate.get('generated_at', utc_now()))}</p>
  <p><strong>Overall:</strong> {html.escape(str(aggregate.get('status', 'unknown')).upper())}</p>
  <p><strong>{summary.get('passed', 0)}</strong> passed · <strong>{summary.get('failed', 0)}</strong> failed · <strong>{summary.get('inconclusive', 0)}</strong> inconclusive · <strong>{summary.get('total', 0)}</strong> total</p>
  <h2>Platform health</h2>
  <ul>
    <li>Website: {html.escape(aggregate.get('platform_health', {}).get('website', 'unknown'))}</li>
    <li>Backend: {html.escape(aggregate.get('platform_health', {}).get('backend', 'unknown'))}</li>
    <li>Android: {html.escape(aggregate.get('platform_health', {}).get('android', 'unknown'))}</li>
  </ul>
  <h2>Findings</h2>
  <table cellpadding="8" cellspacing="0" border="1" style="border-collapse:collapse;border-color:#d0d5dd">
    <thead><tr><th>Severity</th><th>Finding</th><th>Platform</th><th>Suite</th></tr></thead><tbody>{rows}</tbody>
  </table>
  <p><a href="{html.escape(aggregate.get('run_url') or '#')}">Open the GitHub Actions run</a></p>
  <p style="font-size:13px;color:#667085">Production checks are read-only. Data-modifying journeys run only in isolation. Issues are never auto-closed.</p>
</body></html>"""
    return text, html_body


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--aggregate", default="qa/reports/aggregate.json")
    parser.add_argument("--issues", default="qa/reports/issue-sync.json")
    parser.add_argument("--output-prefix", default="qa/reports/daily-report")
    parser.add_argument("--status-output", default="qa/reports/email-status.json")
    args = parser.parse_args()

    aggregate = load(args.aggregate, {"summary": {}, "failures": [], "platform_health": {}, "status": "inconclusive"})
    issues = load(args.issues, {"records": [], "created": 0, "recurring": 0, "reopened": 0})
    text, html_body = render(aggregate, issues)
    Path(args.output_prefix + ".md").write_text(text)
    Path(args.output_prefix + ".html").write_text(html_body)

    host = os.environ.get("QA_SMTP_HOST", "")
    port = int(os.environ.get("QA_SMTP_PORT") or "587")
    username = os.environ.get("QA_SMTP_USERNAME", "")
    password = os.environ.get("QA_SMTP_PASSWORD", "")
    sender = os.environ.get("QA_EMAIL_FROM", username)
    recipients = [x.strip() for x in os.environ.get("QA_EMAIL_TO", "").split(",") if x.strip()]

    status = {"generated_at": utc_now(), "configured": bool(host and sender and recipients), "sent": False, "recipients_count": len(recipients), "error": None}
    if host and sender and recipients:
        msg = EmailMessage()
        msg["Subject"] = f"UniLife Daily QA — {str(aggregate.get('status', 'unknown')).upper()} — {summary_date()}"
        msg["From"] = sender
        msg["To"] = ", ".join(recipients)
        msg.set_content(text)
        msg.add_alternative(html_body, subtype="html")
        try:
            context = ssl.create_default_context()
            with smtplib.SMTP(host, port, timeout=30) as smtp:
                smtp.ehlo()
                if port != 465:
                    smtp.starttls(context=context)
                    smtp.ehlo()
                if username:
                    smtp.login(username, password)
                smtp.send_message(msg)
            status["sent"] = True
        except Exception as exc:
            status["error"] = f"{type(exc).__name__}: {exc}"
    else:
        status["error"] = "SMTP host, sender, or fixed recipient list is not configured"

    Path(args.status_output).write_text(json.dumps(status, indent=2) + "\n")
    print(json.dumps(status))
    return 0


def summary_date() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%d")


if __name__ == "__main__":
    raise SystemExit(main())
