#!/usr/bin/env bash
# Build a disposable standalone Android QA APK from the separate unilife-app
# repository. The checkout is patched only inside CI so the installed app talks
# to the emulator host's isolated Laravel server instead of production.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
APP_DIR="${1:-$ROOT/mobile-app}"
API_BASE="${2:-http://10.0.2.2:8877}"
CHANNEL="qa-${GITHUB_RUN_ID:-local}"

if [ ! -f "$APP_DIR/package.json" ] || [ ! -f "$APP_DIR/src/lib/api.ts" ]; then
  echo "UniLife Expo app checkout not found at $APP_DIR" >&2
  exit 1
fi

APP_DIR="$(cd "$APP_DIR" && pwd)"
cd "$APP_DIR"
npm ci

python3 - "$API_BASE" "$CHANNEL" <<'PY'
import json
import sys
from pathlib import Path

api_base, channel = sys.argv[1], sys.argv[2]
api_path = Path("src/lib/api.ts")
source = api_path.read_text()
production = "export const API_BASE = 'https://unilife.co.ke';"
qa = f"export const API_BASE = '{api_base}';"
if production not in source:
    raise SystemExit("Refusing to build mobile QA APK: expected production API_BASE constant was not found")
api_path.write_text(source.replace(production, qa, 1))

# The app currently renders visible labels as separate Text elements. Inject
# test-only selectors into the disposable CI copy so Maestro focuses the real
# TextInput controls instead of guessing coordinates or tapping labels.
login_path = Path("src/app/login.tsx")
login = login_path.read_text()
for marker, replacement in {
    "<Input value={email}": '<Input testID="login-email" value={email}',
    "<Input value={password}": '<Input testID="login-password" value={password}',
}.items():
    test_id = replacement.split('"')[1]
    if f'testID="{test_id}"' in login:
        continue
    if marker not in login:
        raise SystemExit(f"Refusing to build mobile QA APK: could not inject {test_id}; login.tsx structure changed")
    login = login.replace(marker, replacement, 1)
login_path.write_text(login)

# Sideloaded QA binaries must not be interrupted by Play Store update prompts.
store_update_path = Path("src/lib/storeUpdate.ts")
if store_update_path.exists():
    store_update = store_update_path.read_text()
    marker = "export async function maybePromptStoreUpdate(): Promise<boolean> {\n"
    if "return false; // qa-build" not in store_update:
        if marker not in store_update:
            raise SystemExit("Refusing to build mobile QA APK: storeUpdate.ts structure changed")
        store_update_path.write_text(store_update.replace(marker, marker + "  return false; // qa-build\n", 1))

push_path = Path("src/lib/push.ts")
if push_path.exists():
    push = push_path.read_text()
    marker = "export async function registerForPush() {\n"
    if "return; // qa-build" not in push:
        if marker not in push:
            raise SystemExit("Refusing to build mobile QA APK: push.ts structure changed")
        push_path.write_text(push.replace(marker, marker + "  return; // qa-build\n", 1))

config_path = Path("app.json")
config = json.loads(config_path.read_text())
updates = config["expo"].setdefault("updates", {})
# The QA binary must execute the exact bundle produced by this build, not an
# already-published preview/production OTA bundle for the same runtime version.
updates["enabled"] = False
updates.setdefault("requestHeaders", {})["expo-channel-name"] = channel
config_path.write_text(json.dumps(config, indent=2) + "\n")
print(f"patched API_BASE={api_base}; updates.enabled=false; channel={channel}")
PY

npx expo prebuild --platform android --no-install

python3 - <<'PY'
from pathlib import Path

manifest = Path("android/app/src/main/AndroidManifest.xml")
source = manifest.read_text()
if "android:usesCleartextTraffic" not in source:
    if "<application" not in source:
        raise SystemExit("AndroidManifest application element not found")
    source = source.replace("<application", '<application android:usesCleartextTraffic="true"', 1)
    manifest.write_text(source)
print("cleartext localhost traffic enabled for disposable QA APK")
PY

(
  cd android
  ./gradlew assembleRelease --no-daemon -PreactNativeArchitectures=x86_64
)

APK="$APP_DIR/android/app/build/outputs/apk/release/app-release.apk"
if [ ! -s "$APK" ]; then
  echo "Expected QA APK was not produced at $APK" >&2
  exit 1
fi

printf '%s\n' "$APK"
