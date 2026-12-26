#!/usr/bin/env bash
# Install the disposable QA APK on the booted emulator and execute the Maestro
# workspace. This is kept in a file because android-emulator-runner executes
# multiline workflow scripts one shell line at a time.
set +e
mkdir -p qa/reports

if [ -n "${QA_EXPO_ANDROID_BUILD_URL:-}" ]; then
  curl -fsSL "$QA_EXPO_ANDROID_BUILD_URL" -o /tmp/unilife-qa.apk
  apk_code=$?
elif [ -f qa/runtime/unilife-qa.apk ]; then
  cp qa/runtime/unilife-qa.apk /tmp/unilife-qa.apk
  apk_code=$?
else
  echo "QA APK is missing from qa/runtime/unilife-qa.apk" >&2
  apk_code=1
fi

if [ "$apk_code" = 0 ]; then
  adb wait-for-device
  adb install -r /tmp/unilife-qa.apk
  install_code=$?
else
  install_code=$apk_code
fi

if [ "$install_code" = 0 ]; then
  export PATH="$HOME/.maestro/bin:$PATH"
  maestro test --format junit --output qa/reports/mobile-junit.xml --test-output-dir qa/reports/maestro-artifacts \
    --env "APP_ID=${UNILIFE_APP_ID:-ke.co.unilife}" \
    --env "QA_USER_EMAIL=${QA_USER_EMAIL:-qa@uni.test}" \
    --env "QA_USER_PASSWORD=${QA_USER_PASSWORD:-UniLifeQa@2026}" \
    qa/maestro
  test_code=$?
else
  echo "QA APK could not be installed" >&2
  test_code=$install_code
fi

python3 qa/scripts/junit_to_results.py qa/reports/mobile-junit.xml --suite mobile --environment ci-isolated --output qa/reports/mobile-results.json --missing-reason "Maestro did not emit JUnit output; inspect emulator and APK installation logs" || true
exit "$test_code"
