# Mauzo24 — Phase 3 Report: Roles and Permissions (RBAC)

Branch: `phase-03-access-control` (from `main` @ `7bce021`). **Committed locally, not pushed or merged.**

## 1. What was delivered

### 1.1 Permission architecture (additive tables)

| Table | Purpose |
|---|---|
| `permissions` | Catalog; `scope` = `business` (44 permissions) or `platform` (20) |
| `roles` | System templates (`businessid` NULL, `is_system`) and custom roles per business (`businessid` set) or for the platform; `is_active`, `copied_from_role_id`, `created_by` |
| `permission_role` | Role ↔ permission |
| `business_role_assignments` | User ↔ role **inside one business**; the same user can hold different roles in different businesses |
| `rbac_managed_users` | Marks users whose access in a business is governed by RBAC, so revoking every role never silently restores legacy rights |
| `permission_changes` | History of every role, permission and assignment change (actor, before/after, summary) |

Platform-level assignments continue to use the Phase 2 table `platform_user_roles` (its `role` column holds the role key). This means custom platform roles work without a new assignment table.

The catalog lives in `config/rbac.php`. It is synced by the migration and by `php artisan mauzo:rbac-sync` (idempotent; it repairs tampered system roles and never deletes custom roles).

### 1.2 Roles

- **Platform roles:**
  - Platform Owner (`super_admin`)
  - Platform Administrator (`admin`)
  - Support Officer (`support`)
  - Finance Officer (`finance`)
  - Read Only Auditor (`auditor`)
  - Custom platform roles (Platform → Roles & permissions).
- **Business roles:** Business Owner, Business Administrator, Manager, Sales Officer / Cashier, Inventory Officer, Accountant, Purchasing Officer, Read Only User.
  - These are system templates: they cannot be edited, but they can be copied.
  - Owners can also create custom roles.

### 1.3 Granular permissions (business scope)

| Module | Permissions |
|---|---|
| Dashboard & reports | `dashboard.view`, `analytics.view`, `reports.view`, `reports.export` |
| Sales | `sales.view/create/update/delete/refund`, `invoices.manage`, `receipts.manage`, `customers.manage` |
| Purchases | `purchases.view/create/update/delete`, `suppliers.manage` |
| Inventory | `inventory.view/adjust/delete` |
| Expenses | `expenses.view/create/update/delete/approve` |
| Banking | `banking.view/create/delete`, `banking.accounts.manage` |
| Wakala | `wakala.view/create/delete`, `wakala.agents.manage` |
| Assets | `assets.view/create/delete` |
| Production | `production.view/manage` (module tables exist; screens are planned) |
| Administration | `settings.view/manage`, `users.manage`, `roles.manage`, `subscriptions.view/manage` |

### 1.4 Legacy compatibility (`users.role`, `access_rights` preserved, never modified)

Access is resolved in this order (`App\Services\Rbac\BusinessAuthorizer`):

1. **Owner** of the business: every permission, always. This cannot be revoked or demoted.
2. **RBAC-managed member** (has an assignment or a `rbac_managed_users` row): only the permissions of their *active* roles.
3. **Legacy member:** `LegacyPermissionMapper` translates `access_rights` levels via `config('rbac.legacy_map')`:
   - Level 0 is none, 1 is view, 2 is view and add, 3 is full. For example, sales 2 gives `sales.view`, `sales.create`, `receipts.manage` and `customers.manage`.
   - No `access_rights` row means full module access, which was the Phase 1 behaviour.
   - Position `Owner` (co-owner) maps to Business Administrator.
4. **Legacy audit mode** (`MAUZO_ENFORCE_ACCESS_RIGHTS=false`, the current default) keeps the Phase 1 promise:
   - Legacy employees are *allowed* module actions that their old level lacked, and each one is audited as `authz.permission_would_deny`.
   - Administrative permissions are always enforced: `users.manage`, `roles.manage`, `subscriptions.*`.
   - RBAC-managed users are always fully enforced.

`php artisan mauzo:rbac-convert-legacy [--business=] [--dry-run]` turns legacy rights into editable custom roles named "Legacy access N":
- It creates one role per distinct permission set, so effective permissions are identical.
- It is idempotent.
- `access_rights` rows are kept.

### 1.5 Role management UI (business: *Roles & permissions*; platform: *Platform → Roles & permissions*)

- Roles list with search, status filter and member counts.
- Create and edit custom roles (name and description).
- A searchable, grouped permission matrix:
  - Per-module "select all".
  - "Select / clear all shown" for the current search.
  - A live counter.
  - Permissions you do not hold are locked.
- Copy any role, including system templates. Enable and disable roles. Delete roles that nobody holds.
- Employee → *Roles & effective permissions*:
  - Shows the access source (Owner, Role-based or Legacy).
  - Shows each effective permission and which role grants it.
  - Assign and revoke roles; only roles you are allowed to assign are listed.
  - Shows the legacy rights for reference.
- Employee creation can assign an access role directly.
- Permission change history, with search and an action filter.
- The legacy "Add/Update Access" placeholder buttons were replaced by the screen above.

### 1.6 Enforcement

- **Middleware `permission:a|b`** (any-of) on every tenant route. It returns HTML 403, or JSON `{message, required_permission}` for API calls.
- **Controllers apply type-specific checks** that a route cannot express:
  - Deleting a sale needs `sales.delete`; deleting a purchase needs `purchases.delete`, whichever URL is used.
  - Removing a sale line needs `sales.refund`; removing a purchase line needs `purchases.update`.
  - Suppliers need `suppliers.manage`; customers need `customers.manage`.
  - Invoice edits need `invoices.manage`.
- **Expense approval:**
  - Expenses recorded by someone without `expenses.approve` are *Pending*.
  - Approvers approve them; nobody can approve their own expense.
- **Gates:** one per permission key, so Blade uses `@can('sales.create')`. Sidebar and quick links are wrapped in `@can` / `@canany`, and action buttons are hidden when not allowed. Dead template links (`./html/apps/kanban/*`, the legacy admin block) were replaced with real Analytics, Monthly summary and Exports pages.
- **Landing page:** users without `dashboard.view` land on their first permitted page.
- **Anti-escalation (`RoleManager`, enforced in the service, not only the UI):**
  - You can only grant, assign or edit roles whose permissions you hold yourself (subset rule).
  - Nobody changes their own roles. This also applies at platform level.
  - System roles are immutable.
  - Only the owner may assign Business Owner. The owner cannot be given roles or demoted.
  - Roles and users of another business return 404.
  - Disabled roles cannot be assigned.
  - Assigned roles cannot be deleted.
  - Employees with permissions you lack cannot be edited or deleted by you.
  - Only the owner can create or modify `Owner` positions.
  - Blocked attempts are audited (`authz.escalation_blocked`, `authz.role_management_denied`).
- **Platform administrators get no business permissions:** only owners and members of a business are authorized there.
- **Identical web and API checks:** session-authenticated JSON API at `/api/v1` (`me`, `sales`, `products`, `expenses`, `POST customers`) uses the same middleware and services. It always answers in JSON (401/403/404/422).
- **CSV exports** (`reports/exports`) require `reports.export` plus the module's view permission. They are protected against spreadsheet formula injection.

## 2. Migration

`2026_12_15_000001_create_rbac_tables.php`:
- Additive and idempotent (`hasTable` guards); syncs the catalog.
- `down()` drops only the new tables.
- No existing table or column is changed.

## 3. Test results (2026-11-30)

| Suite | Result |
|---|---|
| SQLite (`./vendor/bin/pest`) | **321 passed, 1 skipped** (1241 assertions). The skip is the MariaDB-only migration test |
| MariaDB 10.11 (`./vendor/bin/pest -c phpunit.mariadb.xml`) | **322 passed** (1242 assertions) |
| Phase 3 tests (`tests/Feature/Rbac`, 8 files) | **51 passed** (308 assertions) |
| Production-schema proof (`scripts/verify-nondestructive-migration.sh` on a restored dump plus sample rows) | **PASS**: all 37 migrations applied; data in every pre-existing column unchanged; legacy table definitions preserved (additions only) |
| `mauzo:rbac-convert-legacy` on that copy | Dry run changes nothing; conversion gives an identical permission set; re-run creates 0 roles |
| `route:cache`, `config:cache`, `view:cache` | OK (241 routes) |
| Browser (Chromium) | Roles list, matrix search, create role, confirm-modal assignment, effective-permissions view and history all work. A worker's sidebar has no forbidden links and `/expense` returns 403. No horizontal overflow on iPhone 13. No JS errors |

Coverage of the Phase 3 test requirement:
- **Privilege escalation:** `EscalationTest` (8 tests) and `PlatformRbacTest`.
- **Cross-business access:** `EscalationTest` (roles/users of other businesses → 404) and `MultiBusinessTest`.
- **Missing permissions:** `EnforcementTest`, `ApiTest`, `NavigationTest`.
- **Role revocation:** `EnforcementTest` (revoke removes access, no legacy fallback), `RoleManagementTest` (disable), `CatalogAndLegacyCompatibilityTest`.
- **Legacy compatibility:** `CatalogAndLegacyCompatibilityTest` (mapping, audit mode, conversion, reversible migration) and the updated Phase 1 `PermissionsTest`.

Defect found and fixed while testing: revoking a user's last role made them fall back to legacy access_rights, which was usually *broader*. Fixed with the `rbac_managed_users` marker.

## 4. Remaining issues / decisions

- **AP-18:** legacy employees stay in audit mode until `MAUZO_ENFORCE_ACCESS_RIGHTS=true`. Recommended rollout:
  1. Run `mauzo:rbac-convert-legacy --dry-run`.
  2. Owners review it, then run the conversion. Converted users are enforced immediately.
  3. Turn enforcement on.
- **AP-19:** production module screens do not exist yet. `production.*` permissions are reserved.
- The JSON API is session-based (same-origin, CSRF for POST). Token auth for mobile clients needs Sanctum, a new dependency, and approval.
- The platform role keys `super_admin`, `admin`, `support`, `finance` and `auditor` stay as stored in `platform_user_roles`. Only the labels changed.

## 5. Recommended next steps

1. Review and merge `phase-03-access-control`. Run `php artisan migrate`; the catalog syncs automatically.
2. On production, run `php artisan mauzo:rbac-convert-legacy --dry-run`, review it, then convert business by business.
3. Phase 4: build the remaining module screens (production), token API, and per-role dashboards.
