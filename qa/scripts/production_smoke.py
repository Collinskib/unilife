#!/usr/bin/env python3
"""Read-only production smoke checks constrained to qa/config/production-allowlist.json."""
from __future__ import annotations

import argparse
import hashlib
import json
import socket
import ssl
import sys
import time
import http.cookiejar
import os
import re
import urllib.error
import urllib.parse
import urllib.request
from datetime import datetime, timezone
from pathlib import Path

USER_AGENT = "UniLife-QA-ProductionSmoke/1.0 (+https://github.com/Collinskib/unilife)"


def utc_now() -> str:
    return datetime.now(timezone.utc).isoformat().replace("+00:00", "Z")


def fingerprint(suite: str, name: str, message: str) -> str:
    return hashlib.sha1(f"{suite}|{name}".encode()).hexdigest()[:16]


def body_text_excerpt(body: str, limit: int = 300) -> str:
    """Return a compact text-only excerpt that avoids embedded scripts/styles and form tokens."""
    without_scripts = re.sub(r"<script\b[^>]*>.*?</script>", " ", body, flags=re.I | re.S)
    without_styles = re.sub(r"<style\b[^>]*>.*?</style>", " ", without_scripts, flags=re.I | re.S)
    text = re.sub(r"<[^>]+>", " ", without_styles)
    return re.sub(r"\s+", " ", text).strip()[:limit]


def response_diagnostics(body: str, headers: dict[str, str]) -> dict:
    lower_headers = {str(k).lower(): str(v) for k, v in headers.items()}
    title_match = re.search(r"<title[^>]*>(.*?)</title>", body, flags=re.I | re.S)
    selected_headers = {
        key: lower_headers[key]
        for key in (
            "content-type",
            "cache-control",
            "server",
            "x-cache",
            "x-litespeed-cache",
            "cf-cache-status",
            "cf-ray",
        )
        if key in lower_headers
    }
    return {
        "body_sha256": hashlib.sha256(body.encode("utf-8", "replace")).hexdigest(),
        "body_length": len(body.encode("utf-8", "replace")),
        "title": re.sub(r"\s+", " ", title_match.group(1)).strip()[:160] if title_match else "",
        "text_excerpt": body_text_excerpt(body),
        "headers": selected_headers,
    }


def failure(suite: str, name: str, message: str, severity: str, feature: str, evidence: list[str]) -> dict:
    return {
        "id": fingerprint(suite, name, message),
        "title": f"Production smoke failed: {name}",
        "severity": severity,
        "platform": "web" if feature != "api" else "backend",
        "feature": feature,
        "reproduction_steps": [f"GET the allowlisted production endpoint for {name}"],
        "expected": "Endpoint responds with the configured status and content.",
        "actual": message[:1800],
        "evidence": evidence,
        "fingerprint": fingerprint(suite, name, message),
        "confidence": 0.9,
    }


class HostRestrictingRedirectHandler(urllib.request.HTTPRedirectHandler):
    def __init__(self, allowed_hosts: set[str]):
        super().__init__()
        self.allowed_hosts = allowed_hosts

    def redirect_request(self, req, fp, code, msg, headers, newurl):  # noqa: ANN001 - urllib callback signature
        host = urllib.parse.urlparse(newurl).hostname
        if host not in self.allowed_hosts:
            raise urllib.error.URLError(f"redirect to non-allowlisted host {host} refused")
        return super().redirect_request(req, fp, code, msg, headers, newurl)


def fetch(url: str, accept: str | None, timeout: float, allowed_hosts: set[str]) -> tuple[int | None, str, dict[str, str], float, str | None]:
    headers = {"User-Agent": USER_AGENT, "Accept": accept or "text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8"}
    request = urllib.request.Request(url, headers=headers, method="GET")
    started = time.monotonic()
    opener = urllib.request.build_opener(HostRestrictingRedirectHandler(allowed_hosts))
    try:
        with opener.open(request, timeout=timeout) as response:
            body = response.read(512_000).decode("utf-8", "replace")
            return response.status, body, dict(response.headers.items()), time.monotonic() - started, None
    except urllib.error.HTTPError as exc:
        body = exc.read(128_000).decode("utf-8", "replace")
        return exc.code, body, dict(exc.headers.items()), time.monotonic() - started, None
    except Exception as exc:  # network/TLS/DNS failures are product-availability failures here
        return None, "", {}, time.monotonic() - started, f"{type(exc).__name__}: {exc}"


def tls_days_remaining(base_url: str) -> tuple[int | None, str | None]:
    parsed = urllib.parse.urlparse(base_url)
    if parsed.scheme != "https":
        return None, "production base URL is not HTTPS"
    try:
        context = ssl.create_default_context()
        with socket.create_connection((parsed.hostname, parsed.port or 443), timeout=8) as sock:
            with context.wrap_socket(sock, server_hostname=parsed.hostname) as tls:
                not_after = tls.getpeercert()["notAfter"]
        expires = datetime.strptime(not_after, "%b %d %H:%M:%S %Y %Z").replace(tzinfo=timezone.utc)
        return (expires - datetime.now(timezone.utc)).days, None
    except Exception as exc:
        return None, f"{type(exc).__name__}: {exc}"


def controlled_login_check(base_url: str, timeout: float, allowed_hosts: set[str]) -> tuple[bool, str, float]:
    """Perform the explicitly authorized non-mutating login smoke check.

    Credentials are optional dedicated QA secrets. They are sent only to the
    canonical production host, are never included in output, and the check
    stops immediately after authentication succeeds.
    """
    email = os.environ.get("QA_PROD_LOGIN_EMAIL", "")
    password = os.environ.get("QA_PROD_LOGIN_PASSWORD", "")
    if not email or not password:
        return True, "skipped: dedicated production QA login secrets are not configured", 0.0
    if urllib.parse.urlparse(base_url).hostname != "unilife.co.ke":
        return False, "refusing to submit production QA credentials to a non-canonical host", 0.0

    started = time.monotonic()
    jar = http.cookiejar.CookieJar()
    opener = urllib.request.build_opener(
        HostRestrictingRedirectHandler(allowed_hosts),
        urllib.request.HTTPCookieProcessor(jar),
    )
    headers = {"User-Agent": USER_AGENT, "Accept": "text/html,application/xhtml+xml"}
    try:
        login_url = base_url + "/login"
        with opener.open(urllib.request.Request(login_url, headers=headers), timeout=timeout) as response:
            body = response.read(256_000).decode("utf-8", "replace")
        token_match = re.search(r'name=["\']_token["\'][^>]*value=["\']([^"\']+)["\']', body, re.I)
        if not token_match:
            return False, "login CSRF token was not present", time.monotonic() - started
        payload = urllib.parse.urlencode({
            "_token": token_match.group(1),
            "email": email,
            "password": password,
        }).encode()
        request = urllib.request.Request(login_url, data=payload, method="POST", headers={
            **headers,
            "Content-Type": "application/x-www-form-urlencoded",
            "Origin": base_url,
            "Referer": login_url,
        })
        with opener.open(request, timeout=timeout) as response:
            final_url = response.geturl()
            authenticated_body = response.read(256_000).decode("utf-8", "replace")
        elapsed = time.monotonic() - started
        if "/events" in urllib.parse.urlparse(final_url).path and "logout" in authenticated_body.lower():
            return True, "authenticated", elapsed
        return False, "login did not reach the authenticated events dashboard", elapsed
    except Exception as exc:
        return False, f"{type(exc).__name__}: {exc}", time.monotonic() - started


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--config", default="qa/config/production-allowlist.json")
    parser.add_argument("--base-url", default=None)
    parser.add_argument("--output", default="qa/reports/production-results.json")
    parser.add_argument("--timeout", type=float, default=15.0)
    args = parser.parse_args()

    config = json.loads(Path(args.config).read_text())
    base_url = (args.base_url or config.get("base_url") or "").rstrip("/")
    parsed_base = urllib.parse.urlparse(base_url)
    if parsed_base.scheme != "https" or not parsed_base.hostname:
        raise SystemExit("Production smoke requires an HTTPS base URL")

    allowed_hosts = {parsed_base.hostname, *(config.get("allowed_hosts") or [])}
    failures: list[dict] = []
    checks: list[dict] = []
    total = passed = 0
    skipped = 0

    for check in config.get("checks", []):
        total += 1
        name = check["name"]
        path = check["path"]
        if not path.startswith("/") or urllib.parse.urlparse(path).scheme:
            failures.append(failure("production", name, "Path is outside the explicit production allowlist", "critical", check.get("feature", "security"), []))
            continue
        url = urllib.parse.urljoin(base_url + "/", path.lstrip("/"))
        host = urllib.parse.urlparse(url).hostname
        if host not in allowed_hosts:
            failures.append(failure("production", name, f"Host {host} is outside the production allowlist", "critical", "security", []))
            continue

        expected = int(check.get("expect_status", 200))
        attempts = max(1, int(check.get("attempts", 3)))
        retry_delay = float(check.get("retry_delay_seconds", 2.0))
        status = None
        body = ""
        headers = {}
        elapsed = 0.0
        messages = []
        attempt_records = []
        for attempt in range(1, attempts + 1):
            status, body, headers, elapsed, transport_error = fetch(url, check.get("accept"), args.timeout, allowed_hosts)
            attempt_records.append({
                "attempt": attempt,
                "status": status,
                "elapsed_ms": round(elapsed * 1000),
                "transport_error": transport_error,
                **response_diagnostics(body, headers),
            })
            messages = []
            if transport_error:
                messages.append(transport_error)
            elif status != expected:
                messages.append(f"HTTP {status}, expected {expected}")
            needle = check.get("expect_contains")
            if needle and needle.lower() not in body.lower():
                messages.append(f"response did not contain expected text {needle!r}")
            if check.get("max_ms") and elapsed * 1000 > float(check["max_ms"]):
                messages.append(f"latency {elapsed * 1000:.0f}ms exceeded {check['max_ms']}ms")
            if not messages or attempt == attempts:
                break
            time.sleep(retry_delay)

        record = {
            "name": name,
            "url": url,
            "status": status,
            "elapsed_ms": round(elapsed * 1000),
            "attempts": attempt,
            "ok": not messages,
            "response": response_diagnostics(body, headers),
            "attempt_history": attempt_records,
        }
        checks.append(record)
        if messages:
            message = "; ".join(messages)
            failures.append(failure("production", name, message, check.get("severity", "medium"), check.get("feature", "availability"), [url]))
        else:
            passed += 1

    homepage = next((c for c in checks if c["name"] == "homepage"), None)
    if homepage and homepage.get("status"):
        _, _, headers, _, _ = fetch(base_url + "/", None, args.timeout, allowed_hosts)
        lower_headers = {k.lower(): v for k, v in headers.items()}
        for requirement in config.get("security_headers", []):
            total += 1
            header = requirement["header"].lower()
            value = lower_headers.get(header, "")
            ok = False
            if "expected" in requirement:
                ok = value.lower() == str(requirement["expected"]).lower()
            elif "expected_any" in requirement:
                ok = value.upper() in [str(v).upper() for v in requirement["expected_any"]]
            if ok:
                passed += 1
            else:
                failures.append(failure(
                    "production",
                    f"security header {header}",
                    f"{header} was {(value or 'missing')!r}",
                    requirement.get("severity", "medium"),
                    "security-headers",
                    [base_url + "/"],
                ))

    total += 1
    login_ok, login_message, login_elapsed = controlled_login_check(base_url, args.timeout, allowed_hosts)
    if login_message.startswith("skipped:"):
        skipped += 1
    elif login_ok:
        passed += 1
    else:
        failures.append(failure("production", "controlled QA login", login_message, "high", "authentication", [base_url + "/login"]))
    checks.append({"name": "controlled QA login", "url": base_url + "/login", "status": None, "elapsed_ms": round(login_elapsed * 1000), "ok": login_ok, "detail": login_message})

    total += 1
    days, tls_error = tls_days_remaining(base_url)
    if tls_error or days is None:
        failures.append(failure("production", "TLS certificate", tls_error or "certificate expiry unavailable", "high", "security", [base_url]))
    elif days < 14:
        failures.append(failure("production", "TLS certificate", f"certificate expires in {days} days", "high", "security", [base_url]))
    else:
        passed += 1

    result = {
        "suite": "production",
        "status": "failed" if failures else "passed",
        "environment": "production",
        "started_at": utc_now(),
        "commit_sha": os.environ.get("DEPLOYED_SHA") or os.environ.get("GITHUB_SHA", ""),
        "base_url": base_url,
        "summary": {"total": total, "passed": passed, "failed": len(failures), "skipped": skipped, "inconclusive": 0},
        "checks": checks,
        "failures": failures,
    }
    output = Path(args.output)
    output.parent.mkdir(parents=True, exist_ok=True)
    output.write_text(json.dumps(result, indent=2) + "\n")
    print(json.dumps(result["summary"]))
    return 1 if failures else 0


if __name__ == "__main__":
    sys.exit(main())
