# Mauzo24

Multi-business management for small and medium businesses in Tanzania. It covers sales and POS, purchases, stock, expenses, banking, Wakala (mobile-money agency), assets, documents, reports and subscriptions, with a REST API for mobile apps. The interface is in Kiswahili and English, with light and dark themes.

Laravel 11 · PHP 8.2+ · MySQL 5.7+ / MariaDB 10.3+ · runs on cPanel shared hosting (no Redis, no supervisor, no Node.js on the server).

**Release:** 1.0.0 (see [docs/RELEASE_NOTES.md](docs/RELEASE_NOTES.md)).

## Quick start (development)

```bash
composer install
cp .env.example .env && php artisan key:generate   # point DB_* at a LOCAL database
php artisan migrate && php artisan mauzo:platform-setup
php artisan serve                                  # http://127.0.0.1:8000/register
./vendor/bin/pest                                  # tests on in-memory SQLite
./vendor/bin/pest -c phpunit.mariadb.xml           # the same tests on MariaDB
```

Production: [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) and `.env.production.example`, then `php artisan mauzo:deploy-check`.

## Documentation

| Document | Contents |
|---|---|
| [INSTALLATION](docs/INSTALLATION.md) | Developer setup, tests, useful commands |
| [DEPLOYMENT](docs/DEPLOYMENT.md) | cPanel layout, `.env`, upgrade steps, cron, HTTPS, readiness check, rollback |
| [DATABASE_MIGRATION](docs/DATABASE_MIGRATION.md) | Additive migrations, upgrade procedure, non-destructive proof |
| [BACKUP_AND_RECOVERY](docs/BACKUP_AND_RECOVERY.md) | `mauzo:backup`, verified restore, schedule, drills |
| [USER_MANUAL](docs/USER_MANUAL.md) | For shop owners and staff |
| [ADMIN_MANUAL](docs/ADMIN_MANUAL.md) | Platform administration, business administration, maintenance commands |
| [API](docs/api/README.md) | REST API guide, [endpoints](docs/api/ENDPOINTS.md), [OpenAPI](docs/api/openapi.json), [Postman](docs/api/mauzo24-api.postman_collection.json) |
| [ARCHITECTURE](docs/ARCHITECTURE.md) | Tenancy, permissions, services, financial write paths, API, backups |
| [DATABASE_COMPATIBILITY](docs/DATABASE_COMPATIBILITY.md) | Legacy schema, types and values, compatibility services |
| [RELEASE_NOTES](docs/RELEASE_NOTES.md) · [KNOWN_LIMITATIONS](docs/KNOWN_LIMITATIONS.md) | What is in 1.0.0 and what is not |
| [APPROVALS_REQUIRED](docs/APPROVALS_REQUIRED.md) | Decisions waiting for the owner (AP-01 … AP-45) |
| [FINAL_COMPLETION_REPORT](docs/FINAL_COMPLETION_REPORT.md) | Modules, tables, tests, security and performance findings, readiness |
| [DEVELOPMENT_PROGRESS](docs/DEVELOPMENT_PROGRESS.md) · [TEST_RESULTS](docs/TEST_RESULTS.md) | Phase-by-phase history and test results |
| Phase reports | [01](docs/PHASE_01_SUMMARY.md) · [02](docs/PHASE_02_REPORT.md) · [03](docs/PHASE_03_REPORT.md) · [04](docs/PHASE_04_REPORT.md) · [05](docs/PHASE_05_REPORT.md) · [06](docs/PHASE_06_REPORT.md) · [07](docs/PHASE_07_REPORT.md) · [08](docs/PHASE_08_REPORT.md) · [09](docs/PHASE_09_REPORT.md) · [10](docs/PHASE_10_REPORT.md) |

## Safety rails

- **The legacy database is never changed destructively.** Migrations only add tables, columns and indexes. `scripts/verify-nondestructive-migration.sh` proves this on a restored copy.
- **Destructive commands are blocked.** `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `migrate:rollback` and `db:wipe` need `MAUZO_ALLOW_DESTRUCTIVE_DB_COMMANDS=true`, outside tests.
- **Every financial change is recorded.** Sales, payments, stock and expenses are reversed, never deleted, and each change goes to the append-only audit log.
- **Never commit secrets or data.** `.env`, logs, SQL dumps and backups are git-ignored and blocked from the web.

## Licence

Proprietary. The Laravel framework is MIT-licensed.
