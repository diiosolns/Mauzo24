# Mauzo24 — System Audit (Phase 1: Foundation & Stabilization)

| | |
|---|---|
| Scope | Full Laravel 11.28 code base + MariaDB reference dump `nizyxhmy_mauzo24` (39 tables, structure only) |
| Branch | `phase-01-foundation` (baseline = first commit, the project exactly as received) |
| Method | Manual review of every route, controller, model, middleware, migration and the views they render; reference dump loaded into MariaDB 10.11; app run against a migrated copy; 133 automated tests |
| Line refs | `file:line` refer to the **baseline commit** unless marked *(now)* |

**Severity scale** — **Critical**: cross-tenant data access/modification or production data loss. **High**: privilege escalation, broken financial integrity, crash of a core flow. **Medium**: broken secondary feature, data quality, information leak. **Low**: hygiene, dead code.

**Status** — ✅ Fixed in Phase 1 · 🟡 Mitigated (partial, see note) · ⏸ Needs approval (see `APPROVALS_REQUIRED.md`) · 📋 Documented / future phase

---

## 1. Executive summary

The application was functional for a single honest user, but **had no tenant isolation**: any logged-in account could switch into any business, and most edit/delete endpoints looked records up by primary key only. The Laravel migrations were empty scaffolds whose rollback would have **dropped the production `transactions`, `expenses`, `users` and other tables**, and the default test configuration would have run `migrate:fresh` **against the production database** in `.env`.

| Severity | Found | ✅ Fixed | 🟡 Mitigated | ⏸ Needs approval | 📋 Documented |
|---|---|---|---|---|---|
| Critical | 8 | 8 | – | – | – |
| High | 21 | 17 | – | 4 | – |
| Medium | 29 | 26 | 2 | 1 | – |
| Low | 15 | 5 | – | 3 | 7 |

Top items fixed: **C-1** unauthorised business switching, **C-2..C-5** IDOR on business/bank/wakala/customer/asset records, **C-6** cross-tenant product sale, **C-7** destructive migrations, **C-8** tests wiping the `.env` database.

---

## 2. Findings by module

### 2.1 Authentication, registration & sessions

| ID | Sev | Finding | Reference | Resolution | Status |
|---|---|---|---|---|---|
| A-1 | High | No brute-force protection on phone login (Breeze `LoginRequest` throttling was bypassed by the custom `store()`). | `Auth/AuthenticatedSessionController.php:66` | Per phone+IP lockout (5 tries/60 s, configurable) + route `throttle:login`; lockouts audited. | ✅ |
| A-2 | High | Non-bcrypt legacy hashes make Laravel 11 throw `RuntimeException` (HTTP 500) on login; no upgrade path. | `Auth::attempt` (same) | `LegacyPasswordService`: verifies md5/sha1 digests (never plain text) and re-hashes to bcrypt on success. | ✅ |
| A-3 | Medium | "Remember me" would issue `UPDATE users SET remember_token` — column does not exist (SQL error). The checkbox currently posts an empty value so it is latent. | `users` table | Additive nullable `users.remember_token`. | ✅ |
| A-4 | High | Registration computes `businessid` from `MAX(business.id)+1`: crashes on an empty table, collides under concurrency; user and business created outside a transaction (orphan `MB000000` users on failure). `username` uniqueness not validated → raw SQL error. | `Auth/RegisteredUserController.php:55` | Single DB transaction; id derived from the new row's own id via `BusinessIdGenerator` (collision-checked); `username` unique rule; owner membership created. | ✅ |
| A-5 | Medium | Active business loaded from `users.businessid` without verification and copied to session. | `AuthenticatedSessionController.php:72-95` | `BusinessContext::resolve()` verifies/repairs the pointer at login and on every request. | ✅ |
| A-6 | Medium | Profile update sets `email_verified_at` (column missing) → SQL error whenever e-mail changes. | `ProfileController.php:32` | Removed; profile updates audited. | ✅ |
| A-7 | High | `/profile` page crashes: delete form calls `route('profile.destroy')` without the required `{id}`. | `profile/partials/delete-user-form.blade.php:18` | Passes `auth()->id()`. | ✅ |
| A-8 | Medium | Owners could delete their own account, orphaning every business/product/transaction. | `ProfileController::destroy` | Blocked for users who own a business; employees can still self-delete (membership removed). | ✅ |
| A-9 | Medium | `User` model did not hide `password`/`remember_token` in serialisation. | `app/Models/User.php:11` | `$hidden` added. | ✅ |
| A-10 | Low | Breeze e-mail verification routes/tests exist but `users` has no `email_verified_at` and `User` does not implement `MustVerifyEmail`. | `routes/auth.php` | Tests removed; feature listed as missing. | 📋 |
| A-11 | Medium | Breeze pages (`/forgot-password`, `/reset-password`, `/confirm-password`, `/profile`) use `@vite`; `public/build` is gitignored and not in the delivered project → `ViteManifestNotFoundException` unless `npm run build` runs on deploy. | `layouts/guest.blade.php`, `layouts/app.blade.php` | Documented in deployment checklist (`PHASE_01_SUMMARY.md`). | ⏸ (deploy) |

### 2.2 Multi-business / tenancy

| ID | Sev | Finding | Reference | Resolution | Status |
|---|---|---|---|---|---|
| **C-1** | **Critical** | `GET /dashboard/{id}/switch` let **any** user switch to **any** `businessid` and then read/write that tenant through every module. | `DashboardController.php:229` | `BusinessContext::switchTo()` requires ownership or an Active `business_user` membership; denials return 403 and are audited. GET kept for existing links, POST added. | ✅ |
| T-1 | High | No membership model: `users.businessid` was both "home business" and "selected business". Workers of one business could not legitimately belong to another. | schema | New `business_user` table + idempotent backfill (`MembershipBackfill`, `mauzo:sync-memberships`). | ✅ |
| T-2 | High | No per-request tenant verification; controllers trusted `Auth::user()->businessid`. | all controllers | `ResolveBusinessContext` middleware (`business`) on every tenant route; controllers read `$this->businessId()`. | ✅ |
| T-3 | High | Users whose pointer was moved by C-1 in the past would keep access. | data | Pointer is reset to an authorised business on next request (`tenancy.active_business_reset` audit) and flagged by `mauzo:sync-memberships`. | ✅ |
| T-4 | Medium | Platform admins (`role = admin`) shared the same tenant code path; `admin` middleware alias did not exist (admin routes 500). | `routes/web.php:244` | `EnsurePlatformAdmin` middleware; admins get **no** implicit tenant access. | ✅ |
| T-5 | Medium | Header switch menu lists only *owned* businesses; members of other businesses cannot see them in the menu (they can on `/business`). | `backend/layout/header.blade.php:647` | `/business` now lists all accessible businesses. Header left unchanged to preserve UI. | 🟡 |

### 2.3 Sales, purchases & transactions (`TransactionController`, `PurchaseController`, `TransactionDetailController`)

| ID | Sev | Finding | Reference | Resolution | Status |
|---|---|---|---|---|---|
| **C-6** | **Critical** | `exists:product,id` / `exists:customer,id` / `exists:dropdown,id` are not tenant-scoped and lines use `Product::find()`: a user could sell **another business's product** and decrement **its** stock. | `TransactionController.php:159,209,316,358,645`; `PurchaseController.php:118` | Form Requests with `existsInBusiness()`; `StockService::lockProduct()` scoped by business. | ✅ |
| S-1 | High | Stock check-then-update without row locks → concurrent sales can oversell. | same | `SELECT … FOR UPDATE` inside one DB transaction. | ✅ |
| S-2 | High | `transaction.update` wrote raw unvalidated input (type, amounts, dates). The form offers type "Sales", which dashboards never count → edited sales silently vanished from totals. | `TransactionController.php:482` | `UpdateTransactionRequest`; "Sales" normalised to legacy `Income`. | ✅ |
| S-3 | High | `scan_store` wrote any request string to `transactions.type`; it also blocked **purchases** larger than current stock. | `TransactionController.php:590-700` | Type restricted to `Income`/`Purchase`; stock check only for sales. | ✅ |
| S-4 | Medium | `scan()` eager-loads `product:id,product_name,price` (columns do not exist) → SQL error when cart rows exist. | `TransactionController.php:564` | Valid columns. | ✅ |
| S-5 | Medium | Purchase `show()` renders `backend.Purchase.index` (wrong case, fails on Linux) and compares type to `'Purchases'` (never stored) → totals always 0. `edit/update/destroy` were empty (blank pages). | `PurchaseController.php:321,333` | Fixed view name/totals; edit redirects to the shared editor; update/destroy delegate to scoped transaction logic. | ✅ |
| S-6 | Medium | `purchases.store` iterated `$request->items` without validating presence → fatal error. | `PurchaseController.php:157` | `items` required, min 1. | ✅ |
| S-7 | Medium | Exception messages (incl. SQL text) were returned to the browser in every `catch`. | all write paths | `Controller::failed()` shows domain messages only; others logged. | ✅ |
| S-8 | High | Deleting a sale/purchase or a line item does **not** restore stock; deleting a line forces `amountpaid = amounttotal`. | `TransactionController::destroy`, `TransactionDetailController::destroy` | Fixed: whole documents are cancelled with reversal (AP-24); a removed line reverses its stock and keeps `amountpaid` (excess refunded through the payment ledger). | ✅ AP-03 |
| S-9 | Low | `index()` sums `type = 'Sale'` on headers (never stored) → `totalSalesPaid` always 0. | `TransactionController.php:35` | Not changed (UI figure; awaiting confirmation of intended meaning). | ⏸ AP-09 |
| S-10 | Low | `store_easy` books a fixed 80/20 cost/profit split and does not move stock. | `TransactionController.php:367-368` | Retained, documented. | 📋 |

### 2.4 Products & inventory (`ProductController`, `ItemFamilyController`)

| ID | Sev | Finding | Reference | Resolution | Status |
|---|---|---|---|---|---|
| P-1 | Medium | `update()` writes `cat = type` (category overwritten by item family). | `ProductController.php:252` | Writes `cat`. | ✅ |
| P-2 | Medium | `show()` uses `where('cat', [array])` → wrong SQL. | `ProductController.php:163` | `whereIn`. | ✅ |
| P-3 | Low | `edit()` with unknown id → view error instead of 404. | `ProductController::edit` | `firstOrFail`. | ✅ |
| P-4 | Medium | Item-family index/create/show/edit/update/destroy empty (blank pages). | `ItemFamilyController` | index/create redirect to product pages; scoped destroy; dead routes removed. | ✅ |
| P-5 | Low | `inventory`, `production`, `prod_detail`, `ratios`, `units` tables have no UI. | schema | Missing feature (matrix). | 📋 |

### 2.5 Expenses

| ID | Sev | Finding | Reference | Resolution | Status |
|---|---|---|---|---|---|
| E-1 | Medium | New expenses stored with status typo `'Clpsed'`. | `ExpenseController.php:103,157` | `'Closed'`; reader helper accepts both. Historic rows untouched. | ✅ / ⏸ AP-07 |
| E-2 | High | Filter by date queries non-existent `expenses.transdate` → SQL error. | `ExpenseController.php:372,377` | Uses `expdate`. | ✅ |
| E-3 | Medium | `show()` calls `$this->authorize()` (trait missing, no policy) and a non-existent view. | `ExpenseController.php:185` | Scoped redirect to editor; `AuthorizesRequests` added to base controller. | ✅ |
| E-4 | Low | Category is a hard-coded 1/2/3 in the forms, while `store_easy` and the dashboard treat dropdown "Reason" as categories. | `expense/add.blade.php:55` | Contract kept (validated `integer ≥ 1`). | 📋 |

### 2.6 Banking (`BankInfoController`, `BankTransController`)

| ID | Sev | Finding | Reference | Resolution | Status |
|---|---|---|---|---|---|
| **C-3** | **Critical** | Bank accounts looked up with `BankInfo::find($id)` for update/delete, and deposits/withdrawals accepted any `accid` → any user could **edit balances or withdraw from another business's account**. | `BankInfoController.php:77,103,127`; `BankTransController.php:75` | Scoped lookups + `existsInBusiness('bank_info')`. | ✅ |
| B-1 | High | Balance update and ledger insert were separate statements without a transaction or lock. Negative amounts inverted deposits/withdrawals. | `BankTransController::store` | `BalanceService` (row lock, atomic, `amount > 0`). | ✅ |
| B-2 | High | Delete: route param `{bankingTrans}` ≠ method param `$BankTrans` → empty model injected → crash; also redirected to undefined route `banking.transactions`. | `BankTransController.php:146,171` | Scoped `destroy($id)` with reversal; redirect fixed. | ✅ |
| B-3 | Medium | Filter eager-loads relation `BankInfo` (model defines `account`) → `RelationNotFoundException`. | `BankTransController::filter` | `account`. | ✅ |
| B-4 | Medium | `/banking-balance` route points to non-existent `bankingBalanceController` → **`route:list` / `route:cache` fail** (deploy breaker). | `routes/web.php:163` | Route removed (no view referenced it). | ✅ |
| B-5 | Medium | Direct balance edits via account update bypass the ledger. | `BankInfoController::update` | Kept (owner feature) but audited with old/new values. | 🟡 |

### 2.7 Wakala (mobile-money agency)

| ID | Sev | Finding | Reference | Resolution | Status |
|---|---|---|---|---|---|
| **C-4** | **Critical** | Agents (`WakalaInfo::find`) and transactions (route-model binding) were unscoped: update/delete/capital changes and transaction deletes worked across businesses. | `WakalaInfoController.php:81,106,141,171`; `WakalaTransController.php:75,147` | Scoped lookups, `existsInBusiness('wakala_info')`. | ✅ |
| W-1 | High | Balance changes not atomic/locked; `capital()` dereferenced `$wakalaInfo` before the null check. | `WakalaInfoController.php:142` | `BalanceService` + locked capital update. | ✅ |
| W-2 | Medium | `/wakala-balance` → empty controller over a table (`wakala_balance`) that does not exist. Duplicate `/transaction*` routes bound to `WakalaInfoController`. | `routes/web.php:65-69,178` | Removed (unreferenced). | ✅ |

### 2.8 Assets, customers, dropdowns/services

| ID | Sev | Finding | Reference | Resolution | Status |
|---|---|---|---|---|---|
| **C-5** | **Critical** | Customer show/update/delete and asset delete were unscoped (`find`/route-model binding). | `CustomerController.php:101,157,178`; `AssetController.php:125` | Scoped. | ✅ |
| M-1 | Medium | Customer `type` not validated (NOT NULL column) → SQL error; asset store called `DB::commit()` without a transaction. | `CustomerController::store`, `AssetController::store` | `CustomerRequest`; stray commit removed. | ✅ |
| M-2 | Medium | Dropdown `cat` unvalidated (NOT NULL). Dropdown/asset/customer edit/show/update methods empty. | `DropdownController` | Validation; empty unrouted stubs removed. | ✅ |

### 2.9 Business & employee management

| ID | Sev | Finding | Reference | Resolution | Status |
|---|---|---|---|---|---|
| **C-2** | **Critical** | `business.update` (`Business::find($id)`) and `business.destroy` (route-model binding) had no ownership check: **any user could rename or delete any business**. | `BusinessController.php:134,160` | `BusinessPolicy` (owner only); cannot delete the active business; memberships revoked; audited. | ✅ |
| U-1 | High | Any authenticated user (incl. Workers) could create employees and assign **any role string**, including `admin`. | `EmployeeController.php:72` | Routes behind `business.manager` (Owner); role allow-list `Owner/Worker/Worker2`. | ✅ |
| U-2 | Medium | Employee creation inserted `NULL` into NOT NULL `users.expdate` when no date given; not transactional. | `EmployeeController::store` | Defaults to owner's `expdate`; transaction; membership row. | ✅ |
| U-3 | Medium | Owner could be demoted/deleted via employee screens. | `EmployeeController::update/destroy` | Blocked. | ✅ |
| U-4 | High | `/access-rights/*` routes registered **outside** `auth`; controller empty. | `routes/web.php:272` | Behind `auth`+`business`+`business.manager`; redirect with notice (UI not built). | ✅ |
| U-5 | High | `access_rights` levels are stored but **never enforced**; every employee gets "View only" (1) by default while actually having full access. | whole app | `module:*` middleware in **audit mode** (logs would-deny) — enforcement is a switch. | ⏸ AP-01 |

### 2.10 Dashboard & analytics

| ID | Sev | Finding | Reference | Resolution | Status |
|---|---|---|---|---|---|
| D-1 | Medium | Unknown role → `index()` returns nothing (blank page). | `DashboardController.php:216` | Falls back to worker dashboard. | ✅ |
| D-2 | Low | Role taken from `users.role` globally; wrong once a user belongs to several businesses. | `DashboardController::index` | Role inside the active business (`roleIn()`). | ✅ |
| D-3 | Low | Analytics uses MySQL-only `DATE_FORMAT`/`YEAR`; `{year}` unconstrained. | `DashboardController::analytics` | `whereNumber('year')`; MariaDB test covers it. | ✅ |
| D-4 | Low | Dashboard computes ~20 aggregate queries per request (index/filter/dash2 duplicated ~1000 lines). | `DashboardController` | Indexes added; refactor into a reporting service planned. | 📋 |

### 2.11 Routing & code hygiene

| ID | Sev | Finding | Reference | Resolution | Status |
|---|---|---|---|---|---|
| R-1 | Medium | Duplicate route definitions: `/transaction*` bound twice (TransactionController and WakalaInfoController), `/sales/add` twice. | `routes/web.php:64-80,95-96` | Single definitions; all view-referenced names kept. | ✅ |
| R-2 | Medium | Admin routes reference non-existent `UserController` and undefined `admin` middleware. | `routes/web.php:244-261` | `Admin\UserController` (read-only directory) + `EnsurePlatformAdmin`. | ✅ |
| R-3 | Low | 11 scaffold controllers with only empty methods and no references; a duplicate Blade file inside `app/Http/Controllers`; two `* - Copy.php` view files. | `app/Http/Controllers/*` | Removed after reference check. | ✅ |
| R-4 | Low | `app/Models/BusinessCat.php` declares class `BusinessCategory` (PSR-4 violation). Several `belongsTo` relations used wrong keys. | `app/Models` | File renamed + alias class; relation keys fixed. | ✅ |
| R-5 | Low | Models `EmailVerify`, `WakalaBalance`, `Test` map to tables that do not exist. | `app/Models` | Left in place (imported by Dashboard); documented. | 📋 |
| R-6 | Low | GET is used for the state-changing business switch (CSRF-able, now low impact since membership is enforced). | `routes/web.php` | POST variant added; GET retained for current links. | ⏸ AP-10 |

### 2.12 Database, migrations & tests

| ID | Sev | Finding | Reference | Resolution | Status |
|---|---|---|---|---|---|
| **C-7** | **Critical** | All 25 `2024_10_18_*` migrations and the 3 skeleton migrations are empty scaffolds whose names don't match real tables, but whose `down()` drops `transactions`, `expenses`, `bank_trans`, `access_rights`, `wakala_trans`, `cache_locks`, `users`, `sessions` … → a rollback would **destroy production data**. `up()` would fail on production ("table exists"). | `database/migrations/*` | Neutralised to no-ops (files kept); new `0000_…_create_legacy_mauzo24_schema` mirrors the dump (create-if-missing, never drops); `migrate:fresh/refresh/reset/rollback` and `db:wipe` prohibited outside `testing`. | ✅ |
| **C-8** | **Critical** | `phpunit.xml` had the SQLite override commented out; Breeze tests use `RefreshDatabase` → `migrate:fresh` on the **`.env` (production) database**. | `phpunit.xml:25` | Forced in-memory SQLite (`force="true"`), separate `phpunit.mariadb.xml` for `mauzo_test`, and a guard in `TestCase` that aborts before migrating any DB not named `:memory:`/`*_test`. | ✅ |
| DB-1 | High | Any `ALTER TABLE expenses` fails under Laravel's strict mode because `expenses.created_at` defaults to `'0000-00-00 00:00:00'`. | dump | Index migration relaxes `NO_ZERO_DATE` for its own session only. | ✅ |
| DB-2 | Medium | No secondary indexes at all (every screen = full scan on `businessid`). | dump | 30 additive `m24_*` indexes. | ✅ |
| DB-3 | — | Type/charset/constraint inconsistencies (string money & dates, FLOAT balances, `decimal(10,0)` costs, latin1 vs utf8mb4, `units.businessid int`) | dump | See `DATABASE_COMPATIBILITY.md`. | ⏸ AP-04..06 |

### 2.13 Configuration, deployment & secrets

| ID | Sev | Finding | Reference | Resolution | Status |
|---|---|---|---|---|---|
| X-1 | High | The delivered archive contains the production `.env` (real DB password, `APP_KEY`), with `APP_ENV=local`, `APP_DEBUG=true`, `LOG_LEVEL=debug` → stack traces and env shown to visitors on any error. | `.env` | `.env` is gitignored (not committed). **Rotate DB password & consider APP_KEY rotation; set production env values.** | ⏸ AP-02 |
| X-2 | High | `public/ssl-manager.php` (hosting provider's Auto-SSL installer, 843 lines) is web-reachable and unauthenticated; it can download/execute a binary and register the account. A copy also sits in the project root. | `public/ssl-manager.php` | Not removed (host tooling). Recommend deleting from webroot or protecting it. | ⏸ AP-02 |
| X-3 | Low | `public/error_log` (host PHP log) is web-readable. | `public/error_log` | Recommend deny rule / removal. | ⏸ AP-02 |
| X-4 | Low | No CI configuration; no deployment scripts in repo. | repo | Test commands documented; CI pipeline proposed. | 📋 |

---

## 3. Security controls now in place

| Control | Where |
|---|---|
| Tenant resolution & verification on every tenant route | `app/Http/Middleware/ResolveBusinessContext.php`, `app/Services/Tenancy/BusinessContext.php` |
| Ownership/membership-checked business switching | `BusinessContext::switchTo()` |
| Owner-only business administration | `EnsureBusinessManager` (`business.manager`), `BusinessPolicy` |
| Platform-admin separation | `EnsurePlatformAdmin` (`admin`) |
| Module access rights (audit → enforce switch) | `CheckModuleAccess` (`module:x`), `AccessRights` |
| Tenant-scoped validation & lookups | `Http/Requests/Concerns/TenantRules`, `Models/Concerns/BelongsToBusiness` |
| Atomic, row-locked stock & balance mutations | `Services/Inventory/StockService`, `Services/Finance/BalanceService` |
| Audit trail | `audit_logs` table, `Services/Audit/AuditLogger` (≈30 event types) |
| Login throttling, legacy hash upgrade | `AuthenticatedSessionController`, `LegacyPasswordService` |
| No error/SQL leakage | `Controller::failed()` |
| Destructive DB command guard | `AppServiceProvider`, `Support/Console/GuardedRollbackCommand` |
| Test-database guard | `tests/TestCase.php`, `phpunit.xml` |

CSRF: all state-changing forms already use `@csrf` (verified; the only form without it, `backend/profile/edit.blade.php`, has `action="#"` and is not routed). Blade output is escaped everywhere except one commented-out barcode helper. No raw SQL uses request input (all `selectRaw`/`DB::raw` are static). There are no file-upload endpoints in the current code (`business.img`/`users.userimg` are fixed to `def.png`).
