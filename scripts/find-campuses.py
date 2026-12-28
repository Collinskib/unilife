#!/usr/bin/env python3
"""
find-campuses.py — discover the campuses of a (Kenyan) university.

Deliberately search-engine free: Google/DDG/Bing all CAPTCHA or rate-limit
datacenter traffic (and GitHub Actions runners are datacenter IPs). Instead:

  1. Wikipedia API — campus mentions + the official website in the infobox.
     Free, no key, tolerant of automation.
  2. Domain probing — most Kenyan universities live at {initials}.ac.ke
     (mku.ac.ke, uon.ac.ke, ku.ac.ke...), so we probe guesses directly.
  3. Official-site crawl — university homepages almost always link to their
     campus pages ("Nakuru Campus", "/campuses/..."); we follow those.

Usage:
  python3 scripts/find-campuses.py "Mount Kenya University"
  python3 scripts/find-campuses.py "Kenyatta University" --compare-seeder --emit-php
"""

import argparse
import html
import json
import re
import sys
import time
import urllib.parse
import urllib.request

# Wikimedia requires an honest bot UA (browser-masquerading UAs get 429s);
# university sites are the opposite, so fetch() picks per-target.
WIKI_UA = "UniLifeCampusBot/1.0 (https://unilife.co.ke; unilife8008@gmail.com) python-urllib"
UA = ("Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 "
      "(KHTML, like Gecko) Chrome/120.0 Safari/537.36 UniLifeCampusBot/1.0")

NOISE = {
    "main campus", "campus", "the campus", "its campus", "university campus",
    "new campus", "each campus", "one campus", "this campus", "a campus",
    "campuses", "campus life", "campus students", "our campuses", "all campuses",
    "the main campus", "of campus", "campus locations", "campus news",
    "main campuses", "other campuses", "various campuses", "both campuses",
}
MAX_CAMPUS_LEN = 60
# link/category slugs that are navigation, not a campus
SLUG_BLACKLIST = re.compile(
    r"category|tag|page|news|events?|blog|about|contact|locations?|"
    r"country-offices?|alumni|students?|staff|virtual|digital|e-?learning|open|distance",
    re.I)


def fetch(url: str, retries: int = 2) -> str:
    last = None
    for attempt in range(retries):
        try:
            wiki = "wikipedia.org" in url or "wikimedia" in url
            req = urllib.request.Request(url, headers={
                "User-Agent": WIKI_UA if wiki else UA,
                "Accept": "text/html,application/json,*/*",
                "Accept-Language": "en-US,en;q=0.9"})
            with urllib.request.urlopen(req, timeout=25) as resp:
                charset = resp.headers.get_content_charset() or "utf-8"
                return resp.read().decode(charset, errors="replace")
        except Exception as e:  # noqa: BLE001
            last = e
            time.sleep(2 ** attempt + 1)
    raise RuntimeError(f"{url}: {last}")


def clean_name(raw: str) -> str | None:
    name = html.unescape(raw)
    name = re.sub(r"\[\[([^\]|]*\|)?([^\]]+)\]\]", r"\2", name)
    name = re.sub(r"\{\{[^{}]*\}\}", " ", name)
    name = re.sub(r"<[^>]+>", " ", name)
    name = re.sub(r"\[[0-9]+\]", "", name)
    name = re.sub(r"\s+", " ", name).strip(" \t\n*'\".,;:()-–—/")
    if not name or len(name) > MAX_CAMPUS_LEN or len(name) < 3:
        return None
    low = name.lower()
    if low in NOISE or not re.search(r"[a-zA-Z]", name):
        return None
    if "campus" not in low:
        return None
    return name


def titleize(name: str) -> str:
    """'nakuru campus' -> 'Nakuru Campus' (keep acronyms like CBD upper)."""
    out = []
    for w in name.split():
        if w.isupper() or not w.isalpha():
            out.append(w)
        elif w.lower() in ("of", "the", "in", "at", "de"):
            out.append(w.lower())
        else:
            out.append(w.capitalize())
    return " ".join(out)


def normalize_campus(name: str, uni_words: set[str], uni_initials: str) -> str:
    """Strip university-name prefixes ('MKU Mombasa Campus' -> 'Mombasa Campus')
    and other recurring junk."""
    name = re.sub(r"\s+", " ", name).strip()
    name = re.sub(r"\([^)]*$", "", name).strip()          # unbalanced trailing paren
    name = re.sub(r"^(the|of|at|in)\s+", "", name, flags=re.I)
    words = name.split()
    while len(words) > 1 and (
            words[0].lower() in uni_words
            or words[0].lower() == uni_initials
            or (len(words[0]) <= 4 and words[0].isupper() and words[0].lower() in uni_initials)):
        words = words[1:]
    name = " ".join(words)
    # collapse duplicated adjacent words ("Speeches Speeches")
    name = re.sub(r"\b(\w+)(\s+\1\b)+", r"\1", name, flags=re.I)
    return name.strip(" -–—,")


UNI_WORDS: set[str] = set()
UNI_INITIALS = ""
JUNK_PREFIX = re.compile(
    r"^(speeches?|feedback|conference|screening|graduation|students?|inquiry|"
    r"customer|download|category|academy|maritime|inquiry|apply|admissions?|"
    r"tour|visit|our|virtual|"
    r"campuses|university)$", re.I)


def add(found: dict, name: str | None, source: str):
    if not name:
        return
    name = normalize_campus(name, UNI_WORDS, UNI_INITIALS)
    parts = name.split()
    while len(parts) > 1 and JUNK_PREFIX.match(parts[0]):
        parts = parts[1:]
    name = " ".join(parts)
    low = name.lower()
    if "campus" not in low or low in NOISE or len(low.replace("campus", "").strip()) < 2:
        return
    name = titleize(name)
    key = re.sub(r"[^a-z0-9]", "", name.lower())
    if not key or len(key) < 3:
        return
    if key in found:
        if source not in found[key]["sources"]:
            found[key]["sources"].append(source)
        if len(name) < len(found[key]["name"]):
            found[key]["name"] = name
        return
    found[key] = {"name": name, "sources": [source]}


# ---------------------------------------------------------------- Wikipedia
def wiki_search(query: str) -> str | None:
    """Pick the best article title — must plausibly be the university."""
    api = "https://en.wikipedia.org/w/api.php?" + urllib.parse.urlencode({
        "action": "query", "list": "search", "srlimit": 5,
        "srsearch": f'"{query}"', "format": "json"})
    try:
        hits = json.loads(fetch(api)).get("query", {}).get("search", [])
    except Exception as e:  # noqa: BLE001
        print(f"  ! wikipedia search failed: {e}", file=sys.stderr)
        return None
    qwords = set(re.findall(r"[a-z]+", query.lower())) - {"of", "the", "in"}
    for h in hits:
        t_low = h["title"].lower()
        snip = re.sub(r"<[^>]+>", "", h.get("snippet", "")).lower()
        overlap = sum(1 for w in qwords if w in t_low)
        is_edu = "universit" in t_low or "college" in t_low or \
                 "universit" in snip or "college" in snip
        if overlap >= max(1, len(qwords) - 1) and is_edu:
            return h["title"]
    return hits[0]["title"] if hits and "universit" in hits[0]["title"].lower() else None


def wiki_extract(query: str, found: dict) -> tuple[str | None, str | None]:
    """Extract campuses + official website from the best Wikipedia article."""
    title = wiki_search(query)
    if not title:
        print("  wikipedia: no matching article")
        return None, None
    print(f"  wikipedia: article '{title}'")
    parse = "https://en.wikipedia.org/w/api.php?" + urllib.parse.urlencode({
        "action": "parse", "page": title, "prop": "wikitext", "format": "json"})
    try:
        wt = json.loads(fetch(parse))["parse"]["wikitext"]["*"]
    except Exception as e:  # noqa: BLE001
        print(f"  ! wikipedia parse failed: {e}", file=sys.stderr)
        return title, None

    website = None
    m = re.search(r"^\|\s*website\s*=\s*(.+)$", wt, re.M | re.I)
    if m:
        u = re.search(r"(?:url\s*\|)?\s*(https?://[^\s}\]|<>]+)", m.group(1), re.I)
        if u:
            website = u.group(1).rstrip("/")

    for m in re.finditer(r"^\|\s*campus\w*\s*=\s*(.+)$", wt, re.M | re.I):
        for part in re.split(r",|<br\s*/?>|;", m.group(1)):
            add(found, clean_name(part), "wikipedia:infobox")

    for m in re.finditer(
            r"((?:[A-Z][\w'&.-]*(?:\s+|_)){0,4}Campus(?:\s+(?:of|in|at)\s+[A-Z][\w'.-]+(?:\s+[A-Z][\w'.-]+)?)?)",
            wt):
        add(found, clean_name(m.group(1)), "wikipedia:body")

    sec = re.search(r"==\s*campus(?:es)?\s*==(.+?)(\n==|$)", wt, re.I | re.S)
    if sec:
        for line in sec.group(1).splitlines():
            line = line.strip()
            if line.startswith(("*", "#")):
                item = re.split(r"[,–—(]", line.lstrip("*# "))
                candidate = item[0] + (" Campus" if "campus" not in item[0].lower() else "")
                add(found, clean_name(candidate), "wikipedia:section")

    return title, website


# -------------------------------------------------------------- site crawl
def strip_html(body: str) -> str:
    text = re.sub(r"<script.*?</script>|<style.*?</style>|<!--.*?-->", " ", body, flags=re.S | re.I)
    return html.unescape(re.sub(r"<[^>]+>", "\n", text))


def extract_text(text: str, found: dict, source: str):
    for m in re.finditer(
            r"\b((?:[A-Z][\w'&.-]*[ \t]+){0,3}Campus(?:[ \t]*\([A-Z][^)]{2,40}\))?)\b", text):
        add(found, clean_name(m.group(1)), source)


def extract_anchors(body: str, base: str, found: dict):
    """Anchor link text is the cleanest campus source: <a>Nakuru Campus</a>."""
    for m in re.finditer(r"<a\b[^>]*>([^<]{2,60})</a>", body, re.I):
        label = html.unescape(m.group(1)).strip()
        if re.fullmatch(r"(?:[A-Za-z][\w'.&-]*[ \t]+){0,3}(?:Campus|Campus\s*\([^)]{1,30}\))", label, re.I):
            add(found, clean_name(label), urllib.parse.urljoin(base, base))


def campus_from_href(href: str) -> str | None:
    """'/nakuru-campus/' -> 'Nakuru Campus'; skip nav/category slugs."""
    path = urllib.parse.urlparse(href).path.strip("/")
    if not path or SLUG_BLACKLIST.search(path):
        return None
    seg = path.split("/")[-1]
    if "campus" not in seg.lower():
        return None
    words = re.sub(r"[-_+]", " ", seg)
    words = re.sub(r"\.(html?|php|aspx?)$", "", words, flags=re.I)
    # order-independent: "thika-main-campus" -> "Main Campus (Thika)" style
    parts = [p for p in words.split() if p and p.lower() != "campus"]
    if not parts:
        return None
    place = " ".join(parts)
    if re.fullmatch(r"(our|the|a)?\s*(main)?", place, re.I):
        return "Main Campus"
    if "main" in place.lower():
        rest = re.sub(r"\bmain\b", "", place, flags=re.I).strip()
        return f"Main Campus ({titleize(rest)})" if rest else "Main Campus"
    return titleize(place + " Campus")


def crawl_site(base: str, found: dict, depth_pages: int = 4):
    """Fetch the university homepage, follow campus-ish internal links."""
    print(f"  crawling {base}")
    try:
        body = fetch(base)
    except Exception as e:  # noqa: BLE001
        print(f"  ! {e}", file=sys.stderr)
        return
    extract_text(strip_html(body), found, base)
    extract_anchors(body, base, found)

    links = re.findall(r'href=["\']([^"\']+)["\']', body, re.I)
    host = urllib.parse.urlparse(base).netloc.replace("www.", "")
    campus_pages, index_pages = [], []
    for href in links:
        full = urllib.parse.urljoin(base, html.unescape(href))
        if urllib.parse.urlparse(full).netloc.replace("www.", "") != host:
            continue
        if "campus" not in full.lower():
            continue
        name = campus_from_href(full)
        if name:
            add(found, clean_name(name), full)
            campus_pages.append(full)
        elif not SLUG_BLACKLIST.search(full):
            index_pages.append(full)

    # category/listing pages (e.g. /category/mku-campuses/) link to campuses
    for href in links:
        full = urllib.parse.urljoin(base, html.unescape(href))
        if urllib.parse.urlparse(full).netloc.replace("www.", "") == host \
                and re.search(r"campus", full, re.I) and full not in campus_pages:
            index_pages.append(full)

    visited = set()
    for page in list(dict.fromkeys(index_pages))[:depth_pages]:
        if page in visited or page == base:
            continue
        visited.add(page)
        print(f"  fetching {page}")
        try:
            body2 = fetch(page, retries=1)
        except Exception:  # noqa: BLE001
            continue
        extract_text(strip_html(body2), found, page)
        extract_anchors(body2, page, found)
        for href in re.findall(r'href=["\']([^"\']+)["\']', body2, re.I):
            full = urllib.parse.urljoin(page, html.unescape(href))
            if urllib.parse.urlparse(full).netloc.replace("www.", "") != host:
                continue
            name = campus_from_href(full)
            if name:
                add(found, clean_name(name), full)
        time.sleep(1.5)


def probe_domains(university: str) -> list[str]:
    """Guess {initials}.ac.ke + long-form .ac.ke domains, return live ones."""
    words = [w for w in re.findall(r"[a-zA-Z]+", university)
             if w.lower() not in ("of", "the", "in", "and", "for")]
    initials = "".join(w[0] for w in words).lower()
    candidates = []
    if 2 <= len(initials) <= 6:
        candidates.append(f"https://{initials}.ac.ke")
    if len(words) >= 2:
        candidates.append(f"https://{words[0].lower()}.ac.ke")
        joined = "".join(w.lower() for w in words[:3])
        if len(joined) <= 20:
            candidates.append(f"https://{joined}.ac.ke")
    live = []
    for url in dict.fromkeys(candidates):
        try:
            req = urllib.request.Request(url, headers={"User-Agent": UA}, method="HEAD")
            with urllib.request.urlopen(req, timeout=12) as resp:
                if resp.status < 400:
                    print(f"  probe hit: {url}")
                    live.append(url)
        except Exception:  # noqa: BLE001
            pass
    return live


def drop_suffix_fragments(campuses: list[dict]) -> list[dict]:
    """'Law Campus' is a fragment of 'Parklands Law Campus' — drop the shorter
    when its key is a proper suffix of a longer campus's key."""
    keys = [norm(c["name"]) for c in campuses]
    keep = []
    for i, c in enumerate(campuses):
        fragment = any(
            j != i and len(keys[j]) > len(keys[i]) and keys[j].endswith(keys[i])
            for j in range(len(campuses)))
        if not fragment:
            keep.append(c)
    return keep


# ------------------------------------------------------------------ seeder
def seeder_campuses(path: str, university: str) -> list[str]:
    try:
        src = open(path, encoding="utf-8").read()
    except OSError:
        return []
    uni_low = university.lower()
    for m in re.finditer(
            r"\[\s*'((?:[^'\\]|\\.)+)'\s*,\s*'((?:[^'\\]|\\.)*)'\s*,\s*'((?:[^'\\]|\\.)+)'\s*,\s*\[(.*?)\]\s*\]",
            src, re.S):
        name = m.group(1).replace("\\'", "'")
        if uni_low in name.lower() or name.lower() in uni_low:
            return [c.group(1).replace("\\'", "'") for c in
                    re.finditer(r"'((?:[^'\\]|\\.)+)'", m.group(4))]
    return []


def norm(s: str) -> str:
    return re.sub(r"[^a-z0-9]", "", s.lower())


def update_seeder(path: str, university: str, missing: list[dict]) -> list[str]:
    """Insert missing campus names into the university's seeder entry, in place.
    Entries are single-line: ['Name', 'Short', 'County', ['c1', 'c2']],"""
    if not missing:
        return []
    try:
        src = open(path, encoding="utf-8").read()
    except OSError:
        return []
    uni_low = university.lower()
    pattern = re.compile(
        r"(\[\s*'((?:[^'\\]|\\.)+)'\s*,\s*'((?:[^'\\]|\\.)*)'\s*,\s*'((?:[^'\\]|\\.)+)'\s*,\s*\[)(.*?)(\]\s*\])",
        re.S)
    for m in pattern.finditer(src):
        name = m.group(2).replace("\\'", "'")
        if not (uni_low in name.lower() or name.lower() in uni_low):
            continue
        additions = []
        for c in missing:
            escaped = c["name"].replace("\\", "\\\\").replace("'", "\\'")
            additions.append(f"'{escaped}'")
        current = m.group(5).strip()
        sep = ", " if current else ""
        new_entry = m.group(1) + current + sep + ", ".join(additions) + m.group(6)
        src = src[:m.start()] + new_entry + src[m.end():]
        with open(path, "w", encoding="utf-8") as f:
            f.write(src)
        return [c["name"] for c in missing]
    return []


# --------------------------------------------------------------------- main
def main() -> int:
    ap = argparse.ArgumentParser(description="Discover a university's campuses.")
    ap.add_argument("university")
    ap.add_argument("--compare-seeder", action="store_true")
    ap.add_argument("--seeder", default="database/seeders/KenyaDataSeeder.php")
    ap.add_argument("--emit-php", action="store_true")
    ap.add_argument("--update-seeder", action="store_true",
                    help="insert missing campuses into the seeder file in place")
    ap.add_argument("--json", dest="json_path")
    args = ap.parse_args()

    print(f"Searching campuses for: {args.university}\n")
    found: dict = {}
    global UNI_WORDS, UNI_INITIALS
    UNI_WORDS = {w.lower() for w in re.findall(r"[a-zA-Z]+", args.university)} - {"of", "the", "in", "and", "for", "university", "college"}
    UNI_INITIALS = "".join(w[0] for w in re.findall(r"[a-zA-Z]+", args.university)
                           if w.lower() not in ("of", "the", "in", "and", "for")).lower()

    print("[1/3] Wikipedia")
    title, website = wiki_extract(args.university, found)
    time.sleep(1)

    print("\n[2/3] Domain probing")
    live = probe_domains(args.university)

    print("\n[3/3] Official-site crawl")
    sites = []
    if website:
        host = urllib.parse.urlparse(website).netloc
        if ".ac.ke" in host or host.endswith(".edu") or ".ac." in host:
            sites.insert(0, website)
        else:
            sites.append(website)
    for url in live:
        if url not in sites:
            sites.append(url)
    if not sites:
        print("  no official site found — results limited to Wikipedia")
    for site in sites[:2]:
        crawl_site(site, found)
        time.sleep(1)

    campuses = sorted(found.values(), key=lambda c: (-len(c["sources"]), c["name"]))
    existing = seeder_campuses(args.seeder, args.university) if args.compare_seeder else []

    def is_new(c):
        ck = norm(c["name"])
        return not any(norm(e) == ck or (len(ck) > 6 and ck in norm(e)) or
                       (len(norm(e)) > 6 and norm(e) in ck) for e in existing)

    missing = [c for c in campuses if is_new(c)] if existing else campuses
    missing = drop_suffix_fragments(missing)

    report = {
        "university": args.university,
        "wikipedia_article": title,
        "official_sites": sites,
        "campuses": campuses,
        "already_in_seeder": existing,
        "missing_from_seeder": [c["name"] for c in missing],
    }

    print("\n=== RESULTS ===")
    if not campuses:
        print("No campuses found — try the full official university name.")
    for c in campuses:
        mark = ""
        if existing:
            mark = "  [NEW — not in seeder]" if is_new(c) else "  [already seeded]"
        srcs = ", ".join(dict.fromkeys(s.split("/")[2] if "://" in s else s for s in c["sources"]))
        print(f"  • {c['name']}  (via {srcs}){mark}")
    if args.compare_seeder and not existing:
        print("  (university not found in seeder — comparison skipped)")

    if args.emit_php and missing:
        print("\n=== PHP for seeder ===")
        print(", ".join(f"'{c['name'].replace(chr(39), chr(92) + chr(39))}'" for c in missing))

    if args.update_seeder:
        inserted = update_seeder(args.seeder, args.university, missing)
        print(f"\n=== Seeder update ===")
        if inserted:
            print(f"Inserted into {args.seeder}: " + ", ".join(inserted))
        else:
            print("Nothing inserted (university entry not found, or no new campuses).")

    if args.json_path:
        with open(args.json_path, "w", encoding="utf-8") as f:
            json.dump(report, f, indent=2, ensure_ascii=False)
        print(f"\nJSON report written to {args.json_path}")

    return 0 if campuses else 1


if __name__ == "__main__":
    sys.exit(main())
