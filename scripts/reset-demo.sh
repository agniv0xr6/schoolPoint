#!/usr/bin/env bash
#
# schoolPoint — wipe the database and restore a clean demo school.
#
# Usage:
#   bash scripts/reset-demo.sh
#
# Deletes every table, re-runs migrations, seeds settings and demo data,
# then recreates the admin account. The uploaded photos are kept.
#
set -euo pipefail

PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$PROJECT_DIR"

ADMIN_USER="${ADMIN_USER:-admin}"
ADMIN_PASS="${ADMIN_PASS:-schoolPoint2026}"
ADMIN_NAME="${ADMIN_NAME:-Administrator}"

case "$PROJECT_DIR" in
  /mnt/sdcard/*|/storage/emulated/*|/sdcard/*)
    echo "This project is on the SD card. Run it from a local path instead." >&2
    exit 1
    ;;
esac

printf '\n\033[1;34m==> Rebuilding the database\033[0m\n'
php artisan migrate:fresh --force

printf '\n\033[1;34m==> Seeding settings and demo data\033[0m\n'
php artisan db:seed --class='Database\Seeders\SettingSeeder' --force
php artisan db:seed --class='Database\Seeders\DemoDataSeeder' --force

printf '\n\033[1;34m==> Recreating the admin account\033[0m\n'
php artisan app:create-admin --name="$ADMIN_NAME" --username="$ADMIN_USER" --password="$ADMIN_PASS"

printf '\n\033[1;34m==> Demo teacher password\033[0m\n'
php artisan app:reset-password teacher1 --password="teacher2026" || true
php artisan tinker --execute="App\\Models\\User::where('username','teacher1')->update(['must_change_password'=>false]);" >/dev/null

printf '\n\033[1;32mDone.\033[0m Admin: %s / %s   Teacher: teacher1 / teacher2026\n\n' "$ADMIN_USER" "$ADMIN_PASS"
