#!/bin/sh
# UniLife deploy — same pattern as tukutane/nipange.
# The repo checkout IS the app; the cPanel addon domain's docroot points at
# <this dir>/public. Triggered by deploy-hook.php on each push to the
# `deploy` branch (built artifacts published by GitHub Actions).
cd "$(dirname "$0")" || exit 1
APP=$(pwd)

# Spawned from the web hook? Then we inherited the LiteSpeed API socket —
# and LSWS holds the client connection open until EVERY holder closes it,
# which is exactly how webhook deploys kept hitting GitHub's 10s timeout.
# Close every fd above stderr before doing anything else.
for f in /proc/$$/fd/*; do
    fd=${f##*/}
    case "$fd" in
        ''|*[!0-9]*|0|1|2) ;;
        *) eval "exec $fd>&-" 2>/dev/null ;;
    esac
done

# Serialize concurrent deploys.
exec 9>/home/nipangec/.deploy-hook-unilife.lock
flock 9 || exit 1

git fetch origin && git reset --hard origin/deploy || exit 1

# reset --hard may have replaced this script itself; re-exec so the rest of
# the deploy always runs the version just pulled.
if [ -z "$DEPLOY_REEXEC" ]; then export DEPLOY_REEXEC=1; exec /bin/sh "$0"; fi

# Find a PHP CLI (Laravel needs 8.3+). Candidates are validated by version —
# cron's minimal PATH resolves a bare "php" to /usr/bin/php 8.2 here, and a
# deploy that ran with it once rewrote the crontab with the poisoned binary,
# killing every artisan cron until the server was repaired by hand.
PHP_BIN=""
for p in /usr/local/bin/ea-php84 /usr/local/bin/ea-php83 \
         /opt/cpanel/ea-php84/root/usr/bin/php \
         /opt/cpanel/ea-php83/root/usr/bin/php \
         ea-php84 ea-php83 php84 php83 php \
         /usr/local/bin/php /usr/bin/php; do
    command -v "$p" >/dev/null 2>&1 || continue
    cand=$(command -v "$p")
    if "$cand" -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);' 2>/dev/null; then
        PHP_BIN="$cand"
        break
    fi
done

STATUS=$APP/public/deploy-status.txt
{
    echo "deploy $(git rev-parse --short HEAD) $(date -Iseconds) reexec=$DEPLOY_REEXEC"
    echo "php_bin=$PHP_BIN"
    [ -n "$PHP_BIN" ] && "$PHP_BIN" -v | head -1

    if [ -n "$PHP_BIN" ]; then
        cd "$APP" || exit 1

        # First-run: create .env, app key, and the MySQL DB + user via UAPI
        # (uapi runs as this cPanel account — no UI needed). If uapi is
        # unavailable, the DB must be created once in cPanel > MySQL Databases
        # and its password pasted into $APP/.env.
        if [ ! -f "$APP/.env" ]; then
            cp "$APP/deploy/env.production" "$APP/.env"
            "$PHP_BIN" artisan key:generate --force
            DBPASS=$(head -c 24 /dev/urandom | od -An -tx1 | tr -d ' \n')
            UAPI=/usr/local/cpanel/bin/uapi
            if [ -x "$UAPI" ]; then
                "$UAPI" Mysql create_database name=nipangec_unilife \
                    && "$UAPI" Mysql create_user name=nipangec_unilife password="$DBPASS" \
                    && "$UAPI" Mysql set_privileges_on_database user=nipangec_unilife database=nipangec_unilife privileges="ALL PRIVILEGES" \
                    && sed -i "s/^DB_PASSWORD=.*/DB_PASSWORD=$DBPASS/" "$APP/.env" \
                    && echo "db provisioned via uapi" \
                    || echo "uapi db provisioning FAILED — create nipangec_unilife in cPanel and set DB_PASSWORD in .env"
            else
                echo "uapi missing — create nipangec_unilife in cPanel and set DB_PASSWORD in .env"
            fi
        fi

        # Only run artisan steps once .env exists with a DB password.
        if grep -q '^DB_PASSWORD=.' "$APP/.env" 2>/dev/null; then
            # Keep login sessions alive for a week — the stock 120-minute
            # lifetime was logging users out mid-session.
            sed -i 's/^SESSION_LIFETIME=.*/SESSION_LIFETIME=10080/' "$APP/.env"
            "$PHP_BIN" artisan migrate --force
            "$PHP_BIN" artisan storage:link 2>/dev/null || true
            "$PHP_BIN" artisan config:cache
            "$PHP_BIN" artisan route:cache
            "$PHP_BIN" artisan view:cache
            "$PHP_BIN" artisan queue:restart 2>/dev/null || true
        else
            echo "skipping artisan steps — DB_PASSWORD not set in .env"
        fi

        # Cron: scheduler + queue worker (database driver — no daemons on
        # shared hosting, so work one batch per minute).
        if command -v crontab >/dev/null 2>&1; then
            CURRENT=$(crontab -l 2>/dev/null || true)
            {
                echo "$CURRENT" | grep -v 'unilife.*artisan'
                echo "* * * * * cd $APP && $PHP_BIN artisan schedule:run >> /dev/null 2>&1"
                echo "* * * * * cd $APP && $PHP_BIN artisan queue:work database --stop-when-empty --max-time=50 >> storage/logs/worker.log 2>&1"
            } | crontab - 2>/dev/null && echo "cron entries ensured" || echo "crontab write failed"
        else
            echo "crontab unavailable — add schedule:run + queue:work in cPanel > Cron Jobs"
        fi
    fi
    echo
} > $STATUS 2>&1 || true

echo "deployed $(git rev-parse --short HEAD) -> $APP (docroot $APP/public)"
