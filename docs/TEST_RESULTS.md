# Mauzo24 — Automated Tests & Verification Results

> **Latest (Phase 10, release 1.0.0, 2026-12-02):** SQLite 577 passed, 1 skipped (578 tests, 4,529 assertions); MariaDB 10.11 578 passed (4,530 assertions). New suite `tests/Feature/Release` (21 tests) passes on both databases:
>
> - `EndToEndJourneyTest`: registration → subscription activation → second business and switching → role assignment → products → goods receipt and bill payment → POS and credit sales → customer payment → expense → invoice, receipt and PDF → dashboard = report = SQL totals → XLSX, PDF and CSV exports → API login and idempotent sale → notifications → Kiswahili and dark theme → isolation. 87 assertions.
> - `SecurityReviewTest`: stored and template-literal XSS, SQL injection payloads, CSRF, security headers, append-only audit, sensitive-data exposure, hashed tokens, token revocation on password change and no revocation on a hash upgrade.
> - `BackupRestoreTest`: round trip, tamper detection, refusals, retention, files and zip-slip, schedule.
> - `DeployCheckTest`.
>
> Outside the suite:
>
> - Browser journey `scripts/browser-journey.cjs` on the demo database (60,001 sales): 16/16 PASS, 0 JavaScript errors.
> - Migration proof on the supplied schema and on the production copy, both restored from Mauzo24 backups: PASS.
> - Restore drills on 3 databases: VERIFIED (per-table SHA-256; `CHECKSUM TABLE` identical).
> - Analytics totals equal raw SQL on 60,455 sales.
>
> See `PHASE_10_REPORT.md` §2–§6.
>
> Phase 9 (2026-12-02): SQLite 556 passed, 1 skipped; MariaDB 557 passed. API suite `tests/Feature/Api9`: 88 passed (1,392 assertions) on both databases. It covers authentication and the token lifecycle (invalid, expired, revoked and rotated tokens, devices, password reset), permission denial, cross-business attempts, mass assignment, error hygiene, rate limits and uploads. It also covers financial idempotency (replay, duplicate and concurrent requests, key reuse), validation and business-rule failures, pagination, search, sort and filters, incremental sync with tombstones, cursor expiry and conflicts, every read endpoint in English and Swahili, backward compatibility of the original endpoints, and the completeness of the OpenAPI document. Production-schema migration proof PASS (with rollback and re-apply). The end-to-end HTTP run on the demo database (60,001 sales) PASS. See `PHASE_09_REPORT.md` §8.
>
> Phase 8 (2026-12-01): SQLite 469 passed, 1 skipped; MariaDB 469 passed. UI and localization suites `tests/Feature/Ui`: 49 passed (305 assertions) on both databases — translation coverage (every `__()` key, placeholders, config label lists, validation files), Swahili and English rendering of all main screens and every report, preference persistence, theme before first paint, time zone / date / number formatting, global search isolation and permissions, business switcher. Production-schema migration proof PASS. Browser sweep (36 pages × phone / tablet / desktop × sw-dark / en-light / sw-system) PASS: no HTTP or JS errors, no horizontal overflow, no header overlap. See `PHASE_08_REPORT.md` §5 and §7.
>
> Phase 7 (2026-12-01): SQLite 425 passed, 1 skipped; MariaDB 426 passed. Reporting suite `tests/Feature/Reports7`: 14 passed on both databases (every one of the 50 reports exercised through screen, totals, KPIs, charts, streaming and every sort). Production-schema migration proof PASS. Browser check PASS. XLSX and CSV of 60,000 rows each peaked at 30 MB of memory. See `PHASE_07_REPORT.md` §8.
>
> Phase 6 (2026-12-01): SQLite 411 passed, 1 skipped; MariaDB 412 passed. Documents suite `tests/Feature/Documents6`: 14 passed (246 assertions) on both databases. Production-schema migration proof PASS. Browser check (quotation → invoice → payment → receipt, PDF, QR verification, mobile and dark) PASS. See `PHASE_06_REPORT.md` §6.
>
> Phase 5 (2026-12-01): SQLite 397 passed, 1 skipped; MariaDB 398 passed. Operations suite `tests/Feature/Operations5`: 44 passed on both databases. Production-schema migration proof PASS. Browser check (POS end-to-end, 30 pages, dark and mobile) PASS. See `PHASE_05_REPORT.md` §4.
>
> Phase 4 (2026-11-30): SQLite 347 passed, 1 skipped; MariaDB 348 passed. Analytics suite `tests/Feature/Analytics`: 26 passed. Production-schema migration proof PASS. See `PHASE_04_REPORT.md` §4.
>
> Phase 3: SQLite 321 passed, 1 skipped; MariaDB 322 passed (see `PHASE_03_REPORT.md` §3). The Phase 1 results follow below.

## Phase 1

## How to run

```bash
composer install
./vendor/bin/pest                              # in-memory SQLite (default, safe)
./vendor/bin/pest -c phpunit.mariadb.xml       # MariaDB/MySQL database named mauzo_test
```

Safety: `phpunit.xml` forces SQLite `:memory:`; `phpunit.mariadb.xml` forces `mauzo_test`. `tests/TestCase.php` refuses to migrate any database whose name is not `:memory:` or ends in `_test`/`testing`, *before* `RefreshDatabase` runs.

## Results (2026-11-30)

| Run | Environment | Result |
|---|---|---|
| Pest, SQLite | PHP 8.3.6, Laravel 11.28.1, SQLite in-memory | **133 tests, 446 assertions — all passed** (1 skipped: analytics uses MySQL-only functions) |
| Pest, MariaDB | MariaDB 10.11.14 (`mauzo_test`) | **133 tests, 447 assertions — all passed** (0 skipped) |
| Non-destructive migration proof | Reference dump + sample rows restored to a scratch DB, `scripts/verify-nondestructive-migration.sh` | **PASS** — `CHECKSUM TABLE` identical for all 37 legacy tables; every legacy `SHOW CREATE TABLE` line preserved; only additions: 30 `m24_*` indexes, `users.remember_token`, tables `business_user`, `audit_logs` |
| Schema fidelity | Fresh MariaDB built by migrations vs. dump (`information_schema`, 397 columns) | Identical except intentional `expenses.created_at` default and 5 redundant duplicate `id` indexes (see `DATABASE_COMPATIBILITY.md`) |
| Destructive-command guard | `migrate:rollback --force` on the production copy (APP_ENV=local) | Refused (`WARN This command is prohibited`, exit 1); tables intact |
| End-to-end HTTP | `php artisan serve` on the migrated production copy, DB sessions, curl | Login 302 → dashboard 200; abused pointer repaired at login (`tenancy.active_business_reset`); foreign switch 403 (`business.switch_denied`); `/sales` 200 |
| `php artisan route:list` | — | 141 routes (was: `ReflectionException`, so `route:cache` failed) |

Baseline for comparison: the original suite (Breeze defaults) ran **25 tests: 9 failed, 3 errors** — and, with the original `phpunit.xml`, would have executed `migrate:fresh` against the production database configured in `.env`.

## Coverage by requirement

| Requirement | Test file(s) |
|---|---|
| Authentication | `Feature/Auth/PhoneAuthenticationTest`, `RegistrationTest`, `PasswordResetTest`, `PasswordUpdateTest`, `PasswordConfirmationTest`, `Feature/ProfileTest` |
| Business switching | `Feature/Tenancy/BusinessSwitchingTest` |
| Tenant isolation | `Feature/Tenancy/TenantIsolationTest` (products, customers, bank accounts & transactions, wakala, assets, expenses, transactions, businesses, listings) |
| Ownership & permission checks | `Feature/Tenancy/PermissionsTest` (manager-only routes, role allow-list, owner protection, access-rights audit vs enforce, platform admin separation) |
| Existing sales & purchase operations | `Feature/Operations/SalesAndPurchasesTest`, `BankingAndWakalaTest` (legacy arithmetic asserted to the cent) |
| Data compatibility | `Unit/Legacy/LegacyCompatibilityTest`, `Feature/Database/CompatibilityAndMigrationSafetyTest` (backfill rules, id generation, read-only audit command) |
| Non-destructive migrations | `Feature/Database/CompatibilityAndMigrationSafetyTest` (all legacy tables/columns exist, `down()` never drops legacy tables, legacy migration idempotent, Phase-1 migrations reversible, destructive commands prohibited) |
| Screens still render | `Feature/PagesRenderTest` (22 owner screens, Worker/Worker2 dashboards, 7 filters, analytics on MariaDB, route list) |

## Full test list (SQLite run)

```
   PASS  Tests\Unit\Legacy\LegacyCompatibilityTest
  ✓ legacy money strings are parsed safely with ('1,250.50', 1250.5)
  ✓ legacy money strings are parsed safely with (' 1000 ', 1000.0)
  ✓ legacy money strings are parsed safely with ('TZS 2,000', 2000.0)
  ✓ legacy money strings are parsed safely with ('', 0.0)
  ✓ legacy money strings are parsed safely with (null, 0.0)
  ✓ legacy money strings are parsed safely with ('abc', 0.0)
  ✓ legacy money strings are parsed safely with (99, 99.0)
  ✓ legacy money strings are parsed safely with (12.345, 12.345)
  ✓ money cleanliness detection
  ✓ legacy string dates are parsed in the formats found in the code bas…
  ✓ legacy string dates are parsed in the formats found in the code bas…
  ✓ legacy string dates are parsed in the formats found in the code bas…
  ✓ legacy string dates are parsed in the formats found in the code bas…
  ✓ legacy string dates are parsed in the formats found in the code bas…
  ✓ legacy string dates are parsed in the formats found in the code bas…
  ✓ legacy string dates are parsed in the formats found in the code bas…
  ✓ transaction type aliases normalise
  ✓ status helpers understand the legacy typo
  ✓ document numbers keep the legacy format
   PASS  Tests\Feature\Auth\PasswordConfirmationTest
  ✓ confirm password screen can be rendered
  ✓ password can be confirmed
  ✓ password is not confirmed with invalid password
   PASS  Tests\Feature\Auth\PasswordResetTest
  ✓ reset password link screen can be rendered
  ✓ reset password link can be requested
  ✓ reset password screen can be rendered
  ✓ password can be reset with valid token
   PASS  Tests\Feature\Auth\PasswordUpdateTest
  ✓ password can be updated
  ✓ correct password must be provided to update password
   PASS  Tests\Feature\Auth\PhoneAuthenticationTest
  ✓ login screen can be rendered
  ✓ users authenticate with phone and password
  ✓ invalid password is rejected and audited
  ✓ login is throttled after repeated failures
  ✓ legacy md5 password hashes are accepted once and upgraded to bcrypt
  ✓ plain-text stored passwords are never accepted
  ✓ remember me works now that users has a remember_token column
  ✓ login repairs an active-business pointer the user is not authorised…
  ✓ users can logout
  ✓ password hashes are never serialised
   PASS  Tests\Feature\Auth\RegistrationTest
  ✓ registration screen can be rendered
  ✓ registration creates owner, business and membership atomically on a…
  ✓ duplicate phone numbers are rejected with a validation error, not a…
   PASS  Tests\Feature\Database\CompatibilityAndMigrationSafetyTest
  ✓ every table from the reference dump exists with the legacy columns
  ✓ rolling back the neutralised and legacy migrations never drops a ta…
  ✓ the legacy schema migration is idempotent
  ✓ the new Phase 1 migrations are reversible and only remove what they…
  ✓ destructive database commands are prohibited outside the testing en…
  ✓ membership backfill follows the documented trust rules
  ✓ business id generation avoids collisions with legacy identifiers
  ✓ data audit command runs read-only
   PASS  Tests\Feature\Operations\BankingAndWakalaTest
  ✓ deposit and withdrawal update the balance atomically
  ✓ over-withdrawal is refused and nothing is written
  ✓ negative amounts are rejected
  ✓ deleting a bank transaction reverses it (route used to crash)
  ✓ banking filter works (eager-loaded a non-existent relation before)
  ✓ wakala cash-in / cash-out and reversal
  ✓ wakala capital adjustment
   PASS  Tests\Feature\Operations\SalesAndPurchasesTest
  ✓ a sale records header, lines, profit and decrements stock (legacy a…
  ✓ a sale with a service line uses the dropdown rate split
  ✓ overselling is rejected and fully rolled back
  ✓ a purchase increments stock and value
  ✓ a purchase without items is a validation error, not a crash
  ✓ quick (easy) sale and purchase keep legacy behaviour
  ✓ scan store only accepts Income or Purchase as type
  ✓ scan purchase may exceed current stock (old code wrongly blocked it…
  ✓ editing a transaction normalises the legacy "Sales" type so it stay…
  ✓ deleting a transaction removes its lines
  ✓ deleting a line item recomputes the total
  ✓ database errors are not leaked to the user
  ✓ owner screens render with dataset "dashboard"
  ✓ owner screens render with dataset "dash2"
  ✓ owner screens render with dataset "sales"
  ✓ owner screens render with dataset "sales add"
  ✓ owner screens render with dataset "purchases"
  ✓ owner screens render with dataset "purchases add"
  ✓ owner screens render with dataset "transactions"
  ✓ owner screens render with dataset "scan"
  ✓ owner screens render with dataset "products"
  ✓ owner screens render with dataset "product add"
  ✓ owner screens render with dataset "expenses"
  ✓ owner screens render with dataset "expense add"
  ✓ owner screens render with dataset "banking"
  ✓ owner screens render with dataset "bank accounts"
  ✓ owner screens render with dataset "wakala"
  ✓ owner screens render with dataset "wakala agents"
  ✓ owner screens render with dataset "assets"
  ✓ owner screens render with dataset "customers"
  ✓ owner screens render with dataset "services"
  ✓ owner screens render with dataset "businesses"
  ✓ owner screens render with dataset "employees"
  ✓ owner screens render with dataset "employee add"
  ✓ worker and worker2 dashboards render with ('Worker')
  ✓ worker and worker2 dashboards render with ('Worker2')
  ✓ filters render with ('sales.filter')
  ✓ filters render with ('purchases.filter')
  ✓ filters render with ('transaction.filter')
  ✓ filters render with ('expense.filter')
  ✓ filters render with ('wakala.filter')
  ✓ filters render with ('asset.filter')
  ✓ filters render with ('dashboard.filter')
  ✓ expense filter by date uses the expdate column (was a non-existent…
  - analytics renders on MySQL/MariaDB → analytics uses MySQL DATE_FORM…
  ✓ route list compiles (route:cache was broken by a missing controller…
   PASS  Tests\Feature\ProfileTest
  ✓ profile page renders (delete form route was missing its id paramete…
  ✓ profile information can be updated without touching non-existent co…
  ✓ a business owner cannot delete their account and orphan their busin…
  ✓ an employee can delete their own account with the correct password
   PASS  Tests\Feature\Tenancy\BusinessSwitchingTest
  ✓ an owner can switch between their own businesses
  ✓ switching also works via POST
  ✓ a member (non-owner) can switch into a business they belong to
  ✓ users cannot switch into a business they do not own or belong to
  ✓ suspended memberships do not grant access
  ✓ workers cannot switch themselves into another business
  ✓ a user with no authorised business gets 403 on tenant pages
   PASS  Tests\Feature\Tenancy\PermissionsTest
  ✓ workers cannot manage employees
  ✓ owners create employees with default rights and membership
  ✓ owners cannot assign the platform admin role
  ✓ the business owner cannot be demoted or deleted through employee ma…
  ✓ employee management is limited to the current business
  ✓ access-rights routes now require authentication
  ✓ access rights run in audit mode by default (no behaviour change)
  ✓ access rights are enforced when MAUZO_ENFORCE_ACCESS_RIGHTS is on
  ✓ platform admin area is closed to business users
  ✓ platform admins get the admin area but no implicit tenant access
   PASS  Tests\Feature\Tenancy\TenantIsolationTest
  ✓ another business cannot sell (and decrement) our products
  ✓ another business customer id cannot be attached to our sale
  ✓ product pages are scoped
  ✓ customer details are scoped
  ✓ bank accounts and bank transactions are scoped
  ✓ wakala agents and transactions are scoped
  ✓ assets and expenses are scoped
  ✓ transactions are scoped
  ✓ only the owner can update or delete a business
  ✓ listings only show the active business data
OK, but some tests were skipped!
```
