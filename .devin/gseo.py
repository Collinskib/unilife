#!/usr/bin/env python3
"""Read-only Google Search Console / GA4 helper for UniLife.

Credentials stay outside the repository in ~/.config/claude-seo/. The service
account must be granted access to the UniLife Search Console property and GA4
property before data commands can succeed.

Usage:
  python3 .devin/gseo.py sites
  python3 .devin/gseo.py gsc [--days 28] [--site https://unilife.co.ke/]
  python3 .devin/gseo.py ga4 [--days 28] [--property properties/123456789]
  python3 .devin/gseo.py inspect <url> [--site https://unilife.co.ke/]
  python3 .devin/gseo.py sitemaps [--site https://unilife.co.ke/]
JSON variants: gsc-json, ga4-pages-json, inspect-json, sites-json.
"""
import datetime
import json
import os
import socket
import sys
import time

import jwt
import requests

# The workstation can resolve Google IPv6 addresses without having working
# IPv6 connectivity. Prefer IPv4 so read-only API calls do not die with
# "Network is unreachable" before HTTPS starts.
_original_getaddrinfo = socket.getaddrinfo

def _ipv4_getaddrinfo(host, port, family=0, type=0, proto=0, flags=0):
    return _original_getaddrinfo(host, port, socket.AF_INET, type, proto, flags)

socket.getaddrinfo = _ipv4_getaddrinfo

DEFAULT_SITE = os.environ.get("UNILIFE_GSC_SITE", "https://unilife.co.ke/")
DEFAULT_GA4 = os.environ.get("UNILIFE_GA4_PROPERTY", "properties/569059942")
CONF_PATH = os.path.expanduser(os.environ.get("CLAUDE_SEO_CONFIG", "~/.config/claude-seo/google-api.json"))


def load_credentials():
    conf = json.load(open(CONF_PATH))
    service_account_path = os.path.expanduser(conf["service_account_path"])
    service_account = json.load(open(service_account_path))
    return conf, service_account


def token(service_account, scopes):
    now = int(time.time())
    payload = {
        "iss": service_account["client_email"],
        "sub": service_account["client_email"],
        "aud": service_account["token_uri"],
        "iat": now,
        "exp": now + 3600,
        "scope": " ".join(scopes),
    }
    signed = jwt.encode(
        payload,
        service_account["private_key"],
        algorithm="RS256",
        headers={"kid": service_account.get("private_key_id")},
    )
    response = requests.post(
        service_account["token_uri"],
        data={
            "grant_type": "urn:ietf:params:oauth:grant-type:jwt-bearer",
            "assertion": signed,
        },
        timeout=30,
    )
    response.raise_for_status()
    return response.json()["access_token"]


def option(name, default=None):
    if name in sys.argv:
        index = sys.argv.index(name)
        if index + 1 < len(sys.argv):
            return sys.argv[index + 1]
    return default


def credentials():
    conf, service_account = load_credentials()
    return conf, service_account


def search_console_token():
    _, service_account = credentials()
    return token(service_account, ["https://www.googleapis.com/auth/webmasters.readonly"])


def analytics_token():
    _, service_account = credentials()
    return token(service_account, ["https://www.googleapis.com/auth/analytics.readonly"])


def sites_json():
    response = requests.get(
        "https://www.googleapis.com/webmasters/v3/sites",
        headers={"Authorization": f"Bearer {search_console_token()}"},
        timeout=60,
    )
    response.raise_for_status()
    return response.json().get("siteEntry", [])


def sites():
    entries = sites_json()
    if not entries:
        print("No Search Console properties are visible to this service account.")
    for entry in entries:
        print(f"{entry.get('permissionLevel', 'unknown'):>12}  {entry.get('siteUrl')}")


def analytics_query(site, dimensions, days=28, row_limit=50):
    end = datetime.date.today() - datetime.timedelta(days=3)
    start = end - datetime.timedelta(days=days)
    url = (
        "https://www.googleapis.com/webmasters/v3/sites/"
        + requests.utils.quote(site, safe="")
        + "/searchAnalytics/query"
    )
    response = requests.post(
        url,
        headers={"Authorization": f"Bearer {search_console_token()}"},
        json={
            "startDate": start.isoformat(),
            "endDate": end.isoformat(),
            "dimensions": dimensions,
            "rowLimit": row_limit,
            "dataState": "all",
        },
        timeout=60,
    )
    response.raise_for_status()
    return start, end, response.json().get("rows", [])


def gsc(days, site):
    for dimensions in (["query"], ["page"]):
        start, end, rows = analytics_query(site, dimensions, days)
        print(f"== {dimensions[0]}s for {site} ({start}..{end}) ==")
        if not rows:
            print("No rows returned for this period.")
        for row in sorted(rows, key=lambda item: -item["impressions"]):
            key = row["keys"][0][:100]
            print(
                f"{row['impressions']:>6} imp {row['clicks']:>4} clk "
                f"pos {row['position']:>5.1f}  {key}"
            )
        print()


def gsc_json(days, site):
    _, _, rows = analytics_query(site, ["query", "page"], days, row_limit=250)
    print(json.dumps({"rows": rows}))


def ga4_report(days, property_id):
    if not property_id:
        raise SystemExit("Missing GA4 property. Pass --property properties/123456789 or set UNILIFE_GA4_PROPERTY.")
    url = f"https://analyticsdata.googleapis.com/v1beta/{property_id}:runReport"
    response = requests.post(
        url,
        headers={"Authorization": f"Bearer {analytics_token()}"},
        json={
            "dateRanges": [{"startDate": f"{days}daysAgo", "endDate": "yesterday"}],
            "dimensions": [{"name": "landingPagePlusQueryString"}],
            "metrics": [{"name": "sessions"}, {"name": "totalUsers"}, {"name": "newUsers"}],
            "dimensionFilter": {
                "filter": {
                    "fieldName": "sessionDefaultChannelGroup",
                    "stringFilter": {"value": "Organic Search"},
                }
            },
            "orderBys": [{"metric": {"metricName": "sessions"}, "desc": True}],
            "limit": 100,
        },
        timeout=60,
    )
    response.raise_for_status()
    return response.json().get("rows", [])


def ga4(days, property_id):
    rows = ga4_report(days, property_id)
    if not rows:
        print("No organic-search rows returned for this GA4 property and period.")
    for row in rows:
        print(
            f"{row['metricValues'][0]['value']:>5} sessions "
            f"{row['metricValues'][1]['value']:>4} users "
            f"{row['metricValues'][2]['value']:>4} newusers  "
            f"{row['dimensionValues'][0]['value']}"
        )


def ga4_pages_json(days, property_id):
    rows = ga4_report(days, property_id)
    pages = [
        {
            "landing_page": row["dimensionValues"][0]["value"],
            "sessions": int(row["metricValues"][0]["value"]),
            "users": int(row["metricValues"][1]["value"]),
            "signups": int(row["metricValues"][2]["value"]),
        }
        for row in rows
    ]
    print(json.dumps({"pages": pages}))


def inspect_result(target, site):
    response = requests.post(
        "https://searchconsole.googleapis.com/v1/urlInspection/index:inspect",
        headers={"Authorization": f"Bearer {search_console_token()}"},
        json={"inspectionUrl": target, "siteUrl": site},
        timeout=60,
    )
    response.raise_for_status()
    return response.json().get("inspectionResult", {}).get("indexStatusResult", {})


def inspect_url(target, site):
    result = inspect_result(target, site)
    for key in [
        "verdict",
        "coverageState",
        "indexingState",
        "lastCrawlTime",
        "pageFetchState",
        "googleCanonical",
        "userCanonical",
        "crawledAs",
        "robotsTxtState",
    ]:
        if key in result:
            print(f"{key}: {result[key]}")


def inspect_json(target, site):
    print(json.dumps(inspect_result(target, site)))


def sitemaps(site):
    url = (
        "https://www.googleapis.com/webmasters/v3/sites/"
        + requests.utils.quote(site, safe="")
        + "/sitemaps"
    )
    response = requests.get(
        url,
        headers={"Authorization": f"Bearer {search_console_token()}"},
        timeout=60,
    )
    response.raise_for_status()
    entries = response.json().get("sitemap", [])
    if not entries:
        print("No sitemaps returned for this property.")
    for entry in entries:
        print(json.dumps(entry, indent=2))


def main():
    if len(sys.argv) < 2:
        print(__doc__)
        return 2
    command = sys.argv[1]
    days = int(option("--days", "28"))
    site = option("--site", DEFAULT_SITE)
    property_id = option("--property", DEFAULT_GA4)
    try:
        if command == "sites":
            sites()
        elif command == "sites-json":
            print(json.dumps({"sites": sites_json()}))
        elif command == "gsc":
            gsc(days, site)
        elif command == "gsc-json":
            gsc_json(days, site)
        elif command == "ga4":
            ga4(days, property_id)
        elif command == "ga4-pages-json":
            ga4_pages_json(days, property_id)
        elif command == "inspect":
            inspect_url(sys.argv[2], site)
        elif command == "inspect-json":
            inspect_json(sys.argv[2], site)
        elif command == "sitemaps":
            sitemaps(site)
        else:
            print(__doc__)
            return 2
    except requests.HTTPError as error:
        body = error.response.text[:800] if error.response is not None else ""
        print(f"Google API error {error.response.status_code if error.response is not None else ''}: {body}", file=sys.stderr)
        return 1
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
