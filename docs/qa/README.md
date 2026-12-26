# UniLife autonomous QA

This repository contains a production-safe autonomous QA system. It combines read-only production monitoring, isolated browser/backend regression tests, bounded exploratory probes, GitHub Issues, and a daily email report.

## What runs where

| Suite | Target | Data writes | Workflow job |
| --- | --- | --- | --- |
| Production smoke | `https://unilife.co.ke` | None | `production-smoke` |
| Backend regression | Disposable sqlite database | Disposable only | `backend` |
| Website journeys | `127.0.0.1:8877` Laravel instance | Disposable sqlite only | `website` |
| Exploratory probes | `127.0.0.1:8877` Laravel instance | Disposable sqlite only | `website` (second bounded pass) |
| Mobile Maestro | Disposable CI-built `Collinskib/unilife-app` APK on Android emulator | Isolated backend only | `mobile` |

Production exploratory testing, registration, listings, event joins, messages, destructive security tests, automated fixes, and automated deployments are explicitly out of scope.

## Schedules and triggers

- `.github/workflows/daily-qa.yml`: every day at 03:00 UTC / 06:00 East Africa Time, plus manual dispatch.
- `.github/workflows/production-smoke.yml`: lightweight read-only production checks every six hours, plus manual dispatch.
- `.github/workflows/deployment-qa.yml`: waits for the deploy-branch SHA to appear in `deploy-status.txt`, then runs post-deployment smoke checks.

## Required configuration

Repository variable:

- `QA_PRODUCTION_BASE_URL` — optional; defaults to `https://unilife.co.ke`.

Repository secrets for email:

- `QA_SMTP_HOST`
- `QA_SMTP_PORT` — optional, defaults to `587`
- `QA_SMTP_USERNAME`
- `QA_SMTP_PASSWORD`
- `QA_EMAIL_FROM`
- `QA_EMAIL_TO` — fixed comma-separated administrator recipient list

Optional secrets for AI failure analysis:

- `QA_AI_BASE_URL` — OpenAI-compatible chat-completions base URL
- `QA_AI_API_KEY`
- `QA_AI_MODEL`

Optional controlled production login secrets (dedicated non-destructive QA account only):

- `QA_PROD_LOGIN_EMAIL`
- `QA_PROD_LOGIN_PASSWORD`

Mobile configuration:

- No mobile secret is required for the default path. The workflow checks out the public `Collinskib/unilife-app` repository, builds a disposable release APK in CI, patches only that checkout to use `http://10.0.2.2:8877` (the Android emulator's host loopback), disables OTA updates for the QA binary, and runs Maestro against the disposable Laravel backend.
- The mobile tests exercise the committed branch selected by repository variable `QA_MOBILE_REF` (default `master`) in `Collinskib/unilife-app`, not uncommitted local files in `/home/collins/Documents/unilife-app`.
- Repository variable `UNILIFE_APP_ID` is optional and defaults to `ke.co.unilife`.
- Mobile login uses only the synthetic sqlite seed account `qa@uni.test` / `UniLifeQa@2026`. Production user credentials are deliberately unsupported because Maestro debug artifacts are not guaranteed to redact typed input.
- `QA_EXPO_ANDROID_BUILD_URL` is an optional fast path for a deliberately built emulator-installable QA APK. Do not point this at the normal production API build; it must be a build configured for an isolated/staging backend.

`GITHUB_TOKEN` is automatic. Only the final reporting job receives `issues: write`; test jobs use read-only repository permissions.

## Local verification

The CI runners install `pdo_sqlite` and `gd` through `setup-php`. If local PHP lacks those extensions, install the distribution packages normally rather than changing application code.

```bash
vendor/bin/phpunit --colors=never --log-junit qa/reports/backend-junit.xml
python3 qa/scripts/junit_to_results.py qa/reports/backend-junit.xml --suite backend --output qa/reports/backend-results.json
python3 qa/scripts/production_smoke.py --output qa/reports/production-results.json
npx playwright test --config=qa/playwright/playwright.config.ts
python3 qa/scripts/aggregate_results.py --reports-dir qa/reports --output qa/reports/aggregate.json
python3 qa/scripts/send_daily_report.py --aggregate qa/reports/aggregate.json --issues qa/reports/issue-sync.json
```

The Playwright configuration starts an isolated Laravel server on port `8877` and creates `qa/runtime/database.sqlite`. Set `QA_EXTERNAL_SERVER=1` and `QA_BASE_URL` to target an existing isolated staging server instead.

The mobile build helper is `qa/scripts/build_mobile_qa_apk.sh`. It is intended for CI but performs the same safety transformations every time: production API constant replacement, disabled OTA update configuration, cleartext localhost access only in the disposable APK, login test IDs, and suppression of Play Store/push-permission prompts that would block unattended emulator journeys.

## Report interpretation

Every suite writes a normalized JSON result. Missing suites are reported as inconclusive infrastructure gaps rather than silently treated as passes. The final aggregation job runs with `if: always()` so one failed suite cannot suppress issue synchronization or the daily email.
