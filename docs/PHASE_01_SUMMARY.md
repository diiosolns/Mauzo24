# Phase 1 — Foundation & Stabilization: Summary

Branch: `phase-01-foundation` (first commit = project exactly as received; second commit = Phase 1).
Nothing was pushed to a production branch.

## Deliverables

| # | Deliverable | Location |
|---|---|---|
| 1 | Updated working Laravel project | this branch |
| 2 | Database migrations | `database/migrations/0000_…_create_legacy_mauzo24_schema.php`, `2026_11_30_00000{1..4}_*.php` (+ neutralised scaffolds) |
| 3 | Architecture documentation | `docs/ARCHITECTURE.md` |
| 4 | Database compatibility report | `docs/DATABASE_COMPATIBILITY.md` |
| 5 | Module inventory & missing-feature matrix | `docs/MODULE_INVENTORY.md` |
| 6 | Automated tests & results | `tests/**`, `docs/TEST_RESULTS.md` |
| 7 | Issues requiring approval | `docs/APPROVALS_REQUIRED.md` |
| — | Module-by-module audit | `docs/SYSTEM_AUDIT.md` |
| — | Migration safety proof script | `scripts/verify-nondestructive-migration.sh` |

## Modified files (167: 68 added, 81 modified, 18 deleted)

**New — tenancy & security:** `app/Services/Tenancy/{BusinessContext,AccessRights,MembershipBackfill,BusinessIdGenerator}.php`, `app/Http/Middleware/{ResolveBusinessContext,EnsureBusinessManager,EnsurePlatformAdmin,CheckModuleAccess}.php`, `app/Policies/BusinessPolicy.php`, `app/Models/{BusinessMembership,AuditLog}.php`, `app/Models/Concerns/BelongsToBusiness.php`, `app/Services/Audit/AuditLogger.php`, `app/Services/Auth/LegacyPasswordService.php`, `app/Support/Console/GuardedRollbackCommand.php`, `config/mauzo.php`.

**New — finance/compat:** `app/Services/Finance/{BalanceService,TransactionNumber,InsufficientBalance}.php`, `app/Services/Inventory/StockService.php`, `app/Support/Legacy/{LegacyMoney,LegacyDate,TransactionTypes,LegacyStatus}.php`, `app/Console/Commands/{AuditLegacyData,SyncMemberships}.php`.

**New — validation:** 17 Form Requests under `app/Http/Requests/{Sales,Purchases,Finance,Auth,Concerns}` + `BusinessRequest`, `CustomerRequest`, `EmployeeRequest`.

**Modified controllers:** `Auth/AuthenticatedSessionController`, `Auth/RegisteredUserController`, `Controller` (base), `DashboardController` (switch + role only), `BusinessController`, `EmployeeController`, `TransactionController`, `PurchaseController`, `TransactionDetailController`, `ExpenseController`, `ProductController`, `BankInfoController`, `BankTransController`, `WakalaInfoController`, `WakalaTransController`, `AssetController`, `CustomerController`, `DropdownController`, `ItemFamilyController`, `AccessRightController`, `ProfileController`; new `Admin/UserController`.

**Modified models:** tenant trait added to 16 models; relationship keys fixed (`AccessRight`, `Asset`, `BankInfo`, `BankTrans`, `Customer`, `Dropdown`, `Electricity`, `ElectricityExpense`, `ItemFamily`); `User` (hidden credentials, memberships); `Business` (factory, memberships); `BusinessCat.php` → `BusinessCategory.php` + alias.

**Routing/config:** `routes/web.php` (rewritten: grouped by module, duplicates/broken routes removed, all view-referenced names and URIs kept), `routes/auth.php` (throttles), `bootstrap/app.php` (middleware aliases), `app/Providers/AppServiceProvider.php`, `.env.example`, `phpunit.xml`, new `phpunit.mariadb.xml`, `storage/framework/views/.gitignore`.

**Views:** only `resources/views/profile/partials/delete-user-form.blade.php` (missing route parameter). No layout/CSS/JS changes.

**Deleted (after reference checks):** 11 empty scaffold controllers, duplicate `app/Http/Controllers/barcode_labels.blade.php`, two `* - Copy.php` view files, Breeze tests for e-mail login/verification (replaced by phone-login tests).

## Migration impact on production

Running `php artisan migrate --force` on the production database will:

1. Record the neutralised scaffold migrations as run (no SQL).
2. Skip every legacy table (`0000_…` creates only missing tables).
3. `ALTER TABLE users ADD remember_token varchar(100) NULL`.
4. `CREATE TABLE business_user` and backfill it (inserts only).
5. `CREATE TABLE audit_logs`.
6. Add 30 secondary indexes (`m24_*`) on 22 tables — online in InnoDB; run off-peak.

No existing column, table, index or row is modified or removed (verified with `scripts/verify-nondestructive-migration.sh`). Rollback of the new migrations drops only what they created — but `migrate:rollback` is itself blocked unless `MAUZO_ALLOW_DESTRUCTIVE_DB_COMMANDS=true`.

## Deployment checklist

1. **Backup** the production database.
2. Rotate DB password; fix production `.env` (see AP-02).
3. Restore the backup into a scratch DB and run `scripts/verify-nondestructive-migration.sh <scratch-db>`.
4. Deploy code: `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`.
5. `php artisan migrate --force`
6. `php artisan mauzo:sync-memberships` → review flagged users (AP-11).
7. `php artisan mauzo:audit-data` → keep the report for AP-04/05/06.
8. `php artisan config:cache && php artisan route:cache && php artisan view:cache` (route caching works again).
9. Smoke test: owner login, switch business, record a sale/purchase/expense/bank deposit, worker login.

## Behaviour changes users may notice

| Change | Who |
|---|---|
| Switching to a business you neither own nor belong to → 403 | anyone who relied on the open switch |
| Employee management & access-rights pages → Owners only | Workers / Worker2 |
| Employee role must be Owner/Worker/Worker2 | Owners |
| Business edit/delete → owner only; active business cannot be deleted | — |
| Owners cannot self-delete their account while owning businesses | Owners |
| Validation errors instead of SQL errors/blank pages (e.g. purchase without items, customer without type, negative bank amount) | all |
| Generic error message instead of raw exception text | all |
| 5 failed logins per phone+IP → 60 s lockout | all |
| Scan purchases may exceed current stock; scan type limited to Income/Purchase | scan users |
| Editing a transaction and choosing "Sales" stores `Income` (keeps it on the dashboard) | Owners |

## Unresolved / deferred

See `docs/APPROVALS_REQUIRED.md` (AP-01 … AP-12) and the 📋 rows in `docs/SYSTEM_AUDIT.md`. Most important: secrets rotation and `ssl-manager.php` (AP-02), stock reversal on delete (AP-03), access-rights enforcement (AP-01), money column types (AP-04).
