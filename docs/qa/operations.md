# QA operations and maintenance

## Daily pipeline order

1. Read-only production smoke checks.
2. PHPUnit backend regression tests with sqlite.
3. Playwright browser journeys against disposable isolated Laravel.
4. Bounded exploratory probes against disposable isolated Laravel.
5. Disposable `unilife-app` Android QA build, emulator startup, and Maestro journeys.
6. Normalization and aggregation.
7. AI failure analysis for failures/inconclusive results only.
8. Duplicate-aware GitHub Issues synchronization.
9. Daily email report, including all-pass days.
10. Report artifact retention for 14-30 days.

## GitHub Issues behavior

- Issues are labeled `qa-detected`, severity, platform, and `needs-human-review`.
- Duplicate detection uses a stable fingerprint embedded in the issue body. Existing open issues are commented on rather than duplicated.
- Reopened/closed state is never automatic. A later pass does not close or resolve an issue; a human must verify the original reproduction scenario.
- Infrastructure gaps are distinguished with the `infrastructure` label.

## Cost controls

- Open-source test runners: PHPUnit, Playwright, Maestro.
- AI analysis is disabled unless `QA_AI_API_KEY` is configured.
- At most eight failures are included in one AI prompt.
- Prompt input is capped at 6,500 characters and output at 1,200 tokens.
- At most one AI request per reporting run.
- Successful tests do not invoke an LLM.
- Browser tests use one worker to reduce shared-runner flakes.
- Artifact retention is 14 days for suite evidence and 30 days for final reports.

Typical GitHub-hosted runner cost on a private repository is dominated by browser/mobile runtime. In the first successful end-to-end validation run, non-mobile jobs took about 2.5 runner-minutes total and the cached mobile job took about 4.9 runner-minutes, for roughly 7.5 runner-minutes per daily run. When the mobile branch changes and the disposable APK cache misses, the Android compile adds about 10-14 minutes to the mobile job. Exact cost depends on the repository plan, per-minute rounding, and included minutes; public repositories generally receive GitHub-hosted Linux minutes at no charge. If cost becomes a problem, move APK compilation into the mobile repository on mobile-code changes and have daily QA download a deliberately prepared isolated-backend artifact.

## Flaky-test policy

Do not delete a flaky journey first. Capture trace/video/screenshot evidence, retry once in CI, classify it as flaky only when the application behavior is demonstrably correct, then quarantine or narrow the test while filing an infrastructure issue. Confirmed application bugs should produce a smaller deterministic regression test.

## Repository controls

Branch protection cannot be represented fully in workflow YAML. In the GitHub repository settings, protect `master` by requiring pull-request review and status checks before merge. Do not grant the QA workflows permission to modify application source or deployments; only the reporting job needs `issues: write`.

## Secret handling

- Never echo secrets in scripts or test logs.
- Never expose secrets to untrusted pull-request workflows.
- Email recipients are fixed administrator addresses in `QA_EMAIL_TO`; user-supplied application addresses are never used.
- Production database credentials are forbidden in workflows.

## Extending coverage

When adding a feature:

1. Add or update the nearest PHPUnit regression test.
2. Add a narrow Playwright journey only for meaningful browser behavior.
3. Use stable labels/roles/test IDs rather than brittle CSS selectors.
4. Keep production smoke checks read-only and add new paths to `PRODUCTION_CHECKS` deliberately.
5. Convert every confirmed recurring bug into a deterministic regression test.

## Current limitations

- Mobile coverage is smoke-level rather than comprehensive: launch/login, bottom navigation, and bounded network recovery. More feature journeys need stable test IDs in the mobile app; the current CI build injects login input IDs only into the disposable QA copy.
- The exploratory system currently executes committed bounded probes and produces a deterministic rotation plan. AI-generated freeform actions are not yet executed; this is intentional until a staging environment and schema-validated action runner exist.
- Production login smoke with a dedicated QA account is supported by design but disabled unless stable non-production-sensitive selectors/accounts are deliberately configured.
- Persistent staging is not yet provisioned.
- Mobile QA tests the committed `QA_MOBILE_REF` branch of `Collinskib/unilife-app` (default `master`); uncommitted local mobile changes are outside CI visibility.
- The optional `QA_EXPO_ANDROID_BUILD_URL` fast path is safe only for a deliberately isolated-backend build. The normal production APK must not be used.
