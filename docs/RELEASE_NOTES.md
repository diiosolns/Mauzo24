# Release notes

## 1.0.0 — first production release (Phase 10)

The legacy system is kept as it was, with no destructive database change; every phase was additive. This release puts phases 1–10 together.

### What is in it

| Area | Phase |
|---|---|
| Multi-business tenancy, memberships, business switching, audit log, hardened legacy controllers | 1 |
| Platform administration: plans, trials, subscriptions, invoices, payments, enforcement, announcements, notifications | 2 |
| Roles and permissions: 8 built-in business roles, custom roles, 64 permissions, anti-escalation, history; platform roles | 3 |
| Business dashboard and analytics: KPIs, trends, top products and customers, filters, export | 4 |
| Operations: POS, sales lifecycle (approval, payment, return, exchange, cancel), customers and receivables, suppliers, purchase orders, goods receipts, bills, payables, stock ledger, locations, batches, counts, valuation, expenses (recurring, reversals, attachments), income, accounts and reconciliation, Wakala, assets, production, electricity | 5 |
| Documents: quotations, proforma invoices, invoices, receipts, credit and delivery notes, statements, purchase orders; numbering, A4 and thermal PDF, QR verification, e-mail and WhatsApp | 6 |
| Reports: business and platform reports, XLSX, PDF and CSV exports, background queue, history, scheduled e-mails | 7 |
| Interface: Kiswahili (default) and English, light, dark and system themes, personal preferences, global search, responsive layout | 8 |
| REST API `/api/v1` for mobile apps: tokens per device, idempotent financial writes, offline sync with tombstones, OpenAPI and Postman | 9 |
| Release quality: security hardening, backup and verified restore, readiness check, end-to-end tests, documentation | 10 |

### New in Phase 10

- **Security:**
  - dependency patches (Laravel 11.28 → 11.57.2, Symfony 7.1 → 7.4, Guzzle, CommonMark, Carbon, Monolog; 63 packages within the existing version constraints);
  - security headers on every response;
  - `public/.htaccess` blocks dotfiles, logs, dumps and directory listing;
  - the audit log is append-only;
  - XSS fixes in legacy JavaScript-built rows (template literals), on the scan page and in report and platform labels;
  - a new password now signs out every phone (API tokens revoked) whatever screen changed it;
  - `ssl-manager.php` and `error_log` are no longer tracked in git.
- **Backups:** `php artisan mauzo:backup` and `mauzo:backup:restore`.
  - Pure PHP, consistent, verified with per-table SHA-256 fingerprints.
  - Restores into a new database by default.
  - Nightly and weekly schedule; retention.
- **Readiness:** `php artisan mauzo:deploy-check`, plus a scheduler heartbeat.
- **Production template:** `.env.production.example` (database cache, queue and sessions, daily logs, secure cookies).
- **Tests:**
  - end-to-end journey (registration → reports → API), security review, backup and restore, readiness check;
  - a Playwright browser journey (`scripts/browser-journey.cjs`).
- **Documentation:** installation, deployment, database migration, backup and recovery, user and administrator manuals, known limitations, final completion report.

### Upgrade

Follow [DEPLOYMENT.md](DEPLOYMENT.md) §3. In short:

1. Back up.
2. `composer install --no-dev`.
3. `php artisan migrate --force`. Phase 10 itself adds no migration.
4. `php artisan mauzo:platform-setup && php artisan mauzo:rbac-sync && php artisan optimize`.
5. Add the cron line.
6. `php artisan mauzo:deploy-check`.

### Before go-live (owner actions)

- **AP-43:** `APP_DEBUG=false`, `APP_ENV=production`, `APP_URL=https://…`, SMTP mail, `LOG_LEVEL=warning`.
- **AP-02:** delete `ssl-manager.php` and `public/error_log` on the server.
- Set the domain's document root to `public/` (DEPLOYMENT.md §1).
- Add the cron line; confirm with `mauzo:deploy-check`.
- **AP-45:** choose where backups are copied off the server.

### Known limitations

See [KNOWN_LIMITATIONS.md](KNOWN_LIMITATIONS.md). The most important is that Laravel 11 is past its security support (**AP-42**: upgrade to Laravel 12).
