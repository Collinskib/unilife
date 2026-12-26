#!/usr/bin/env bash
# Prepare and serve a disposable Laravel QA instance. All writes go to
# qa/runtime/database.sqlite; production credentials are never used.
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT"
mkdir -p qa/runtime
DB_PATH="$ROOT/qa/runtime/database.sqlite"
touch "$DB_PATH"

# Neutralize credential-bearing repository-local .env values before Laravel
# boots. Dotenv's immutable loader does not overwrite variables that already
# exist, even when they are empty. This prevents local developer credentials
# from leaking into the disposable QA server without blanking harmless runtime
# settings such as BCRYPT_ROUNDS. CI starts with no .env, making this a no-op.
if [ -f .env ]; then
  while IFS= read -r line; do
    case "$line" in ''|\#*) continue ;; esac
    key="${line%%=*}"
    key="${key#export }"
    case "$key" in
      *SECRET*|*PASSWORD*|*TOKEN*|*PRIVATE*|*CREDENTIAL*|*KEY*|*DSN*|\
      DB_*|MAIL_*|AWS_*|GOOGLE_*|APPLE_*|TWILIO_*|STRIPE_*|PAYSTACK_*|MPESA_*|\
      OPENAI_*|ANTHROPIC_*|REDIS_*)
        if [[ "$key" =~ ^[A-Za-z_][A-Za-z0-9_]*$ ]]; then
          export "$key="
        fi
        ;;
    esac
  done < .env
fi

export APP_NAME="UniLife QA"
export APP_ENV=testing
export APP_DEBUG=true
export APP_URL="${QA_BASE_URL:-http://127.0.0.1:8877}"
export APP_KEY="${QA_APP_KEY:-base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=}"
export DB_CONNECTION=sqlite
export DB_DATABASE="$DB_PATH"
export DB_URL=
export CACHE_STORE=array
export SESSION_DRIVER=file
export QUEUE_CONNECTION=sync
export MAIL_MAILER=log
export BROADCAST_CONNECTION=null

php artisan migrate:fresh --seed --force --no-interaction
PORT="${QA_PORT:-8877}"
exec php artisan serve --host=127.0.0.1 --port="$PORT" --no-reload
