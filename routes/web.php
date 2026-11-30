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
|   module:x  = access_rights check (audit-only unless MAUZO_ENFORCE_ACCESS_RIGHTS).
|               Read-only POST filters pass an explicit level of 1 (view).
|   business.manager = Owner of the current business only.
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

    // Dashboard & business switching
    Route::middleware('module:dashboard,1')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/dashboard/filter', [DashboardController::class, 'filter'])->name('dashboard.filter');
        Route::get('/analytics/{year?}', [DashboardController::class, 'analytics'])->whereNumber('year')->middleware('plan.feature:module.analytics')->name('dashboard.analytics');
        Route::get('/dash2', [DashboardController::class, 'dash2'])->name('dashboard.dash2');
        Route::post('/dash2/filter', [DashboardController::class, 'filter2'])->name('dashboard.filter2');
    });
    // GET kept for the existing header/business links; POST added for forms. Membership is verified.
    Route::match(['get', 'post'], '/dashboard/{id}/switch', [DashboardController::class, 'switch_business'])
        ->middleware('throttle:30,1')->name('dashboard.switch');

    // Transactions (sales + purchases ledger)
    Route::middleware(['module:sales', 'plan.feature:module.sales'])->group(function () {
        Route::get('/transaction', [TransactionController::class, 'index_transactions'])->name('transaction.index');
        Route::get('/transaction/scan', [TransactionController::class, 'scan'])->name('transaction.scan');
        Route::post('/transaction/scan/store', [TransactionController::class, 'scan_store'])->name('transaction.scan_store');
        Route::get('/transaction/{id}/show_transaction', [TransactionController::class, 'show_transaction'])->name('transaction.show');
        Route::get('/transaction/{id}/edit', [TransactionController::class, 'edit'])->name('transaction.edit');
        Route::put('/transaction/{id}/update', [TransactionController::class, 'update'])->name('transaction.update');
        Route::delete('/transaction/{id}/delete', [TransactionController::class, 'destroy'])->name('transaction.destroy');
        Route::post('/transaction/filter', [TransactionController::class, 'filter_transactions'])->middleware('module:sales,1')->name('transaction.filter');

        // Transaction line items (only delete is implemented; links in views for show/edit point here)
        Route::get('/transactionitem/{id}/show', [TransactionDetailController::class, 'show'])->name('transactionitem.show');
        Route::get('/transactionitem/{id}/edit', [TransactionDetailController::class, 'edit'])->name('transactionitem.edit');
        Route::delete('/transactionitem/{id}/delete', [TransactionDetailController::class, 'destroy'])->name('transactionitem.destroy');
    });

    // Sales
    Route::middleware(['module:sales', 'plan.feature:module.sales'])->group(function () {
        Route::get('/sales', [TransactionController::class, 'index'])->name('sales.index');
        Route::get('/sales/add', [TransactionController::class, 'create'])->name('sales.add');
        Route::post('/sales/store', [TransactionController::class, 'store'])->name('sales.store');
        Route::post('/sales/store_easy', [TransactionController::class, 'store_easy'])->name('sales.store_easy');
        Route::get('/sales/{id}/show', [TransactionController::class, 'show'])->name('sales.show');
        Route::get('/sales/{id}/edit', [TransactionController::class, 'edit'])->name('sales.edit');
        Route::put('/sales/{id}/update', [TransactionController::class, 'update'])->name('sales.update');
        Route::delete('/sales/{id}/delete', [TransactionController::class, 'destroy'])->name('sales.destroy');
        Route::post('/sales/filter', [TransactionController::class, 'filter'])->middleware('module:sales,1')->name('sales.filter');
    });

    // Purchases (stock in)
    Route::middleware(['module:store', 'plan.feature:module.purchases'])->group(function () {
        Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/purchases/add', [PurchaseController::class, 'create'])->name('purchases.add');
        Route::post('/purchases/store', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::post('/purchases/store_easy', [PurchaseController::class, 'store_easy'])->name('purchases.store_easy');
        Route::get('/purchases/{id}/show', [PurchaseController::class, 'show'])->name('purchases.show');
        Route::get('/purchases/{id}/edit', [PurchaseController::class, 'edit'])->name('purchases.edit');
        Route::put('/purchases/{id}/update', [PurchaseController::class, 'update'])->name('purchases.update');
        Route::delete('/purchases/{id}/delete', [PurchaseController::class, 'destroy'])->name('purchases.destroy');
        Route::post('/purchases/filter', [PurchaseController::class, 'filter'])->middleware('module:store,1')->name('purchases.filter');
    });

    // Expenses
    Route::middleware(['module:expenses', 'plan.feature:module.expenses'])->group(function () {
        Route::get('/expense', [ExpenseController::class, 'index'])->name('expense.index');
        Route::get('/expense/add', [ExpenseController::class, 'create'])->name('expense.add');
        Route::post('/expense/store', [ExpenseController::class, 'store'])->name('expense.store');
        Route::post('/expense/store_easy', [ExpenseController::class, 'store_easy'])->name('expense.store_easy');
        Route::get('/expense/{id}/show', [ExpenseController::class, 'show'])->name('expense.show');
        Route::get('/expense/{id}/edit', [ExpenseController::class, 'edit'])->name('expense.edit');
        Route::put('/expense/{id}/update', [ExpenseController::class, 'update'])->name('expense.update');
        Route::delete('/expense/{id}/delete', [ExpenseController::class, 'destroy'])->name('expense.destroy');
        Route::post('/expense/filter', [ExpenseController::class, 'filter'])->middleware('module:expenses,1')->name('expense.filter');
    });

    // Products & item families
    Route::middleware('module:store')->group(function () {
        Route::get('/product', [ProductController::class, 'index'])->name('product.index');
        Route::get('/product/add', [ProductController::class, 'create'])->name('product.add');
        Route::post('/product/store', [ProductController::class, 'store'])->name('product.store');
        Route::get('/product/{id}/show', [ProductController::class, 'show'])->name('product.show');
        Route::get('/product/{id}/edit', [ProductController::class, 'edit'])->name('product.edit');
        Route::put('/product/{id}/update', [ProductController::class, 'update'])->name('product.update');
        Route::delete('/product/{id}/delete', [ProductController::class, 'destroy'])->name('product.destroy');
        Route::get('/products/barcodes/print', [ProductController::class, 'printBarcodes'])->name('products.print.barcodes');

        Route::get('/itemfamily', [ItemFamilyController::class, 'index'])->name('itemfamily.index');
        Route::get('/itemfamily/add', [ItemFamilyController::class, 'create'])->name('itemfamily.add');
        Route::post('/itemfamily/store', [ItemFamilyController::class, 'store'])->name('itemfamily.store');
        Route::delete('/itemfamily/{id}/delete', [ItemFamilyController::class, 'destroy'])->name('itemfamily.destroy');
    });

    // Services / dropdown keywords (two URL families share one controller; both are referenced by views)
    Route::middleware('module:settings')->group(function () {
        Route::get('/service', [DropdownController::class, 'index'])->name('service.index');
        Route::get('/service/add', [DropdownController::class, 'create'])->name('service.add');
        Route::post('/service/store', [DropdownController::class, 'store'])->name('service.store');
        Route::delete('/service/{id}/delete', [DropdownController::class, 'destroy'])->name('service.destroy');

        Route::get('/dropdown', [DropdownController::class, 'index'])->name('dropdown.index');
        Route::get('/dropdown/add', [DropdownController::class, 'create'])->name('dropdown.add');
        Route::post('/dropdown/store', [DropdownController::class, 'store'])->name('dropdown.store');
        Route::delete('/dropdown/{id}/delete', [DropdownController::class, 'destroy'])->name('dropdown.destroy');
    });

    // Banking
    Route::middleware(['module:banking', 'plan.feature:module.banking'])->group(function () {
        Route::get('/banking', [BankTransController::class, 'index'])->name('banking.index');
        Route::post('/banking-transaction', [BankTransController::class, 'store'])->name('banking.transaction.add');
        Route::post('/banking-info', [BankInfoController::class, 'store'])->name('banking.info.add');
        Route::get('/banking-info', [BankInfoController::class, 'index'])->name('banking.info');
        Route::put('/banking-info/{id}/update', [BankInfoController::class, 'update'])->name('banking.info.update');
        Route::delete('/banking/{id}', [BankTransController::class, 'destroy'])->whereNumber('id')->name('banking.transaction.destroy');
        Route::delete('/banking-info/{id}/delete', [BankInfoController::class, 'destroy'])->name('banking.info.destroy');
        Route::post('/banking/filter', [BankTransController::class, 'filter'])->middleware('module:banking,1')->name('banking.filter');
    });

    // Wakala (mobile-money agency)
    Route::middleware(['module:wakala', 'plan.feature:module.wakala'])->group(function () {
        Route::get('/wakala', [WakalaTransController::class, 'index'])->name('wakala.transactions');
        Route::post('/wakala-transaction', [WakalaTransController::class, 'store'])->name('wakala.transaction.add');
        Route::post('/wakala-info', [WakalaInfoController::class, 'store'])->name('wakala.info.add');
        Route::get('/wakala-info', [WakalaInfoController::class, 'index'])->name('wakala.info');
        Route::put('/wakala-info/{id}/update', [WakalaInfoController::class, 'update'])->name('wakala.info.update');
        Route::put('/wakala-info/{id}/capital', [WakalaInfoController::class, 'capital'])->name('wakala.info.capital');
        Route::delete('/wakala/{id}', [WakalaTransController::class, 'destroy'])->whereNumber('id')->name('wakala.transaction.destroy');
        Route::delete('/wakala-info/{id}/delete', [WakalaInfoController::class, 'destroy'])->name('wakala.info.destroy');
        Route::post('/wakala/filter', [WakalaTransController::class, 'filter'])->middleware('module:wakala,1')->name('wakala.filter');
    });

    // Assets
    Route::middleware(['module:assets', 'plan.feature:module.assets'])->group(function () {
        Route::get('/asset', [AssetController::class, 'index'])->name('asset.index');
        Route::post('/asset', [AssetController::class, 'store'])->name('asset.add');
        Route::delete('/asset/{id}', [AssetController::class, 'destroy'])->name('asset.destroy');
        Route::post('/asset/filter', [AssetController::class, 'filter'])->middleware('module:assets,1')->name('asset.filter');
    });

    // Customers & suppliers
    Route::middleware('module:sales')->group(function () {
        Route::get('/customer', [CustomerController::class, 'index'])->name('customer.index');
        Route::get('/customer/add', [CustomerController::class, 'create'])->name('customer.add');
        Route::post('/customer/store', [CustomerController::class, 'store'])->name('customer.store');
        Route::get('/customer/{id}/show', [CustomerController::class, 'show'])->name('customer.show');
        Route::put('/customer/{id}', [CustomerController::class, 'update'])->name('customer.update');
        Route::delete('/customer/{id}', [CustomerController::class, 'destroy'])->name('customer.destroy');
    });

    // Businesses: listing/creating own businesses; update/delete are owner-only (BusinessPolicy)
    Route::get('/business', [BusinessController::class, 'index'])->name('business.index');
    Route::post('/business', [BusinessController::class, 'store'])->name('business.add');
    Route::put('/business/{id}', [BusinessController::class, 'update'])->name('business.update');
    Route::delete('/business/{id}', [BusinessController::class, 'destroy'])->name('business.destroy');

    // Business administration: Owners only
    Route::middleware('business.manager')->group(function () {
        Route::get('/employee', [EmployeeController::class, 'index'])->name('employee.index');
        Route::get('/employee/add', [EmployeeController::class, 'create'])->name('employee.add');
        Route::post('/employee/store', [EmployeeController::class, 'store'])->name('employee.store');
        Route::get('/employee/{id}/show', [EmployeeController::class, 'show'])->name('employee.show');
        Route::get('/employee/{id}/edit', [EmployeeController::class, 'edit'])->name('employee.edit');
        Route::put('/employee/{id}/update', [EmployeeController::class, 'update'])->name('employee.update');
        Route::delete('/employee/{id}/delete', [EmployeeController::class, 'destroy'])->name('employee.destroy');

        // Phase 2: owner billing portal
        Route::get('/billing', [\App\Http\Controllers\BillingController::class, 'index'])->name('billing.index');
        Route::post('/billing/plan', [\App\Http\Controllers\BillingController::class, 'requestPlan'])->name('billing.request');
        Route::post('/billing/payments', [\App\Http\Controllers\BillingController::class, 'submitPayment'])->middleware('throttle:10,1')->name('billing.payments.store');
        Route::get('/billing/invoices/{invoice}', [\App\Http\Controllers\BillingController::class, 'invoice'])->name('billing.invoice');

        // Previously registered OUTSIDE the auth middleware.
        Route::get('/access-rights/create/{userid}', [AccessRightController::class, 'create'])->name('access-rights.create');
        Route::get('/access-rights/edit/{id}', [AccessRightController::class, 'edit'])->name('access-rights.edit');
    });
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
