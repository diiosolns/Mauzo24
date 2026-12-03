# Mauzo24 — Architecture (release 1.0.0)

## 1. Shape of the application

Laravel 11 monolith, server-rendered Blade (DashLite-style template under `public/backend`), MariaDB.
Business tables are legacy (pre-Laravel naming: singular tables, string `businessid` tenant key, `userid` foreign keys, no FK constraints).

```
Browser ──► routes/web.php
              │  auth            (session guard, users table, phone login)
              │  business        ResolveBusinessContext  → verifies active business
              │  permission:a|b  RequirePermission       → BusinessAuthorizer (RBAC → legacy access_rights)
              │  platform:<ability> (Phase 2)            → PlatformAccess (platform roles)
              │  force.json      ForceJsonResponse       → /api/v1 (same permissions as web)
              │  admin           EnsurePlatformAdmin     → users.role = admin
              ▼
          Controllers (thin-ish; legacy query code retained)
              │  Form Requests (Http/Requests/**)   tenant-scoped validation
              │  $this->businessId()                verified tenant id
              ▼
          Services
              ├─ Tenancy/BusinessContext      who is acting on which business
              ├─ Rbac/BusinessAuthorizer      owner → RBAC roles → legacy mapper (Phase 3)
              ├─ Rbac/RoleManager             role CRUD, assignments, anti-escalation, history
              ├─ Rbac/PermissionCatalog       config/rbac.php ↔ permissions/roles tables
              ├─ Analytics/BusinessAnalytics  KPIs & chart series (Phase 4; rules in PHASE_04_REPORT.md)
              ├─ Analytics/BusinessInsights   alerts: low stock, overdue, spikes, decline, slow stock
              ├─ Analytics/DashboardData      permission-aware, cached dashboard payload (web + API)
              ├─ Tenancy/MembershipBackfill   legacy → business_user
              ├─ Tenancy/BusinessIdGenerator  MB25xxxx identifiers
              ├─ Inventory/StockService       locked stock mutations
              ├─ Finance/BalanceService       locked bank / wakala balances
              ├─ Finance/TransactionNumber    '24' + id document numbers
              ├─ Audit/AuditLogger            audit_logs
              └─ Auth/LegacyPasswordService   md5/sha1 → bcrypt upgrade
          Support/Legacy (compatibility readers)
              LegacyMoney · LegacyDate · TransactionTypes · LegacyStatus
              ▼
          Eloquent models (+ BelongsToBusiness scopes) ──► MariaDB
```

## 2. Multi-business model

### 2.1 Identifiers
* A business is identified everywhere by the **string** `business.businessid` (e.g. `MB250042`). `business.id` is only used by the business CRUD screens. This identifier is preserved; no table was re-keyed.
* `users.businessid` keeps its legacy meaning of **"the business this user is currently working in"** (the *active-business pointer*). All legacy queries (`where('businessid', …)`) read it.

### 2.2 Membership (`business_user`, new)

| column | meaning |
|---|---|
| `businessid` | legacy string id (collation matches `business`) |
| `user_id` | `users.id` |
| `role` | role **inside this business**: `Owner`, `Worker`, `Worker2` |
| `status` | `Active` grants access; anything else (e.g. `Suspended`) does not |
| `source` | provenance: `owner`, `access_rights`, `home`, `created` |

A user is **authorised** for a business if they **own** it (`business.userid = users.id`) **or** have an **Active** membership row. Ownership is always honoured even without a row, so data created outside the app cannot lock owners out.

Backfill rules (`MembershipBackfill`, run by the migration and by `php artisan mauzo:sync-memberships`):

1. Every business owner → `Owner`.
2. Every `access_rights (businessid, userid)` row → member with `users.role`.
3. Users who own no business and have no `access_rights` row → member of `users.businessid` (employees created before access rights existed).
4. Users who own a business but point at a business they neither own nor have rights in are **not trusted** (likely the result of the old open switch). They are listed by the command and moved back to their own business on their next request.

### 2.3 BusinessContext lifecycle (per request)

```
ResolveBusinessContext
  └─ BusinessContext::forget()           (scoped singleton; fresh per request/job)
  └─ resolve():
        pointer = users.businessid
        if canAccess(pointer)   → active = pointer
        elif user has any authorised business
                                → active = first (owned first); persist pointer; audit tenancy.active_business_reset
        else                    → null  → 403 (platform admins pass through without tenant)
        session('business') ← fresh copy of the business row (legacy views read it)
  └─ View::share('currentBusiness')
```

`switchTo($businessid)` re-checks `canAccess`, persists the pointer, refreshes the session copy and audits `business.switched` / `business.switch_denied`.

### 2.4 Applying tenant scope

| Layer | Mechanism |
|---|---|
| Routes | every tenant route is inside `Route::middleware(['auth','business'])` |
| Controllers | `$this->businessId()` (verified) instead of trusting the user model |
| Lookups by id | `Model::forCurrentBusiness()->findOrFail($id)` / `forBusiness($bid)` (trait `BelongsToBusiness` on all tenant models) |
| Validation | `existsInBusiness('product')` etc. in Form Requests |
| Locks | `StockService::lockProduct($bid, $id)`, `BalanceService::lockBankAccount/lockAgent($bid, $id)` |
| Reports / downloads | dashboard, analytics, filters, barcode print all read `businessId()` behind the middleware |
| Future APIs | add `auth:sanctum` + `business` to the API group; the context works for any guard that returns `App\Models\User` |

The scope is an explicit **local scope**, not a global scope, so console commands, the backfill and cross-business admin reporting keep working. Making it a global scope is a Phase 2 option once all query paths have test coverage.

## 3. Roles and permissions (Phase 3 RBAC — see `PHASE_03_REPORT.md`)

| Layer | Source | Effect |
|---|---|---|
| Platform | `platform_user_roles.role` → `roles`/`permission_role` (scope `platform`); legacy `users.role = admin` = Platform Owner | `platform:<ability>` middleware. **No business permissions.** |
| Business owner | `business.userid` | Every business permission; cannot be demoted |
| Business member (RBAC) | `business_role_assignments` (per business) + `rbac_managed_users` | Union of the user's **active** roles; always enforced |
| Business member (legacy) | `access_rights` levels via `config('rbac.legacy_map')`; no row = full module access; position Owner = Business Administrator | Audit mode (`MAUZO_ENFORCE_ACCESS_RIGHTS=false`): module denials allowed and logged as `authz.permission_would_deny`; `users.manage`, `roles.manage`, `subscriptions.*` always enforced |

Enforcement points:
- The `permission:` middleware on routes.
- `Controller::requirePermission()` for type-specific checks.
- Gates per permission key (Blade `@can`).
- `RoleManager`, which applies the subset rule, blocks self-changes, keeps system roles immutable, makes the Business Owner role owner-only, scopes roles to the business, and records history.

## 4. Financial write paths

All money-moving operations follow the same pattern:

```php
DB::transaction(function () {
    $row = Service::lock…($businessid, $id);   // SELECT … FOR UPDATE, tenant-scoped
    // domain checks (stock, balance) → throw RuntimeException / InsufficientBalance
    // legacy arithmetic, unchanged
    // insert ledger / header / lines
});
$audit->log('…');
```

| Operation | Controller | Stock / balance effect (legacy, unchanged) |
|---|---|---|
| Sale | `TransactionController@store` | `qnty -= n`, `totalprice -= n × unitprice`; line cost = avg cost (`totalprice/qnty`) |
| Quick sale | `@store_easy` | none; 80/20 cost/profit |
| Scan sale/purchase | `@scan_store` | `Item` products only; purchase adds `n × unitprice` |
| Purchase | `PurchaseController@store` | `qnty += n`, `totalprice += line total` |
| Quick purchase | `@store_easy` | none |
| Bank deposit / withdraw | `BankTransController@store` | `balance ±= amount` (withdraw requires funds) |
| Wakala Cash-In / Cash-Out | `WakalaTransController@store` | Cash-In debits float, Cash-Out credits float |
| Deletes | respective `destroy` | documents are cancelled and their stock and money reversed (AP-24); removing a single line reverses its stock and trims payments (AP-03, `DocumentLineRemoval`) |

Document numbers: rows are inserted with placeholder `00000000` and renumbered to `'24' . str_pad(id, 6, '0')` inside the same transaction (`TransactionNumber`). The placeholder doubles as the scan-cart marker, so it must never be committed.

## 5. Audit trail

`audit_logs(businessid, user_id, event, auditable_type, auditable_id, old_values, new_values, meta, ip_address, user_agent, created_at)`.
Writes never break the request (failures go to the application log). Passwords/tokens are masked.

Events: `auth.login`, `auth.login_failed`, `auth.lockout`, `auth.logout`, `auth.registered`, `auth.password_rehashed`, `tenancy.active_business_reset`, `tenancy.no_authorised_business`, `business.switched`, `business.switch_denied`, `business.created|updated|deleted`, `employee.created|updated|deleted`, `user.profile_updated`, `user.self_deleted`, `authz.manager_denied`, `authz.module_denied`, `authz.module_would_deny`, `sale.created`, `purchase.created`, `transaction.scan_created|updated|deleted|line_deleted`, `expense.created|updated|deleted`, `product.updated|deleted`, `customer.deleted`, `asset.deleted`, `bank.transaction_created|transaction_deleted|account_updated|account_deleted`, `wakala.transaction_created|transaction_deleted|agent_updated|agent_deleted|capital_changed`.

## 6. Database safety rails

* `0000_00_00_000000_create_legacy_mauzo24_schema.php` — creates the 39 production tables **only if missing** (fresh dev/CI/test DBs); `down()` is a no-op.
* All scaffold migrations neutralised (no-op up/down) but kept so existing `migrations` rows still resolve.
* New Phase 1 migrations are additive and reversible (drop only what they created).
* `migrate:fresh|refresh|reset|rollback` and `db:wipe` are refused unless `APP_ENV=testing` or `MAUZO_ALLOW_DESTRUCTIVE_DB_COMMANDS=true`.
* Tests run on in-memory SQLite by default; `tests/TestCase` aborts before migrating any database not named `:memory:`/`*_test`.
* `scripts/verify-nondestructive-migration.sh <copy-db>` proves a migration run is additive (per-table `SHOW CREATE TABLE` + `CHECKSUM TABLE`).

## 7. Configuration (`config/mauzo.php`)

| Env var | Default | Purpose |
|---|---|---|
| `MAUZO_ENFORCE_ACCESS_RIGHTS` | `false` | enforce `access_rights` instead of audit-only |
| `MAUZO_LEGACY_PASSWORD_ALGOS` | `md5,sha1` | digests accepted (then upgraded) at login |
| `MAUZO_ALLOW_DESTRUCTIVE_DB_COMMANDS` | `false` | allow fresh/reset/rollback/wipe outside tests |
| `MAUZO_LOGIN_MAX_ATTEMPTS` / `MAUZO_LOGIN_DECAY_SECONDS` | `5` / `60` | login throttling |

## 8. Operational commands

| Command | Writes? | Purpose |
|---|---|---|
| `php artisan mauzo:sync-memberships` | inserts into `business_user` only | re-run backfill; list untrusted pointers |
| `php artisan mauzo:audit-data [--json]` | read-only | orphans, cross-tenant references, vocabularies, unparseable money/dates |

## 9. Platform administration (Phase 2)

Platform (SaaS-owner) functions live under `/platform` and are completely separate from tenant routes:

* **Access:** `PlatformAccess` resolves platform roles (`platform_user_roles` + legacy `users.role = admin`) to abilities from `config/platform.php`. Middleware `platform[:ability]` guards every route; Gates `platform.<ability>` drive the views. Platform roles never grant tenant data access.
* **Subscriptions:** `SubscriptionService` owns the lifecycle state machine; `InvoiceService` numbers and recalculates invoices; `PaymentService` is the only path that can mark money as received (verification, gateway confirmation with amount match, refunds, reconciliation); `FeatureGate` answers plan features/limits; middleware `subscription` (enforcement mode) and `plan.feature:<key>` apply them to tenant routes.
* **Gateways:** `Payments\Contracts\PaymentGateway` + `GatewayManager` (config `platform.gateways`). Drivers must only report `CONFIRMED` on authoritative provider confirmation.
* **Notifications:** `app/Notifications/*` extend `PlatformNotification` (database + mail, per-user preferences, global mail switch); `Notifier` decides recipients. Synchronous delivery (cPanel-friendly).
* **Metrics/reports:** `PlatformMetrics` and `PlatformReports` query the database directly; `Support\Platform\DateBucket` keeps date grouping portable (MySQL/MariaDB/SQLite).
* **Settings:** `PlatformSettings` (table `platform_settings`, typed defaults in `config/platform.php`).
* **Lifecycle job:** `mauzo:subscriptions:process`, scheduled daily via `routes/console.php`.

Details: `docs/DEVELOPMENT_PROGRESS.md`, `docs/PHASE_02_REPORT.md`.

## 10. Later phases (summary)

| Phase | Where | Report |
|---|---|---|
| 4 Analytics | `Services/Analytics/*` (`BusinessAnalytics`, `DashboardData`, `DataVersion` cache keys) | `PHASE_04_REPORT.md` |
| 5 Operations | `Services/{Sales,Purchases,Inventory,Finance,Banking,…}`: every stock, money and account change goes through a ledger service inside one DB transaction | `PHASE_05_REPORT.md` |
| 6 Documents | `Services/Documents/*` (numbering, lifecycle, `DocumentRenderer` for PDF / QR, public verification by secret token) | `PHASE_06_REPORT.md` |
| 7 Reports | `Reports/*` registry + runner; exports streamed with OpenSpout and dompdf; database queue | `PHASE_07_REPORT.md` |
| 8 UI | `Support/Prefs`, locale middleware, `lang/sw.json`, `partials/ui-kit`, theme script before first paint | `PHASE_08_REPORT.md` |
| 9 API | `routes/api.php` → `Api/V1/*`, middleware `api.context` / `api.business` / `idempotent`, `TokenService`, sync cursors and tombstones; it reuses the same domain services as the web | `PHASE_09_REPORT.md`, `api/README.md` |

## 11. Release hardening (Phase 10)

```
every response ──► SecurityHeaders (X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy,
                    frame/base/form/object CSP, HSTS in production over HTTPS; X-Powered-By removed)
public/.htaccess ─► no dotfiles, logs, dumps, composer/package files; no directory listing
```

- **Output escaping.** Blade `{{ }}` everywhere. Data embedded in scripts uses `Js::from` (hex-encoded `< > & ' "`). Legacy views that build rows in JavaScript template literals use `App\Support\Html::inTemplate()`, which also escapes `` ` `` and `${`. Client-side row builders escape before `innerHTML`.
- **Audit log** (`AuditLog` model) is append-only: updates and deletes throw.
- **Tokens follow the password.** The `User::updated` hook revokes all API tokens when the password changes, from any screen. It keeps the token making the change, and it skips upgrades of an outdated hash at sign-in.
- **Backups.** `Services/Backup/DatabaseBackup` (dump + manifest) and `DatabaseRestore` (restore into another connection + verify). They are pure PHP; see `BACKUP_AND_RECOVERY.md`.
- **Readiness.** `mauzo:deploy-check` reads configuration, the database, the filesystem, the scheduler heartbeat (`Cache` key written every minute by the scheduler) and the web root. It is read-only.
