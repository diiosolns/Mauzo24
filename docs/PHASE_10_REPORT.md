# Phase 10 — Quality assurance and deployment

Branch `phase-10-release`, based on `main` at c3eeb3d. No schema change in this phase.

## 1. Summary

| Area | Result |
|---|---|
| End-to-end workflows | One feature journey test runs every listed workflow through the real endpoints. A Playwright browser journey passes 16/16 steps with 0 JavaScript errors on the demo database |
| Database verification | 43 migrations against the supplied 39-table schema and the production copy: legacy definitions and data unchanged (proof script). Backup → restore → `CHECKSUM TABLE` identical. Dashboard and report totals equal raw SQL to the cent |
| Security | 11 findings fixed (§4); 5 framework advisories mitigated with an upgrade proposed (AP-42); production `.env` values to change (AP-43) |
| Performance | Lists, search, stock, documents and API pages take 25–250 ms. Reports take 0.03–1 s. Dashboard: about 3.1 s for the first load after a change at 60k sales, then 0.2 s from the cache (§5) |
| cPanel readiness | `mauzo:deploy-check`, `.env.production.example`, hardened `.htaccess`, cron heartbeat, pure-PHP backups. Production caches build (494 routes). No MySQL-8-only SQL |
| Tests | SQLite **578 tests: 577 passed, 1 skipped (MySQL-only), 4,529 assertions**; MariaDB 10.11 **578 passed, 4,530 assertions** (§6) |
| Documentation | README, installation, deployment, database migration, backup and recovery, user and administrator manuals, release notes, known limitations, architecture, final completion report |

## 2. End-to-end testing

### 2.1 Feature journey: `tests/Feature/Release/EndToEndJourneyTest.php`

This test runs on both databases and makes 87 assertions. One owner goes through the system in order:

1. **Registration** creates the owner, business, membership and trial. The owner signs in by phone.
2. **Subscription activation:** plan request → invoice → payment reference → finance verifies → subscription `active`, invoice `paid`.
3. **Second business** and **switching** between the two.
4. **Role assignment:** custom role → new employee → assignment. The role works, and a missing permission is refused (403 on expenses).
5. **Products** with opening stock, and a **cash account**.
6. **Stock receiving and purchase:** goods receipt for 20 units, then the supplier bill is paid from the till. Stock reads 30 and the till balance is right.
7. **Sales:** a POS sale by the employee (idempotency key) and a credit sale.
8. **Customer payment** clears the receivable.
9. **Expense** paid from the till.
10. **Invoice and receipt:** issue the invoice (INV-…), take a payment (receipt), download the PDF (`%PDF`).
11. **Same numbers everywhere:** analytics totals = raw SQL = the sales-summary report (40,000).
12. **Reports and exports:** XLSX, PDF and CSV complete, the CSV contains the total, and all three download.
13. **API:** token login, business, an idempotent sale sent twice (stored once, stock 19), list total 4, analytics 44,000.
14. **Notifications:** the payment-verified notification is listed and marked read.
15. **Language and theme:** Kiswahili + dark are saved, and the next page renders `lang="sw"`, `Dashibodi` and the dark preference before first paint.
16. **Isolation:** another owner gets 404 on the sale and the invoice.

The modules' own suites (`Operations5`, `Documents6`, `Reports7`, `Api9`, `Platform`, `Rbac`, `Tenancy`, `Ui`) still hold the detailed rules.

### 2.2 Browser journey: `scripts/browser-journey.cjs`

Run against the demo server, MariaDB `mauzo_demo5`, with 60,001 sales:

- sign-in → dashboard KPIs;
- security headers present;
- **POS sale completed in the UI** (sale #24060497);
- legacy multi-line sale form adds rows with product options (checks the escaping change);
- stock pickers filled;
- sales summary and P&L render;
- **invoice draft created through the form**, and its PDF downloads;
- English ↔ Kiswahili;
- theme toggle → dark, which survives a reload;
- search, notifications;
- sign-out ends the session.

**16/16 PASS, 0 JavaScript errors.** 404s for decorative template images are excluded and listed separately (AP-16).

## 3. Database verification

| Check | Method | Result |
|---|---|---|
| Migrations vs the supplied SQL schema | `mauzo_ref` (supplied dump, 39 tables) → backup → restore into a scratch DB → `scripts/verify-nondestructive-migration.sh` | 43 migrations, 94 tables; *every legacy table definition preserved; data in every pre-existing column unchanged* |
| Legacy records still accessible | production copy (41 tables, 48 rows) → same procedure; demo DB (legacy rows + 60k sales) served through web, API and reports in the journeys | OK; old values (`Clpsed`, `Sales`, `Income`) read through the compatibility services |
| Foreign keys and ids | legacy tables have no FKs (AP-06); new tables use integer ids and logical keys; tenancy tests and `mauzo:audit-data` | unchanged, as approved |
| Indexes | composite tenant, date and sync indexes from phases 1/4/5/9; slow-query log of a cold dashboard request at 60k sales: no full scans of other businesses | OK (§5) |
| Backup and restore | `mauzo:backup` → `mauzo:backup:restore --database=` on three databases | VERIFIED; `CHECKSUM TABLE` and `SHOW CREATE TABLE` identical (except `cache` and `sessions`, whose rows are skipped by design) |
| Financial totals | analytics vs hand-written SQL on the demo DB | sales 454 / 10,812,000 and 60,001 / 1,350,815,100; expenses 31 / 7,630,000 and 31 / 7,652,000: all MATCH |
| No destructive changes | proof script; destructive Artisan commands blocked; Phase 10 adds no migration | OK |

## 4. Security testing

Tests: `tests/Feature/Release/SecurityReviewTest.php` (10 tests). It covers XSS and template-literal XSS, SQL injection payloads (web search, report search, API `q`, `sort` and `filter`), CSRF, security headers, the append-only audit log, sensitive-data exposure, hashed API tokens, and token revocation on a password change. Existing suites cover the rest:

- authentication and lockout: `Auth`, `Api9/AuthTest`;
- authorization and privilege escalation: `Rbac/EscalationTest` and the RBAC suites;
- business isolation: `Tenancy/TenantIsolationTest`, `Api9`;
- uploads (type, size, private disk, cross-tenant download 404): `Operations5`, `Api9`;
- subscription bypass: `Platform/EnforcementAndBillingTest`, `Api9`.

| # | Finding | Severity | Status |
|---|---|---|---|
| S1 | Dependencies with known advisories (Laravel 11.28, Symfony 7.1 http-kernel/foundation/mime, Guzzle psr7, CommonMark…) | Critical/High | **Fixed:** 63 packages updated within the existing constraints (Laravel 11.57.2) |
| S2 | Five Laravel advisories fixed only in 12.x | High → Low after mitigation | **Mitigated** (L1); upgrade proposed (**AP-42**) |
| S3 | Stored XSS: product names inside JavaScript template literals in the legacy sale and purchase forms (`${…}` and backticks are not escaped by `{{ }}`) | High | **Fixed** (`Html::inTemplate`) + test |
| S4 | Scan page inserted product names into `innerHTML` unescaped | Medium | **Fixed** + test |
| S5 | Report KPI currency and platform dashboard labels output unescaped | Low | **Fixed** |
| S6 | No security headers (clickjacking, MIME sniffing, referrer leak) | Medium | **Fixed** (`SecurityHeaders` middleware) + test |
| S7 | Audit log could be edited or deleted through the model | Medium | **Fixed** (append-only) + test |
| S8 | Password change on the web did not revoke API tokens (a stolen phone stayed signed in) | Medium | **Fixed** (`User::updated` hook) + 2 tests |
| S9 | `ssl-manager.php` (unauthenticated installer) and `error_log` tracked in git and served from `public/` | High | **Untracked**; `.htaccess` blocks logs; delete on the server (**AP-02**) |
| S10 | `public/.htaccess` allowed directory listing and dotfiles | Medium | **Fixed** + test |
| S11 | Production `.env`: `APP_DEBUG=true`, `APP_ENV=local`, `LOG_LEVEL=debug` | High | Owner action (**AP-43**); `deploy-check` fails until fixed |
| — | SQL injection: every raw-SQL interpolation is a code constant or PDO-quoted; payload tests pass | — | No finding |
| — | CSRF on all state-changing web routes; API uses bearer tokens | — | No finding |
| — | API tokens stored as SHA-256; device-bound; expiry and idle limits; rate limits | — | No finding |
| — | `User` JSON hides password and remember token; nothing sensitive in `public/`; `.env`, logs and dumps git-ignored | — | No finding |

## 5. Performance

Demo database: MariaDB 10.11, business with **60,001 sales and 125,896 sale lines**. Measured with the `php artisan serve` development server (single process), `APP_DEBUG=false`, median of 3 runs. "Cold" means no cache.

| Request | Time |
|---|---|
| `/sales` page 1 and page 500, `/transaction`, `/ops/stock` | 35–46 ms |
| Global search | 78 ms |
| Document PDF (A4) | 90 ms |
| Reports this year: stock balances, cash flow / sales by customer / sales by product / sales summary / P&L | 41 ms / 29–129 ms / 530 ms / 914 ms / 977 ms |
| Exports: stock balances XLSX / sales-by-product CSV / sales-summary XLSX / sales-summary PDF / P&L PDF | 45 ms / 1.2 s / 1.6 s / 2.0 s / 2.3 s |
| API: products / sync first page / sales page 1 / sales page 300 (100 per page) | 24 / 45 / 194 / 248 ms |
| Dashboard data, this year: **cold / cached (database cache store)** | **3.1–3.4 s / 0.21 s** |
| Dashboard trend: cold / cached | 1.0 s / 0.75 s |

- Pagination uses `LIMIT` and `OFFSET`; page 500 costs the same as page 1.
- Report exports over 3,000 rows go to the database queue.
- The slowest cold dashboard queries are 0.1–0.36 s each, all business-scoped and indexed. The cold load is a sum of about 15 such aggregates, which the 10-minute analytics cache removes until data changes.
- No change was needed at current sizes; AP-44 proposes daily summaries for very large businesses.

## 6. Test results

| Suite | Result |
|---|---|
| SQLite (in memory) | 578 tests: 577 passed, 1 skipped (MySQL-only), 4,529 assertions |
| MariaDB 10.11 | 578 passed, 4,530 assertions |
| New in Phase 10 | `Release/EndToEndJourneyTest` (1 test, 87 assertions), `Release/SecurityReviewTest` (10), `Release/BackupRestoreTest` (6), `Release/DeployCheckTest` (4) |
| Browser | `scripts/browser-journey.cjs`: 16/16 PASS, 0 JS errors |
| Migration proof | reference schema and production copy: OK / OK |
| Restore drills | 3 databases VERIFIED |

The single skipped SQLite test is the MySQL-only analytics date-format test; it runs and passes on MariaDB.

## 7. Files

**New:**

- `app/Http/Middleware/SecurityHeaders.php`
- `app/Support/Html.php`
- `app/Services/Backup/{DatabaseBackup,DatabaseRestore}.php`
- `app/Console/Commands/{BackupDatabase,RestoreDatabase,DeployCheck}.php`
- `.env.production.example`
- `scripts/browser-journey.cjs`
- `tests/Feature/Release/*` (4 files)
- docs: `INSTALLATION`, `DEPLOYMENT`, `DATABASE_MIGRATION`, `BACKUP_AND_RECOVERY`, `USER_MANUAL`, `ADMIN_MANUAL`, `RELEASE_NOTES`, `KNOWN_LIMITATIONS`, `PHASE_10_REPORT`, `FINAL_COMPLETION_REPORT`

**Changed:**

- `bootstrap/app.php` (headers middleware)
- `public/.htaccess`, `.gitignore`
- `composer.lock` (dependency patches)
- `app/Models/AuditLog.php` (append-only)
- `app/Models/User.php` (token revocation on password change)
- `app/Http/Controllers/Api/V1/PasswordController.php`
- `config/mauzo.php` (backup)
- `routes/console.php` (backup schedule, heartbeat)
- `lang/sw/validation.php`, `lang/sw.json`
- views: `operations/stock/index`, `backend/sales/add`, `backend/purchase/add`, `backend/transaction/scan`, `reports/show`, `platform/dashboard`
- `tests/Pest.php` (`apiToken` helper)
- `README.md`, `docs/ARCHITECTURE.md`, `docs/APPROVALS_REQUIRED.md`, `docs/DEVELOPMENT_PROGRESS.md`, `docs/TEST_RESULTS.md`

**Removed from git, kept on disk:** `ssl-manager.php`, `public/ssl-manager.php`, `public/error_log`.

**Migrations:** none.

## 8. Remaining issues and next steps

See [KNOWN_LIMITATIONS.md](KNOWN_LIMITATIONS.md) and the approval items.

Before go-live:

- AP-43 (`.env`);
- AP-02 (delete `ssl-manager.php`);
- document root → `public/`;
- cron;
- AP-45 (off-site backups).

After go-live:

- AP-42 (Laravel 12);
- AP-04/05/06 (data-model hardening);
- AP-15 (payment gateway);
- AP-30 (TRA fiscalisation).
