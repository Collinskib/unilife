# Infrastructure audit

Date: 2026-12-26

## Application and repository

- Laravel application in the repository root; Laravel `13.44.1`.
- PHP `8.3.x`; PHPUnit `12.5.x`.
- Frontend uses Vite/npm in the same Laravel repository.
- 219 Laravel routes were observed.
- Existing automated coverage: 111 PHPUnit tests / 482 assertions after the added QA API security regression tests.
- Test database configured by `phpunit.xml` as sqlite in memory.
- No `mobile/` Expo application directory exists in this repository. The Expo app is instead the separate public repository `Collinskib/unilife-app` (local checkout `/home/collins/Documents/unilife-app`), application id `ke.co.unilife`, Expo SDK 58/React Native 0.88 line. The daily QA workflow checks out that repository and builds a disposable isolated-backend APK rather than expecting a `mobile/` directory here. At audit time the local mobile checkout was on `feature/inline-notification-replies` with uncommitted changes while remote `master` was older; mobile QA therefore defaults to committed `master` unless `QA_MOBILE_REF` selects another pushed branch.
- `.ai/rules` does not exist; Laravel Boost guidelines are present in `CLAUDE.md`/`AGENTS.md`.

## Production hosting and deployment

- Production domain: `https://unilife.co.ke`.
- Hosted on a HostPinnacle cPanel/CloudLinux/LiteSpeed account, with the application clone at `~/unilife` and the addon-domain document root pointed at `~/unilife/public`.
- Web PHP is `alt-php84`; cron uses `/usr/local/bin/ea-php84`.
- Production database is MySQL `nipangec_unilife` on localhost/socket.
- Production cache and sessions intentionally use file storage because shared MySQL has intermittent connection-refused bursts.
- Deployment pipeline: push to `master` -> GitHub Actions build -> force-push built tree to `deploy` -> GitHub webhook -> `public/deploy-hook.php` -> server-side `deploy.sh`.
- `bootstrap/cache/config.php` is cached on production, so production `.env` edits require config clear/cache on the server.
- There is no staging subdomain or separate staging database currently visible in the repository or deployment documentation.

## Verified baseline

- Production smoke baseline: 16/16 executable checks passed against `https://unilife.co.ke`; the optional controlled QA login was correctly reported as skipped because dedicated login secrets are not configured.
- Backend baseline: 111/111 tests passed locally after adding local sqlite/GD PHP extensions; the three earlier local failures were missing PHP GD extension infrastructure, not application failures.
- Playwright isolated browser baseline: 38 passed and 2 intentional single-viewport skips across 40 desktop/mobile Chromium tests.

## Important constraints

- SSH port 22 is not externally reachable for the cPanel server.
- The shared-host webhook deployment is asynchronous; a GitHub push is not proof that production is updated.
- `deploy-status.txt` is the deployment proof used by `deployment-qa.yml`.
- Production database credentials must never be copied into GitHub Actions or QA workflows.
