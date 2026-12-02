# Phase 9 — REST API and Mobile Readiness

Branch: `phase-09-rest-api` (from `main` at b092c72). Pushed and merged to `main`.

Mauzo24 now has a secure, versioned REST API under `/api/v1` for the future Android and Flutter apps.

- **Authentication:** Laravel Sanctum Bearer tokens, bound to a device.
- **Business context:** a business is selected per token and verified on every request.
- **Endpoints:** 107 endpoints covering every business module.
- **Offline support:** idempotent financial writes, incremental sync with tombstones, and conflict detection.
- **Documentation:** OpenAPI 3.1 specification, Postman collection and a developer guide.

The API reuses the existing domain services (the same rules, permissions and calculations as the web app). It does not depend on Blade views. The six original `/api/v1` endpoints keep their responses.

Developer documentation: [`docs/api/README.md`](api/README.md) (guide), [`docs/api/ENDPOINTS.md`](api/ENDPOINTS.md),
[`docs/api/openapi.json`](api/openapi.json), [`docs/api/mauzo24-api.postman_collection.json`](api/mauzo24-api.postman_collection.json).

---

## 1. Architecture

| Concern | Implementation |
|---|---|
| Authentication | Laravel Sanctum 4.4 personal access tokens (`laravel/sanctum` is the only new dependency; pure PHP, cPanel-compatible). The browser app can use its session (same-site, CSRF) through Sanctum's stateful middleware |
| Versioning | `routes/api.php`, prefix `/api/v1`, route names `api.*` |
| Responses | API Resources (`app/Http/Resources/Api`): explicit fields, ISO-8601 UTC times, numbers as numbers. Single record `{data, meta?}`; lists use Laravel paginator JSON, the shape the original endpoints already returned |
| Validation | Form Requests (`app/Http/Requests/Api`) and rules; only listed fields are saved |
| Domain logic | Existing services: `SaleService`, `PurchaseService`, `DocumentService` / `SourceDocuments`, `AccountLedger`, `IncomeService`, `ExpenseOperations`, `InventoryOperations` / `StockLedger`, `ProductionService`, `ReportRunner` / `ReportExportService`, `DashboardData` |
| Shared services extracted from web controllers (now used by both web and API) | `LoginGuard` (sign-in rules), `ProductCatalog` (product creation), `ExpenseRecorder`, `WakalaRecorder` |
| Errors | `ApiExceptionRenderer`: `{message, code, errors?}` for every exception on `/api/*`. Stable `code` values. Internal errors return only a `reference` (logged), never a trace, whatever `APP_DEBUG` says |
| Business context | `ApiBusiness` middleware: `X-Business-Id`, else the token's selected business, else the user's active business. `BusinessContext::pinForRequest()` checks membership and status on every request without touching the web pointer |
| Request context | `ApiContext` middleware: suspended accounts are cut off (token deleted); device binding (`X-Device-Id`); revoked devices; language from `Accept-Language` or the user's preference |
| Rate limiting | `api` (120/min per token or IP), `api-writes` (60/min), `api-sync` (60/min), `api-login` (10/min per phone + IP, plus the web lockout) |
| Lists | `ListQuery`: `q`, `sort` (whitelisted), `filter[x]` (whitelisted), `updated_since`, `per_page` (1–100), page or cursor pagination; unknown sort or filter → 422 |
| Idempotency | `Idempotent` middleware (see §4) |
| Documentation | `php artisan mauzo:api-docs` generates the OpenAPI document, the Postman collection and `ENDPOINTS.md` from the live routes plus `App\Support\Api\ApiDocs`. Permissions, plan features, idempotency and authentication are read from the route middleware, so the docs match what the server enforces |

## 2. Authentication and sessions

| Endpoint | What it does |
|---|---|
| `POST /auth/login` | Phone and password, plus a `device_id`. Same lockout, suspended-account rule, legacy password upgrade, audit and suspicious-activity alerts as the web (`LoginGuard`). Returns the token, profile, permissions and businesses |
| `GET/PATCH /auth/me`, `PUT /auth/preferences` | Profile, preferences (language, theme, time zone, formats) |
| `POST /auth/logout`, `/auth/logout-all`, `/auth/token/refresh` | Revoke this token / all tokens; rotate (new token, old one revoked) |
| `GET /auth/tokens`, `DELETE /auth/tokens/{id}`, `GET /auth/devices`, `DELETE /auth/devices/{id}` | Device and session management (last seen, platform, app version, last sync) |
| `POST /auth/password/forgot`, `/auth/password/reset`, `PUT /auth/password` | Reset by e-mail token (same answer whether or not the e-mail exists); change. Both revoke other tokens |
| `GET /businesses`, `POST /auth/business` | Memberships with role; select the business for this token (verified, audited) |

**Token rules:**
- Expiry: 30 days (`MAUZO_API_TOKEN_TTL_DAYS`).
- One token per device; a new sign-in on the same device replaces it.
- At most 10 tokens per user.
- Idle tokens are revoked after 60 days.
- The nightly `mauzo:api-prune` (02:25) removes expired and idle tokens, expired idempotency records and old tombstones.

## 3. Business endpoints (107 in total, see `ENDPOINTS.md`)

| Area | Endpoints |
|---|---|
| Business, dashboard | profile (read / update), dashboard (KPIs, charts, insights, recent), KPIs only, original `/analytics` |
| People | users (members) with roles, roles with permissions, permission catalogue and own permissions |
| Customers & suppliers | list, read with balance, create, update, delete (refused when in use), statement, receive payment, pay supplier |
| Products & inventory | products (create, update details, delete when unused), categories (product, expense, service, income), stock on hand, valuation, alerts, locations, adjustments, transfers, movement ledger |
| Sales | list, read (lines, payments), create (POS rules), payment, cancel, returns |
| Purchases | list, read, receive goods (creates the bill, optional payment), pay a bill |
| Expenses & income | list, read, create (approval rule, account posting), approve (not one's own), reverse, receipt attachment (jpg/png/pdf, content-checked); other income create and reverse |
| Banking & cash | accounts, account ledger, cash in / out with category, transfers |
| Documents | all documents, plus invoices, quotations, proforma invoices and receipts; create (draft or issue), issue, convert, pay (receipt), void, PDF |
| Reports | directory, run as JSON (rows, columns, totals, KPIs, chart), export (xlsx / pdf / csv), export status and download |
| Notifications, subscription | list (unread count), mark read; plan, status, features and limits, invoices (with permission) |
| Wakala, production | agent lines, transactions (e-float checked); recipes, runs, post a run |
| Sync | status, report, incremental pull per entity (§5) |

Each route has the same permission as the web screen (`permission:` middleware), the same plan feature (`plan.feature:` now answers JSON `403 feature_not_in_plan`) and the read-only rule for expired subscriptions (now JSON `402 subscription_read_only`).

**Quantities on hand are never edited directly** through the API. Stock changes go through adjustments, purchases, sales, counts or production, so a stale device cannot overwrite stock.

## 4. Idempotency and safe retries

- Every financial write **requires** an `Idempotency-Key` header (`428 idempotency_key_required`): sales and their payments, cancellations and returns; customer and supplier payments; purchases and their payments; expenses and reversals; income; account movements and transfers; stock adjustments and transfers; Wakala; production; document issue, convert, pay and void.
- The key is stored per user with a fingerprint of the request (method, path, business, canonical body), in `api_idempotency_records` with a unique index.
- A retry of a success replays the stored response (`Idempotent-Replayed: true`): no second sale, payment or stock movement.
- The same key with a different request → `409 idempotency_key_reused`. A retry while the first request is still running → `409 idempotency_in_progress` with `Retry-After`.
- Only 2xx responses are stored. Refusals (422 insufficient stock or balance, validation, 403, 5xx) saved nothing and can be retried with the same key, for example after stock arrives.
- Offline-created writes go through the same server validation: permissions, prices, tax, stock, credit limits, approvals and balances.

## 5. Mobile synchronisation

- `GET /sync/{entity}?cursor=…&limit=…` serves 15 entities: products, customers, suppliers, sales, purchases, expenses, income, accounts, account transactions, documents, Wakala transactions and agents, locations, item categories and categories.
- Rows are returned ordered by `(updated_at, id)` with an opaque cursor, together with the ids deleted since the cursor (tombstones) and `has_more`.
- **Settling window:** rows changed in the last 5 seconds wait for the next pull, so a row still being committed is never skipped.
- **Tombstones:** `sync_tombstones` is written by a model trait (`RecordsSyncTombstones`) on 13 models, for deletes from the web as well as the API.
- **Cursor expiry:** measured from when the cursor was **issued**. A cursor older than the tombstone retention (90 days) gets `410 cursor_expired`, so the app does a full resync. A long initial sync over old records works.
- **Permissions:** checked per entity (permissions and plan feature); data never leaves the active business.
- **Conflict detection:** `expected_updated_at` (or `If-Unmodified-Since`) on updates of products, customers, suppliers and the business profile. A stale copy gets `409 conflict` with the current server version.
- **Devices:** `api_devices` keeps one row per user and device (name, platform, app and OS version, last IP, last seen, last sync). `POST /sync/status` stores the app's sync report; failures are audited.
- **Performance** (demo database, 60,001 sales): a full sync of all sales takes 9 s (121 pages of 500, 64 ms each).
  - New indexes `(businessid, updated_at, id)` on the nine synced tables made the sync query use an index.
  - Customer names are fetched once per page instead of once per row.

## 6. Security

| Requirement | How |
|---|---|
| Membership on every business request | `ApiBusiness` and `BusinessContext::pinForRequest()`; a client-supplied business id is never trusted; refusals are audited (`api.business_denied`) |
| Cross-business access | All queries are scoped to the active business: other businesses' records return 404, and their ids inside request bodies fail validation |
| Financial endpoints | Idempotency, `api-writes` rate limit, permission and plan feature per route, domain services with locks and ledgers |
| Granular permissions | Same RBAC permissions as the web (`permission:` middleware and in-controller checks, e.g. supplier vs customer) |
| Mass assignment | Form Requests and explicit field lists. `businessid`, owner, ids, the type of existing parties, quantities and stock value cannot be set (tested) |
| Uploads | Extension and MIME type allow-lists, 5 MB limit, real-image check, private disk |
| No traces | `ApiExceptionRenderer`; 500 responses carry only a reference (tested with `APP_DEBUG=true`) |
| Token expiry and revocation | 30-day expiry, rotation, per-device tokens, idle revocation, revocation on password change or reset, suspension and device sign-out; device binding |
| Audit | Sign-in (channel `api`), token issue / refresh / revoke, device revoke, logout, business switch and refusal, password events, every financial write (via the domain services), sync problems, document downloads |

## 7. Database (additive) — `2027_03_01_000001_create_api_tables`

**New tables**

| Table | Purpose |
|---|---|
| `personal_access_tokens` | Sanctum, plus `device_id`, `businessid`, `last_used_ip` |
| `api_devices` | One row per user and device |
| `api_idempotency_records` | Idempotency keys and stored responses |
| `sync_tombstones` | Deletions for sync |

**New indexes:** `(businessid, updated_at, id)` on `transactions`, `product`, `customer`, `expenses`, `bank_trans`, `bank_info`, `wakala_trans`, `documents` and `income_entries`.

- Indexes are added with `NO_ZERO_DATE` relaxed for the session only, as in the Phase 1 index migration, because legacy zero-date defaults make strict MySQL / MariaDB refuse any `ALTER`. No column definition is changed.
- Every step is guarded (`hasTable`, `hasColumn`, existing index), so the migration is idempotent.
- `down()` drops only what was added (verified by rollback and re-apply on MariaDB).

**Migration proof** on a copy of the Phase 8 verification database: **PASS**. Data in every pre-existing column is unchanged, and the legacy table definitions are preserved (additions only).

## 8. Tests (2026-12-02)

| Suite | Result |
|---|---|
| SQLite (all) | **556 passed, 1 skipped** (MariaDB-only analytics test) |
| MariaDB (all) | **557 passed** |
| Phase 9 `tests/Feature/Api9` | 88 tests, 1,392 assertions, in 6 files |

**`AuthTest` (12 tests)**
- Login, profile and device binding; wrong password, suspended account, validation and lockout.
- Missing, invalid, expired and revoked tokens.
- Refresh rotation; one token per device and the per-user cap.
- Device management (list, sign out, device mismatch, cannot touch another user's device, logout-all).
- Suspension mid-session; password change and e-mail reset revoke tokens.
- Business list and per-token selection; foreign business refused; losing a membership cuts access.
- Profile and preferences; mass-assignment of `role` ignored; Swahili validation via `Accept-Language`.
- Ping; nightly pruning.

**`SecurityTest` (8 tests)**
- Cross-business reads, updates, deletes, payments and write bodies.
- Permission denial with `required_permission`; plan feature and read-only subscription (402).
- Mass assignment; no traces on 500.
- Rate limit 429; upload validation (PHP disguised as PNG, oversize, real image).
- Audit of API operations.

**`FinancialTest` (10 tests)**
- Idempotency key required or invalid.
- A sale through the API follows the POS rules (stock, payments, account).
- Replay of the same key (one sale, stock and cash changed once); key reuse with a different body → 409; keys are per user.
- In-progress 409 with `Retry-After`.
- Insufficient stock (also for offline oversell) and retry with the same key after fixing.
- Expenses (approval, account, insufficient balance, reversal), income, account movements and transfers.
- Customer payments, purchases, supplier payments, stock adjustments and the movement ledger.
- Documents: quotation → invoice → receipt, and the PDF.
- Wakala e-float and duplicate prevention; sale returns and cancellation.

**`ListsAndSyncTest` (9 tests)**
- Paging, `per_page` bounds, unknown sort or filter, search, filters, cursor pages and `updated_since`.
- Incremental sync with updates, new rows and deletions; settling window.
- Invalid cursor, expired cursor (410), unknown entity, limit bounds.
- Every entity syncs; device sync reports.
- Conflict detection (409 with the current version); tombstones from web deletes.
- Initial sync over old records (regression for a bug found on real data, see §9).

**`EndpointsAndCompatibilityTest` (46 tests)**
- 42 read endpoints in English and Swahili; detail endpoints.
- Reports as JSON, with export and download.
- Backward compatibility of the original endpoints, with a token and with the web session (shapes, page sizes, route names).
- Stateful (session + CSRF) wiring.

**`DocsTest` (3 tests)**
- Every route is documented.
- The OpenAPI document is structurally valid: `$ref`s resolve, operation ids are unique, path parameters are declared, and it matches the live routes.
- Financial endpoints are marked as requiring a key in the spec.

**End to end over real HTTP** (`php artisan serve`, demo database with 60,001 sales), all as expected:
- sign-in; reads of the dashboard, products, customers, sales, reports and sync;
- a sale and its retry: same `transid`, `Idempotent-Replayed: true`, stock reduced once;
- a reused key → 409; a missing key → 428; a bogus token → 401; a foreign business → 403;
- the sync report; logout, after which the token gives 401.

**Latency (dev server)**

| Request | Time |
|---|---|
| `/sales` (50 rows) | 160 ms |
| `/sync/sales` (500 rows) | 64 ms |
| `/products` (100 rows) | 15 ms |
| `/dashboard/kpis` | about 0.7 s (same as the web dashboard) |
| `/reports/sales-summary` | 0.4 s |

**Other checks:** Pint is clean on all new files; config, route and view caches build.

## 9. Problems found and fixed during the phase

- **Sync cursor expiry used the record's age.** An initial sync over records older than 90 days got `410` on page 2. Expiry is now measured from when the cursor was issued (regression test added).
- **Missing sync indexes.** Full sync took 38 s on 60,001 sales: each page sorted the business's rows, and customer names were loaded per row. The new indexes and batching bring it to 9 s.
- **Legacy zero-date defaults** block `ALTER TABLE` in strict mode (`expenses.created_at`). Handled as in Phase 1.
- **Plan-feature and subscription middleware redirected JSON requests.** They now answer JSON (402 / 403 with a code); the web behaviour is unchanged.
- **The original `/api/v1` routes in `web.php`** moved to `routes/api.php` with the same URLs, names and responses. They now also accept Bearer tokens.
- **Stray file removed.** An empty SQLite file named after the `.env` database was created by a local `--pretend` run and committed in a WIP commit; it is removed in the final commit. It contained only an empty `migrations` table.

## 10. Outstanding / limitations

- **Read-only areas:** roles and permission editing, employee management, business registration, subscription payments and document settings stay in the web app (the API reads them).
- **Documents created in the web app only:** credit notes, delivery notes and statements (they start from a sale or a customer).
- **No push notifications:** they need FCM credentials (AP-40).
- **Conflict detection covers record updates** (products, customers, suppliers, business). Financial records are never updated, only reversed, so they cannot conflict.
- **The OpenAPI document describes request bodies by example** (not full JSON schemas for every field). Validation rules are enforced by the server and listed in 422 errors.
- **Password reset needs an e-mail on the account** and SMTP (AP-28). Phone-only users must ask the business owner or support for an access reset (as on the web).

## 11. Recommended next steps

- Approve AP-39 (Sanctum dependency and token policy) and AP-40 (push notifications), and decide AP-41 (stateful domains for browser use).
- Build the Flutter app against `openapi.json` (a client can be generated from it).
- Later API additions: credit notes and delivery notes from sales, employee and role management, FCM push for approvals and low stock, a per-device sync dashboard for support in the platform console.
