<?php

use App\Http\Controllers\FrontendController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\BankInfoController;
use App\Http\Controllers\BankTransController;
use App\Http\Controllers\BusinessCatController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\BusinessTypeController;
use App\Http\Controllers\CacheController;
use App\Http\Controllers\CacheLockController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\CountryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocController;
use App\Http\Controllers\DropdownController;
use App\Http\Controllers\ElectricityController;
use App\Http\Controllers\ElectricityExpenseController;
use App\Http\Controllers\EmailVerifyController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransactionDetailController;
use App\Http\Controllers\WakalaBalanceController;
use App\Http\Controllers\WakalaInfoController;
use App\Http\Controllers\WakalaTransController;
use App\Http\Controllers\AccessRightController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ItemFamilyController;

/*Route::get('/', function () {
    //return view('welcome');
    return view('frontend/index');
});*/

/*Route::get('/dashboard', function () {
    return view('backend.admin.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');*/

//Front end routes
Route::get('/', [FrontendController::class, 'index']);
Route::get('/contactus', [FrontendController::class, 'contactus'])->name('contactus');
Route::get('/aboutus', [FrontendController::class, 'aboutus'])->name('aboutus');
Route::get('/support', [FrontendController::class, 'support'])->name('support');
Route::get('/pricing', [FrontendController::class, 'pricing'])->name('pricing');
Route::get('/blog', [FrontendController::class, 'blog'])->name('blog');
//end front end routes


Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/{id}/switch', [DashboardController::class, 'switch_business'])->name('dashboard.switch');
    Route::post('/dashboard/filter', [DashboardController::class, 'filter'])->name('dashboard.filter');
    Route::get('/analytics/{year?}', [DashboardController::class, 'analytics'])
    ->name('dashboard.analytics');
    Route::get('/dash2', [DashboardController::class, 'dash2'])->name('dashboard.dash2');
    Route::post('/dash2/filter', [DashboardController::class, 'filter2'])->name('dashboard.filter2');
});

Route::middleware('auth')->group(function () {
    Route::get('/transaction', [WakalaInfoController::class, 'index'])->name('transaction.sales');
    Route::post('/transaction/add', [WakalaInfoController::class, 'store'])->name('transaction.sales.add');
    Route::get('/transaction/{id}/edit', [WakalaInfoController::class, 'edit'])->name('transaction.sales.edit');
    Route::put('/transaction/{id}/update', [WakalaInfoController::class, 'update'])->name('transaction.sales.update');
    Route::delete('/transaction/{id}/delete', [WakalaInfoController::class, 'destroy'])->name('transaction.sales.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/transaction', [TransactionController::class, 'index_transactions'])->name('transaction.index');
    Route::get('/transaction/scan', [TransactionController::class, 'scan'])->name('transaction.scan');
    Route::post('/transaction/scan/store', [TransactionController::class, 'scan_store'])->name('transaction.scan_store');
    Route::get('/transaction/{id}/show_transaction', [TransactionController::class, 'show_transaction'])->name('transaction.show');
    Route::get('/transaction/{id}/edit', [TransactionController::class, 'edit'])->name('transaction.edit');
    Route::put('/transaction/{id}/update', [TransactionController::class, 'update'])->name('transaction.update');
    Route::delete('/transaction/{id}/delete', [TransactionController::class, 'destroy'])->name('transaction.destroy');
    Route::post('/transaction/filter', [TransactionController::class, 'filter_transactions'])->name('transaction.filter');
});

Route::middleware('auth')->group(function () {
    Route::get('/transactionitem', [TransactionDetailController::class, 'index'])->name('transactionitem.index');
    Route::get('/transactionitem/{id}/show', [TransactionDetailController::class, 'show'])->name('transactionitem.show');
    Route::get('/transactionitem/add', [TransactionDetailController::class, 'create'])->name('transactionitem.add');
    Route::post('/transactionitem/store', [TransactionDetailController::class, 'store'])->name('transactionitem.store');
    Route::get('/transactionitem/{id}/edit', [TransactionDetailController::class, 'edit'])->name('transactionitem.edit');
    Route::put('/transactionitem/{id}/update', [TransactionDetailController::class, 'update'])->name('transactionitem.update');
    Route::delete('/transactionitem/{id}/delete', [TransactionDetailController::class, 'destroy'])->name('transactionitem.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/sales', [TransactionController::class, 'index'])->name('sales.index');
    Route::get('/sales/add', [TransactionController::class, 'create'])->name('sales.add');
    Route::get('/sales/add', [TransactionController::class, 'create'])->name('sales.add');
    Route::post('/sales/store', [TransactionController::class, 'store'])->name('sales.store');
    Route::get('/sales/{id}/show', [TransactionController::class, 'show'])->name('sales.show');
    Route::get('/sales/{id}/edit', [TransactionController::class, 'edit'])->name('sales.edit');
    Route::put('/sales/{id}/update', [TransactionController::class, 'update'])->name('sales.update');
    Route::delete('/sales/{id}/delete', [TransactionController::class, 'destroy'])->name('sales.destroy');
    Route::post('/sales/filter', [TransactionController::class, 'filter'])->name('sales.filter');
});

Route::middleware('auth')->group(function () {
    Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
    Route::get('/purchases/add', [PurchaseController::class, 'create'])->name('purchases.add');
    Route::post('/purchases/store', [PurchaseController::class, 'store'])->name('purchases.store');
    Route::get('/purchases/{id}/show', [PurchaseController::class, 'show'])->name('purchases.show');
    Route::get('/purchases/{id}/edit', [PurchaseController::class, 'edit'])->name('purchases.edit');
    Route::put('/purchases/{id}/update', [PurchaseController::class, 'update'])->name('purchases.update');
    Route::delete('/purchases/{id}/delete', [PurchaseController::class, 'destroy'])->name('purchases.destroy');
    Route::post('/purchases/filter', [PurchaseController::class, 'filter'])->name('purchases.filter');
});

Route::middleware('auth')->group(function () {
    Route::get('/expense', [ExpenseController::class, 'index'])->name('expense.index');
    Route::get('/expense/add', [ExpenseController::class, 'create'])->name('expense.add');
    Route::post('/expense/store', [ExpenseController::class, 'store'])->name('expense.store');
    Route::get('/expense/{id}/show', [ExpenseController::class, 'show'])->name('expense.show');
    Route::get('/expense/{id}/edit', [ExpenseController::class, 'edit'])->name('expense.edit');
    Route::put('/expense/{id}/update', [ExpenseController::class, 'update'])->name('expense.update');
    Route::delete('/expense/{id}/delete', [ExpenseController::class, 'destroy'])->name('expense.destroy');
    Route::post('/expense/filter', [ExpenseController::class, 'filter'])->name('expense.filter');
});

Route::middleware('auth')->group(function () {
    Route::get('/product', [ProductController::class, 'index'])->name('product.index');
    Route::get('/product/add', [ProductController::class, 'create'])->name('product.add');
    Route::post('/product/store', [ProductController::class, 'store'])->name('product.store');
    Route::get('/product/{id}/show', [ProductController::class, 'show'])->name('product.show');
    Route::get('/product/{id}/edit', [ProductController::class, 'edit'])->name('product.edit');
    Route::put('/product/{id}/update', [ProductController::class, 'update'])->name('product.update');
    Route::delete('/product/{id}/delete', [ProductController::class, 'destroy'])->name('product.destroy');
    Route::get('/products/barcodes/print', [ProductController::class, 'printBarcodes'])->name('products.print.barcodes');
});

Route::middleware('auth')->group(function () {
    Route::get('/itemfamily', [ItemFamilyController::class, 'index'])->name('itemfamily.index');
    Route::get('/itemfamily/add', [ItemFamilyController::class, 'create'])->name('itemfamily.add');
    Route::post('/itemfamily/store', [ItemFamilyController::class, 'store'])->name('itemfamily.store');
    Route::get('/itemfamily/{id}/show', [ItemFamilyController::class, 'show'])->name('itemfamily.show');
    Route::get('/itemfamily/{id}/edit', [ItemFamilyController::class, 'edit'])->name('itemfamily.edit');
    Route::put('/itemfamily/{id}/update', [ItemFamilyController::class, 'update'])->name('itemfamily.update');
    Route::delete('/itemfamily/{id}/delete', [ItemFamilyController::class, 'destroy'])->name('itemfamily.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/service', [DropdownController::class, 'index'])->name('service.index');
    Route::get('/service/add', [DropdownController::class, 'create'])->name('service.add');
    Route::post('/service/store', [DropdownController::class, 'store'])->name('service.store');
    Route::get('/service/{id}/show', [DropdownController::class, 'show'])->name('service.show');
    Route::get('/service/{id}/edit', [DropdownController::class, 'edit'])->name('service.edit');
    Route::put('/service/{id}/update', [DropdownController::class, 'update'])->name('service.update');
    Route::delete('/service/{id}/delete', [DropdownController::class, 'destroy'])->name('service.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/banking', [BankTransController::class, 'index'])->name('banking.index');
    Route::post('/banking-transaction', [BankTransController::class, 'store'])->name('banking.transaction.add');
    Route::post('/banking-info', [BankInfoController::class, 'store'])->name('banking.info.add');
    Route::get('/banking-info', [BankInfoController::class, 'index'])->name('banking.info');
    Route::get('/banking-balance', [bankingBalanceController::class, 'index'])->name('banking.balance');
    Route::get('/banking/{id}', [BankTransController::class, 'show'])->name('banking.show');
    Route::patch('/banking/{id}', [BankTransController::class, 'update'])->name('banking.update');
    Route::put('/banking-info/{id}/update', [BankInfoController::class, 'update'])->name('banking.info.update');
    Route::delete('/banking/{bankingTrans}', [BankTransController::class, 'destroy'])->name('banking.transaction.destroy');
    Route::delete('/banking-info/{id}/delete', [BankInfoController::class, 'destroy'])->name('banking.info.destroy');
    Route::post('/banking/filter', [BankTransController::class, 'filter'])->name('banking.filter');
});

Route::middleware('auth')->group(function () {
    Route::get('/wakala', [WakalaTransController::class, 'index'])->name('wakala.transactions');
    Route::post('/wakala-transaction', [WakalaTransController::class, 'store'])->name('wakala.transaction.add');
    Route::post('/wakala-info', [WakalaInfoController::class, 'store'])->name('wakala.info.add');
    Route::get('/wakala-info', [WakalaInfoController::class, 'index'])->name('wakala.info');
    Route::get('/wakala-balance', [WakalaBalanceController::class, 'index'])->name('wakala.balance');
    Route::get('/wakala/{id}', [WakalaTransController::class, 'show'])->name('wakala.show');
    Route::patch('/wakala/{id}', [WakalaTransController::class, 'update'])->name('wakala.update');
    Route::put('/wakala-info/{id}/update', [WakalaInfoController::class, 'update'])->name('wakala.info.update');
    Route::put('/wakala-info/{id}/capital', [WakalaInfoController::class, 'capital'])->name('wakala.info.capital');
    Route::delete('/wakala/{wakalaTrans}', [WakalaTransController::class, 'destroy'])->name('wakala.transaction.destroy');
    Route::delete('/wakala-info/{id}/delete', [WakalaInfoController::class, 'destroy'])->name('wakala.info.destroy');
    Route::post('/wakala/filter', [WakalaTransController::class, 'filter'])->name('wakala.filter');
});

Route::middleware('auth')->group(function () {
    Route::get('/business', [BusinessController::class, 'index'])->name('business.index');
    Route::post('/business', [BusinessController::class, 'store'])->name('business.add');
    Route::put('/business/{business}', [BusinessController::class, 'update'])->name('business.update');
    Route::delete('/business/{business}', [BusinessController::class, 'destroy'])->name('business.destroy');
    Route::post('/business/filter', [BusinessController::class, 'filter'])->name('business.filter');
});

Route::middleware('auth')->group(function () {
    Route::get('/asset', [AssetController::class, 'index'])->name('asset.index');
    Route::post('/asset', [AssetController::class, 'store'])->name('asset.add');
    Route::delete('/asset/{asset}', [AssetController::class, 'destroy'])->name('asset.destroy');
    Route::post('/asset/filter', [AssetController::class, 'filter'])->name('asset.filter');
});


Route::middleware('auth')->group(function () {
    Route::get('/profile/{id}', [ProfileController::class, 'edit'])->name('profile.view');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile/{id}/delete', [ProfileController::class, 'destroy'])->name('profile.destroy');
});


Route::middleware('auth')->group(function () {
    Route::get('/customer', [CustomerController::class, 'index'])->name('customer.index');
    Route::get('/customer/add', [CustomerController::class, 'create'])->name('customer.add');
    Route::post('/customer/store', [CustomerController::class, 'store'])->name('customer.store');
    Route::get('/customer/{id}/show', [CustomerController::class, 'show'])->name('customer.show');
    Route::get('/customer/{id}/edit', [CustomerController::class, 'edit'])->name('customer.edit');
    Route::put('/customer/{customer}', [CustomerController::class, 'update'])->name('customer.update');
    Route::delete('/customer/{customer}', [CustomerController::class, 'destroy'])->name('customer.destroy');
});


Route::middleware('auth')->group(function () {
    Route::get('/employee', [EmployeeController::class, 'index'])->name('employee.index');
    Route::get('/employee/add', [EmployeeController::class, 'create'])->name('employee.add');
    Route::post('/employee/store', [EmployeeController::class, 'store'])->name('employee.store');
    Route::get('/employee/{id}/show', [EmployeeController::class, 'show'])->name('employee.show');
    Route::get('/employee/{id}/edit', [EmployeeController::class, 'edit'])->name('employee.edit');
    Route::put('/employee/{id}/update', [EmployeeController::class, 'update'])->name('employee.update');
    Route::delete('/employee/{id}/delete', [EmployeeController::class, 'destroy'])->name('employee.destroy');
});


Route::middleware('auth')->group(function () {
    Route::get('/dropdown', [DropdownController::class, 'index'])->name('dropdown.index');
    Route::get('/dropdown/add', [DropdownController::class, 'create'])->name('dropdown.add');
    Route::post('/dropdown/store', [DropdownController::class, 'store'])->name('dropdown.store');
    Route::get('/dropdown/{id}/show', [DropdownController::class, 'show'])->name('dropdown.show');
    Route::get('/dropdown/{id}/edit', [DropdownController::class, 'edit'])->name('dropdown.edit');
    Route::put('/dropdown/{id}/update', [DropdownController::class, 'update'])->name('dropdown.update');
    Route::delete('/dropdown/{id}/delete', [DropdownController::class, 'destroy'])->name('dropdown.destroy');
});

// Admin Routes
Route::prefix('admin')->middleware('auth', 'admin')->group(function () {
    // Dashboard
    Route::get('dashboard', [TransactionController::class, 'index'])->name('admin.dashboard');
    Route::get('analytics', [TransactionController::class, 'analytics'])->name('admin.analytics');

    // User Routes
    Route::get('users', [UserController::class, 'index'])->name('admin.users.index');
    Route::get('users/{user}', [UserController::class, 'show'])->name('admin.users.profile');
    Route::get('users-edit/{user}', [UserController::class, 'edit'])->name('admin.users.edit');
    Route::post('users', [UserController::class, 'store'])->name('admin.users.store');
    Route::put('users/{user}', [UserController::class, 'update'])->name('admin.users.update');
    Route::delete('users/{user}', [UserController::class, 'delete'])->name('admin.users.delete');

    //Booking Routes
    Route::get('/payment-admin-track/{id}', [TransactionController::class, 'index'])->name('admin.payment');
    Route::get('/payment-admin-history/{id}', [TransactionController::class, 'index'])->name('admin.payment.subscriptions');
});


// New routes for Worker2 (Laisy worker)
Route::middleware('auth')->group(function () {
    Route::post('/sales/store_easy', [TransactionController::class, 'store_easy'])->name('sales.store_easy');
    Route::post('/expense/store_easy', [ExpenseController::class, 'store_easy'])->name('expense.store_easy');
    Route::post('/purchases/store_easy', [PurchaseController::class, 'store_easy'])->name('purchases.store_easy');
});


// ACCESS RIGHTS
Route::get('/access-rights/create/{userid}', [AccessRightController::class, 'create'])
    ->name('access-rights.create');
Route::get('/access-rights/edit/{id}', [AccessRightController::class, 'edit'])
    ->name('access-rights.edit');

require __DIR__.'/auth.php';
