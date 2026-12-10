#!/usr/bin/env bash
# UniLife read-only Google SEO data helper. Credentials stay in ~/.config/claude-seo/.
set -u
sub="${1:-}"; shift || true
case "$sub" in
  sites|sites-json|sitemaps) python3 .devin/gseo.py "$sub" "$@" ;;
  gsc|gsc-json|ga4|ga4-pages-json) python3 .devin/gseo.py "$sub" "$@" ;;
  inspect|inspect-json) python3 .devin/gseo.py "$sub" "$@" ;;
  *) echo "usage: scripts/google-seo.sh {sites|sites-json|sitemaps|gsc|gsc-json|inspect <url>|inspect-json <url>|ga4|ga4-pages-json} [--site sc-domain:unilife.co.ke] [--property properties/ID]" >&2; exit 2 ;;
esac
