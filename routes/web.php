<?php

use App\Http\Controllers\AccessRightController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\BankInfoController;
use App\Http\Controllers\BankTransController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DropdownController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FrontendController;
use App\Http\Controllers\ItemFamilyController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransactionDetailController;
use App\Http\Controllers\WakalaInfoController;
use App\Http\Controllers\WakalaTransController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Phase 1 route map
|--------------------------------------------------------------------------
| Every tenant route runs behind ['auth', 'business']:
|   business  = ResolveBusinessContext (verifies Auth::user()->businessid is
|               a business the user owns or is a member of).
|   permission:x = Phase 3 RBAC (App\Services\Rbac\BusinessAuthorizer): owner → role
|               assignments → legacy access_rights (audit-only for legacy module
|               permissions unless MAUZO_ENFORCE_ACCESS_RIGHTS). `a|b` = any of.
|
| Removed (see docs/SYSTEM_AUDIT.md):
|   - duplicate GET/POST/PUT/DELETE /transaction* routes bound to
|     WakalaInfoController (names transaction.sales*; unreferenced, shadowed)
|   - duplicate GET /sales/add
|   - /banking-balance -> non-existent bankingBalanceController (broke route:list/route:cache)
|   - /wakala-balance  -> empty controller over a table that does not exist
|   - /transactionitem index/create/store/show/edit/update -> empty stubs (destroy kept)
| URIs and route names used by the views are unchanged.
*/

// Front end (public)
Route::get('/', [FrontendController::class, 'index']);
Route::get('/contactus', [FrontendController::class, 'contactus'])->name('contactus');
Route::get('/aboutus', [FrontendController::class, 'aboutus'])->name('aboutus');
Route::get('/support', [FrontendController::class, 'support'])->name('support');
Route::get('/pricing', [FrontendController::class, 'pricing'])->name('pricing');
Route::get('/blog', [FrontendController::class, 'blog'])->name('blog');

// Profile (account-level, no tenant required)
Route::middleware('auth')->group(function () {
    Route::get('/profile/{id}', [ProfileController::class, 'edit'])->name('profile.view');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile/{id}/delete', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'business', 'subscription'])->group(function () {

    // Dashboard (the controller sends users without dashboard.view to the first page they may open)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    // Phase 4: business analytics dashboard (page = /dashboard for analytics.view users)
    Route::get('/dashboard/data', [\App\Http\Controllers\BusinessDashboardController::class, 'data'])->middleware('permission:analytics.view')->name('dashboard.data');
    Route::get('/dashboard/trend', [\App\Http\Controllers\BusinessDashboardController::class, 'trend'])->middleware('permission:analytics.view')->name('dashboard.trend');
    Route::get('/dashboard/customers', [\App\Http\Controllers\BusinessDashboardController::class, 'customers'])->middleware('permission:analytics.view')->name('dashboard.customers');
    Route::post('/dashboard/filter', [DashboardController::class, 'filter'])->middleware('permission:dashboard.view')->name('dashboard.filter');
    Route::get('/analytics/{year?}', [DashboardController::class, 'analytics'])->whereNumber('year')->middleware(['permission:analytics.view', 'plan.feature:module.analytics'])->name('dashboard.analytics');
    Route::get('/dash2', [DashboardController::class, 'dash2'])->middleware('permission:reports.view')->name('dashboard.dash2');
    Route::post('/dash2/filter', [DashboardController::class, 'filter2'])->middleware('permission:reports.view')->name('dashboard.filter2');
    // GET kept for the existing header/business links; POST added for forms. Membership is verified.
    Route::match(['get', 'post'], '/dashboard/{id}/switch', [DashboardController::class, 'switch_business'])
        ->middleware('throttle:30,1')->name('dashboard.switch');

    // Transactions ledger (sales + purchases). Type-specific checks happen in the controllers.
    Route::middleware('plan.feature:module.sales')->group(function () {
        Route::get('/transaction', [TransactionController::class, 'index_transactions'])->middleware('permission:sales.view|purchases.view')->name('transaction.index');
        Route::post('/transaction/filter', [TransactionController::class, 'filter_transactions'])->middleware('permission:sales.view|purchases.view')->name('transaction.filter');
        Route::get('/transaction/{id}/show_transaction', [TransactionController::class, 'show_transaction'])->middleware('permission:sales.view|purchases.view')->name('transaction.show');
        Route::get('/transaction/scan', [TransactionController::class, 'scan'])->middleware('permission:receipts.manage')->name('transaction.scan');
        Route::post('/transaction/scan/store', [TransactionController::class, 'scan_store'])->middleware('permission:receipts.manage')->name('transaction.scan_store');
        Route::get('/transaction/{id}/edit', [TransactionController::class, 'edit'])->middleware('permission:invoices.manage')->name('transaction.edit');
        Route::put('/transaction/{id}/update', [TransactionController::class, 'update'])->middleware('permission:invoices.manage')->name('transaction.update');
        Route::delete('/transaction/{id}/delete', [TransactionController::class, 'destroy'])->middleware('permission:sales.delete|purchases.delete')->name('transaction.destroy');

        Route::get('/transactionitem/{id}/show', [TransactionDetailController::class, 'show'])->middleware('permission:sales.view|purchases.view')->name('transactionitem.show');
        Route::get('/transactionitem/{id}/edit', [TransactionDetailController::class, 'edit'])->middleware('permission:invoices.manage')->name('transactionitem.edit');
        Route::delete('/transactionitem/{id}/delete', [TransactionDetailController::class, 'destroy'])->middleware('permission:sales.refund|purchases.update')->name('transactionitem.destroy');
    });

    // Sales
    Route::middleware('plan.feature:module.sales')->group(function () {
        Route::get('/sales', [TransactionController::class, 'index'])->middleware('permission:sales.view')->name('sales.index');
        Route::post('/sales/filter', [TransactionController::class, 'filter'])->middleware('permission:sales.view')->name('sales.filter');
        Route::get('/sales/{id}/show', [TransactionController::class, 'show'])->middleware('permission:sales.view')->name('sales.show');
        Route::get('/sales/add', [TransactionController::class, 'create'])->middleware('permission:sales.create')->name('sales.add');
        Route::post('/sales/store', [TransactionController::class, 'store'])->middleware('permission:sales.create')->name('sales.store');
        Route::post('/sales/store_easy', [TransactionController::class, 'store_easy'])->middleware('permission:sales.create')->name('sales.store_easy');
        Route::get('/sales/{id}/edit', [TransactionController::class, 'edit'])->middleware('permission:sales.update')->name('sales.edit');
        Route::put('/sales/{id}/update', [TransactionController::class, 'update'])->middleware('permission:sales.update')->name('sales.update');
        Route::delete('/sales/{id}/delete', [TransactionController::class, 'destroy'])->middleware('permission:sales.delete')->name('sales.destroy');
    });

    // Purchases (stock in)
    Route::middleware('plan.feature:module.purchases')->group(function () {
        Route::get('/purchases', [PurchaseController::class, 'index'])->middleware('permission:purchases.view')->name('purchases.index');
        Route::post('/purchases/filter', [PurchaseController::class, 'filter'])->middleware('permission:purchases.view')->name('purchases.filter');
        Route::get('/purchases/{id}/show', [PurchaseController::class, 'show'])->middleware('permission:purchases.view')->name('purchases.show');
        Route::get('/purchases/add', [PurchaseController::class, 'create'])->middleware('permission:purchases.create')->name('purchases.add');
        Route::post('/purchases/store', [PurchaseController::class, 'store'])->middleware('permission:purchases.create')->name('purchases.store');
        Route::post('/purchases/store_easy', [PurchaseController::class, 'store_easy'])->middleware('permission:purchases.create')->name('purchases.store_easy');
        Route::get('/purchases/{id}/edit', [PurchaseController::class, 'edit'])->middleware('permission:purchases.update')->name('purchases.edit');
        Route::put('/purchases/{id}/update', [PurchaseController::class, 'update'])->middleware('permission:purchases.update')->name('purchases.update');
        Route::delete('/purchases/{id}/delete', [PurchaseController::class, 'destroy'])->middleware('permission:purchases.delete')->name('purchases.destroy');
    });

    // Expenses
    Route::middleware('plan.feature:module.expenses')->group(function () {
        Route::get('/expense', [ExpenseController::class, 'index'])->middleware('permission:expenses.view')->name('expense.index');
        Route::post('/expense/filter', [ExpenseController::class, 'filter'])->middleware('permission:expenses.view')->name('expense.filter');
        Route::get('/expense/{id}/show', [ExpenseController::class, 'show'])->middleware('permission:expenses.view')->name('expense.show');
        Route::get('/expense/add', [ExpenseController::class, 'create'])->middleware('permission:expenses.create')->name('expense.add');
        Route::post('/expense/store', [ExpenseController::class, 'store'])->middleware('permission:expenses.create')->name('expense.store');
        Route::post('/expense/store_easy', [ExpenseController::class, 'store_easy'])->middleware('permission:expenses.create')->name('expense.store_easy');
        Route::get('/expense/{id}/edit', [ExpenseController::class, 'edit'])->middleware('permission:expenses.update')->name('expense.edit');
        Route::put('/expense/{id}/update', [ExpenseController::class, 'update'])->middleware('permission:expenses.update')->name('expense.update');
        Route::delete('/expense/{id}/delete', [ExpenseController::class, 'destroy'])->middleware('permission:expenses.delete')->name('expense.destroy');
        Route::post('/expense/{id}/approve', [ExpenseController::class, 'approve'])->middleware('permission:expenses.approve')->name('expense.approve');
    });

    // Products & item families (inventory)
    Route::get('/product', [ProductController::class, 'index'])->middleware('permission:inventory.view')->name('product.index');
    Route::get('/product/{id}/show', [ProductController::class, 'show'])->middleware('permission:inventory.view')->name('product.show');
    Route::get('/products/barcodes/print', [ProductController::class, 'printBarcodes'])->middleware('permission:inventory.view')->name('products.print.barcodes');
    Route::get('/product/add', [ProductController::class, 'create'])->middleware('permission:inventory.adjust')->name('product.add');
    Route::post('/product/store', [ProductController::class, 'store'])->middleware('permission:inventory.adjust')->name('product.store');
    Route::get('/product/{id}/edit', [ProductController::class, 'edit'])->middleware('permission:inventory.adjust')->name('product.edit');
    Route::put('/product/{id}/update', [ProductController::class, 'update'])->middleware('permission:inventory.adjust')->name('product.update');
    Route::delete('/product/{id}/delete', [ProductController::class, 'destroy'])->middleware('permission:inventory.delete')->name('product.destroy');
    Route::get('/itemfamily', [ItemFamilyController::class, 'index'])->middleware('permission:inventory.view')->name('itemfamily.index');
    Route::get('/itemfamily/add', [ItemFamilyController::class, 'create'])->middleware('permission:inventory.adjust')->name('itemfamily.add');
    Route::post('/itemfamily/store', [ItemFamilyController::class, 'store'])->middleware('permission:inventory.adjust')->name('itemfamily.store');
    Route::delete('/itemfamily/{id}/delete', [ItemFamilyController::class, 'destroy'])->middleware('permission:inventory.delete')->name('itemfamily.destroy');

    // Services / reasons (settings). Two URL families share one controller; both are referenced by views.
    foreach (['service', 'dropdown'] as $prefix) {
        Route::get("/$prefix", [DropdownController::class, 'index'])->middleware('permission:settings.view|settings.manage')->name("$prefix.index");
        Route::get("/$prefix/add", [DropdownController::class, 'create'])->middleware('permission:settings.manage')->name("$prefix.add");
        Route::post("/$prefix/store", [DropdownController::class, 'store'])->middleware('permission:settings.manage')->name("$prefix.store");
        Route::delete("/$prefix/{id}/delete", [DropdownController::class, 'destroy'])->middleware('permission:settings.manage')->name("$prefix.destroy");
    }

    // Banking
    Route::middleware('plan.feature:module.banking')->group(function () {
        Route::get('/banking', [BankTransController::class, 'index'])->middleware('permission:banking.view')->name('banking.index');
        Route::post('/banking/filter', [BankTransController::class, 'filter'])->middleware('permission:banking.view')->name('banking.filter');
        Route::get('/banking-info', [BankInfoController::class, 'index'])->middleware('permission:banking.view')->name('banking.info');
        Route::post('/banking-transaction', [BankTransController::class, 'store'])->middleware('permission:banking.create')->name('banking.transaction.add');
        Route::delete('/banking/{id}', [BankTransController::class, 'destroy'])->whereNumber('id')->middleware('permission:banking.delete')->name('banking.transaction.destroy');
        Route::post('/banking-info', [BankInfoController::class, 'store'])->middleware('permission:banking.accounts.manage')->name('banking.info.add');
        Route::put('/banking-info/{id}/update', [BankInfoController::class, 'update'])->middleware('permission:banking.accounts.manage')->name('banking.info.update');
        Route::delete('/banking-info/{id}/delete', [BankInfoController::class, 'destroy'])->middleware('permission:banking.accounts.manage')->name('banking.info.destroy');
    });

    // Wakala (mobile-money agency)
    Route::middleware('plan.feature:module.wakala')->group(function () {
        Route::get('/wakala', [WakalaTransController::class, 'index'])->middleware('permission:wakala.view')->name('wakala.transactions');
        Route::post('/wakala/filter', [WakalaTransController::class, 'filter'])->middleware('permission:wakala.view')->name('wakala.filter');
        Route::get('/wakala-info', [WakalaInfoController::class, 'index'])->middleware('permission:wakala.view')->name('wakala.info');
        Route::post('/wakala-transaction', [WakalaTransController::class, 'store'])->middleware('permission:wakala.create')->name('wakala.transaction.add');
        Route::delete('/wakala/{id}', [WakalaTransController::class, 'destroy'])->whereNumber('id')->middleware('permission:wakala.delete')->name('wakala.transaction.destroy');
        Route::post('/wakala-info', [WakalaInfoController::class, 'store'])->middleware('permission:wakala.agents.manage')->name('wakala.info.add');
        Route::put('/wakala-info/{id}/update', [WakalaInfoController::class, 'update'])->middleware('permission:wakala.agents.manage')->name('wakala.info.update');
        Route::put('/wakala-info/{id}/capital', [WakalaInfoController::class, 'capital'])->middleware('permission:wakala.agents.manage')->name('wakala.info.capital');
        Route::delete('/wakala-info/{id}/delete', [WakalaInfoController::class, 'destroy'])->middleware('permission:wakala.agents.manage')->name('wakala.info.destroy');
    });

    // Assets
    Route::middleware('plan.feature:module.assets')->group(function () {
        Route::get('/asset', [AssetController::class, 'index'])->middleware('permission:assets.view')->name('asset.index');
        Route::post('/asset/filter', [AssetController::class, 'filter'])->middleware('permission:assets.view')->name('asset.filter');
        Route::post('/asset', [AssetController::class, 'store'])->middleware('permission:assets.create')->name('asset.add');
        Route::delete('/asset/{id}', [AssetController::class, 'destroy'])->middleware('permission:assets.delete')->name('asset.destroy');
    });

    // Customers & suppliers (customer vs supplier permission is checked per record in the controller)
    Route::get('/customer', [CustomerController::class, 'index'])->middleware('permission:customers.manage|suppliers.manage|sales.view|purchases.view')->name('customer.index');
    Route::get('/customer/{id}/show', [CustomerController::class, 'show'])->middleware('permission:customers.manage|suppliers.manage|sales.view|purchases.view')->name('customer.show');
    Route::get('/customer/add', [CustomerController::class, 'create'])->middleware('permission:customers.manage|suppliers.manage')->name('customer.add');
    Route::post('/customer/store', [CustomerController::class, 'store'])->middleware('permission:customers.manage|suppliers.manage')->name('customer.store');
    Route::put('/customer/{id}', [CustomerController::class, 'update'])->middleware('permission:customers.manage|suppliers.manage')->name('customer.update');
    Route::delete('/customer/{id}', [CustomerController::class, 'destroy'])->middleware('permission:customers.manage|suppliers.manage')->name('customer.destroy');

    // Exports
    Route::get('/reports/exports', [\App\Http\Controllers\BusinessExportController::class, 'index'])->middleware('permission:reports.export')->name('exports.index');
    Route::get('/reports/exports/{type}', [\App\Http\Controllers\BusinessExportController::class, 'download'])->middleware(['permission:reports.export', 'throttle:20,1'])->name('exports.download');

    // Businesses: listing/creating own businesses; update/delete are owner-only (BusinessPolicy)
    Route::get('/business', [BusinessController::class, 'index'])->name('business.index');
    Route::post('/business', [BusinessController::class, 'store'])->name('business.add');
    Route::put('/business/{id}', [BusinessController::class, 'update'])->name('business.update');
    Route::delete('/business/{id}', [BusinessController::class, 'destroy'])->name('business.destroy');

    // Employees
    Route::middleware('permission:users.manage')->group(function () {
        Route::get('/employee', [EmployeeController::class, 'index'])->name('employee.index');
        Route::get('/employee/add', [EmployeeController::class, 'create'])->name('employee.add');
        Route::post('/employee/store', [EmployeeController::class, 'store'])->name('employee.store');
        Route::get('/employee/{id}/show', [EmployeeController::class, 'show'])->name('employee.show');
        Route::get('/employee/{id}/edit', [EmployeeController::class, 'edit'])->name('employee.edit');
        Route::put('/employee/{id}/update', [EmployeeController::class, 'update'])->name('employee.update');
        Route::delete('/employee/{id}/delete', [EmployeeController::class, 'destroy'])->name('employee.destroy');
    });

    // Roles & permissions (Phase 3)
    Route::middleware('permission:roles.manage')->group(function () {
        Route::get('/roles', [\App\Http\Controllers\RoleController::class, 'index'])->name('roles.index');
        Route::get('/roles/create', [\App\Http\Controllers\RoleController::class, 'create'])->name('roles.create');
        Route::post('/roles', [\App\Http\Controllers\RoleController::class, 'store'])->name('roles.store');
        Route::get('/roles/history', [\App\Http\Controllers\RoleController::class, 'history'])->name('roles.history');
        Route::get('/roles/{role}', [\App\Http\Controllers\RoleController::class, 'show'])->whereNumber('role')->name('roles.show');
        Route::get('/roles/{role}/edit', [\App\Http\Controllers\RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/roles/{role}', [\App\Http\Controllers\RoleController::class, 'update'])->name('roles.update');
        Route::post('/roles/{role}/copy', [\App\Http\Controllers\RoleController::class, 'copy'])->name('roles.copy');
        Route::post('/roles/{role}/toggle', [\App\Http\Controllers\RoleController::class, 'toggle'])->name('roles.toggle');
        Route::delete('/roles/{role}', [\App\Http\Controllers\RoleController::class, 'destroy'])->name('roles.destroy');

        Route::get('/employee/{id}/access', [\App\Http\Controllers\EmployeeAccessController::class, 'show'])->name('employee.access');
        Route::post('/employee/{id}/roles', [\App\Http\Controllers\EmployeeAccessController::class, 'assign'])->name('employee.roles.assign');
        Route::delete('/employee/{id}/roles/{role}', [\App\Http\Controllers\EmployeeAccessController::class, 'revoke'])->name('employee.roles.revoke');

        // Legacy links in employee/show.blade.php now lead to the role assignment page.
        Route::get('/access-rights/create/{userid}', fn ($userid) => redirect()->route('employee.access', $userid))->name('access-rights.create');
        Route::get('/access-rights/edit/{id}', [AccessRightController::class, 'edit'])->name('access-rights.edit');
    });

    // Billing portal
    Route::get('/billing', [\App\Http\Controllers\BillingController::class, 'index'])->middleware('permission:subscriptions.view')->name('billing.index');
    Route::get('/billing/invoices/{invoice}', [\App\Http\Controllers\BillingController::class, 'invoice'])->middleware('permission:subscriptions.view')->name('billing.invoice');
    Route::post('/billing/plan', [\App\Http\Controllers\BillingController::class, 'requestPlan'])->middleware('permission:subscriptions.manage')->name('billing.request');
    Route::post('/billing/payments', [\App\Http\Controllers\BillingController::class, 'submitPayment'])->middleware(['permission:subscriptions.manage', 'throttle:10,1'])->name('billing.payments.store');
});

/*
|--------------------------------------------------------------------------
| JSON API v1 (Phase 3) — session-authenticated, same middleware & permissions as the web UI.
| Send `Accept: application/json` (and the X-CSRF-TOKEN / XSRF-TOKEN header for writes).
|--------------------------------------------------------------------------
*/
Route::prefix('api/v1')->name('api.')->middleware(['force.json', 'auth', 'business', 'subscription'])->group(function () {
    Route::get('me', [\App\Http\Controllers\Api\MeController::class, 'show'])->name('me');
    Route::get('analytics', [\App\Http\Controllers\Api\AnalyticsController::class, 'show'])->middleware('permission:analytics.view')->name('analytics');
    Route::get('sales', [\App\Http\Controllers\Api\SalesController::class, 'index'])->middleware(['permission:sales.view', 'plan.feature:module.sales'])->name('sales.index');
    Route::get('products', [\App\Http\Controllers\Api\ProductController::class, 'index'])->middleware('permission:inventory.view')->name('products.index');
    Route::get('expenses', [\App\Http\Controllers\Api\ExpenseController::class, 'index'])->middleware(['permission:expenses.view', 'plan.feature:module.expenses'])->name('expenses.index');
    Route::post('customers', [\App\Http\Controllers\Api\CustomerController::class, 'store'])->middleware('permission:customers.manage|suppliers.manage')->name('customers.store');
});

/*
|--------------------------------------------------------------------------
| Account-level routes (any signed-in user)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/preferences', [\App\Http\Controllers\NotificationController::class, 'preferences'])->name('notifications.preferences');
    Route::put('/notifications/preferences', [\App\Http\Controllers\NotificationController::class, 'updatePreferences'])->name('notifications.preferences.update');
    Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('/notifications/{id}/open', [\App\Http\Controllers\NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/{id}/unread', [\App\Http\Controllers\NotificationController::class, 'markUnread'])->name('notifications.unread');
});

// One-time access reset links issued by platform support (token = 48 random chars; only its hash is stored).
Route::get('/access-reset/{token}', [\App\Http\Controllers\Auth\AccessResetController::class, 'show'])->middleware('throttle:20,1')->name('access-reset.show');
Route::post('/access-reset/{token}', [\App\Http\Controllers\Auth\AccessResetController::class, 'store'])->middleware('throttle:6,1')->name('access-reset.store');

/*
|--------------------------------------------------------------------------
| Platform administration (Phase 2)
|--------------------------------------------------------------------------
| Requires a platform role (platform_user_roles, or legacy users.role=admin).
| Every route additionally checks a specific ability (config/platform.php).
| Business owners and workers always receive 403. Platform roles grant no
| access to any business's transactional data.
*/
Route::prefix('platform')->name('platform.')->middleware(['auth', 'platform'])->group(function () {
    Route::get('/', [\App\Http\Controllers\Platform\DashboardController::class, 'index'])->name('dashboard');

    // Businesses
    Route::middleware('platform:businesses.view')->group(function () {
        Route::get('businesses', [\App\Http\Controllers\Platform\BusinessController::class, 'index'])->name('businesses.index');
        Route::get('businesses/{business}', [\App\Http\Controllers\Platform\BusinessController::class, 'show'])->whereNumber('business')->name('businesses.show');
    });
    Route::middleware('platform:businesses.manage')->group(function () {
        Route::get('businesses/create', [\App\Http\Controllers\Platform\BusinessController::class, 'create'])->name('businesses.create');
        Route::post('businesses', [\App\Http\Controllers\Platform\BusinessController::class, 'store'])->name('businesses.store');
        Route::get('businesses/{business}/edit', [\App\Http\Controllers\Platform\BusinessController::class, 'edit'])->name('businesses.edit');
        Route::put('businesses/{business}', [\App\Http\Controllers\Platform\BusinessController::class, 'update'])->name('businesses.update');
        Route::post('businesses/{business}/status', [\App\Http\Controllers\Platform\BusinessController::class, 'status'])->name('businesses.status');
        Route::post('businesses/{business}/transfer', [\App\Http\Controllers\Platform\BusinessController::class, 'transfer'])->name('businesses.transfer');
    });

    // Business categories & types
    Route::middleware('platform:catalog.manage')->prefix('catalog')->name('catalog.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Platform\CatalogController::class, 'index'])->name('index');
        Route::post('types', [\App\Http\Controllers\Platform\CatalogController::class, 'storeType'])->name('types.store');
        Route::put('types/{type}', [\App\Http\Controllers\Platform\CatalogController::class, 'updateType'])->name('types.update');
        Route::delete('types/{type}', [\App\Http\Controllers\Platform\CatalogController::class, 'destroyType'])->name('types.destroy');
        Route::post('categories', [\App\Http\Controllers\Platform\CatalogController::class, 'storeCategory'])->name('categories.store');
        Route::put('categories/{category}', [\App\Http\Controllers\Platform\CatalogController::class, 'updateCategory'])->name('categories.update');
        Route::delete('categories/{category}', [\App\Http\Controllers\Platform\CatalogController::class, 'destroyCategory'])->name('categories.destroy');
    });

    // Users
    Route::middleware('platform:users.view')->group(function () {
        Route::get('users', [\App\Http\Controllers\Platform\UserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [\App\Http\Controllers\Platform\UserController::class, 'show'])->name('users.show');
    });
    Route::post('users/{user}/suspend', [\App\Http\Controllers\Platform\UserController::class, 'suspend'])->middleware('platform:users.manage')->name('users.suspend');
    Route::post('users/{user}/reactivate', [\App\Http\Controllers\Platform\UserController::class, 'reactivate'])->middleware('platform:users.manage')->name('users.reactivate');
    Route::post('users/{user}/roles', [\App\Http\Controllers\Platform\UserController::class, 'grantRole'])->middleware('platform:roles.manage')->name('users.roles.grant');
    Route::delete('users/{user}/roles/{role}', [\App\Http\Controllers\Platform\UserController::class, 'revokeRole'])->middleware('platform:roles.manage')->name('users.roles.revoke');
    Route::post('users/{user}/reset-access', [\App\Http\Controllers\Platform\UserController::class, 'resetAccess'])->middleware(['platform:users.reset_access', 'throttle:20,1'])->name('users.reset-access');

    // Platform roles (Phase 3)
    Route::middleware('platform:roles.manage')->prefix('roles')->name('roles.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Platform\RoleController::class, 'index'])->name('index');
        Route::get('create', [\App\Http\Controllers\Platform\RoleController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Platform\RoleController::class, 'store'])->name('store');
        Route::get('history', [\App\Http\Controllers\Platform\RoleController::class, 'history'])->name('history');
        Route::get('{role}', [\App\Http\Controllers\Platform\RoleController::class, 'show'])->whereNumber('role')->name('show');
        Route::get('{role}/edit', [\App\Http\Controllers\Platform\RoleController::class, 'edit'])->name('edit');
        Route::put('{role}', [\App\Http\Controllers\Platform\RoleController::class, 'update'])->name('update');
        Route::post('{role}/copy', [\App\Http\Controllers\Platform\RoleController::class, 'copy'])->name('copy');
        Route::post('{role}/toggle', [\App\Http\Controllers\Platform\RoleController::class, 'toggle'])->name('toggle');
        Route::delete('{role}', [\App\Http\Controllers\Platform\RoleController::class, 'destroy'])->name('destroy');
    });

    // Plans
    Route::middleware('platform:plans.manage')->group(function () {
        Route::get('plans', [\App\Http\Controllers\Platform\PlanController::class, 'index'])->name('plans.index');
        Route::get('plans/create', [\App\Http\Controllers\Platform\PlanController::class, 'create'])->name('plans.create');
        Route::post('plans', [\App\Http\Controllers\Platform\PlanController::class, 'store'])->name('plans.store');
        Route::get('plans/{plan}/edit', [\App\Http\Controllers\Platform\PlanController::class, 'edit'])->name('plans.edit');
        Route::put('plans/{plan}', [\App\Http\Controllers\Platform\PlanController::class, 'update'])->name('plans.update');
    });

    // Subscriptions & invoices
    Route::middleware('platform:subscriptions.view')->group(function () {
        Route::get('subscriptions', [\App\Http\Controllers\Platform\SubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::get('subscriptions/{subscription}', [\App\Http\Controllers\Platform\SubscriptionController::class, 'show'])->name('subscriptions.show');
        Route::get('invoices', [\App\Http\Controllers\Platform\InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/{invoice}', [\App\Http\Controllers\Platform\InvoiceController::class, 'show'])->name('invoices.show');
    });
    Route::middleware('platform:subscriptions.manage')->group(function () {
        Route::post('subscriptions', [\App\Http\Controllers\Platform\SubscriptionController::class, 'store'])->name('subscriptions.store');
        Route::post('subscriptions/trial', [\App\Http\Controllers\Platform\SubscriptionController::class, 'trial'])->name('subscriptions.trial');
        Route::post('subscriptions/{subscription}/approve', [\App\Http\Controllers\Platform\SubscriptionController::class, 'approve'])->name('subscriptions.approve');
        Route::post('subscriptions/{subscription}/suspend', [\App\Http\Controllers\Platform\SubscriptionController::class, 'suspend'])->name('subscriptions.suspend');
        Route::post('subscriptions/{subscription}/reactivate', [\App\Http\Controllers\Platform\SubscriptionController::class, 'reactivate'])->name('subscriptions.reactivate');
        Route::post('subscriptions/{subscription}/cancel', [\App\Http\Controllers\Platform\SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
        Route::post('subscriptions/{subscription}/extend', [\App\Http\Controllers\Platform\SubscriptionController::class, 'extend'])->name('subscriptions.extend');
        Route::post('subscriptions/{subscription}/renewal-invoice', [\App\Http\Controllers\Platform\SubscriptionController::class, 'renewalInvoice'])->name('subscriptions.renewal-invoice');
        Route::post('subscriptions/{subscription}/auto-renew', [\App\Http\Controllers\Platform\SubscriptionController::class, 'autoRenew'])->name('subscriptions.auto-renew');
        Route::post('invoices', [\App\Http\Controllers\Platform\InvoiceController::class, 'store'])->name('invoices.store');
        Route::post('invoices/{invoice}/void', [\App\Http\Controllers\Platform\InvoiceController::class, 'void'])->name('invoices.void');
    });

    // Payments
    Route::middleware('platform:payments.view')->group(function () {
        Route::get('payments', [\App\Http\Controllers\Platform\PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/legacy', [\App\Http\Controllers\Platform\PaymentController::class, 'legacy'])->name('payments.legacy');
        Route::get('payments/{payment}', [\App\Http\Controllers\Platform\PaymentController::class, 'show'])->whereNumber('payment')->name('payments.show');
    });
    Route::middleware('platform:payments.record')->group(function () {
        Route::get('payments/create', [\App\Http\Controllers\Platform\PaymentController::class, 'create'])->name('payments.create');
        Route::post('payments', [\App\Http\Controllers\Platform\PaymentController::class, 'store'])->name('payments.store');
    });
    Route::middleware('platform:payments.verify')->group(function () {
        Route::post('payments/{payment}/verify', [\App\Http\Controllers\Platform\PaymentController::class, 'verify'])->name('payments.verify');
        Route::post('payments/{payment}/reject', [\App\Http\Controllers\Platform\PaymentController::class, 'reject'])->name('payments.reject');
        Route::post('payments/{payment}/reconcile', [\App\Http\Controllers\Platform\PaymentController::class, 'reconcile'])->name('payments.reconcile');
    });
    Route::post('payments/{payment}/refund', [\App\Http\Controllers\Platform\PaymentController::class, 'refund'])->middleware('platform:payments.refund')->name('payments.refund');

    // Announcements, reports, settings
    Route::middleware('platform:announcements.send')->group(function () {
        Route::get('announcements', [\App\Http\Controllers\Platform\AnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('announcements', [\App\Http\Controllers\Platform\AnnouncementController::class, 'store'])->middleware('throttle:10,1')->name('announcements.store');
    });
    Route::middleware('platform:reports.view')->group(function () {
        Route::get('reports', [\App\Http\Controllers\Platform\ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/{report}', [\App\Http\Controllers\Platform\ReportController::class, 'show'])->name('reports.show');
        Route::get('reports/{report}/export', [\App\Http\Controllers\Platform\ReportController::class, 'export'])->name('reports.export');
    });
    Route::middleware('platform:settings.manage')->group(function () {
        Route::get('settings', [\App\Http\Controllers\Platform\SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [\App\Http\Controllers\Platform\SettingsController::class, 'update'])->name('settings.update');
    });
});

// Legacy /admin URLs (Phase 1 read-only stubs) now lead to the platform area.
Route::prefix('admin')->middleware(['auth', 'platform'])->group(function () {
    Route::redirect('dashboard', '/platform')->name('admin.dashboard');
    Route::redirect('analytics', '/platform/reports')->name('admin.analytics');
    Route::redirect('users', '/platform/users')->name('admin.users.index');
    Route::get('users/{user}', fn ($user) => redirect()->route('platform.users.show', $user))->whereNumber('user')->name('admin.users.profile');
    Route::get('users-edit/{user}', fn ($user) => redirect()->route('platform.users.show', $user))->name('admin.users.edit');
    Route::get('payment-admin-track/{id}', fn () => redirect()->route('platform.payments.index'))->name('admin.payment');
    Route::get('payment-admin-history/{id}', fn () => redirect()->route('platform.payments.legacy'))->name('admin.payment.subscriptions');
});

require __DIR__.'/auth.php';
