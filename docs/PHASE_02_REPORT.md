# Phase 2 — Platform Administration: Report

Branch `phase-02-platform` (from `main` = Phase 1). Not pushed, not merged.

## 1. Implemented capabilities

| Requirement | Capability | Where |
|---|---|---|
| 1 Dashboard | 8 KPI cards, 6 charts, 7 period filters incl. custom range, all from DB | `Platform\DashboardController`, `PlatformMetrics`, `platform/dashboard.blade.php` |
| 2 Business management | Directory (search/filter/sort/paginate), register (new/existing owner), edit profile, owner transfer, users, subscription & billing history, activate/suspend/reactivate/archive with reason + history, categories & types, aggregate usage, activity/audit | `Platform\BusinessController`, `CatalogController`, `BusinessAdministration` |
| 3 User management | Search/filter, profile & memberships, suspend/reactivate (sessions ended), platform roles grant/revoke with owner-role protection, ownership transfer (business page), secure one-time access reset, login & account activity | `Platform\UserController`, `UserAdministration`, `PlatformAccess`, `Auth\AccessResetController` |
| 4 Subscriptions | Plans, TZS prices per cycle, features & limits, subscriptions, invoices, payments, refunds, lifecycle events; trials, monthly/quarterly/annual, upgrades (pro-rata credit), downgrades (at renewal), renewals, expiry, grace, manual approval, payment confirmation, suspend/reactivate, cancel, extend, feature restrictions, enforcement modes, daily lifecycle job; legacy records readable | `SubscriptionService`, `InvoiceService`, `FeatureGate`, `PlanController`, `SubscriptionController`, `InvoiceController`, middleware `subscription` / `plan.feature` |
| 5 Payments | Manual, bank transfer, mobile money recording; references & receipts; verification; rejection; refunds; reconciliation; audit trail; provider-agnostic gateway interface; no auto-confirmation | `PaymentService`, `Payments\Contracts\PaymentGateway`, `GatewayManager`, `ManualGateway`, `PaymentController` |
| 6 Notifications | DB + e-mail for registration, activation, expiry, upcoming renewal, payment received/failed/submitted, suspicious activity, suspension, announcements; centre with read/unread; per-user preferences | `app/Notifications/*`, `Notifier`, `NotificationController`, `AnnouncementController` |
| 7 Reports & settings | 6 reports + CSV; branding, support contacts, notification settings, subscription rules, feature flags | `PlatformReports`, `ReportController`, `PlatformSettings`, `SettingsController` |
| 8 UI | Sidebar (ability-filtered), KPI cards with icons, Chart.js charts, searchable tables, filters, pagination, confirmation modals, empty states, responsive | `platform/layouts/app.blade.php`, `platform/partials/*` |
| 9 Deliverables | Controllers, services, policies/abilities, routes, models, Blade views, migrations, seeders, tests, commands | see §4 |

Owner-side additions: Billing portal (`/billing`), notification centre (`/notifications`), real notification panel in the existing header, subscription banner, plan limits on employees/products/businesses.

## 2. Platform roles

| Ability | super_admin | admin | finance | support |
|---|:-:|:-:|:-:|:-:|
| Dashboard | ✓ | ✓ | ✓ | ✓ |
| View businesses / usage | ✓ | ✓ | view only | ✓ |
| Manage businesses, catalog | ✓ | ✓ | – | – |
| View / manage users | ✓ | ✓ | – | view only |
| Reset user access | ✓ | ✓ | – | ✓ |
| Manage platform roles | ✓ | ✓ (not platform owner) | – | – |
| Subscriptions view / manage | ✓ | ✓ | ✓ | view only |
| Plans & pricing | ✓ | ✓ | – | – |
| Payments record / verify / refund | ✓ | ✓ | ✓ | view only |
| Reports | ✓ | ✓ | ✓ | – |
| Audit history | ✓ | ✓ | – | ✓ |
| Announcements | ✓ | ✓ | – | – |
| Platform settings | ✓ | – | – | – |

## 3. Test report

- SQLite: **271 tests, 933 assertions — passed** (1 skipped: MySQL-only analytics).
- MariaDB 10.11: **271 tests, 934 assertions — passed**.
- Production-schema migration proof: PASS (`scripts/verify-nondestructive-migration.sh`).
- Browser verification (Chromium/Playwright, desktop + iPhone 13): charts render, tabs/modals work, no horizontal overflow, no JS errors. Found and fixed during this pass: confirmation-modal CSS missing on business-side pages; spline overshoot on the registrations chart.
- **Phase 1 safety defect fixed:** the test-database guard never ran (the `RefreshDatabase` trait's empty `beforeRefreshingDatabase()` took precedence over the `TestCase` override). It now runs in `setUpTraits()`, refuses cached configuration, and is proven by `tests/Unit/TestDatabaseGuardTest.php` and a refused run against a MariaDB copy.
- Defects found by the Phase 2 tests and fixed: missing `SubscriptionPlanFeature::plan()`, view-shared banner leaking between requests, unsafe collection lookup in the registrations report, legacy `business_type`/`business_cat`/`country` models writing to non-existent timestamp columns, test isolation under MariaDB DDL auto-commit.

### Phase 2 tests (SQLite run)

```
   PASS  Tests\Feature\Platform\BusinessManagementTest
  ✓ directory search, filters and pagination
  ✓ registering a business with a new owner creates owner, membership,…
  ✓ registering for an existing owner adds a second business
  ✓ profile edits are audited
  ✓ suspending a business blocks its users, notifies the owner, and rea…
  ✓ an owner whose active business is suspended is moved to another of…
  ✓ archiving requires a reason and is recorded
  ✓ ownership transfer keeps the previous owner as a worker when asked
  ✓ ownership transfer can remove the previous owner entirely
  ✓ business page shows users, subscription history and aggregate usage…
  ✓ categories and types can be managed; a type in use cannot be delete…
   PASS  Tests\Feature\Platform\CommandsAndMigrationsTest
  ✓ platform-setup seeds plans idempotently and grandfathers existing b…
  ✓ the seeder never overwrites edited prices
  ✓ the production seeder no longer creates a test user
  ✓ the first platform owner can be bootstrapped from the console
  ✓ the lifecycle command is scheduled daily
  ✓ phase 2 migrations are additive, keep legacy data, and are reversib…
  ✓ existing users default to Active after the migration
   PASS  Tests\Feature\Platform\EnforcementAndBillingTest
  ✓ businesses without any subscription keep full access (deploy-safe)
  ✓ grandfathered businesses get every feature with no expiry
  ✓ plan features gate modules
  ✓ plan limits block new users and products beyond the limit
  ✓ enforcement modes: warn shows a banner, enforce makes the account r…
  ✓ owners see their billing page; workers cannot
  ✓ owner requests a plan and submits a payment reference that stays pe…
  ✓ owners cannot pay or view another business's invoice
  ✓ feature flags switch owner billing features off
  ✓ closing registrations blocks the sign-up form
   PASS  Tests\Feature\Platform\NotificationsTest
  ✓ users only see their own notifications and can mark them read/unrea…
  ✓ opening a notification marks it read and follows its link
  ✓ the business layout shows the unread badge and real notifications
  ✓ preferences can disable a channel
  ✓ e-mail is sent only when enabled and the user has an address
  ✓ mail rendering works end-to-end with the array mailer
  ✓ announcements reach the chosen audience
  ✓ announcements can be disabled by flag
  ✓ preferences page lists the right notification types per audience
   PASS  Tests\Feature\Platform\PaymentsTest
  ✓ recording notifies verifiers; verification requires an authorised u…
  ✓ mobile money and bank payments need a provider reference
  ✓ duplicate provider references are refused
  ✓ rejection notifies the owner and never activates
  ✓ the manual gateway never confirms a payment by itself
  ✓ gateway confirmations are accepted only when confirmed with a match…
  ✓ gateway failures mark the payment failed
  ✓ refunds are bounded and update payment and invoice
  ✓ unallocated verified payments can be reconciled to an invoice
  ✓ payments cannot be reconciled across businesses
  ✓ legacy subscription_payment records stay readable
   PASS  Tests\Feature\Platform\PlatformAccessTest
  ✓ business owners and workers can never open platform pages with ('pl…
  ✓ business owners and workers can never open platform pages with ('pl…
  ✓ business owners and workers can never open platform pages with ('pl…
  ✓ business owners and workers can never open platform pages with ('pl…
  ✓ business owners and workers can never open platform pages with ('pl…
  ✓ business owners and workers can never open platform pages with ('pl…
  ✓ business owners and workers can never open platform pages with ('pl…
  ✓ business owners and workers can never open platform pages with ('pl…
  ✓ business owners and workers can never open platform pages with ('pl…
  ✓ business owners and workers can never open platform pages with ('pl…
  ✓ business owners and workers can never open platform pages with ('pl…
  ✓ business owners and workers can never open platform pages with ('pl…
  ✓ business owners and workers can never open platform pages with ('pl…
  ✓ business owners and workers can never open platform pages with ('pl…
  ✓ guests are redirected to login
  ✓ a super admin can open every platform page with ('platform.dashboar…
  ✓ a super admin can open every platform page with ('platform.business…
  ✓ a super admin can open every platform page with ('platform.business…
  ✓ a super admin can open every platform page with ('platform.catalog.…
  ✓ a super admin can open every platform page with ('platform.users.in…
  ✓ a super admin can open every platform page with ('platform.plans.in…
  ✓ a super admin can open every platform page with ('platform.subscrip…
  ✓ a super admin can open every platform page with ('platform.invoices…
  ✓ a super admin can open every platform page with ('platform.payments…
  ✓ a super admin can open every platform page with ('platform.payments…
  ✓ a super admin can open every platform page with ('platform.payments…
  ✓ a super admin can open every platform page with ('platform.announce…
  ✓ a super admin can open every platform page with ('platform.reports.…
  ✓ a super admin can open every platform page with ('platform.settings…
  ✓ legacy users.role = admin keeps platform owner access
  ✓ role abilities are enforced per route
  ✓ sidebar only shows sections the role may open
  ✓ only a platform owner can grant the platform owner role
  ✓ support and finance cannot manage roles at all
  ✓ the last platform owner cannot be revoked
  ✓ platform roles grant no access to a business's own screens
  ✓ suspended platform staff lose platform access
   PASS  Tests\Feature\Platform\PlatformDashboardTest
  ✓ KPIs are computed from real data (verified revenue only, refunds de…
  ✓ period filters restrict flow figures
  ✓ chart series have consistent shapes
  ✓ the dashboard renders with filters and real numbers
   PASS  Tests\Feature\Platform\PlatformPagesRenderTest
  ✓ detail pages render with data
  ✓ owner billing pages render
  ✓ confirmation modals guard destructive actions
  ✓ empty states are meaningful
  ✓ legacy admin URLs redirect into the platform
  ✓ platform staff without a business land on the platform dashboard
   PASS  Tests\Feature\Platform\ReportsAndSettingsTest
  ✓ every report renders with real rows with ('registrations')
  ✓ every report renders with real rows with ('revenue')
  ✓ every report renders with real rows with ('collections')
  ✓ every report renders with real rows with ('subscriptions')
  ✓ every report renders with real rows with ('user-growth')
  ✓ every report renders with real rows with ('audit')
  ✓ reports contain the expected figures
  ✓ CSV export streams headers and rows and is audited
  ✓ CSV export neutralises spreadsheet formulas
  ✓ the audit report needs the audit ability
  ✓ settings are saved, validated, audited and take effect
  ✓ invalid settings are rejected
  ✓ only platform owners can change settings
  ✓ plans and TZS prices can be edited; prices apply to new invoices on…
  ✓ new plans can be created
   PASS  Tests\Feature\Platform\SubscriptionLifecycleTest
  ✓ self-registration starts a free trial on the configured plan
  ✓ requesting a plan creates a pending subscription and an invoice; re…
  ✓ verifying the full payment activates the plan for the cycle length…
  ✓ partial payments leave the invoice partially paid and the subscript…
  ✓ a new paid plan replaces the trial
  ✓ manual approval activates without payment and keeps the invoice out…
  ✓ renewal extends from the current end date and applies a scheduled d…
  ✓ upgrades are credited with the unused value of the current paid per…
  ✓ the lifecycle command moves expired periods to grace, then expired,…
  ✓ renewal invoices and reminders are issued once ahead of expiry
  ✓ admin actions: suspend, reactivate, extend, cancel
  ✓ assigning a plan from the platform UI issues an invoice
   PASS  Tests\Feature\Platform\UserManagementTest
  ✓ users can be searched and filtered
  ✓ suspending a user ends their session and blocks login; reactivation…
  ✓ admins cannot suspend themselves or a platform owner
  ✓ access reset issues a single-use, hashed, expiring link
  ✓ expired reset links do not work and new links invalidate old ones
  ✓ support may reset access but not suspend users
  ✓ user profile shows memberships and login activity
  ✓ repeated failed logins raise a suspicious-activity notification
```

## 4. Files changed (vs `main`)

Plus: `docs/DEVELOPMENT_PROGRESS.md`, `docs/PHASE_02_REPORT.md`, `tests/TestCase.php`, `tests/Unit/TestDatabaseGuardTest.php`.

```
A	app/Console/Commands/GrantPlatformOwner.php
A	app/Console/Commands/PlatformSetup.php
A	app/Console/Commands/ProcessSubscriptions.php
D	app/Http/Controllers/Admin/UserController.php
A	app/Http/Controllers/Auth/AccessResetController.php
M	app/Http/Controllers/Auth/AuthenticatedSessionController.php
M	app/Http/Controllers/Auth/RegisteredUserController.php
A	app/Http/Controllers/BillingController.php
M	app/Http/Controllers/BusinessController.php
M	app/Http/Controllers/DashboardController.php
M	app/Http/Controllers/EmployeeController.php
A	app/Http/Controllers/NotificationController.php
A	app/Http/Controllers/Platform/AnnouncementController.php
A	app/Http/Controllers/Platform/BusinessController.php
A	app/Http/Controllers/Platform/CatalogController.php
A	app/Http/Controllers/Platform/DashboardController.php
A	app/Http/Controllers/Platform/InvoiceController.php
A	app/Http/Controllers/Platform/PaymentController.php
A	app/Http/Controllers/Platform/PlanController.php
A	app/Http/Controllers/Platform/ReportController.php
A	app/Http/Controllers/Platform/SettingsController.php
A	app/Http/Controllers/Platform/SubscriptionController.php
A	app/Http/Controllers/Platform/UserController.php
M	app/Http/Controllers/ProductController.php
A	app/Http/Middleware/EnsureAccountActive.php
A	app/Http/Middleware/EnsurePlanFeature.php
A	app/Http/Middleware/EnsurePlatformAccess.php
A	app/Http/Middleware/EnsureSubscriptionAllows.php
M	app/Http/Middleware/ResolveBusinessContext.php
A	app/Http/Requests/Platform/BusinessProfileRequest.php
A	app/Http/Requests/Platform/PlanRequest.php
A	app/Http/Requests/Platform/RecordPaymentRequest.php
M	app/Models/Business.php
M	app/Models/BusinessCategory.php
M	app/Models/BusinessType.php
M	app/Models/Country.php
A	app/Models/Platform/AccessResetToken.php
A	app/Models/Platform/BusinessStatusHistory.php
A	app/Models/Platform/BusinessSubscription.php
A	app/Models/Platform/LegacySubscriptionPayment.php
A	app/Models/Platform/NotificationPreference.php
A	app/Models/Platform/PaymentRefund.php
A	app/Models/Platform/PaymentTransaction.php
A	app/Models/Platform/PlatformAnnouncement.php
A	app/Models/Platform/PlatformSetting.php
A	app/Models/Platform/PlatformUserRole.php
A	app/Models/Platform/SubscriptionEvent.php
A	app/Models/Platform/SubscriptionInvoice.php
A	app/Models/Platform/SubscriptionPlan.php
A	app/Models/Platform/SubscriptionPlanFeature.php
A	app/Models/Platform/SubscriptionPlanPrice.php
M	app/Models/User.php
A	app/Notifications/BusinessRegistered.php
A	app/Notifications/BusinessStatusChanged.php
A	app/Notifications/PaymentFailed.php
A	app/Notifications/PaymentReceived.php
A	app/Notifications/PaymentSubmitted.php
A	app/Notifications/PlatformAnnouncementNotification.php
A	app/Notifications/PlatformNotification.php
A	app/Notifications/RenewalUpcoming.php
A	app/Notifications/SubscriptionActivated.php
A	app/Notifications/SubscriptionExpired.php
A	app/Notifications/SuspiciousAccountActivity.php
M	app/Providers/AppServiceProvider.php
A	app/Services/Notifications/Notifier.php
A	app/Services/Payments/Contracts/PaymentGateway.php
A	app/Services/Payments/GatewayManager.php
A	app/Services/Payments/GatewayResult.php
A	app/Services/Payments/Gateways/ManualGateway.php
A	app/Services/Payments/PaymentService.php
A	app/Services/Platform/BusinessAdministration.php
A	app/Services/Platform/PlatformAccess.php
A	app/Services/Platform/PlatformMetrics.php
A	app/Services/Platform/PlatformReports.php
A	app/Services/Platform/PlatformSettings.php
A	app/Services/Platform/UserAdministration.php
A	app/Services/Subscriptions/FeatureGate.php
A	app/Services/Subscriptions/InvoiceService.php
A	app/Services/Subscriptions/SubscriptionService.php
M	app/Services/Tenancy/BusinessContext.php
A	app/Support/Platform/DateBucket.php
A	app/Support/Platform/Period.php
M	bootstrap/app.php
A	config/platform.php
A	database/migrations/2026_12_01_000001_create_platform_access_tables.php
A	database/migrations/2026_12_01_000002_create_subscription_tables.php
A	database/migrations/2026_12_01_000003_create_platform_communication_tables.php
M	database/seeders/DatabaseSeeder.php
A	database/seeders/SubscriptionPlanSeeder.php
A	resources/views/auth/access-reset.blade.php
D	resources/views/backend/admin/analytics.blade.php
D	resources/views/backend/admin/booking/detail.blade.php
D	resources/views/backend/admin/booking/history.blade.php
D	resources/views/backend/admin/booking/track.blade.php
D	resources/views/backend/admin/location.blade.php
D	resources/views/backend/admin/services.blade.php
D	resources/views/backend/admin/user/show.blade.php
D	resources/views/backend/admin/user/users.blade.php
M	resources/views/backend/layout/footer.blade.php
M	resources/views/backend/layout/header.blade.php
A	resources/views/billing/index.blade.php
A	resources/views/billing/invoice.blade.php
A	resources/views/billing/partials/banner.blade.php
A	resources/views/billing/partials/invoice-document.blade.php
A	resources/views/layouts/business.blade.php
A	resources/views/notifications/index.blade.php
A	resources/views/notifications/partials/offcanvas.blade.php
A	resources/views/notifications/preferences.blade.php
A	resources/views/platform/announcements/index.blade.php
A	resources/views/platform/businesses/form.blade.php
A	resources/views/platform/businesses/index.blade.php
A	resources/views/platform/businesses/show.blade.php
A	resources/views/platform/catalog/index.blade.php
A	resources/views/platform/dashboard.blade.php
A	resources/views/platform/invoices/index.blade.php
A	resources/views/platform/invoices/show.blade.php
A	resources/views/platform/layouts/app.blade.php
A	resources/views/platform/partials/confirm-modal.blade.php
A	resources/views/platform/partials/empty.blade.php
A	resources/views/platform/partials/flash.blade.php
A	resources/views/platform/partials/kpi.blade.php
A	resources/views/platform/partials/period-filter.blade.php
A	resources/views/platform/partials/status.blade.php
A	resources/views/platform/partials/styles.blade.php
A	resources/views/platform/payments/create.blade.php
A	resources/views/platform/payments/index.blade.php
A	resources/views/platform/payments/legacy.blade.php
A	resources/views/platform/payments/show.blade.php
A	resources/views/platform/plans/form.blade.php
A	resources/views/platform/plans/index.blade.php
A	resources/views/platform/reports/index.blade.php
A	resources/views/platform/reports/show.blade.php
A	resources/views/platform/settings/edit.blade.php
A	resources/views/platform/subscriptions/index.blade.php
A	resources/views/platform/subscriptions/show.blade.php
A	resources/views/platform/users/index.blade.php
A	resources/views/platform/users/show.blade.php
M	routes/console.php
M	routes/web.php
M	scripts/verify-nondestructive-migration.sh
A	tests/Feature/Platform/BusinessManagementTest.php
A	tests/Feature/Platform/CommandsAndMigrationsTest.php
A	tests/Feature/Platform/EnforcementAndBillingTest.php
A	tests/Feature/Platform/NotificationsTest.php
A	tests/Feature/Platform/PaymentsTest.php
A	tests/Feature/Platform/PlatformAccessTest.php
A	tests/Feature/Platform/PlatformDashboardTest.php
A	tests/Feature/Platform/PlatformPagesRenderTest.php
A	tests/Feature/Platform/ReportsAndSettingsTest.php
A	tests/Feature/Platform/SubscriptionLifecycleTest.php
A	tests/Feature/Platform/UserManagementTest.php
M	tests/Feature/Tenancy/PermissionsTest.php
M	tests/Pest.php
```
