<?php

use App\Http\Controllers\AccessRightController;
use App\Http\Controllers\Admin\UserController;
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

Route::middleware(['auth', 'business'])->group(function () {

    // Dashboard & business switching
    Route::middleware('module:dashboard,1')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/dashboard/filter', [DashboardController::class, 'filter'])->name('dashboard.filter');
        Route::get('/analytics/{year?}', [DashboardController::class, 'analytics'])->whereNumber('year')->name('dashboard.analytics');
        Route::get('/dash2', [DashboardController::class, 'dash2'])->name('dashboard.dash2');
        Route::post('/dash2/filter', [DashboardController::class, 'filter2'])->name('dashboard.filter2');
    });
    // GET kept for the existing header/business links; POST added for forms. Membership is verified.
    Route::match(['get', 'post'], '/dashboard/{id}/switch', [DashboardController::class, 'switch_business'])
        ->middleware('throttle:30,1')->name('dashboard.switch');

    // Transactions (sales + purchases ledger)
    Route::middleware('module:sales')->group(function () {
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
    Route::middleware('module:sales')->group(function () {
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
    Route::middleware('module:store')->group(function () {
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
    Route::middleware('module:expenses')->group(function () {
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
    Route::middleware('module:banking')->group(function () {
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
    Route::middleware('module:wakala')->group(function () {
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
    Route::middleware('module:assets')->group(function () {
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

        // Previously registered OUTSIDE the auth middleware.
        Route::get('/access-rights/create/{userid}', [AccessRightController::class, 'create'])->name('access-rights.create');
        Route::get('/access-rights/edit/{id}', [AccessRightController::class, 'edit'])->name('access-rights.edit');
    });
});

// Platform administration (role 'admin'); no implicit tenant access.
Route::prefix('admin')->middleware(['auth', 'admin'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('analytics', [DashboardController::class, 'index'])->name('admin.analytics');

    Route::get('users', [UserController::class, 'index'])->name('admin.users.index');
    Route::get('users/{user}', [UserController::class, 'show'])->whereNumber('user')->name('admin.users.profile');
    Route::get('users-edit/{user}', [UserController::class, 'edit'])->name('admin.users.edit');
    Route::post('users', [UserController::class, 'store'])->name('admin.users.store');
    Route::put('users/{user}', [UserController::class, 'update'])->name('admin.users.update');
    Route::delete('users/{user}', [UserController::class, 'delete'])->name('admin.users.delete');

    Route::get('/payment-admin-track/{id}', [UserController::class, 'notAvailable'])->name('admin.payment');
    Route::get('/payment-admin-history/{id}', [UserController::class, 'notAvailable'])->name('admin.payment.subscriptions');
});

require __DIR__.'/auth.php';
