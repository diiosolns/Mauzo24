# Mauzo24 — Development Progress

| Phase | Branch | Status | Report |
|---|---|---|---|
| 1 — Foundation & stabilization | `phase-01-foundation` (merged to `main`) | ✅ Complete | `PHASE_01_SUMMARY.md`, `SYSTEM_AUDIT.md` |
| 2 — Platform administration | `phase-02-platform` (pushed, merged to `main`) | ✅ Complete | `PHASE_02_REPORT.md` |
| 3 — Roles & permissions (RBAC) | `phase-03-access-control` (pushed, merged to `main`) | ✅ Complete | `PHASE_03_REPORT.md` |
| 4 — Business dashboard & analytics | `phase-04-business-analytics` (pushed, merged to `main`) | ✅ Complete | `PHASE_04_REPORT.md` |
| Fix — Layout overlap & system-wide theme | `fix-layout-and-global-theme` (merged to `main` at 5090542) | ✅ Complete | this file, section below |
| 5 — Business operations | `phase-05-business-operations` (pushed, merged to `main`) | ✅ Complete | `PHASE_05_REPORT.md` |
| 6 — Business documents | `phase-06-documents` (pushed, merged to `main`) | ✅ Complete | `PHASE_06_REPORT.md` |
| 7 — Reporting and exports | `phase-07-reporting` (pushed, merged to `main`) | ✅ Complete | `PHASE_07_REPORT.md` |
| 8 — UI, languages and themes | `phase-08-ui-localization` (pushed, merged to `main`) | ✅ Complete | `PHASE_08_REPORT.md` |
| 9 — REST API and mobile readiness | `phase-09-rest-api` (pushed, merged to `main`) | ✅ Complete | `PHASE_09_REPORT.md`, `api/README.md` |
| 10 — Quality assurance and deployment (release 1.0.0) | `phase-10-release` (committed locally, local tag `v1.0.0`; **not pushed**) | ✅ Complete (server actions pending: AP-43, AP-02, AP-45) | `PHASE_10_REPORT.md`, `FINAL_COMPLETION_REPORT.md` |
| Web — Marketing website | `frontend-marketing` (committed; not pushed) | ✅ Complete | this file, section below |

---

## AP-03 — Stock on delete (approved)

**Branch:** `ap03-stock-on-delete`. No migration.

- Deleting a whole sale or purchase was already handled by AP-24 (Phase 5): the document is cancelled and its stock and payments are reversed.
- Removing one line (`transactionitem.destroy`) still deleted the row without touching stock and forced `amountpaid = amounttotal`. It now goes through `App\Services\Operations\DocumentLineRemoval`:
  - stock is reversed through the stock ledger (reference `sale_line_removed` / `purchase_line_removed`);
  - totals and tax drop by the line;
  - payments above the new total are refunded through `DocumentPayments` (reverse, then re-issue the part that still applies), so account balances stay right;
  - the Paid / Pending flag follows, and an audit entry records old and new totals, stock and refund.
  - Guards: not the last line, not partly returned lines, not cancelled, rejected or return documents.
- Historic deletes made before Phase 1 cannot be reconstructed.

**Tests:** `LineRemovalStockTest` (6).

---

## Subscription expiry enforcement and payment reconciliation

**Branch:** `subscription-enforcement-reconciliation`.
**Migration:** `2027_05_01_000001_create_payment_statements_tables` (additive: `payment_statements`, `payment_statement_lines`).

What existed already: the lifecycle (trial → expired, active → grace → expired) run daily by `mauzo:subscriptions:process`; the `subscription` middleware (`off` / `warn` / `enforce`, read-only on `enforce`, HTTP 402 on the API); payment record / verify / reject / refund; manual reconcile of a payment to an invoice; the *Payment reconciliation* report.

Gaps found and fixed:

- **Expiry depended on the cron job.** If the scheduler stopped, an ended trial or paid period stayed usable. `SubscriptionService::refreshStatus()` now applies any due transition when the business's subscription is loaded (`FeatureGate`), with a row lock so parallel requests do not write it twice. The daily job uses the same code (`applyExpiry`), so events and notifications are identical, and a long-overdue paid subscription passes through grace to expired in one run.
- **Expired businesses could not pay.** On `enforce`, the read-only rule also blocked *choose a plan* and *submit payment*, so an expired business could never renew. These (and business switching, hiding the guide) are now always allowed (`EnsureSubscriptionAllows::ALWAYS_ALLOWED`).
- **No statement reconciliation.** New *Platform → Payments → Statements* (`StatementReconciler`, `PaymentStatementController`): upload a provider CSV, match lines to payments by reference and amount, link / record / ignore the rest, list pending payments missing from the statement, then confirm — verifying matched pending payments through `PaymentService::verify` and applying payments without an invoice to the oldest unpaid invoice. Duplicate references across statements are flagged and never counted twice.
- **Silent non-enforcement.** The default stays `warn` (unchanged behaviour), but the platform dashboard now shows how many expired or suspended businesses can still record sales while enforcement is not `enforce`.

**Tests:** `ExpiryAndStatementReconciliationTest` (6).

---

## Products, CSV imports, getting-started guide, billing payment details

**Branch:** `products-import-onboarding`.
**Migration:** `2027_04_15_000001_create_platform_payment_accounts_table` (additive: one table, plus the permission `payment_details.manage`).

- **Product categories page** (`/itemfamily`, previously a redirect):
  - categories only, with product counts and stock value;
  - add, and rename (products move with the category, recorded in the audit log);
  - delete is blocked while products use the category;
  - names used by older products but missing from the list can be added.
- **Products page** (`/product`):
  - products only, with search, category and product/service filters, and pagination;
  - stock value and low-stock figures;
  - Add, Import CSV, Categories and Barcodes actions.
  - The old `product.show` (a category list in disguise) now opens the product's stock card, or the filtered list for a category name.
- **CSV import** (`/imports/{products|sales|purchases}`):
  - template download, *Check file* (dry run) and *Import*;
  - all-or-nothing, with errors listed by line;
  - records go through `ProductCatalog`, `SaleService` and `PurchaseService` inside one transaction;
  - new categories, customers and suppliers are created;
  - accepts Excel files (BOM, `;`, Windows-1252, `1,500`, DD/MM/YYYY);
  - at most 2,000 rows and 2 MB per file;
  - permission per type (`inventory.adjust`, `sales.create`, `purchases.create`).
- **Getting started guide** on the dashboard (`App\Services\Onboarding\GettingStarted`):
  - 7 required steps and 1 optional, computed from real data;
  - for the owner or `settings.manage`, on new businesses only;
  - can be hidden (business setting `onboarding.dismissed`) and reopened with `?guide=1`.
- **Payment details** (Platform → Payment details):
  - Lipa Namba, mobile money numbers and bank accounts, managed by platform staff with `payment_details.manage`;
  - shown on the Billing page (with copy buttons) and on unpaid subscription invoices.

**Tests:** `CsvImportTest` (8) and `CatalogGuideAndPaymentDetailsTest` (5), plus the security review extended to the new pages. SQLite 613 (1 MySQL-only skip); MariaDB 613 passed.

**Browser check:**

- a new owner registers;
- the guide shows;
- a bad file is rejected with line numbers;
- 4 products are imported, then sales are imported;
- the guide advances to 4 of 7;
- Billing shows the Lipa Namba and the bank account.

---

## Marketing website (public pages, live pricing, contact form, WhatsApp)

**Branch:** `frontend-marketing` (from `main` e50d004).
**Migration:** `2027_04_01_000001_create_contact_messages_table` (additive: one table, plus the `messages.manage` permission sync).

### Pages

| Page | URL | Content |
|---|---|---|
| Home | `/` | Hero with a product picture drawn in HTML, the business types served, 9 feature cards, three feature spotlights, how it works, live pricing, articles, FAQ and a call to action |
| Pricing | `/pricing` | Plan cards with a monthly, quarterly or annual toggle and the savings, a comparison table, and pricing FAQ |
| About | `/aboutus` | Story, principles and the businesses served |
| Contact | `/contactus` | Contact form, plus direct channels |
| Support | `/support` | WhatsApp, phone and e-mail channels, plus the help-centre FAQ |
| Resources | `/blog`, `/blog/{slug}` | 3 articles, written in both English and Kiswahili |
| Sitemap | `/sitemap.xml` | All public pages |

Also:

- `/about` and `/contact` redirect to the existing URLs.
- `robots.txt` keeps search engines out of `/dashboard`, `/platform` and `/api`.

### How it works

- **Live pricing.** `App\Services\Marketing\PricingCatalog` reads the public, active plans and their active prices, features and limits from the billing tables. Prices changed under Platform → Plans & pricing appear on the website immediately. With no public plan, the page shows a contact prompt instead of prices.
- **Contact form.** Messages are stored in `contact_messages` and handled in the new inbox (Platform → Website messages). Spam protection: a hidden field, a minimum of 3 seconds on the page (an encrypted timestamp), and at most 5 submissions per 10 minutes. Platform staff with `messages.manage` (super admin, admin, support) are notified in the app and by e-mail. Each message is also e-mailed to `MAUZO_CONTACT_NOTIFY_EMAIL` if it is set, otherwise to the support e-mail.
- **Contact details.** They come from *Platform → Settings → Support contacts*: support e-mail, phone, WhatsApp number and address. The company name comes from the platform name. A field left blank there falls back to `config/marketing.php` (environment variables `MAUZO_CONTACT_*`; defaults +255 752 194092, diiosolns@gmail.com, Dar es Salaam, Tanzania). If no WhatsApp number is set, the support phone is used, and Tanzanian 07… numbers are converted to 2557… for `wa.me` links.
- **WhatsApp.** A floating button on every page opens `wa.me/255752194092` with a greeting in the visitor's language.
- **Design.** One stylesheet (`public/frontend/css/site.css`), one small script (`public/frontend/js/site.js`) and inline SVG icons. There are no external fonts, CDNs or trackers. The site is responsive (checked at 390 px and 1440 px), keyboard accessible, respects reduced motion, and includes SEO and Open Graph tags plus Organization structured data.
- **Languages.** All pages are in Kiswahili and English, with 283 new `sw.json` entries. A SW / EN switch sits in the header.

### Tests

- `tests/Feature/Marketing/MarketingSiteTest.php`: 10 tests covering the pages, both languages, pricing against the database, the contact form (storage, notifications, validation, spam guards, rate limit) and inbox permissions.
- Full suites: SQLite 589 (588 passed, 1 MySQL-only skip); MariaDB 589 passed.
- Browser checks on desktop and phone, in both languages:
  - no page errors and no horizontal scrolling;
  - the contact form sends, and the message appears in the platform inbox;
  - the billing toggle, the phone menu and the WhatsApp link work.

---

## Phase 10 — Quality assurance and deployment (release 1.0.0)

**Branch:** `phase-10-release` (from `main` c3eeb3d). **Migrations:** none. **Report:** `PHASE_10_REPORT.md`; overall `FINAL_COMPLETION_REPORT.md`.

### Completed features

- **Security hardening:**
  - 63 dependency patches within the existing constraints (Laravel 11.28 → 11.57.2, Symfony 7.4, Guzzle, CommonMark, Carbon, Monolog);
  - `SecurityHeaders` middleware;
  - `public/.htaccess` blocks dotfiles, logs, dumps and listings;
  - append-only audit log;
  - XSS fixes (template literals in the legacy sale and purchase forms, the scan page, `Js::from` on the stock page, report and platform labels);
  - API tokens revoked whenever the password changes (except the token making the change, and not on hash upgrades);
  - `ssl-manager.php` and `error_log` untracked;
  - `.gitignore` covers logs, dumps and backups.
- **Backup and restore:**
  - `mauzo:backup` (pure PHP, consistent snapshot, gzip, per-table SHA-256 manifest, `--with-files`, retention, `--list`);
  - `mauzo:backup:restore` (into a new database by default, verification, `--verify-only`, refusals, zip-slip-safe file restore);
  - nightly and weekly schedule.
- **Readiness:** `mauzo:deploy-check` (PHP, configuration, drivers, database, migrations, queue, folders, backups, cron heartbeat, web root) and `.env.production.example`.
- **End-to-end tests:** feature journey across every workflow, and the Playwright browser journey.
- **Documentation:** README, INSTALLATION, DEPLOYMENT, DATABASE_MIGRATION, BACKUP_AND_RECOVERY, USER_MANUAL, ADMIN_MANUAL, RELEASE_NOTES, KNOWN_LIMITATIONS, ARCHITECTURE §10–11, PHASE_10_REPORT, FINAL_COMPLETION_REPORT.

### Modified files

`PHASE_10_REPORT.md` §7.

### Test results

- SQLite: 578 tests, 577 passed, 1 skipped (MySQL-only).
- MariaDB: 578 passed.
- Browser journey: 16/16.
- Migration proof: OK on the supplied schema and on the production copy.
- Restore drills: VERIFIED.

### Remaining issues

- **AP-43** (urgent): production `.env` has `APP_DEBUG=true` and `APP_ENV=local`.
- **AP-02:** delete `ssl-manager.php` and `public/error_log` on the server.
- **AP-42:** upgrade to Laravel 12.
- **AP-44:** pre-computed summaries (optional).
- **AP-45:** off-server backup destination.
- `KNOWN_LIMITATIONS.md` L1–L22.

### Recommended next steps

1. Owner approves pushing `phase-10-release` and the `v1.0.0` tag, and merging to `main`.
2. Server: AP-43, AP-02, document root, cron. Back up, migrate, then run `mauzo:deploy-check` with no FAIL.
3. Restore drill on the server into a scratch database.
4. Laravel 12 upgrade (AP-42) as the first maintenance release.

---

## Phase 9 — REST API and mobile readiness

Full report: `PHASE_09_REPORT.md`. Developer guide: `api/README.md`; endpoint reference `api/ENDPOINTS.md`; `api/openapi.json`; Postman `api/mauzo24-api.postman_collection.json`.

### Completed features
- **Versioned API** `/api/v1` (107 endpoints) with Laravel Sanctum Bearer tokens. API Resources, Form Requests, one error envelope `{message, code, errors?}` with stable codes, and no traces.
- **Authentication:**
  - login with the same lockout, suspension and audit rules as the web (shared `LoginGuard`);
  - profile and preferences; logout, logout-all and token refresh (rotation);
  - token and device lists with revocation; device binding (`X-Device-Id`);
  - password reset by e-mail token and password change, both revoking other tokens;
  - 30-day expiry, idle revocation and a per-user cap.
- **Businesses:** membership list; per-token business selection or `X-Business-Id`, verified on every request without touching the web session.
- **Modules:**
  - business profile, dashboard KPIs and analytics, users, roles and permissions;
  - customers and suppliers (statements, payments), products, categories, inventory (stock, valuation, alerts, locations, adjustments, transfers, movements);
  - sales (POS rules, payments, cancel, returns), purchases (goods received, bill payments), expenses (approval, reversal, attachments), other income, cash and bank accounts (movements, transfers);
  - documents (quotations, proforma invoices, invoices, receipts: create, issue, convert, pay, void, PDF);
  - reports (JSON, exports), notifications, subscription, Wakala and production.
- **Safe retries:** `Idempotency-Key` required on all financial writes. Successes are replayed (`Idempotent-Replayed`); a reused key → 409, a request in progress → 409; refusals are not stored, so they can be retried.
- **Sync:**
  - incremental pull per entity (15 entities) with opaque cursors, a 5-second settling window and tombstones (web and API deletes);
  - `410` when a cursor is older than the retention; conflict detection (`expected_updated_at` → 409 with the current version);
  - device sync reports.
- **Security and limits:** rate limits (API, writes, sync, login); plan features (`403 feature_not_in_plan`) and the read-only subscription rule (`402`) in JSON; upload checks; audit of every sensitive operation.
- **Compatibility:** the original endpoints (`/me`, `/analytics`, `/sales`, `/products`, `/expenses`, `POST /customers`) keep their URLs, names and response shapes, and work with tokens or the web session.
- **Docs and maintenance:** `php artisan mauzo:api-docs` generates the OpenAPI 3.1 document, the Postman collection and the endpoint reference from the live routes. Nightly `mauzo:api-prune` removes expired tokens, idempotency records and old tombstones.

### Database migrations (additive, idempotent, reversible)
- `2027_03_01_000001_create_api_tables`:
  - new tables `personal_access_tokens` (+ device, business, IP), `api_devices`, `api_idempotency_records`, `sync_tombstones`;
  - `(businessid, updated_at, id)` indexes on nine synced tables.
  - No column of an existing table is changed.

### Modified / added files
- **New:**
  - routes and config: `routes/api.php`, `config/api.php`, `config/sanctum.php`;
  - controllers and middleware: `app/Http/Controllers/Api/V1/*` (24 controllers, plus a shared trait and a domain exception), `app/Http/Middleware/Api/{ApiContext,ApiBusiness,Idempotent}.php`;
  - requests and resources: `app/Http/Requests/Api/*`, `app/Http/Resources/Api/*`;
  - models: `app/Models/Api/{PersonalAccessToken,ApiDevice,SyncTombstone}.php`, `app/Models/Concerns/RecordsSyncTombstones.php`;
  - services: `app/Services/Api/TokenService.php`, `app/Services/Auth/LoginGuard.php`, `app/Services/Inventory/ProductCatalog.php`, `app/Services/Finance/ExpenseRecorder.php`, `app/Services/Specialized/WakalaRecorder.php`;
  - support: `app/Support/Api/{ApiResponse,ListQuery,ApiExceptionRenderer,ApiDocs}.php`;
  - commands: `app/Console/Commands/{GenerateApiDocs,PruneApiData}.php`;
  - tests and docs: `tests/Feature/Api9/*` (6 files), `docs/api/*`, `docs/PHASE_09_REPORT.md`.
- **Modified:**
  - `bootstrap/app.php` (API routing, stateful API, rate limits, middleware aliases, error rendering) and `app/Providers/AppServiceProvider.php` (rate limiters, token model);
  - `app/Services/Tenancy/BusinessContext.php` (`pinForRequest`), `app/Models/User.php` (`HasApiTokens`), 13 models (tombstone trait);
  - web controllers now using the shared services, with unchanged behaviour: `Auth/AuthenticatedSessionController`, `ProductController@store`, `ExpenseController@store`, `WakalaTransController@store`;
  - middleware answering JSON for API requests: `RequirePermission`, `EnsurePlanFeature`, `EnsureSubscriptionAllows`;
  - `routes/web.php` (original API routes moved to `routes/api.php`), `routes/console.php` (prune schedule), `lang/sw.json` (API messages), `composer.json/.lock` (+ laravel/sanctum 4.4 only), `tests/Pest.php` (API helpers).

### Test results (2026-12-02)
- SQLite: **556 passed, 1 skipped**. MariaDB: **557 passed**.
- Phase 9 suite `tests/Feature/Api9`: 88 tests, 1,392 assertions. Migration proof: PASS (including rollback and re-apply).
- End to end over real HTTP on the demo database (60,001 sales): PASS. A full sync of all sales takes 9 s.

### Remaining issues
- Role and employee management, business registration, subscription payments, document settings, and credit / delivery notes and statements remain web-only (the API reads them).
- No push notifications yet (AP-40). Password reset needs an e-mail address and SMTP (AP-28).
- The OpenAPI document gives request bodies as examples rather than full schemas.

### Recommended next steps
- Approve AP-39 and AP-40, and set `SANCTUM_STATEFUL_DOMAINS` (AP-41).
- Start the Flutter app from `api/openapi.json`; add FCM push and the remaining write endpoints as the app needs them.

---

## Phase 8 — UI, languages and themes

Full report: `PHASE_08_REPORT.md`.

### Completed features
- **Swahili (default) and English** through Laravel translation files.
  - `lang/sw.json` has 3,074 entries; `lang/sw/{validation,auth,passwords,pagination}.php` include a Swahili field-name map.
  - Covered: menus, dashboards, KPIs, forms, buttons, tables, filters, validation, flash and service messages, notifications, error pages, reports (screen, XLSX, PDF, CSV and e-mail, including queued exports), subscription and payment messages, and document names on screens.
  - Printed documents keep their own language.
- **Language switcher** in every top bar and a SW | EN pill on guest pages.
  - Saved per user (all devices); guests use the session.
  - Every `__()` key is covered by a test.
- **User preferences** (`/preferences`): language, theme (system / light / dark), time zone (default Africa/Dar_es_Salaam), date format and number format, plus a link to the notification preferences.
  - Timestamps are shown in the user's time zone. Screen numbers follow the chosen separators; form values, PDFs and exports stay machine-readable.
  - Currency remains the business currency (TZS by default).
- **Themes:** the choice is saved on the account and applied before first paint (no flicker). Charts, tables, dropdowns, modals, toasts and Select2 adapt.
- **Navigation:**
  - global search (products, customers and suppliers, sales, documents) — active business only and permission-filtered, with a `/` shortcut, keyboard support and a results page;
  - business switcher for every multi-business user;
  - Preferences in the profile menu; breadcrumbs and consistent page headers;
  - toasts, loading states on submit, empty-state partial, opt-in searchable selects (Select2);
  - skip link and focus outlines; translated confirmation dialogs;
  - 404 page in the user's language;
  - dummy footer links replaced with working ones.
- **Self-hosted jQuery 3.6.0 and Select2 4.0.13** (same versions, previously loaded from CDNs).

### Database migrations (additive, idempotent, reversible)
- `2027_02_01_000001_create_user_preferences_table`: new `user_preferences` table (one row per user). No existing table or column is changed.

### Modified / added files
- **New:**
  - `app/Support/{Prefs,TranslatedConfig,DocLabels}.php`, `app/Models/UserPreference.php`, `app/Http/Middleware/ApplyUserPreferences.php`.
  - `app/Http/Controllers/{PreferenceController,SearchController}.php`, `app/Services/Search/GlobalSearch.php`, `config/preferences.php`.
  - `lang/sw.json`, `lang/sw/*.php`.
  - `resources/views/{preferences/edit,search/index,partials/language-switcher,partials/ui-kit,partials/empty-state}.blade.php`.
  - `public/backend/vendor/{jquery,select2}/*`, `scripts/i18n/wrap-php-messages.php`.
  - `tests/Feature/Ui/{LocalizationTest,PreferencesAndNavigationTest}.php`, `docs/PHASE_08_REPORT.md`.
- **Modified:**
  - 164 Blade views (strings wrapped for translation; dates and numbers through the preferences; layouts gain the switchers, search, breadcrumbs and UI kit).
  - About 110 PHP files (messages wrapped in `__()`), `app/Support/Money.php` (user separators), `app/Models/Rbac/Role.php` (`label()`).
  - Report classes: P&L rows keyed internally, translated labels, translated "walk-in" label in SQL.
  - `app/Services/Analytics/AnalyticsFilter.php` (translated period label), `app/Http/Middleware/*` and controllers (translated `abort()` messages).
  - `routes/web.php` (preferences, theme, language, search, fallback), `bootstrap/app.php` (middleware), `config/app.php` (default locale `sw`), `.env.example`, `phpunit*.xml` (tests run in English).
  - `tests/Feature/Operations5/OperationsServicesTest.php` (clock pinned in a time-of-day-dependent test).

### Test results (2026-12-01)
- SQLite: **469 passed, 1 skipped**. MariaDB: **469 passed**.
- Phase 8 suite: `tests/Feature/Ui`, 49 tests. Migration proof: PASS.
- Browser sweep: 36 pages × 3 devices × (sw-dark, en-light, sw-system). No HTTP or JS errors, no horizontal overflow, no header overlap; interactive checks pass.
- Pint is clean on the new files; config, route and view caches build.

### Remaining issues
- A native-speaker review of the Swahili business terms is recommended (AP-37).
- English stored data and older audit texts are shown as stored.
- Unused DashLite demo pages were not translated.
- Locally typed times (`transdate`) are not time-zone converted (AP-36).

### Recommended next steps
- Review the translations, and confirm the Swahili default for existing users (AP-35).
- Mark more selects as searchable after checking each legacy page's script.
- Next phase as planned.

---

## Phase 7 — Reporting and exports

Full report: `PHASE_07_REPORT.md`.

### Completed features
- **Report directory** with 41 business reports and 9 platform reports:
  - sales (10), purchases & inventory (10), financial (11), customers/staff/other modules (10);
  - platform: registrations, revenue, collections, subscriptions, renewals, expired, payment reconciliation, user growth, audit.
- **Shared query framework** (`app/Reports`):
  - `ReportContext` holds filters, `ReportRunner` executes, `ReportRegistry` lists the reports.
  - Screen, XLSX, PDF, CSV and scheduled e-mails use the same filters and calculations.
  - Sales, cost and returns come from the Phase 4 analytics, so totals match the dashboard.
- **Report page:**
  - Predefined and custom periods; daily / weekly / monthly / annual grouping; category, status, party, employee, account, method, type and location filters; search; business selector.
  - KPI cards, charts, sortable and paginated tables, totals over all rows.
  - Management-report notes; P&L never treats purchases as cost of sales.
- **XLSX** (OpenSpout, streaming): Summary and Detail sheets, typed currency / percent / date cells, subtotals, totals, filters, branding, page numbers.
- **PDF** (dompdf): logo, organisation, period, filters, KPIs, totals, page numbers, generated by and at, orientation per report.
- **CSV:** formula-safe.
- **Export handling:**
  - Small exports run immediately; large ones go through the **database queue** (a short-lived worker is started by the scheduler, for cPanel).
  - Protected private files, export history, 7-day expiry with nightly clean-up, audit log.
- **Scheduled e-mailed reports:** daily / weekly / monthly, relative periods, re-checked permissions, auto-disabled when the owner loses access.
- **Permissions:** `reports.schedule` and `reports.audit` are new; each report also requires its module permission.

### Database migrations (additive, idempotent, reversible)
- `2027_01_20_000001_create_reporting_tables`: `report_exports`, `report_schedules` and indexes; syncs the permission catalog.

### Modified / added files
- **New:**
  - Framework and reports: `app/Reports/{Column,ReportContext,Report,BusinessReport,ReportRegistry,ReportRunner}.php`, `app/Reports/{Sales,Inventory,Finance,Other,Platform}/*` (50 reports), `app/Reports/Export/{ExportHeader,XlsxExporter,PdfExporter,CsvExporter}.php`.
  - Services, jobs and commands: `app/Services/Reports/{ReportExportService,ReportScheduleService}.php`, `app/Jobs/GenerateReportExport.php`, `app/Mail/ReportMail.php`, `app/Console/Commands/{RunReportSchedules,PruneReportExports}.php`.
  - Models and controllers: `app/Models/Reports/{ReportExport,ReportSchedule}.php`, `app/Http/Controllers/Reports/{ReportController,RendersReports}.php`.
  - Config, views, tests and docs: `config/reports.php`, `resources/views/reports/**`, `tests/Feature/Reports7/*`, `docs/PHASE_07_REPORT.md`.
- **Modified:**
  - Platform reporting: `app/Http/Controllers/Platform/ReportController.php` (now on the shared framework; legacy CSV route kept).
  - Shared code: `app/Support/Platform/DateBucket.php` (year grain), `app/Services/Analytics/BusinessAnalytics.php` (shared SQL helpers made public), `app/Services/Purchases/PurchaseService.php` (receipt timestamp).
  - Routes, config and dependencies: `routes/web.php`, `routes/console.php` (schedules + queue worker), `config/rbac.php`, `composer.json/.lock` (+ openspout/openspout).
  - Views: `resources/views/backend/layout/header.blade.php` (Reporting menu); removed `resources/views/platform/reports/{index,show}.blade.php` (replaced by the shared views).

### Test results (2026-12-01)
- SQLite: **425 passed, 1 skipped**. MariaDB: **426 passed**.
- Phase 7 suite: 14 tests. Migration proof: PASS.
- Browser check: PASS, no JS or HTTP errors.
- **Measured on 60,019 sales:**

| Measure | Result |
|---|---|
| XLSX, 60,000 rows | 30 MB peak memory |
| CSV, 60,000 rows | 30 MB peak memory |
| PDF | 500-row cap |
| Report pages, one month | under 1 s |

### Remaining issues
- **Slow large ranges:** large date ranges on very large businesses are slow until AP-21 (charset conversion).
- **Excel logo:** no logo in XLSX (library limitation).
- **PDF row cap:** PDFs are capped at 500 rows (Excel and CSV are complete).
- **No balance sheet** (not supported by the data).
- **Snapshot stock reports:** stock reports reflect current stock only (AP-22).

### Recommended next steps
- Approve AP-32 (OpenSpout) and AP-21 (charset).
- Confirm the scheduler cron and SMTP on cPanel.
- Next: historical stock snapshots, a VAT worksheet, saved report views.

---

## Phase 6 — Business documents

Full report: `PHASE_06_REPORT.md`.

### Completed features
- **Documents:** quotations, proforma invoices, invoices, sales receipts, payment receipts, credit notes (price adjustment or goods return), delivery notes (partial), customer statements, supplier purchase orders.
- **Lifecycle:**
  - Create, save as draft, preview, edit the draft, issue (number + frozen snapshot with SHA-256 hash), PDF, print, email, WhatsApp, secure link.
  - Duplicate, cancel or void (with reversals through Phase 5 services); convert quotation → proforma → invoice.
  - Record invoice payments → payment receipts with allocations; credit notes need `sales.refund`.
- **Reuse of existing records:**
  - Invoices post sales via `SaleService`; receipts link `transaction_payments`.
  - Credit notes are Return transactions; purchase orders reuse `purchase_orders`.
  - Documents can be generated for existing sales and payments.
- **Customisation** per business: name, logo, address, phone/email, TIN/VRN, bank and mobile-money details, numbering (prefix, digits, next number, yearly reset), currency (TZS default), payment terms, terms, footer, signatory + signature image, language (English / Kiswahili), templates (Classic / Modern A4, thermal 80 / 58 mm, custom colour variants).
- **Calculations:** server-side via `SalePricing` (line and invoice discounts, configurable tax, totals, partial payments, balances, due dates, payment status).
- **Tanzania:**
  - Default currency TZS; Kiswahili labels.
  - "Not a TRA fiscal receipt" note on invoices and receipts.
  - `Fiscalizer` interface (default `NullFiscalizer`) ready for an authorised EFD / VFD integration.
- **Sharing:**
  - QR code → public verification page (with tamper check).
  - Time-limited signed PDF links; email with attachment; WhatsApp `wa.me` links.
  - Delivery, event and audit history.
- **Integration:** "Documents" sidebar menu; links from the sale page (invoice / receipt / credit note / delivery note, receipts for payments), the purchase order page and the customer statement page.

### Database migrations (additive, idempotent, reversible)
- `2027_01_05_000001_create_business_documents_tables`:
  - New tables: `document_sequences`, `document_templates`, `documents`, `document_lines`, `document_relations`, `document_events`, `payment_allocations`, `document_deliveries`.
  - Seeds 4 system templates and syncs the permission catalog.
  - No legacy changes.

### Modified / added files
- **New:**
  - Config and contracts: `config/documents.php`, `app/Contracts/Documents/Fiscalizer.php`.
  - Services: `app/Services/Documents/{DocumentService,SourceDocuments,DocumentNumberer,DocumentPayload,DocumentRenderer,DocumentBranding}.php`, `app/Services/Documents/Fiscal/{FiscalResult,NullFiscalizer}.php`, `app/Services/Sales/CustomerStatement.php`.
  - Models: `app/Models/Documents/*` (8 models).
  - Controllers and mail: `app/Http/Controllers/Documents/{DocumentController,DocumentSettingsController,PublicDocumentController}.php`, `app/Mail/DocumentMail.php`.
  - Views and tests: `resources/views/documents/**` (index, form, show, settings, render/a4, render/thermal, public/verify, mail, partials), `tests/Feature/Documents6/*`, `docs/PHASE_06_REPORT.md`, `storage/fonts/.gitignore`.
- **Modified:**
  - Dependencies: `composer.json` / `composer.lock` (+ dompdf/dompdf, chillerlan/php-qrcode).
  - Config and routes: `config/operations.php` (documents.* defaults), `config/rbac.php` (6 permissions, role and legacy mappings), `routes/web.php` (31 document routes + 2 public routes).
  - Services: `app/Services/Sales/SaleService.php` (createAdjustment, applyCredit, cancelCredit, creditedAmount), `app/Providers/AppServiceProvider.php` (Fiscalizer binding).
  - Controllers: `app/Http/Controllers/Operations/{CustomerAccountController,SaleDocumentController}.php`.
  - Views: `resources/views/backend/layout/header.blade.php`, `resources/views/operations/{sales/show,purchases/order-show,customers/statement}.blade.php`.
  - Tests: `tests/Feature/Rbac/CatalogAndLegacyCompatibilityTest.php` (cashier permissions).

### Test results (2026-12-01)
- SQLite: **411 passed, 1 skipped**. MariaDB: **412 passed**.
- Phase 6 suite: 14 tests, 246 assertions.
- Production-schema migration proof: **PASS**.
- Browser check: quotation → invoice → payment → receipt end to end; PDF and verification work; no overlap or horizontal scroll; dark mode and mobile checked; no JS errors.

### Remaining issues
- No real TRA EFD / VFD driver (interface only).
- SMTP must be configured for email in production.
- Analytics do not convert currencies.
- Credit-note approval is permission-based (no request queue).
- No scheduled statements.
- Approvals needed: AP-28 to AP-31.

### Recommended next steps
- Approve the new dependencies and SMTP.
- Fill in Document settings (logo, TIN/VRN, payment details).
- Next phase: reporting (VAT, ageing, scheduled statements) and an authorised VFD integration.

---

## Phase 5 — Business operations

Full report: `PHASE_05_REPORT.md`.

### Completed features
- **Sales:**
  - POS with barcode/camera scan, product search and cart; cash, credit and partial sales; split payments across 5 methods into cash/bank/mobile-money accounts.
  - Line and invoice discounts; configurable tax (inclusive/exclusive, per-product exemption).
  - Credit-limit and discount approval (Pending → approve/reject).
  - Cancellation with stock and payment reversal; partial or full returns (refund or customer credit, optional restock); exchanges.
  - Printable receipts; sale page with history.
- **Customers:** balances, credit limits, discount rate, payment terms, payment allocation to the oldest invoices, statements.
- **Purchases:** supplier profiles and history; purchase orders (optional approval); goods receipts with partial deliveries, batches and expiry; supplier bills; bill and supplier payments; purchase returns; bill cancellation; payables.
- **Inventory:**
  - Immutable movement ledger with weighted-average cost; opening balances.
  - Adjustments (damaged, expired, in/out); multiple locations and transfers.
  - Optional batch/expiry with FEFO; stock counts (reconciliation).
  - Valuation; low/out-of-stock/expiry alerts; barcodes; units and variants.
- **Expenses:** payment account, receipt attachments, reversal (replaces delete), recurring expenses (daily scheduler plus a Run-now button).
- **Other income:** categories, entries into accounts, reversal.
- **Banking:** cash, bank and mobile-money accounts with opening balances; cash in/out; transfers; reconciliation; account statements; cash-flow report.
- **Specialised modules:**
  - Assets: depreciation, revaluation, disposal.
  - Production: recipes, runs that consume materials at cost, cancellation.
  - Electricity: meters, token purchases posted as expenses.
  - Wakala: commission/reference, summary report, reversal.
- **Integrity:**
  - DB transactions with row locks; idempotency keys; immutable stock and account ledgers with idempotent reversals.
  - `user_id` on every posting; audit log entries.
  - Negative stock blocked unless enabled.
  - Statuses: Closed, Pending, Cancelled, Rejected, Reversed, Return.
  - The `countable()` scope keeps legacy lists, exports, API and dashboard consistent.
- **Settings page** for tax, stock, approval and receipt options. 12 new permissions; role defaults updated.

### Database migrations (additive, idempotent, reversible)
- `2026_12_25_000001_create_business_operations_tables`:
  - 18 new tables; nullable columns on 12 legacy tables; `m24_*` indexes.
  - Seeds the default location, opening stock movements and the permission catalog.

### Modified / added files
- **New:**
  - Services: `app/Services/{Inventory/StockLedger,InventoryOperations,InsufficientStock}`, `app/Services/Finance/{AccountLedger,DocumentPayments,ExpenseOperations,IncomeService,BankingOperations}`, `app/Services/Sales/{SalePricing,SaleService}`, `app/Services/Purchases/PurchaseService`, `app/Services/Specialized/{AssetService,ProductionService,ElectricityService}`, `app/Services/Operations/{BusinessSettings,DocumentNumbers,Idempotency}`.
  - Support and models: `app/Support/Operations/DocumentStatus`, `app/Models/Operations/*` (15 models), `app/Models/{Production,ProductionDetail,Ratio}`.
  - Controllers, commands and config: `app/Http/Controllers/Operations/*` (19 controllers plus the `Concerns` trait), `app/Console/Commands/PostRecurringExpenses`, `config/operations.php`.
  - Views and tests: `resources/views/operations/**`, `tests/Feature/Operations5/*`, `docs/PHASE_05_REPORT.md`.
- **Modified:**
  - Routes and config: `routes/web.php` (95 `ops.*` routes), `routes/console.php`, `config/rbac.php`, `config/analytics.php`.
  - `app/Providers/AppServiceProvider.php`, `app/Services/Analytics/BusinessAnalytics.php`, `app/Services/Inventory/StockService.php`, `app/Support/Money.php`.
  - Legacy controllers (Transaction, Purchase, Expense, BankTrans, WakalaTrans, Product, Dashboard, BusinessExport, Api/Sales, Api/Expense) and `ExpenseRequest`.
  - Legacy models (Transaction, TransactionDetail, Product, Customer, Expense, BankInfo, BankTrans, WakalaTrans, Asset, ElectricityExpense).
  - Sidebar `backend/layout/header`; expense add/edit/index; product add/edit; asset index; transaction show.
  - Three existing tests updated for delete → reversal.

### Test results (2026-12-01)
- SQLite: **397 passed, 1 skipped**. MariaDB: **398 passed**.
- Phase 5 suite: 44 tests.
- Production-schema migration proof: **PASS**.
- Browser check: POS end-to-end; 30 pages return 200 with no overlap or horizontal scroll; dark mode and mobile verified.

### Remaining issues
- Loyalty points not implemented (optional).
- Quick sales still have no payment method (AP-23).
- Older sales have no per-payment rows (legacy `amountpaid` is still used).
- Money column types unchanged (AP-04).
- Approvals needed: AP-24 to AP-27.

### Recommended next steps
- Approve AP-24 to AP-27.
- Add the scheduler cron on cPanel.
- Run the migration proof on a fresh backup before deploying.
- Brief staff that Delete now means Cancel/Reverse.
- Next phase: reporting (VAT, ageing, stock ageing), loyalty, ESC/POS printing.

---

## Fix release — header overlap, system-wide light/dark theme, broken pages

### Problems found
- **Content under the top bar.** A browser sweep of every page at desktop and phone widths found that all pages built on `layouts.business` slid under the fixed header:
  - dashboard
  - billing
  - notifications and notification preferences
  - roles (list, new role, history)
  - exports

  The theme reserves space only with `.nk-header-fixed + .nk-content` (immediate sibling), and that layout placed a `<style>` block between the two elements.
- **Dark theme on the dashboard only.** It existed solely inside the Phase 4 dashboard.
- **Broken pages (HTTP 500).**
  - `/customer/add`, `/dropdown/add` and `/service/add` routed to controller methods that did not exist; the dashboard's "Add customer" quick action used one of them.
  - My Profile, forgot / reset / confirm password and verify e-mail used the Breeze layouts, which require Vite-built assets that are never built on the server.
- **JavaScript errors** on six legacy pages: leftover template demo chart scripts drew into commented-out canvases.

### Fixes
- **Layout.**
  - The business layout keeps `.nk-content` directly after the header.
  - `mauzo-theme.css` adds a sibling-agnostic rule (`.nk-header-fixed ~ .nk-content`), so the overlap cannot come back.
  - It also adds `scroll-padding-top`, so anchors scroll into view below the header.
- **System-wide theme** (Auto / Light / Dark).
  - New partials `partials/theme-head` (stylesheet, plus a before-paint script, so pages never flash), `partials/theme-toggle` and `partials/theme-script`.
  - Included in every layout: the legacy backend header and footer, the business layout, the platform admin layout, the public site, and the login, register, access-reset and auth pages.
  - The switcher sits in the top bar (a floating button on sign-in pages) and in My Profile → Appearance.
  - "Auto" follows the device. The choice is remembered per browser and synced across open tabs.
  - `public/backend/assets/css/mauzo-theme.css` (static, cPanel-safe) covers dark styles for page chrome, typography, cards, tables (including the DataTables plugin), forms, select2, Choices.js, modals, dropdowns, offcanvas, tabs, pagination, alerts, badges, the theme's twelve "soft" colours and the QR scanner.
  - Chart.js colours follow the theme; the Phase 4 dashboard uses the shared theme and redraws its charts when it changes.
- **Add links:** `create()` redirects to the list with `?add=1`, and a small shared helper opens that page's add modal.
- **Breeze pages** rebuilt on the theme, with the same routes, fields and validation error bags:
  - `layouts/guest` and `layouts/app`;
  - the forgot, reset and confirm password and verify e-mail views;
  - **My Profile**: details, password, appearance and delete account. It uses the platform layout for platform staff and the business layout otherwise.
  - The unused Laravel `welcome` view was removed.
- **Removed** the dead demo chart scripts from customer, wakala, business, dropdown and banking pages and the public footer.

### Files
- **New:**
  - `public/backend/assets/css/mauzo-theme.css`
  - `resources/views/partials/theme-head|theme-toggle|theme-script|page-helpers.blade.php`
  - `tests/Feature/Ui/LayoutAndThemeTest.php`
- **Modified:**
  - `backend/layout/header|footer`, `layouts/business|app|guest`, `platform/layouts/app`, `frontend/header|footer`
  - `auth/login|register|access-reset|forgot-password|reset-password|confirm-password|verify-email`
  - `profile/edit` (partials folded in), the analytics dashboard (uses the global theme)
  - six legacy views (demo scripts removed)
  - `CustomerController`, `DropdownController`, `ProfileController`
- **Removed:** `welcome.blade.php`, `profile/partials/*`.
- **No database changes.**

### Verification (2026-11-30)
- **Browser sweep** of every GET page (business owner and platform owner), at 1366 px and 390 px:
  - 0 pages with content under the header;
  - 0 HTTP 500s.
- **Dark-mode scan** of 25 business and platform pages, which looks for light patches and unreadable text: clean.
- **Screenshots** of the dashboard, sales, profile, login, platform dashboard and scan-to-sell checked in both themes.
- **Toggle:** cycles Auto → Light → Dark and persists across pages; the `/customer/add` link opens the add modal.
- **Tests:**
  - SQLite **353 passed, 1 skipped**; MariaDB **354 passed**.
  - New: `tests/Feature/Ui` (6 tests) — no `@vite` in any view, the theme is present in every layout, header adjacency, add links, profile for both user types, auth pages.
  - Route, config and view caches build.

### Remaining
- Theme images (logos, avatars) are still missing from the repository (AP-16); the broken-image placeholders are visible in both themes.
- The theme choice is stored per browser, not per account.

---

## Phase 4 — Business dashboard and analytics

Full details, including every KPI definition: `docs/PHASE_04_REPORT.md`.

### Completed features
- **New owner/manager dashboard** (`analytics.view`); role dashboards are kept for other users. It shows:
  - Revenue & cash: total sales, other income, cash received, average transaction value.
  - Costs & profit: purchases, operating expenses, gross profit, estimated operating profit.
  - Balances, stock & customers: owed by customers, owed to suppliers, inventory value, low-stock products, customers.
  - Sales growth vs the previous period.
- **Correct accounting.**
  - Profit uses the cost of goods sold captured at sale (average stock cost); purchases are never subtracted from sales.
  - Revenue, cash, income, costs and profit are clearly separated.
  - Cancelled and reversed rows are excluded; headers and lines are never double-counted.
- **Charts:**
  - daily, weekly and monthly sales trend;
  - sales vs expenses; revenue vs gross profit; income & expenditure;
  - top products; top customers; sales by category; payment methods;
  - inventory movement; receivables aging; business comparison.
- **Filters:** period presets, custom range, business, category, customer, transaction type and payment status. Every card, chart and list uses the same filter object.
- **Insights:** low stock, overdue invoices, unusual expense increases, declining sales, best products, slow-moving stock, recent activity and upcoming obligations.
- **UI:**
  - KPI cards with icons and definitions; interactive charts with tooltips;
  - advanced filters modal; filter chips;
  - recent transactions table; quick actions;
  - currency formatting; loading and empty states;
  - light/dark/auto theme; responsive layout.
- **Data capture:** payment method on sales and purchases; reorder level on products.
- **Access:** section-level permissions; plan gating of charts; JSON endpoints and `GET /api/v1/analytics` with identical rules.
- **Performance:** a cache keyed on a data version (always fresh after changes), memoised shared scans, and new indexes.

### Database migrations (additive, idempotent, reversible)
- `2026_12_20_000001_add_business_analytics_support.php`:
  - nullable `transactions.payment_method` and `product.reorder_level`;
  - 6 indexes;
  - legacy zero-date safe.

### Modified / added files
- **New:**
  - `app/Services/Analytics/*` (`AnalyticsFilter`, `BusinessAnalytics`, `BusinessInsights`, `DashboardData`, `DataVersion`)
  - `app/Support/Money.php`, `config/analytics.php`
  - `app/Http/Controllers/BusinessDashboardController.php`, `Api/AnalyticsController.php`
  - `resources/views/backend/analytics/*` (dashboard, KPI, empty, styles, filters modal, scripts)
  - `resources/views/backend/partials/payment-method.blade.php`
  - `tests/Feature/Analytics/*` (4 files, 26 tests)
- **Modified:**
  - `DashboardController` (analytics users → new dashboard)
  - `TransactionController`, `PurchaseController`, `ProductController`
  - sale and purchase requests (`payment_method`)
  - `Transaction` and `Product` models
  - `DateBucket` (weekly buckets), `AppServiceProvider`, `routes/web.php`
  - sale, purchase, scan, edit and product views
  - Phase 3 RBAC migration test (DDL isolation)

### Test results (2026-11-30)
- SQLite: **347 passed, 1 skipped**. MariaDB: **348 passed**. Analytics tests: 26 passed on both.
- Production-schema migration proof: **PASS**.
- Caches build (245 routes).
- Browser check: all charts, filters, dark mode and mobile OK, with no JS errors.
- Performance with 60,000 sales: cold 1.2–3.7 s on this container; cached 150–270 ms.

### Remaining issues
- Charset mismatch between `transactions` and `trans_detail` slows joins on very large histories (AP-21).
- No historical stock valuation (AP-22).
- Payment methods are missing on older sales and quick sales (AP-23).

### Recommended next steps
1. Review and merge `phase-04-business-analytics`, then run `php artisan migrate`.
2. Approve the charset unification for large tenants.
3. Next phase: a reports module (P&L, stock valuation, aging statements with export) on the analytics services.

---

## Phase 3 — Roles and permissions (RBAC)

Full details: `docs/PHASE_03_REPORT.md`.

### Completed features
- **Separate catalogs:**
  - Business: 44 permissions in 10 modules, including banking, wakala, assets and production.
  - Platform: 20 permissions.
  - Both defined in `config/rbac.php` and synced to the database.
- **System roles:**
  - Platform: Owner, Administrator, Support Officer, Finance Officer, Read Only Auditor.
  - Business: Owner, Administrator, Manager, Sales Officer / Cashier, Inventory Officer, Accountant, Purchasing Officer, Read Only User.
- **Custom roles for businesses and the platform:**
  - Create, edit, copy, enable/disable, delete.
  - Searchable, grouped permission matrix.
  - Change history.
- **Per-business role assignments:** the same user can have different roles in different businesses.
- **Effective-permissions screen:** for each permission, shows which role grants it.
- **Legacy compatibility:**
  - `users.role` and `access_rights` are preserved and mapped to granular permissions.
  - Legacy audit mode is kept.
  - Optional conversion command `mauzo:rbac-convert-legacy`.
- **Enforcement** through the `permission` middleware on every tenant route, type-specific controller checks, Blade gates (navigation and buttons hidden), the `RoleManager` service rules and the JSON API (`/api/v1`) with identical checks.
- **Anti-escalation:**
  - Subset rule.
  - No self-changes.
  - Owner-only Business Owner role.
  - The owner is immutable.
  - Cross-business 404s.
  - More-powerful colleagues are protected.
  - Owner positions are owner-only.
  - Blocked attempts are audited.
- **Platform administrators** get no business transaction access.
- **New real features:**
  - Expense approval workflow (`expenses.approve`).
  - CSV exports (`reports.export`).
  - Dashboard-less users land on their first permitted page.
  - Dead template links in the sidebar replaced.

### Database migrations (additive, reversible, idempotent)
- `2026_12_15_000001_create_rbac_tables.php`: `permissions`, `roles`, `permission_role`, `business_role_assignments`, `rbac_managed_users`, `permission_changes`, plus catalog sync. No existing table or column is changed.

### Modified / added files
- **Config:** `config/rbac.php`.
- **Models:** `app/Models/Rbac/*`.
- **Services:** `app/Services/Rbac/*` (`PermissionCatalog`, `BusinessAuthorizer`, `EffectivePermissions`, `LegacyPermissionMapper`, `RoleManager`).
- **Middleware:**
  - New: `RequirePermission`, `ForceJsonResponse`.
  - Removed (replaced by `permission`): `EnsureBusinessManager`, `CheckModuleAccess`, `Services/Tenancy/AccessRights`.
- **Controllers:**
  - New: `RoleController`, `Platform/RoleController`, `Concerns/ManagesRoles`, `EmployeeAccessController`, `BusinessExportController`, `Api/*`.
  - Updated: `Controller`, `TransactionController`, `TransactionDetailController`, `CustomerController`, `ExpenseController`, `EmployeeController`, `DashboardController`, `AccessRightController`, `Platform/UserController`.
- **Other app code:** `PlatformAccess` (DB-backed abilities, custom roles, subset rule), `BusinessContext`, `ResolveBusinessContext`, `AppServiceProvider` (gates), `bootstrap/app.php`, `routes/web.php`.
- **Views:**
  - New: `rbac/*`, `exports/index`.
  - Updated: sidebar `backend/layout/header`, `employee/add`, `employee/show`, `expense/index`, platform layout and users.
- **Commands:** `mauzo:rbac-sync`, `mauzo:rbac-convert-legacy`.
- **Tests:** `tests/Feature/Rbac/*` (8 files, 51 tests), new helpers in `tests/Pest.php`.
- **Scripts:** `scripts/verify-nondestructive-migration.sh` (knows the new tables).

### Test results (2026-11-30)
- SQLite: **321 passed, 1 skipped** (the MariaDB-only test). MariaDB 10.11: **322 passed**.
- Phase 3 tests: 51 passed, covering privilege escalation, cross-business access, missing permissions, role revocation and legacy compatibility.
- Production-schema migration proof: **PASS**.
- Legacy conversion on a production copy: identical permissions, and the command is idempotent.
- Route, config and view caches build (241 routes).
- Browser check of the roles UI, matrix, assignment and the restricted sidebar: OK, with no mobile overflow.

### Defect found and fixed in Phase 3
- Revoking a user's last role fell back to their (broader) legacy rights. This is now prevented by `rbac_managed_users`.

### Remaining issues
- Legacy employees stay in audit mode until `MAUZO_ENFORCE_ACCESS_RIGHTS=true` (AP-18).
- Production screens are not built yet; `production.*` permissions are reserved (AP-19).
- The API is session-based. Token auth (Sanctum) needs approval for a new dependency.

### Recommended next steps
1. Review and merge `phase-03-access-control`, then run `php artisan migrate`.
2. Run `mauzo:rbac-convert-legacy --dry-run`, review the result, convert, then enable enforcement.
3. Phase 4: production module screens, token API, role-specific dashboards.

---

## Phase 2 — Platform administration

### Completed features

**Platform access & security**
- Separate platform role model (`platform_user_roles`): `super_admin` (platform owner), `admin`, `finance`, `support`, each mapped to abilities in `config/platform.php`. Legacy `users.role = admin` is treated as `super_admin`.
- `/platform/*` behind `auth` + `platform` middleware; every route also checks a specific ability. Business owners and workers always get 403 (tested for all 14 platform pages).
- Platform roles give **no** access to any business's transactional screens or records; business pages on the platform show aggregate counts only.
- Only a platform owner can grant/revoke the platform-owner role; the last platform owner can't be revoked or suspended.
- Suspended accounts are logged out on their next request and can't sign in; suspended/archived businesses are blocked for their members (with fallback to another operational business).

**1. Platform dashboard**
- 8 KPI cards: businesses (active, suspended, expired), users, active/trial/inactive/pending subscriptions, revenue (period and year), new registrations (today, month, year, period), outstanding payments, expiring subscriptions, renewals/cancellations/activations/expirations.
- 6 Chart.js charts: monthly revenue (net of refunds), active vs expired, registration trend, plan distribution, payment collection by status, growth and cohort retention.
- Period filters: today, yesterday, last 7 days, this month, last month, this year, custom range. All figures come from database queries; date grouping works on MySQL, MariaDB and SQLite.

**2. Business management**
- Directory with search (name, ID, phone, e-mail, city, owner name or phone), filters (status, subscription status, plan), sorting and pagination.
- Register a business for a new or existing owner, with an optional free trial. Edit the business profile.
- Activate, suspend, reactivate and archive, with a required reason. Each change is written to `business_status_history` and the owner is notified.
- Ownership transfer: the previous owner is kept as a Worker or removed, and the transfer is audited.
- Business detail page: members, subscriptions, invoices, payments, status history, subscription events, audit history (paginated), and usage statistics (aggregate counts only).
- Business types and categories: create, update and delete, with protection for types still in use.

**3. Platform user management**
- Search and filter by name, phone, e-mail, business role, account status and platform role.
- User profile: memberships, owned businesses, platform roles, login activity (including failed and blocked attempts), account activity, and administrative actions taken on the account.
- Suspend and reactivate. Suspension ends sessions immediately when sessions are stored in the database.
- Grant and revoke platform roles. Granting the platform-owner role is restricted to platform owners.
- Secure access reset: a one-time link valid for 60 minutes. Only a SHA-256 hash is stored, the holder must confirm the account's phone number, and issuing a new link invalidates older ones.
- Login tracking (`last_login_at`, `last_login_ip`). Suspicious-activity alerts are raised on lockouts and on a sign-in from a new IP after repeated failed attempts.

**4. Subscription management**
- Tables: plans, plan prices per billing cycle (TZS), plan features and limits, business subscriptions, invoices, payment transactions, refunds and subscription lifecycle events.
- Free trials (length and plan configurable), monthly/quarterly/annual cycles, renewals that extend from the current end date, expiry, and grace periods.
- Upgrades are credited pro-rata for the unused part of the current period. Downgrades are scheduled for the next renewal.
- Manual approval, suspension and reactivation, cancellation (voids unpaid invoices), extensions, renewal invoices and an auto-renew toggle.
- Feature restrictions per plan: module gates for sales, purchases, expenses, banking, Wakala, assets and analytics, plus limits on users, products and businesses.
- Enforcement mode setting (`off` / `warn` / `enforce`): enforce makes an expired or suspended subscription read-only while keeping the billing page available. Businesses with no subscription row are never restricted.
- `mauzo:subscriptions:process` runs daily via the scheduler. It expires trials, moves subscriptions through grace and expiry, issues renewal invoices and sends one reminder per period.
- Legacy `subscription_payment` data is kept untouched and readable under Platform → Payments → Legacy records.

**5. Platform payment management**
- Payment methods: cash, bank transfer, mobile money and gateway. Providers include M-Pesa, Airtel Money, Mixx by Yas, HaloPesa, CRDB, NMB, NBC and other.
- Every payment gets an internal reference; the provider reference is required for bank and mobile-money payments, and duplicates are rejected. A receipt number is issued on verification.
- Lifecycle: recorded payments start as **pending**. Verification (requires the `payments.verify` ability and a pending payment) recalculates the invoice; a fully paid invoice activates or renews the subscription. Payments can also be rejected (owner notified), partially or fully refunded (invoice recalculated), and reconciled to an invoice of the same business.
- Provider-agnostic gateway contract (`PaymentGateway`, `GatewayResult`, `GatewayManager`). The manual driver never confirms a payment on its own. `confirmFromGateway()` accepts only a CONFIRMED result whose amount matches.
- Audit trail on each payment.

**6. Notifications**
- Database and e-mail channels, sent synchronously (no queue worker is needed on cPanel). Users can turn each channel on or off per notification type, and the platform has a global mail switch.
- Notification types: new business registration, subscription activated/renewed, subscription expired / grace started, upcoming renewal, payment received, payment rejected or failed, payment awaiting verification (staff), suspicious activity, business suspended or reactivated, and platform announcements.
- In-app notification centre with all/unread filters, mark read/unread/all, and click-through links. The header bell shows an unread count, and the template's hard-coded demo panel has been replaced with real notifications.
- Announcements can be sent to everyone, to business owners only, or to platform staff.

**7. Reports and settings**
- Six reports, all with filters and CSV export: business registrations, subscription revenue, payment collections, active & expired subscriptions, user growth, and platform audit. CSV files include a UTF-8 BOM, are protected against formula injection, and every export is audited.
- Settings: branding (name, tagline, primary colour), support contacts and payment instructions, notification settings, subscription rules, and five feature flags: registration open, trial on registration, owner billing portal, owner payment submission and announcements.

**8. User interface**
- Platform layout built on the existing DashLite theme. The sidebar shows only the sections the user's abilities allow, and includes KPI cards with icons, interactive charts, searchable and paginated tables, a reusable confirmation modal (with an optional required reason) and meaningful empty states.
- Responsive layout, verified in Chromium at desktop width and on an iPhone 13 viewport with no horizontal overflow.
- Business-side additions: a billing portal (current plan, limits against usage, plan selection, payment submission, printable invoices), a notification centre and a subscription banner.

### Database migrations (all additive, reversible, idempotent)

| Migration | Adds |
|---|---|
| `2026_12_01_000001_create_platform_access_tables` | `platform_user_roles`, `business_status_history`, `access_reset_tokens`; `users.status` (default `Active`), `suspended_at`, `suspension_reason`, `last_login_at`, `last_login_ip` |
| `2026_12_01_000002_create_subscription_tables` | `subscription_plans`, `subscription_plan_prices`, `subscription_plan_features`, `business_subscriptions`, `subscription_invoices`, `payment_transactions`, `payment_refunds`, `subscription_events` |
| `2026_12_01_000003_create_platform_communication_tables` | `notifications` (Laravel standard), `notification_preferences`, `platform_announcements`, `platform_settings` |

No existing table or column was removed, renamed or altered. `subscription_payment` is unchanged. Verified on a restored copy of the production schema with `scripts/verify-nondestructive-migration.sh`, which now fingerprints only the pre-existing columns of every legacy table. Result: every legacy value unchanged, and every legacy table definition preserved.

Seeders: `SubscriptionPlanSeeder` adds the Legacy, Basic, Standard and Premium plans. It is idempotent and never overwrites edited prices. `DatabaseSeeder` no longer creates a "Test User".

### Modified files

153 files changed: 121 added, 23 modified, 9 deleted. The full list is in `PHASE_02_REPORT.md` §4. The main changes to existing code:
- `routes/web.php`: platform, billing, notification and access-reset routes; `subscription` and `plan.feature:*` middleware on tenant groups; legacy `/admin/*` URLs now redirect to the platform.
- `AuthenticatedSessionController` / `RegisteredUserController`: suspended-account check, login tracking, suspicious-activity alerts, registration flag, free trial, staff notification.
- `ResolveBusinessContext` / `BusinessContext`: suspended and archived businesses are blocked; platform-user detection uses the platform roles.
- `EmployeeController`, `ProductController`, `BusinessController`: plan limits.
- `DashboardController`: platform staff without a business are sent to the platform dashboard.
- `backend/layout/header|footer.blade.php`: unread badge, Billing / Notifications / Platform admin links, subscription banner, real notification panel.
- Models `BusinessType`, `BusinessCategory`, `Country`: `$timestamps = false`. These legacy tables have no timestamp columns, so creating or updating rows previously failed.
- Deleted: the Phase 1 read-only `Admin\UserController` and unreachable placeholder admin views (booking, location, services, analytics, user).

### Test results (2026-11-30)

| Run | Result |
|---|---|
| Pest, SQLite in-memory | **271 tests, 933 assertions, all passed** (1 skipped: analytics uses MySQL-only SQL) |
| Pest, MariaDB 10.11 | **271 tests, 934 assertions, all passed** |
| Phase 2 platform tests only | 130 tests across 11 files (access, dashboard, businesses, users, subscription lifecycle, payments, enforcement & billing, notifications, reports & settings, page rendering, commands & migrations) |
| Migration proof on production schema copy | PASS (data and definitions unchanged, additions only) |
| `route:cache`, `config:cache`, `view:cache` | All succeed |
| Browser (Chromium + Playwright) on seeded demo data | Login → platform; 6 charts rendered; tabs, confirmation modal and required reason work; no overflow on mobile; owner billing page and notification panel work; no JavaScript errors |

### Phase 1 defect found and fixed during Phase 2

**The test-database guard never ran.** Phase 1 put the guard in `TestCase::beforeRefreshingDatabase()`. The `RefreshDatabase` trait declares the same method, and a trait method takes precedence over a parent-class method, so the trait's empty version replaced the guard. In practice SQLite was always forced by `phpunit.xml`, which hid the problem.

The risk shows up when `php artisan config:cache` has been run, as is normal on a production server. Laravel then ignores the `phpunit.xml` overrides, and the suite would target the `.env` database. During this phase it did: a cached config pointed the tests at the (unavailable) production credentials. On the real server, Phase 1's destructive-command prohibition would still have refused `migrate:fresh`.

The guard now runs in `setUpTraits()`, before `RefreshDatabase`. It refuses to run while the configuration is cached and refuses any database not named `:memory:` or `*_test`. This is covered by `tests/Unit/TestDatabaseGuardTest.php` and was demonstrated against a MariaDB copy (41 tables before and after the refused run).

### Remaining issues

1. **Missing theme images (pre-existing).** `public/backend/images/*` (logos, `users/def.png`) and avatar/mask images referenced by `style.css` are not in the delivered project, so they return 404. They are probably present on the server; copy them into the repository.
2. **Choose the enforcement mode.** The default is `warn`, so nothing is blocked. Switch to `enforce` only after grandfathering existing businesses and communicating the change.
3. **Payment gateways.** Only the manual driver exists. An M-Pesa, Airtel or aggregator driver plus a signed webhook route can be added against the interface (see `PaymentGateway` docblock) once API credentials are available.
4. **E-mail delivery.** Mail uses `MAIL_MAILER`, which is `log` in the delivered `.env`. Configure cPanel SMTP. Most users have no e-mail address, so in-app notifications are the primary channel. SMS is not implemented.
5. **Phase 1 approvals still open:** AP-01 (access-rights enforcement), AP-03 (stock reversal on delete), AP-04 to AP-06 (column types, charsets, constraints). AP-12 (subscription expiry enforcement) is now implemented behind the enforcement setting.
6. Notifications are sent synchronously; very large announcement audiences (thousands of users) should move to a queue once a worker or cron-driven `queue:work --stop-when-empty` is available.

### Recommended next steps

1. **Deploy Phase 2:** back up the database, `composer install --no-dev`, `php artisan migrate --force`, `php artisan mauzo:platform-setup` (seeds plans and grandfathers every existing business on the Legacy plan), `php artisan mauzo:platform-owner <phone>`, add the cron entry `* * * * * php artisan schedule:run`, then `php artisan optimize`.
2. Configure branding, support contacts, payment instructions and trial rules in Platform → Settings, and set real TZS prices under Plans.
3. Move grandfathered customers onto paid plans, then consider `enforce` mode.
4. Phase 3 candidates: a mobile-money gateway driver (STK push plus webhook), an access-rights editor (closes AP-01), stock reversal on delete (AP-03), an SMS notification channel, and audited "view as business" support access.
