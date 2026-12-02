# Installation

## A. Developer machine

Requirements: PHP 8.2+ with the extensions listed in [DEPLOYMENT.md](DEPLOYMENT.md), Composer 2, and MariaDB 10.3+ or MySQL 5.7+ (optional; tests run on SQLite).

```bash
git clone https://github.com/diiosolns/Mauzo24.git && cd Mauzo24
composer install
cp .env.example .env && php artisan key:generate
# Edit .env: DB_* for a LOCAL database. Never point a development copy at production.
php artisan migrate            # builds the legacy schema and all additions on an empty database
php artisan mauzo:platform-setup
php artisan mauzo:platform-owner 07XXXXXXXX   # after registering that phone number at /register
php artisan serve
```

Open `http://127.0.0.1:8000/register` and create the first shop: registration creates the owner, the business, the membership and a trial subscription. The platform administration is at `/platform` for the user given the platform-owner role.

### Tests

```bash
./vendor/bin/pest                          # in-memory SQLite (never touches the .env database)
./vendor/bin/pest -c phpunit.mariadb.xml   # MariaDB database "mauzo_test" (user mauzo / mauzo on 127.0.0.1)
./vendor/bin/pint --test                   # code style
```

Create the MariaDB test database once:

```sql
CREATE DATABASE mauzo_test;
CREATE USER 'mauzo'@'localhost' IDENTIFIED BY 'mauzo';
GRANT ALL ON mauzo_test.* TO 'mauzo'@'localhost';
GRANT ALL ON mauzo_test_restore.* TO 'mauzo'@'localhost';   -- used by the backup/restore tests
GRANT CREATE, DROP ON *.* TO 'mauzo'@'localhost';           -- the restore tests create and drop mauzo_test_restore
```

A browser journey against a running **test** server (it records a sale and an invoice draft):

```bash
M24_URL=http://127.0.0.1:8000 M24_PHONE=07XXXXXXXX M24_PASSWORD=... node scripts/browser-journey.cjs /tmp/shots
```

It needs Playwright with Chromium (`npm i -D playwright && npx playwright install chromium`).

### Useful commands

| Command | Purpose |
|---|---|
| `php artisan mauzo:deploy-check` | readiness check (also useful locally) |
| `php artisan mauzo:backup` / `mauzo:backup:restore` | backup and verified restore ([BACKUP_AND_RECOVERY.md](BACKUP_AND_RECOVERY.md)) |
| `php artisan mauzo:audit-data` | read-only report of legacy data problems (orphans, duplicates) |
| `php artisan mauzo:sync-memberships` | builds business memberships from legacy `users.businessid` |
| `php artisan mauzo:rbac-sync` | syncs the permission catalog (`config/rbac.php`) |
| `php artisan mauzo:rbac-convert-legacy --dry-run` | previews moving employees from `access_rights` to roles |
| `php artisan mauzo:api-docs` | regenerates `docs/api/openapi.json`, `ENDPOINTS.md` and the Postman collection |

## B. New production server

Follow [DEPLOYMENT.md](DEPLOYMENT.md) sections 1–6, using `.env.production.example`. On an empty database, `php artisan migrate --force` creates every table, legacy and new.

## C. Existing production database (upgrade)

Follow [DATABASE_MIGRATION.md](DATABASE_MIGRATION.md). In short: back up, prove the migration on a restored copy, then migrate production.
