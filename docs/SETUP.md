# schoolPoint — setup, go-live and maintenance

This guide covers four things:

1. [Set up from zero on an Android phone](#1-set-up-from-zero-on-an-android-phone)
2. [Set up from zero on a laptop](#2-set-up-from-zero-on-a-laptop)
3. [Take it live (production)](#3-take-it-live-production)
4. [Make the install lightweight](#4-make-the-install-lightweight)
5. [Reset or clean the database](#5-reset-or-clean-the-database)
6. [Troubleshooting](#6-troubleshooting)

---

## 1. Set up from zero on an Android phone

Tested on Debian 13 (proot-distro) running as root on Android, arm64,
with PHP 8.4 and Node 20.

### One command

```sh
cd /root/schoolPoint
bash scripts/setup-phone.sh
```

The script installs PHP + Composer + Node, installs dependencies, writes
`.env`, migrates, seeds, builds assets and creates the admin account.

Options:

```sh
bash scripts/setup-phone.sh --no-demo   # no demo students
bash scripts/setup-phone.sh --mysql     # use the MySQL details already in .env
bash scripts/setup-phone.sh --fresh     # wipe and rebuild the database
```

### Manual steps (what the script does)

```sh
# 1. Packages
apt-get update
apt-get install -y php8.4-cli php8.4-sqlite3 php8.4-mbstring php8.4-xml \
  php8.4-curl php8.4-zip php8.4-bcmath php8.4-gd php8.4-intl composer nodejs npm

# 2. PHP dependencies
COMPOSER_ALLOW_SUPERUSER=1 composer install

# 3. Environment (SQLite keeps this light, no MySQL server needed)
cat > .env <<'EOF'
APP_NAME=schoolPoint
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000
DB_CONNECTION=sqlite
DB_DATABASE=/root/schoolPoint/database/database.sqlite
CACHE_STORE=file
SESSION_DRIVER=file
QUEUE_CONNECTION=sync
MAIL_MAILER=log
EOF
touch database/database.sqlite
php artisan key:generate

# 4. Database
php artisan migrate --seed
php artisan db:seed --class='Database\Seeders\DemoDataSeeder'   # optional demo

# 5. Assets
/usr/bin/npm install && /usr/bin/npm run build

# 6. First admin
php artisan app:create-admin

# 7. Run
php artisan serve --host=0.0.0.0 --port=8000
```

### Open it

- On the same phone: **http://localhost:8000**
- From another device on the same Wi-Fi: **http://PHONE-IP:8000**
  (get the IP from Android *Settings → About phone → Status*)

### Critical phone notes

| Rule | Why |
|---|---|
| Keep the app on `/root` or Termux home, **not** `/mnt/sdcard` | Android's SD card is FUSE and does **not** support file locks. Laravel's file cache/session driver fails with `Exclusive locks are not supported for this stream`. |
| Use Debian's `/usr/bin/npm`, not Termux's | Termux ships npm 12 which needs Node ≥ 22; Debian's Node 20 works with `/usr/bin/npm` and can load `@rolldown/binding-linux-arm64-gnu`. |
| Termux's `node` cannot load native modules from `/root` | Android's linker namespace blocks it. Use `/usr/bin/node`. |
| SQLite is enough | A single school (tens of thousands of rows) runs fine on SQLite. MySQL is only needed for the two-connection lock test. |

---

## 2. Set up from zero on a laptop

Works on Windows, macOS and Linux. Needs PHP 8.3+, Composer, Node 20+ and
either SQLite or MySQL 8.

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
php artisan app:create-admin
php artisan serve
```

For MySQL, edit `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=schoolpoint
DB_USERNAME=schoolpoint
DB_PASSWORD=your-password
```

Then `php artisan migrate --seed`.

### Run the test suite

```sh
php artisan test                          # SQLite, in-memory
php vendor/phpunit/phpunit/phpunit -c phpunit.mysql.xml   # MySQL, needs a database
```

---

## 3. Take it live (production)

### 3.1 Checklist before going live

| Item | Setting |
|---|---|
| Debug off | `APP_ENV=production`, `APP_DEBUG=false` |
| Real URL | `APP_URL=https://your-school.example` |
| New key | `php artisan key:generate` on the server (never reuse a dev key) |
| HTTPS | Serve over TLS and set `SESSION_SECURE_COOKIE=true` |
| Passwords | Create the first admin with `app:create-admin`, never seed one |
| Backups | Daily `mysqldump` (or SQLite file copy) off the web root |

### 3.2 Deploy commands

```sh
composer install --no-dev --optimize-autoloader --classmap-authoritative
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force
npm ci && npm run build
```

> Re-run `php artisan optimize:clear` after every `.env` change.

### 3.3 Web server

Point the document root at **`public/`**, never at the project root.

**Nginx**

```nginx
server {
    listen 443 ssl http2;
    server_name school.example;
    root /var/www/schoolpoint/public;

    index index.php;
    client_max_body_size 5m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* { deny all; }
}
```

**Apache**: enable `mod_rewrite`, `AllowOverride All`, and the bundled
`public/.htaccess` handles the rest.

### 3.4 Where to host

| Option | Good for | Notes |
|---|---|---|
| Shared hosting (cPanel) | Small school, lowest cost | Needs PHP 8.3+, MySQL, SSH or file manager. Set docroot to `public/`. |
| Small VPS (2 GB RAM) | Reliable, full control | Nginx + PHP-FPM + MySQL. ~$5/month. |
| The phone (LAN only) | Free testing on the school network | Not for public internet. Phone must stay on and awake. |
| PaaS (Railway/Render/Fly) | Quick deployment | Needs a Dockerfile or PHP buildpack and a MySQL add-on. |

### 3.5 Security hardening still to add

These are **not yet implemented** and should be added before a public launch:

1. **Security headers** — CSP, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, HSTS.
2. **Trusted proxies** — `bootstrap/app.php` → `$middleware->trustProxies(at: '*')` behind a reverse proxy, so `secure` cookies and `APP_URL` work.
3. **2FA recovery-code comparison** uses `array_search`; switch to `hash_equals` in a loop.
4. **Uniform login timing** — run `Hash::check` even when the username is unknown, to stop username enumeration.
5. **Backup automation** — daily dump + restore rehearsal (see `docs/BACKUP_AND_RESTORE.md` in the old project).

---

## 4. Make the install lightweight

Current footprint on the phone:

| Folder | Size | Needed at runtime? |
|---|---|---|
| `vendor/` | 76 MB | Yes (development tools inside can be dropped) |
| `node_modules/` | 137 MB | **No** — only to build assets |
| `public/build/` | 891 KB | Yes |
| `storage/` | 536 KB | Yes |

### 4.1 Drop dev dependencies from `vendor/`

```sh
composer install --no-dev --optimize-autoloader --classmap-authoritative
```

Removes PHPUnit, Faker, Pint, Pail and Collision. Measured on this project:
`vendor/` drops from **76 MB to 48 MB**. Keep a separate dev checkout if you
still need `php artisan test`.

### 4.2 Delete `node_modules/` after building

```sh
rm -rf node_modules
```

The app only needs `public/build/`. Re-run `npm ci && npm run build` when the
CSS/JS changes.

### 4.3 Cache everything

```sh
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

Cuts per-request boot time substantially, especially on a phone CPU.

### 4.4 Remove unused features

The app never sends mail, never queues jobs and never broadcasts (verified:
zero `Mail::`, `Notification::`, `dispatch(` calls). Keep them disabled:

```env
MAIL_MAILER=log
QUEUE_CONNECTION=sync
BROADCAST_CONNECTION=log
```

Optional package trims (edit `composer.json`, then `composer update --no-dev`):

- `laravel/tinker` — only needed for debugging from the CLI.
- `laravel/pail`, `laravel/pao`, `laravel/pint` — development only.
- `puppeteer-core` in `package.json` — only used by `scripts/capture-*-screenshots.mjs`.

### 4.5 PHP + database tuning

```ini
opcache.enable=1
opcache.memory_consumption=128
opcache.validate_timestamps=0   ; production only, needs a reload after deploy
```

For MySQL, add report indexes if the tables grow large (attendance and fees
already index `date`, `paid_at`, `due_date`, `class_id`).

### 4.6 SQLite vs MySQL

- **≤ ~50,000 students / few hundred thousand rows** → SQLite is fine, simpler
  and lighter, and it is already used in tests.
- Above that, or with several simultaneous cashiers, move to MySQL 8.

---

## 5. Reset or clean the database

### Restore a fresh demo school

```sh
bash scripts/reset-demo.sh
```

Wipes every table, migrates, seeds settings + demo data, and recreates the
demo logins:

| Role | Username | Password |
|---|---|---|
| Admin | `admin` | `schoolPoint2026` |
| Teacher | `teacher1` | `teacher2026` |

The demo data includes attendance history through yesterday (today left
unmarked so the take-attendance flow can be shown live) and a fee ledger with
paid / partial / unpaid balances plus recorded payments. Override the admin
credentials with `ADMIN_USER` / `ADMIN_PASS` environment variables.

To verify every admin and teacher flow in a real browser after a reset:

```sh
node scripts/demo-walkthrough.mjs        # needs a running `php artisan serve`
node scripts/capture-audit.mjs            # screenshot set for AUDIT.md
```

### Wipe everything by hand

```sh
php artisan migrate:fresh --force
php artisan db:seed --class='Database\Seeders\SettingSeeder' --force
php artisan app:create-admin
```

### Full clean reinstall (dependencies too)

```sh
rm -rf vendor node_modules public/build
composer install
npm install && npm run build
php artisan migrate --seed
```

---

## 6. Troubleshooting

| Symptom | Cause | Fix |
|---|---|---|
| `Exclusive locks are not supported for this stream` | App on `/mnt/sdcard` | Copy to `/root/schoolPoint` |
| `Cannot find module './rolldown-binding.android-arm64.node'` | Termux Node loading a native module | Use `/usr/bin/node` + `/usr/bin/npm` |
| `npm warn EBADENGINE` | Termux npm 12 with Node 20 | Use `/usr/bin/npm` |
| `could not find driver` | Missing `pdo_sqlite` | `apt-get install php8.4-sqlite3` |
| Blank page after deploy | Assets not built | `npm run build` and check `public/build/manifest.json` |
| Login redirects forever | Stale config cache | `php artisan optimize:clear` |
| 500 on shared hosting | Docroot at project root | Point it at `public/` |
