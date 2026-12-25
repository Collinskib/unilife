<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

## Deployment (production: unilife.co.ke)

Hosted on the same cPanel account as nipange.co.ke (`/home/nipangec`, host
64.204.254.4, HostPinnacle LiteSpeed/CloudLinux).

- **Pipeline**: push to `master` → GitHub Actions (`.github/workflows/deploy.yml`)
  runs `composer install --no-dev` + `npm run build`, then force-pushes the built
  tree (incl. `vendor/`, `public/build/`) to the `deploy` branch → GitHub webhook →
  `public/deploy-hook.php` → `deploy.sh` on the server.
- **Server layout**: repo clone at `~/unilife` IS the app; the addon domain's
  docroot points at `~/unilife/public`. `.env` and `storage/` live only on the
  server — `git reset --hard` never touches them.
- **Domain/PHP**: `unilife.co.ke` vhost runs `alt-php84` (set in cPanel > MultiPHP —
  `ea-php` selections fail on this host; use `alt-php`). PHP >= 8.3 required.
  The cPanel handler block is committed in `public/.htaccess` so deploys can't
  wipe it — do NOT remove it. If the site ever 500s with `Composer detected
  issues ... PHP version ">= 8.3.0"`, re-apply `alt-php84` in MultiPHP Manager
  and verify the block is still in `.htaccess`.
- **MySQL**: `nipangec_unilife` DB + user (created via cPanel MySQL Wizard — uapi is
  unavailable in the jailed shell). `DB_HOST=localhost` (unix socket — verified
  working under both `ea-php84` cron CLI and the alt-php84 web SAPI as of
  2026-12-25; faster than TCP and same failure domain). `CACHE_STORE=file` and
  `SESSION_DRIVER=file` in production — the shared MySQL has intermittent
  "connection refused" bursts (host-side restarts/overload), so keeping
  sessions/cache off the database reduces exposure. `bootstrap/cache/config.php`
  IS cached on production — after any `.env` edit, run
  `/usr/local/bin/ea-php84 artisan config:clear && artisan config:cache`.
- **Server access**: SSH port 22 is unreachable externally. Use the cPanel web
  Terminal (Jupiter) via CDP on the user's Chromium, or write a self-deleting
  PHP orchestrator into `public/` via UAPI `Fileman/save_file_content` and
  trigger it with curl — deterministic, unlike xterm typing. UAPI file reads
  cap at 1 MB; use the terminal/script approach for bigger files. Cron uses
  `/usr/local/bin/ea-php84` (web uses alt-php84).
- **Git auth**: outbound port 22 is blocked — `~/.ssh/config` on the server routes
  github.com via `ssh.github.com:443` with a read-only deploy key on the repo.
- **Cron** (installed by deploy.sh): `artisan schedule:run` + `queue:work
  --stop-when-empty` every minute (no daemons on shared hosting).
- **Webhook**: fires on `refs/heads/deploy` pushes; HMAC secret in
  `~/.deploy-hook-unilife-secret`. Hook URL is
  `https://unilife.co.ke/deploy-hook.php`. The auto-created alias
  `unilife.co.ke.nipange.co.ke` serves the same docroot as a fallback.
- `~/unilife-cpanel-bak` holds cPanel's original per-domain defaults
  (`.htaccess`, `php.ini`, `.user.ini`) — safe to delete once the site is verified.
