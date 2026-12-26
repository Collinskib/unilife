# Staging and isolated QA strategy

## Decision

Do not wait for perfect staging before running QA. The first implementation uses three safety tiers:

1. **Production monitoring**: read-only availability, public pages, passive security headers/cookies, and explicitly non-mutating API checks.
2. **Ephemeral CI isolation**: Laravel plus disposable sqlite and synthetic seed data for destructive or data-writing browser/backend journeys.
3. **Future persistent staging**: a staging subdomain/application with its own database, storage, queue/cache scope, and synthetic accounts.

## Why ephemeral CI isolation is safe

The Playwright web server runs `php artisan migrate:fresh --seed` against `qa/runtime/database.sqlite`. It never uses production `.env` credentials: the QA script neutralizes credential-bearing local `.env` keys, then explicitly exports testing values for database, cache, session, queue, mail, and broadcasting. Browser tests can therefore create events/listings and explore edge cases without touching production.

## Recommended persistent staging

Preferred option on the current hosting provider:

- `staging.unilife.co.ke` as a separate addon/subdomain document root.
- Separate application clone and separate MySQL database/user.
- Separate storage symlink/cache prefix/session scope.
- `APP_ENV=staging`, `APP_DEBUG=false`, mail trapped/logged, external services disabled or sandboxed.
- Basic auth or Cloudflare Access/IP restriction if feasible.
- Deployment from a `staging` branch using the same build pipeline shape as production.

If shared hosting makes this impractical, use a small VPS or a Cloudflare Workers/Containers-compatible surrounding environment only for orchestration; do not mix production database credentials into that environment.

## Data policy

Use synthetic data by default. Do not clone production data indiscriminately. If production-like data is ever required, export only the minimum necessary tables, remove names/emails/phone numbers/messages/tokens/media metadata, review the export manually, and store it outside the repository.

## Mobile staging

The Expo application is the separate public repository `Collinskib/unilife-app` (local checkout: `/home/collins/Documents/unilife-app`). The Laravel repository remains the QA orchestration repository.

The default daily mobile path is:

1. start the same disposable sqlite-backed Laravel server used by browser tests,
2. check out the committed `QA_MOBILE_REF` branch of `Collinskib/unilife-app` (default `master`),
3. build a standalone release APK signed with the local debug key,
4. patch only the CI checkout so `API_BASE` is `http://10.0.2.2:8877`,
5. disable Expo OTA updates, Play Store update prompts, and push-registration prompts in that QA binary so it executes unattended and uses the exact bundle built in the run,
6. install it on an Android emulator and run Maestro with the synthetic seed account.

This is intentionally not the normal production APK. The normal APK hardcodes `https://unilife.co.ke`; installing it in QA would either fail authentication or interact with production. `QA_EXPO_ANDROID_BUILD_URL` is only an optional fast path for a deliberately prepared isolated-backend QA build, never for the production artifact from the mobile repository's release workflow.

Because the workflow checks out a committed mobile repository branch, uncommitted local mobile changes are not tested. Push the mobile app changes to that repository and set `QA_MOBILE_REF` if the QA target is not `master` before expecting them to appear in mobile QA.
