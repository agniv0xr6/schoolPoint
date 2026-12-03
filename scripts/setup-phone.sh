#!/usr/bin/env bash
#
# schoolPoint — one-shot setup on an Android phone (Debian proot or Termux).
#
# Usage:
#   bash scripts/setup-phone.sh                 # SQLite, demo data, admin account
#   bash scripts/setup-phone.sh --no-demo       # SQLite, no demo students
#   bash scripts/setup-phone.sh --mysql         # use MySQL from .env instead
#
# The script is safe to re-run. It never drops an existing database
# unless you explicitly pass --fresh.
#
set -euo pipefail

PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$PROJECT_DIR"

USE_MYSQL=0
SEED_DEMO=1
FRESH=0
ADMIN_USER="${ADMIN_USER:-admin}"
ADMIN_PASS="${ADMIN_PASS:-schoolPoint2026}"
ADMIN_NAME="${ADMIN_NAME:-Administrator}"

for arg in "$@"; do
  case "$arg" in
    --mysql)     USE_MYSQL=1 ;;
    --no-demo)   SEED_DEMO=0 ;;
    --fresh)     FRESH=1 ;;
    -h|--help)
      sed -n '2,14p' "$0" | sed 's/^# \{0,1\}//'
      exit 0 ;;
    *) echo "Unknown option: $arg" >&2; exit 1 ;;
  esac
done

say()  { printf '\n\033[1;34m==> %s\033[0m\n' "$*"; }
warn() { printf '\033[1;33m[!] %s\033[0m\n' "$*"; }
die()  { printf '\033[1;31m[x] %s\033[0m\n' "$*" >&2; exit 1; }

# ---------------------------------------------------------------------------
# 0. Filesystem check
# ---------------------------------------------------------------------------
# Android's /mnt/sdcard (FUSE) does not support file locks. Laravel's file
# cache/session driver needs locks, so the app must live on a normal
# filesystem such as /root or /data/data/com.termux/files/home.
case "$PROJECT_DIR" in
  /mnt/sdcard/*|/storage/emulated/*|/sdcard/*)
    die "This project is on the SD card, which cannot hold Laravel's lock files.
    Copy it to a local path first, for example:
      cp -a \"$PROJECT_DIR\" /root/schoolPoint
      cd /root/schoolPoint && bash scripts/setup-phone.sh"
    ;;
esac

# ---------------------------------------------------------------------------
# 1. Install PHP, Composer and build tools
# ---------------------------------------------------------------------------
install_packages() {
  if command -v apt-get >/dev/null 2>&1; then
    say "Installing PHP, Composer, Node and npm with apt"
    export DEBIAN_FRONTEND=noninteractive
    apt-get update -qq
    apt-get install -y -qq \
      php8.4-cli php8.4-sqlite3 php8.4-mbstring php8.4-xml php8.4-curl \
      php8.4-zip php8.4-bcmath php8.4-gd php8.4-intl \
      composer nodejs npm
  elif command -v pkg >/dev/null 2>&1; then
    say "Installing PHP, Composer, Node and npm with pkg (Termux)"
    pkg update -y
    pkg install -y php composer nodejs-lts
    warn "Termux Node is used only when no Debian Node is available."
  else
    die "No supported package manager found (need apt-get or pkg)."
  fi
}

need_php=0
command -v php >/dev/null 2>&1 || need_php=1
php -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' 2>/dev/null || need_php=1
if [ "$need_php" -eq 1 ]; then
  install_packages
fi

command -v php >/dev/null 2>&1 || die "PHP is still missing after install."
say "PHP $(php -r 'echo PHP_VERSION;')"

for ext in pdo_sqlite mbstring xml curl bcmath gd; do
  php -m | grep -qi "^$ext$" || die "Missing PHP extension: $ext"
done

# ---------------------------------------------------------------------------
# 2. Composer dependencies
# ---------------------------------------------------------------------------
if [ ! -d vendor ]; then
  say "Installing Composer dependencies"
  COMPOSER_ALLOW_SUPERUSER=1 composer install --no-interaction --no-progress
else
  say "vendor/ already present — skipping composer install"
fi

# ---------------------------------------------------------------------------
# 3. Environment file and app key
# ---------------------------------------------------------------------------
if [ ! -f .env ]; then
  say "Creating .env"
  if [ -f .env.example ]; then
    cp .env.example .env
  else
    cat > .env <<'ENVEOF'
APP_NAME=schoolPoint
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_LOCALE=en
APP_FALLBACK_LOCALE=en

LOG_CHANNEL=stack
LOG_LEVEL=debug

DB_CONNECTION=sqlite

BROADCAST_CONNECTION=log
CACHE_STORE=file
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
SESSION_LIFETIME=120

MAIL_MAILER=log
ENVEOF
  fi
fi

if [ "$USE_MYSQL" -eq 0 ]; then
  say "Configuring SQLite"
  sed -i "s|^DB_CONNECTION=.*|DB_CONNECTION=sqlite|" .env
  sed -i "s|^DB_DATABASE=.*|DB_DATABASE=${PROJECT_DIR}/database/database.sqlite|" .env
  grep -q '^DB_DATABASE=' .env || echo "DB_DATABASE=${PROJECT_DIR}/database/database.sqlite" >> .env
  touch database/database.sqlite
fi

if ! grep -q '^APP_KEY=base64:' .env; then
  say "Generating application key"
  php artisan key:generate --force
fi

# ---------------------------------------------------------------------------
# 4. Database
# ---------------------------------------------------------------------------
if [ "$FRESH" -eq 1 ]; then
  warn "Refreshing the database (all data will be lost)"
  php artisan migrate:fresh --force
else
  say "Running migrations"
  php artisan migrate --force
fi

say "Seeding settings"
php artisan db:seed --class='Database\Seeders\SettingSeeder' --force

if [ "$SEED_DEMO" -eq 1 ]; then
  say "Seeding demo school data"
  php artisan db:seed --class='Database\Seeders\DemoDataSeeder' --force
fi

php artisan storage:link >/dev/null 2>&1 || true

# ---------------------------------------------------------------------------
# 5. Front-end assets
# ---------------------------------------------------------------------------
if [ ! -f public/build/manifest.json ]; then
  say "Building front-end assets"
  NPM_BIN="$(command -v npm)"
  # Debian's npm works with Debian's Node. Termux's npm 12 needs Node >= 22.
  if [ -x /usr/bin/npm ]; then
    NPM_BIN=/usr/bin/npm
  fi
  "$NPM_BIN" install --no-audit --no-fund
  "$NPM_BIN" run build
else
  say "public/build already present — skipping asset build"
fi

# ---------------------------------------------------------------------------
# 6. Admin account
# ---------------------------------------------------------------------------
if php artisan tinker --execute="exit(App\\Models\\User::where('username','${ADMIN_USER}')->exists() ? 0 : 1);" 2>/dev/null; then
  say "Admin '${ADMIN_USER}' already exists"
else
  say "Creating admin account"
  php artisan app:create-admin --name="$ADMIN_NAME" --username="$ADMIN_USER" --password="$ADMIN_PASS"
fi

# ---------------------------------------------------------------------------
# 7. Summary
# ---------------------------------------------------------------------------
cat <<EOF

$(printf '\033[1;32m')schoolPoint is ready.$(printf '\033[0m')

  Start:    cd "$PROJECT_DIR" && php artisan serve --host=0.0.0.0 --port=8000
  Open:     http://localhost:8000
  Admin:    ${ADMIN_USER} / ${ADMIN_PASS}

  Reset:    bash scripts/reset-demo.sh
  Tests:    php artisan test

EOF
