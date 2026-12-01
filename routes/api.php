<?php

use App\Http\Controllers\Api as Legacy;
use App\Http\Controllers\Api\V1;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Mauzo24 REST API — /api/v1   (Phase 9)
|--------------------------------------------------------------------------
| Mobile apps authenticate with Sanctum Bearer tokens; the browser app may use its
| session (same-site, CSRF-protected). Every request is rate limited ('api' group).
| Business routes run with the business selected for the token (or X-Business-Id),
| verified on every request. Financial writes require an Idempotency-Key header.
| Reference: docs/api/openapi.yaml and docs/api/README.md.
*/

Route::prefix('v1')->name('api.')->middleware('force.json')->group(function () {

    // ── Public: sign-in and password reset ───────────────────────────────────
    Route::post('auth/login', [V1\AuthController::class, 'login'])->middleware('throttle:api-login')->name('auth.login');
    Route::post('auth/password/forgot', [V1\PasswordController::class, 'forgot'])->middleware('throttle:api-login')->name('auth.password.forgot');
    Route::post('auth/password/reset', [V1\PasswordController::class, 'reset'])->middleware('throttle:api-login')->name('auth.password.reset');
    Route::get('ping', [V1\MetaController::class, 'ping'])->name('ping');

    // ── Signed in (any business) ─────────────────────────────────────────────
    Route::middleware(['auth:sanctum', 'api.context', 'throttle:api-writes'])->group(function () {
        Route::get('auth/me', [V1\AuthController::class, 'me'])->name('auth.me');
        Route::patch('auth/me', [V1\AuthController::class, 'updateProfile'])->name('auth.me.update');
        Route::put('auth/preferences', [V1\AuthController::class, 'updatePreferences'])->name('auth.preferences');
        Route::put('auth/password', [V1\PasswordController::class, 'change'])->name('auth.password.change');
        Route::post('auth/logout', [V1\AuthController::class, 'logout'])->name('auth.logout');
        Route::post('auth/logout-all', [V1\AuthController::class, 'logoutAll'])->name('auth.logout-all');
        Route::post('auth/token/refresh', [V1\AuthController::class, 'refresh'])->name('auth.token.refresh');
        Route::get('auth/tokens', [V1\SessionController::class, 'tokens'])->name('auth.tokens');
        Route::delete('auth/tokens/{token}', [V1\SessionController::class, 'revokeToken'])->whereNumber('token')->name('auth.tokens.revoke');
        Route::get('auth/devices', [V1\SessionController::class, 'devices'])->name('auth.devices');
        Route::delete('auth/devices/{device}', [V1\SessionController::class, 'revokeDevice'])->whereNumber('device')->name('auth.devices.revoke');
        Route::get('businesses', [V1\BusinessController::class, 'index'])->name('businesses.index');
        Route::post('auth/business', [V1\BusinessController::class, 'select'])->name('auth.business');
    });

    // ── Business routes ──────────────────────────────────────────────────────
    Route::middleware(['auth:sanctum', 'api.context', 'api.business', 'subscription', 'throttle:api-writes'])->group(function () {

        // Original /api/v1 endpoints (Phases 3–4), unchanged responses.
        Route::get('me', [Legacy\MeController::class, 'show'])->name('me');
        Route::get('analytics', [Legacy\AnalyticsController::class, 'show'])->middleware('permission:analytics.view')->name('analytics');

        // Business profile, dashboard, people
        Route::get('business', [V1\BusinessController::class, 'show'])->name('business.show');
        Route::put('business', [V1\BusinessController::class, 'update'])->middleware('permission:settings.manage')->name('business.update');
        Route::get('dashboard', [V1\DashboardController::class, 'show'])->middleware('permission:dashboard.view|analytics.view')->name('dashboard');
        Route::get('dashboard/kpis', [V1\DashboardController::class, 'kpis'])->middleware('permission:dashboard.view|analytics.view')->name('dashboard.kpis');
        Route::get('users', [V1\UserController::class, 'index'])->middleware('permission:users.manage|roles.manage')->name('users.index');
        Route::get('users/{id}', [V1\UserController::class, 'show'])->whereNumber('id')->middleware('permission:users.manage|roles.manage')->name('users.show');
        Route::get('roles', [V1\RoleController::class, 'index'])->middleware('permission:roles.manage|users.manage')->name('roles.index');
        Route::get('roles/{id}', [V1\RoleController::class, 'show'])->whereNumber('id')->middleware('permission:roles.manage|users.manage')->name('roles.show');
        Route::get('permissions', [V1\RoleController::class, 'permissions'])->name('permissions');

        // Customers and suppliers (one table, type = Customer | Supplier)
        Route::get('customers', [V1\PartyController::class, 'customers'])->middleware('permission:customers.manage|sales.view|receivables.manage')->name('customers.index');
        Route::post('customers', [Legacy\CustomerController::class, 'store'])->middleware('permission:customers.manage|suppliers.manage')->name('customers.store');
        Route::get('customers/{id}', [V1\PartyController::class, 'showCustomer'])->whereNumber('id')->middleware('permission:customers.manage|sales.view|receivables.manage')->name('customers.show');
        Route::put('customers/{id}', [V1\PartyController::class, 'update'])->whereNumber('id')->middleware('permission:customers.manage|suppliers.manage')->name('customers.update');
        Route::delete('customers/{id}', [V1\PartyController::class, 'destroy'])->whereNumber('id')->middleware('permission:customers.manage|suppliers.manage')->name('customers.destroy');
        Route::get('customers/{id}/statement', [V1\PartyController::class, 'statement'])->whereNumber('id')->middleware(['permission:receivables.manage|sales.view', 'plan.feature:module.sales'])->name('customers.statement');
        Route::post('customers/{id}/payments', [V1\PartyController::class, 'receivePayment'])->whereNumber('id')->middleware(['permission:receivables.manage', 'plan.feature:module.sales', 'idempotent:required'])->name('customers.payments');
        Route::get('suppliers', [V1\PartyController::class, 'suppliers'])->middleware('permission:suppliers.manage|purchases.view')->name('suppliers.index');
        Route::post('suppliers', [V1\PartyController::class, 'storeSupplier'])->middleware('permission:suppliers.manage')->name('suppliers.store');
        Route::get('suppliers/{id}', [V1\PartyController::class, 'showSupplier'])->whereNumber('id')->middleware('permission:suppliers.manage|purchases.view')->name('suppliers.show');
        Route::post('suppliers/{id}/payments', [V1\PartyController::class, 'paySupplier'])->whereNumber('id')->middleware(['permission:purchases.pay', 'plan.feature:module.purchases', 'idempotent:required'])->name('suppliers.payments');

        // Catalogue and inventory
        Route::get('products', [V1\ProductController::class, 'index'])->middleware('permission:inventory.view')->name('products.index');
        Route::post('products', [V1\ProductController::class, 'store'])->middleware(['permission:inventory.adjust', 'idempotent'])->name('products.store');
        Route::get('products/{id}', [V1\ProductController::class, 'show'])->whereNumber('id')->middleware('permission:inventory.view|sales.create')->name('products.show');
        Route::put('products/{id}', [V1\ProductController::class, 'update'])->whereNumber('id')->middleware('permission:inventory.adjust')->name('products.update');
        Route::delete('products/{id}', [V1\ProductController::class, 'destroy'])->whereNumber('id')->middleware('permission:inventory.delete')->name('products.destroy');
        Route::get('categories', [V1\CategoryController::class, 'index'])->name('categories.index');
        Route::post('categories', [V1\CategoryController::class, 'store'])->middleware('permission:inventory.adjust|settings.manage')->name('categories.store');
        Route::get('inventory', [V1\InventoryController::class, 'index'])->middleware('permission:inventory.view')->name('inventory.index');
        Route::get('inventory/valuation', [V1\InventoryController::class, 'valuation'])->middleware('permission:inventory.view')->name('inventory.valuation');
        Route::get('inventory/alerts', [V1\InventoryController::class, 'alerts'])->middleware('permission:inventory.view')->name('inventory.alerts');
        Route::get('inventory/locations', [V1\InventoryController::class, 'locations'])->middleware('permission:inventory.view')->name('inventory.locations');
        Route::post('inventory/adjustments', [V1\InventoryController::class, 'adjust'])->middleware(['permission:inventory.adjust', 'idempotent:required'])->name('inventory.adjust');
        Route::post('inventory/transfers', [V1\InventoryController::class, 'transfer'])->middleware(['permission:inventory.transfer', 'idempotent:required'])->name('inventory.transfer');
        Route::get('stock-movements', [V1\InventoryController::class, 'movements'])->middleware('permission:inventory.view')->name('stock-movements.index');

        // Sales
        Route::middleware('plan.feature:module.sales')->group(function () {
            Route::get('sales', [V1\SaleController::class, 'index'])->middleware('permission:sales.view')->name('sales.index');
            Route::post('sales', [V1\SaleController::class, 'store'])->middleware(['permission:sales.create', 'idempotent:required'])->name('sales.store');
            Route::get('sales/{transid}', [V1\SaleController::class, 'show'])->middleware('permission:sales.view')->name('sales.show');
            Route::post('sales/{transid}/payments', [V1\SaleController::class, 'pay'])->middleware(['permission:receivables.manage|sales.create', 'idempotent:required'])->name('sales.payments');
            Route::post('sales/{transid}/cancel', [V1\SaleController::class, 'cancel'])->middleware(['permission:sales.delete|sales.refund', 'idempotent:required'])->name('sales.cancel');
            Route::post('sales/{transid}/returns', [V1\SaleController::class, 'returnItems'])->middleware(['permission:sales.refund', 'idempotent:required'])->name('sales.returns');
        });

        // Purchases
        Route::middleware('plan.feature:module.purchases')->group(function () {
            Route::get('purchases', [V1\PurchaseController::class, 'index'])->middleware('permission:purchases.view')->name('purchases.index');
            Route::post('purchases', [V1\PurchaseController::class, 'store'])->middleware(['permission:purchases.receive|purchases.create', 'idempotent:required'])->name('purchases.store');
            Route::get('purchases/{transid}', [V1\PurchaseController::class, 'show'])->middleware('permission:purchases.view')->name('purchases.show');
            Route::post('purchases/{transid}/payments', [V1\PurchaseController::class, 'pay'])->middleware(['permission:purchases.pay', 'idempotent:required'])->name('purchases.payments');
        });

        // Expenses and other income
        Route::middleware('plan.feature:module.expenses')->group(function () {
            Route::get('expenses', [V1\ExpenseController::class, 'index'])->middleware('permission:expenses.view')->name('expenses.index');
            Route::post('expenses', [V1\ExpenseController::class, 'store'])->middleware(['permission:expenses.create', 'idempotent:required'])->name('expenses.store');
            Route::get('expenses/{id}', [V1\ExpenseController::class, 'show'])->whereNumber('id')->middleware('permission:expenses.view')->name('expenses.show');
            Route::post('expenses/{id}/approve', [V1\ExpenseController::class, 'approve'])->whereNumber('id')->middleware('permission:expenses.approve')->name('expenses.approve');
            Route::post('expenses/{id}/reverse', [V1\ExpenseController::class, 'reverse'])->whereNumber('id')->middleware(['permission:expenses.delete', 'idempotent:required'])->name('expenses.reverse');
            Route::post('expenses/{id}/attachments', [V1\ExpenseController::class, 'attach'])->whereNumber('id')->middleware('permission:expenses.create|expenses.update')->name('expenses.attachments');
        });
        Route::get('income', [V1\IncomeController::class, 'index'])->middleware('permission:income.view')->name('income.index');
        Route::post('income', [V1\IncomeController::class, 'store'])->middleware(['permission:income.create', 'idempotent:required'])->name('income.store');
        Route::post('income/{id}/reverse', [V1\IncomeController::class, 'reverse'])->whereNumber('id')->middleware(['permission:income.reverse', 'idempotent:required'])->name('income.reverse');

        // Banking and cash accounts
        Route::middleware('plan.feature:module.banking')->group(function () {
            Route::get('accounts', [V1\AccountController::class, 'index'])->middleware('permission:banking.view')->name('accounts.index');
            Route::get('accounts/{id}', [V1\AccountController::class, 'show'])->whereNumber('id')->middleware('permission:banking.view')->name('accounts.show');
            Route::get('accounts/{id}/transactions', [V1\AccountController::class, 'transactions'])->whereNumber('id')->middleware('permission:banking.view')->name('accounts.transactions');
            Route::post('accounts/{id}/transactions', [V1\AccountController::class, 'post'])->whereNumber('id')->middleware(['permission:banking.create', 'idempotent:required'])->name('accounts.post');
            Route::post('accounts/transfers', [V1\AccountController::class, 'transfer'])->middleware(['permission:banking.transfer', 'idempotent:required'])->name('accounts.transfer');
        });

        // Business documents: invoices, quotations, proforma invoices, receipts, …
        Route::middleware('plan.feature:module.sales')->group(function () {
            Route::get('documents', [V1\DocumentController::class, 'index'])->middleware('permission:documents.view')->name('documents.index');
            foreach (['invoices' => 'invoice', 'quotations' => 'quotation', 'proforma-invoices' => 'proforma', 'receipts' => 'receipt'] as $path => $type) {
                Route::get($path, [V1\DocumentController::class, 'index'])->defaults('doc_type', $type)->middleware('permission:documents.view')->name("$path.index");
            }
            Route::post('documents', [V1\DocumentController::class, 'store'])->middleware(['permission:documents.create', 'idempotent'])->name('documents.store');
            Route::get('documents/{id}', [V1\DocumentController::class, 'show'])->whereNumber('id')->middleware('permission:documents.view')->name('documents.show');
            Route::get('documents/{id}/pdf', [V1\DocumentController::class, 'pdf'])->whereNumber('id')->middleware('permission:documents.view')->name('documents.pdf');
            Route::post('documents/{id}/issue', [V1\DocumentController::class, 'issue'])->whereNumber('id')->middleware(['permission:documents.issue', 'idempotent:required'])->name('documents.issue');
            Route::post('documents/{id}/convert', [V1\DocumentController::class, 'convert'])->whereNumber('id')->middleware(['permission:documents.issue', 'idempotent:required'])->name('documents.convert');
            Route::post('documents/{id}/payments', [V1\DocumentController::class, 'pay'])->whereNumber('id')->middleware(['permission:receivables.manage', 'idempotent:required'])->name('documents.payments');
            Route::post('documents/{id}/void', [V1\DocumentController::class, 'void'])->whereNumber('id')->middleware(['permission:documents.void', 'idempotent:required'])->name('documents.void');
        });

        // Reports
        Route::get('reports', [V1\ReportController::class, 'index'])->middleware('permission:reports.view')->name('reports.index');
        Route::get('reports/{key}', [V1\ReportController::class, 'show'])->middleware('permission:reports.view')->name('reports.show');
        Route::post('reports/{key}/exports', [V1\ReportController::class, 'export'])->middleware(['permission:reports.export', 'idempotent'])->name('reports.export');
        Route::get('report-exports/{uuid}', [V1\ReportController::class, 'exportStatus'])->middleware('permission:reports.export')->name('reports.export.status');
        Route::get('report-exports/{uuid}/download', [V1\ReportController::class, 'download'])->middleware('permission:reports.export')->name('reports.export.download');

        // Notifications and subscription
        Route::get('notifications', [V1\NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/{id}/read', [V1\NotificationController::class, 'read'])->name('notifications.read');
        Route::post('notifications/read-all', [V1\NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::get('subscription', [V1\SubscriptionController::class, 'show'])->name('subscription.show');

        // Specialised modules
        Route::middleware('plan.feature:module.wakala')->group(function () {
            Route::get('wakala/agents', [V1\WakalaController::class, 'agents'])->middleware('permission:wakala.view')->name('wakala.agents');
            Route::get('wakala/transactions', [V1\WakalaController::class, 'index'])->middleware('permission:wakala.view')->name('wakala.transactions');
            Route::post('wakala/transactions', [V1\WakalaController::class, 'store'])->middleware(['permission:wakala.create', 'idempotent:required'])->name('wakala.store');
        });
        Route::get('production/recipes', [V1\ProductionController::class, 'recipes'])->middleware('permission:production.view|production.manage')->name('production.recipes');
        Route::get('production/runs', [V1\ProductionController::class, 'index'])->middleware('permission:production.view|production.manage')->name('production.runs');
        Route::post('production/runs', [V1\ProductionController::class, 'store'])->middleware(['permission:production.manage', 'idempotent:required'])->name('production.store');

        // Mobile synchronisation
        Route::middleware('throttle:api-sync')->group(function () {
            Route::get('sync/status', [V1\SyncController::class, 'status'])->name('sync.status');
            Route::post('sync/status', [V1\SyncController::class, 'report'])->name('sync.report');
            Route::get('sync/{entity}', [V1\SyncController::class, 'pull'])->name('sync.pull');
        });
    });
});
