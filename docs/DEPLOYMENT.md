# Deployment on cPanel (production)

Read this together with [INSTALLATION.md](INSTALLATION.md) (first install), [DATABASE_MIGRATION.md](DATABASE_MIGRATION.md) (upgrading an existing database) and [BACKUP_AND_RECOVERY.md](BACKUP_AND_RECOVERY.md).

**Server requirements**

| | |
|---|---|
| PHP | 8.2 or newer (8.3 tested) |
| PHP extensions | `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `ctype`, `xml`, `dom`, `fileinfo`, `gd`, `zip`, `zlib`, `iconv` (cPanel → *Select PHP Version*) |
| `memory_limit` | 256M or more (PDF exports raise it to 512M by themselves) |
| Database | MySQL 5.7+ or MariaDB 10.3+ (MariaDB 10.11 tested). No Redis, Memcached, supervisor, SSH daemon or Node.js needed on the server |

## 1. Layout: keep the code outside the web root

Only `public/` may be reachable from the web. `.env`, `storage/` (logs, backups, uploads), `vendor/` and the source code must not be.

```
/home/<account>/mauzo24/          ← the application (git checkout or upload)
/home/<account>/mauzo24/public/   ← the ONLY folder the domain may serve
```

Pick one of these, in order of preference:

1. **Addon domain or subdomain:** in cPanel → Domains, set the document root to `mauzo24/public`.
2. **Main domain** (its document root is fixed to `public_html`): rename `public_html` to `public_html.old`, then create a symlink: `ln -s /home/<account>/mauzo24/public /home/<account>/public_html`. Use cPanel → Terminal, or ask the host.
3. **No symlinks allowed:** copy the *contents* of `public/` into `public_html/`. Then edit `public_html/index.php` so that the paths to `vendor/autoload.php` and `bootstrap/app.php` point at `/home/<account>/mauzo24/…`. Repeat the copy after every upgrade that changes `public/`.

`public/.htaccess` (Phase 10) already:

- blocks dotfiles (`.env`, `.git`);
- blocks logs (`error_log`, `*.log`), dumps (`*.sql`, `*.gz`, `*.zip`, `*.bak`), `composer.*`, `package*.json`, `*.md`, `*.sh`, `*.ini` and `*.yml`;
- turns off directory listing.

`php artisan mauzo:deploy-check` fails if `.env`, `composer.json` or `artisan` is found inside `public/`.

**Also delete** `public/ssl-manager.php` and `/ssl-manager.php` once the certificate is installed. They are an unauthenticated AutoSSL installer (AP-02), no longer tracked in git. Delete `public/error_log` as well.

## 2. Environment

```bash
cp .env.production.example .env      # then edit every CHANGE-ME value
php artisan key:generate --force     # FIRST install only — never on an upgrade
```

Key values:

| Setting | Value | Why |
|---|---|---|
| `APP_ENV` | `production` | safe error pages, HSTS |
| `APP_DEBUG` | **`false`** | `true` shows code, queries and secrets on any error |
| `APP_URL` | `https://your-domain` | links in e-mails, PDFs and QR codes |
| `SESSION_SECURE_COOKIE` | `true` | cookies only over HTTPS |
| `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION` | `database` | no Redis on shared hosting |
| `LOG_CHANNEL` | `daily` (14 days), `LOG_LEVEL=warning` | logs do not grow without limit |
| `MAIL_*` | cPanel mail or a provider | documents, scheduled reports, password resets |

Protect the file: `chmod 600 .env`. Never commit it. It is already git-ignored, and so are `*.log`, `*.sql`, dumps and `storage/app/backups/`.

**Current production `.env` (as delivered):** it has `APP_ENV=local`, `APP_DEBUG=true`, `LOG_LEVEL=debug`, `MAIL_MAILER=log` and `APP_URL=http://localhost`. Change all five before go-live (AP-43).

## 3. Install or upgrade

Run these on the server, through cPanel → Terminal or SSH:

```bash
cd /home/<account>/mauzo24
php artisan down --retry=60                       # maintenance page
php artisan mauzo:backup --with-files             # ALWAYS back up first
git pull                                          # or upload the release zip
composer install --no-dev --optimize-autoloader   # or upload vendor/ built elsewhere with the same PHP version
php artisan migrate --force                       # additive only (DATABASE_MIGRATION.md)
php artisan mauzo:platform-setup                  # idempotent: plans, grandfathering
php artisan mauzo:rbac-sync                       # idempotent: permission catalog
php artisan optimize                              # caches config, routes, views and events
php artisan up
php artisan mauzo:deploy-check                    # must report no FAIL
```

On a first install, also run `php artisan mauzo:platform-owner <phone>` once (AP-14).

No view uses Vite (`@vite`); every stylesheet and script is served directly from `public/backend`, so there is no front-end build step and Node.js is not needed.

If Composer is not available on the server, run `composer install --no-dev` locally with the **same PHP minor version** and upload `vendor/`.

After any change to `.env`, run `php artisan config:cache` again. A cached configuration ignores later `.env` edits.

## 4. Cron: one line

cPanel → Cron Jobs → *Once per minute*:

```
* * * * * cd /home/<account>/mauzo24 && php artisan schedule:run >> /dev/null 2>&1
```

Use the full path to the PHP binary of the selected version if `php` is a different version (for example `/usr/local/bin/ea-php83`).

| Time | Task |
|---|---|
| every minute | short `queue:work` (exports, e-mails; exits when the queue is empty), scheduler heartbeat |
| every 5 min | scheduled report e-mails |
| 01:15 | subscription expiry, reminders and suspensions |
| 01:30 | recurring expenses |
| 02:10 | delete expired export files (7 days) |
| 02:25 | prune expired API tokens and idempotency records |
| 02:40 | database backup (Sunday 03:10: with files) |

`mauzo:deploy-check` reads the heartbeat. It fails if the scheduler has not run for five minutes.

## 5. Security headers and HTTPS

The application sends:

- `X-Frame-Options: SAMEORIGIN`
- `X-Content-Type-Options: nosniff`
- `Referrer-Policy: strict-origin-when-cross-origin`
- a restrictive `Permissions-Policy`
- a frame and base `Content-Security-Policy`
- HSTS, in production over HTTPS

Install the certificate with cPanel → SSL/TLS Status (AutoSSL), then force HTTPS (cPanel → Domains → *Force HTTPS Redirect*).

## 6. Production check

```bash
php artisan mauzo:deploy-check          # table; exit code 1 on any FAIL
php artisan mauzo:deploy-check --json   # for monitoring
```

It covers:

- PHP version, extensions and memory;
- `APP_KEY`, debug mode, environment, HTTPS URL and secure cookies;
- cache, queue and session drivers;
- logging, mail, and the destructive-command guard;
- database version, pending migrations, queue tables, and failed or stale jobs;
- writable folders, backups and the cron heartbeat;
- web-root exposure, `public/.htaccess`, and leftover `ssl-manager.php` or `error_log`.

Uptime monitoring: `GET /up` returns 200 when the application boots.

## 7. Rolling back

1. `php artisan down`.
2. Return to the previous release: `git checkout <previous tag>`, then `composer install --no-dev`.
3. Migrations of this release are additive, so the previous code runs on the upgraded database. Do **not** run `migrate:rollback`. It is blocked unless `MAUZO_ALLOW_DESTRUCTIVE_DB_COMMANDS=true`, and it would drop the new tables with their data.
4. If the data itself must go back, restore the backup taken in step 3 of the upgrade ([BACKUP_AND_RECOVERY.md](BACKUP_AND_RECOVERY.md)).
5. `php artisan optimize`, `php artisan up`.

## 8. Logs

- `storage/logs/laravel-YYYY-MM-DD.log`: daily files, kept 14 days, warnings and errors only.
- API errors carry a reference ID that support can search for.
- Never download logs into the repository. `*.log` is git-ignored and blocked from the web.
