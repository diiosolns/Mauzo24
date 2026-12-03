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
// Public marketing site (prices come from the plans in the database).
Route::get('/', [FrontendController::class, 'index'])->name('home');
Route::get('/contactus', [FrontendController::class, 'contactus'])->name('contactus');
Route::post('/contactus', [FrontendController::class, 'sendMessage'])->middleware('throttle:5,10')->name('contactus.send');
Route::get('/aboutus', [FrontendController::class, 'aboutus'])->name('aboutus');
Route::get('/support', [FrontendController::class, 'support'])->name('support');
Route::get('/pricing', [FrontendController::class, 'pricing'])->name('pricing');
Route::get('/blog', [FrontendController::class, 'blog'])->name('blog');
Route::get('/blog/{slug}', [FrontendController::class, 'article'])->where('slug', '[a-z0-9-]+')->name('blog.show');
Route::get('/sitemap.xml', [FrontendController::class, 'sitemap'])->name('sitemap');
Route::redirect('/about', '/aboutus', 301);
Route::redirect('/contact', '/contactus', 301);

// Profile (account-level, no tenant required)
Route::middleware('auth')->group(function () {
    Route::get('/profile/{id}', [ProfileController::class, 'edit'])->name('profile.view');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile/{id}/delete', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'business', 'subscription'])->group(function () {
    // Phase 8: global search inside the active business (permission-filtered per record type)
    Route::get('/search', \App\Http\Controllers\SearchController::class)->middleware('throttle:120,1')->name('search');

    // Dashboard (the controller sends users without dashboard.view to the first page they may open)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    // Phase 4: business analytics dashboard (page = /dashboard for analytics.view users)
    Route::post('/dashboard/getting-started/dismiss', [\App\Http\Controllers\BusinessDashboardController::class, 'dismissGuide'])->name('dashboard.guide.dismiss');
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
    // Bulk entry from CSV (products, sales, purchases); the permission is checked per type.
    Route::get('/imports/{type}', [\App\Http\Controllers\ImportController::class, 'show'])->where('type', 'products|sales|purchases')->name('imports.show');
    Route::get('/imports/{type}/template', [\App\Http\Controllers\ImportController::class, 'template'])->where('type', 'products|sales|purchases')->name('imports.template');
    Route::post('/imports/{type}', [\App\Http\Controllers\ImportController::class, 'run'])->where('type', 'products|sales|purchases')->middleware('throttle:20,1')->name('imports.run');
    Route::get('/products/barcodes/print', [ProductController::class, 'printBarcodes'])->middleware('permission:inventory.view')->name('products.print.barcodes');
    Route::get('/product/add', [ProductController::class, 'create'])->middleware('permission:inventory.adjust')->name('product.add');
    Route::post('/product/store', [ProductController::class, 'store'])->middleware('permission:inventory.adjust')->name('product.store');
    Route::get('/product/{id}/edit', [ProductController::class, 'edit'])->middleware('permission:inventory.adjust')->name('product.edit');
    Route::put('/product/{id}/update', [ProductController::class, 'update'])->middleware('permission:inventory.adjust')->name('product.update');
    Route::delete('/product/{id}/delete', [ProductController::class, 'destroy'])->middleware('permission:inventory.delete')->name('product.destroy');
    Route::get('/itemfamily', [ItemFamilyController::class, 'index'])->middleware('permission:inventory.view')->name('itemfamily.index');
    Route::get('/itemfamily/add', [ItemFamilyController::class, 'create'])->middleware('permission:inventory.adjust')->name('itemfamily.add');
    Route::post('/itemfamily/store', [ItemFamilyController::class, 'store'])->middleware('permission:inventory.adjust')->name('itemfamily.store');
    Route::put('/itemfamily/{id}', [ItemFamilyController::class, 'update'])->middleware('permission:inventory.adjust')->whereNumber('id')->name('itemfamily.update');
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
    /*
    |----------------------------------------------------------------------
    | Phase 5 — business operations
    |----------------------------------------------------------------------
    */
    Route::prefix('ops')->name('ops.')->group(function () {
        $c = fn (string $n) => '\\App\\Http\\Controllers\\Operations\\'.$n;

        // Settings
        Route::get('settings', [$c('OperationsSettingsController'), 'edit'])->middleware('permission:settings.manage')->name('settings.edit');
        Route::put('settings', [$c('OperationsSettingsController'), 'update'])->middleware('permission:settings.manage')->name('settings.update');

        // Sales: POS, documents, approvals, returns, receivables
        Route::middleware('plan.feature:module.sales')->group(function () use ($c) {
            Route::get('pos', [$c('PosController'), 'index'])->middleware('permission:sales.create')->name('pos');
            Route::get('pos/products', [$c('PosController'), 'products'])->middleware('permission:sales.create')->name('pos.products');
            Route::post('pos', [$c('PosController'), 'store'])->middleware(['permission:sales.create', 'throttle:60,1'])->name('pos.store');
            Route::get('sales/approvals', [$c('SaleDocumentController'), 'approvals'])->middleware('permission:sales.approve')->name('sales.approvals');
            Route::get('sales/{transid}', [$c('SaleDocumentController'), 'show'])->middleware('permission:sales.view')->name('sales.show');
            Route::get('sales/{transid}/receipt', [$c('SaleDocumentController'), 'receipt'])->middleware('permission:sales.view')->name('sales.receipt');
            Route::post('sales/{transid}/approve', [$c('SaleDocumentController'), 'approve'])->middleware('permission:sales.approve')->name('sales.approve');
            Route::post('sales/{transid}/reject', [$c('SaleDocumentController'), 'reject'])->middleware('permission:sales.approve')->name('sales.reject');
            Route::post('sales/{transid}/cancel', [$c('SaleDocumentController'), 'cancel'])->middleware('permission:sales.delete')->name('sales.cancel');
            Route::post('sales/{transid}/return', [$c('SaleDocumentController'), 'storeReturn'])->middleware('permission:sales.refund')->name('sales.return');
            Route::post('sales/{transid}/exchange', [$c('SaleDocumentController'), 'exchange'])->middleware('permission:sales.refund')->name('sales.exchange');
            Route::post('sales/{transid}/payment', [$c('SaleDocumentController'), 'payment'])->middleware('permission:receivables.manage')->name('sales.payment');
            Route::post('payments/{payment}/reverse', [$c('SaleDocumentController'), 'reversePayment'])->middleware('permission:invoices.manage')->name('payments.reverse');

            Route::get('receivables', [$c('CustomerAccountController'), 'index'])->middleware('permission:receivables.manage|sales.view')->name('receivables.index');
            Route::get('customers/{customer}/statement', [$c('CustomerAccountController'), 'statement'])->middleware('permission:receivables.manage|sales.view')->name('customers.statement');
            Route::post('customers/{customer}/payment', [$c('CustomerAccountController'), 'payment'])->middleware('permission:receivables.manage')->name('customers.payment');
            Route::put('customers/{customer}/terms', [$c('CustomerAccountController'), 'terms'])->middleware('permission:customers.manage')->name('customers.terms');
        });

        // Purchases: suppliers, orders, receiving, invoices, payments, returns
        Route::middleware('plan.feature:module.purchases')->group(function () use ($c) {
            Route::get('suppliers', [$c('SupplierController'), 'index'])->middleware('permission:suppliers.manage|purchases.view')->name('suppliers.index');
            Route::get('suppliers/{supplier}', [$c('SupplierController'), 'show'])->middleware('permission:suppliers.manage|purchases.view')->name('suppliers.show');
            Route::put('suppliers/{supplier}', [$c('SupplierController'), 'update'])->middleware('permission:suppliers.manage')->name('suppliers.update');
            Route::post('suppliers/{supplier}/payment', [$c('SupplierController'), 'payment'])->middleware('permission:purchases.pay')->name('suppliers.payment');

            Route::get('purchase-orders', [$c('PurchaseOrderController'), 'index'])->middleware('permission:purchases.view')->name('po.index');
            Route::get('purchase-orders/create', [$c('PurchaseOrderController'), 'create'])->middleware('permission:purchases.create')->name('po.create');
            Route::post('purchase-orders', [$c('PurchaseOrderController'), 'store'])->middleware('permission:purchases.create')->name('po.store');
            Route::get('purchase-orders/{po}', [$c('PurchaseOrderController'), 'show'])->middleware('permission:purchases.view')->name('po.show');
            Route::post('purchase-orders/{po}/submit', [$c('PurchaseOrderController'), 'submit'])->middleware('permission:purchases.create')->name('po.submit');
            Route::post('purchase-orders/{po}/cancel', [$c('PurchaseOrderController'), 'cancel'])->middleware('permission:purchases.update')->name('po.cancel');
            Route::post('purchase-orders/{po}/close', [$c('PurchaseOrderController'), 'close'])->middleware('permission:purchases.update')->name('po.close');
            Route::get('goods-receipts', [$c('GoodsReceiptController'), 'index'])->middleware('permission:purchases.view')->name('grn.index');
            Route::get('goods-receipts/create', [$c('GoodsReceiptController'), 'create'])->middleware('permission:purchases.receive')->name('grn.create');
            Route::post('goods-receipts', [$c('GoodsReceiptController'), 'store'])->middleware('permission:purchases.receive')->name('grn.store');
            Route::get('goods-receipts/{grn}', [$c('GoodsReceiptController'), 'show'])->middleware('permission:purchases.view')->name('grn.show');

            Route::get('bills/{transid}', [$c('BillController'), 'show'])->middleware('permission:purchases.view')->name('bills.show');
            Route::post('bills/{transid}/payment', [$c('BillController'), 'payment'])->middleware('permission:purchases.pay')->name('bills.payment');
            Route::post('bills/{transid}/return', [$c('BillController'), 'storeReturn'])->middleware('permission:purchases.update')->name('bills.return');
            Route::post('bills/{transid}/cancel', [$c('BillController'), 'cancel'])->middleware('permission:purchases.delete')->name('bills.cancel');
            Route::get('payables', [$c('SupplierController'), 'payables'])->middleware('permission:purchases.view')->name('payables.index');
        });

        // Inventory
        Route::get('stock', [$c('StockController'), 'index'])->middleware('permission:inventory.view')->name('stock.index');
        Route::get('stock/movements', [$c('StockController'), 'movements'])->middleware('permission:inventory.view')->name('stock.movements');
        Route::get('stock/products/{product}', [$c('StockController'), 'card'])->middleware('permission:inventory.view')->name('stock.card');
        Route::get('stock/valuation', [$c('StockController'), 'valuation'])->middleware('permission:inventory.view')->name('stock.valuation');
        Route::get('stock/alerts', [$c('StockController'), 'alerts'])->middleware('permission:inventory.view')->name('stock.alerts');
        Route::get('stock/batches', [$c('StockController'), 'batches'])->middleware('permission:inventory.view')->name('stock.batches');
        Route::post('stock/adjustments', [$c('StockController'), 'adjust'])->middleware('permission:inventory.adjust')->name('stock.adjust');
        Route::post('stock/transfers', [$c('StockController'), 'transfer'])->middleware('permission:inventory.transfer')->name('stock.transfer');
        Route::get('stock/locations', [$c('StockLocationController'), 'index'])->middleware('permission:inventory.view')->name('locations.index');
        Route::post('stock/locations', [$c('StockLocationController'), 'store'])->middleware('permission:settings.manage')->name('locations.store');
        Route::put('stock/locations/{location}', [$c('StockLocationController'), 'update'])->middleware('permission:settings.manage')->name('locations.update');
        Route::get('stock/counts', [$c('StockCountController'), 'index'])->middleware('permission:inventory.count')->name('counts.index');
        Route::post('stock/counts', [$c('StockCountController'), 'store'])->middleware('permission:inventory.count')->name('counts.store');
        Route::get('stock/counts/{count}', [$c('StockCountController'), 'show'])->middleware('permission:inventory.count')->name('counts.show');
        Route::put('stock/counts/{count}', [$c('StockCountController'), 'update'])->middleware('permission:inventory.count')->name('counts.update');
        Route::post('stock/counts/{count}/post', [$c('StockCountController'), 'post'])->middleware('permission:inventory.count')->name('counts.post');
        Route::post('stock/counts/{count}/cancel', [$c('StockCountController'), 'cancel'])->middleware('permission:inventory.count')->name('counts.cancel');

        // Production
        Route::get('production', [$c('ProductionController'), 'index'])->middleware('permission:production.view')->name('production.index');
        Route::get('production/create', [$c('ProductionController'), 'create'])->middleware('permission:production.manage')->name('production.create');
        Route::post('production', [$c('ProductionController'), 'store'])->middleware('permission:production.manage')->name('production.store');
        Route::get('production/recipes', [$c('ProductionController'), 'recipes'])->middleware('permission:production.view')->name('production.recipes');
        Route::post('production/recipes', [$c('ProductionController'), 'saveRecipe'])->middleware('permission:production.manage')->name('production.recipes.save');
        Route::delete('production/recipes/{ratio}', [$c('ProductionController'), 'deleteRecipe'])->middleware('permission:production.manage')->name('production.recipes.delete');
        Route::get('production/{run}', [$c('ProductionController'), 'show'])->middleware('permission:production.view')->name('production.show');
        Route::post('production/{run}/cancel', [$c('ProductionController'), 'cancel'])->middleware('permission:production.manage')->name('production.cancel');

        // Expenses: reversal, recurring, electricity; other income; attachments
        Route::middleware('plan.feature:module.expenses')->group(function () use ($c) {
            Route::post('expenses/{expense}/reverse', [$c('ExpenseOpsController'), 'reverse'])->middleware('permission:expenses.delete')->name('expenses.reverse');
            Route::get('expenses/recurring', [$c('ExpenseOpsController'), 'recurring'])->middleware('permission:expenses.view')->name('recurring.index');
            Route::post('expenses/recurring', [$c('ExpenseOpsController'), 'storeRecurring'])->middleware('permission:expenses.create')->name('recurring.store');
            Route::post('expenses/recurring/{template}/toggle', [$c('ExpenseOpsController'), 'toggleRecurring'])->middleware('permission:expenses.create')->name('recurring.toggle');
            Route::post('expenses/recurring/run', [$c('ExpenseOpsController'), 'runRecurring'])->middleware('permission:expenses.create')->name('recurring.run');
            Route::get('electricity', [$c('ElectricityController'), 'index'])->middleware('permission:expenses.view')->name('electricity.index');
            Route::post('electricity/meters', [$c('ElectricityController'), 'storeMeter'])->middleware('permission:expenses.create')->name('electricity.meters.store');
            Route::put('electricity/meters/{meter}', [$c('ElectricityController'), 'updateMeter'])->middleware('permission:expenses.create')->name('electricity.meters.update');
            Route::post('electricity/tokens', [$c('ElectricityController'), 'storeToken'])->middleware('permission:expenses.create')->name('electricity.tokens.store');
            Route::post('electricity/tokens/{purchase}/reverse', [$c('ElectricityController'), 'reverseToken'])->middleware('permission:expenses.delete')->name('electricity.tokens.reverse');
        });
        Route::get('income', [$c('IncomeController'), 'index'])->middleware('permission:income.view')->name('income.index');
        Route::post('income', [$c('IncomeController'), 'store'])->middleware('permission:income.create')->name('income.store');
        Route::post('income/categories', [$c('IncomeController'), 'storeCategory'])->middleware('permission:income.create')->name('income.categories.store');
        Route::post('income/{entry}/reverse', [$c('IncomeController'), 'reverse'])->middleware('permission:income.reverse')->name('income.reverse');
        Route::post('attachments', [$c('AttachmentController'), 'store'])->name('attachments.store');
        Route::get('attachments/{attachment}', [$c('AttachmentController'), 'download'])->name('attachments.download');
        Route::delete('attachments/{attachment}', [$c('AttachmentController'), 'destroy'])->name('attachments.destroy');

        // Banking & cash
        Route::middleware('plan.feature:module.banking')->group(function () use ($c) {
            Route::get('accounts', [$c('AccountController'), 'index'])->middleware('permission:banking.view')->name('accounts.index');
            Route::post('accounts', [$c('AccountController'), 'store'])->middleware('permission:banking.accounts.manage')->name('accounts.store');
            Route::get('accounts/cash-flow', [$c('AccountController'), 'cashFlow'])->middleware('permission:banking.view')->name('accounts.cashflow');
            Route::post('accounts/transfer', [$c('AccountController'), 'transfer'])->middleware('permission:banking.transfer')->name('accounts.transfer');
            Route::get('accounts/{account}', [$c('AccountController'), 'show'])->middleware('permission:banking.view')->name('accounts.show');
            Route::post('accounts/{account}/movement', [$c('AccountController'), 'movement'])->middleware('permission:banking.create')->name('accounts.movement');
            Route::post('accounts/{account}/reconcile', [$c('AccountController'), 'reconcile'])->middleware('permission:banking.reconcile')->name('accounts.reconcile');
            Route::post('accounts/entries/{entry}/reverse', [$c('AccountController'), 'reverse'])->middleware('permission:banking.delete')->name('accounts.reverse');
        });

        // Assets & Wakala
        Route::middleware('plan.feature:module.assets')->group(function () use ($c) {
            Route::get('assets/{asset}', [$c('AssetOpsController'), 'show'])->middleware('permission:assets.view')->name('assets.show');
            Route::put('assets/{asset}', [$c('AssetOpsController'), 'update'])->middleware('permission:assets.update')->name('assets.update');
            Route::post('assets/{asset}/depreciate', [$c('AssetOpsController'), 'depreciate'])->middleware('permission:assets.update')->name('assets.depreciate');
            Route::post('assets/{asset}/revalue', [$c('AssetOpsController'), 'revalue'])->middleware('permission:assets.update')->name('assets.revalue');
            Route::post('assets/{asset}/dispose', [$c('AssetOpsController'), 'dispose'])->middleware('permission:assets.update')->name('assets.dispose');
        });
        Route::get('wakala/summary', [$c('WakalaSummaryController'), 'index'])->middleware(['permission:wakala.view', 'plan.feature:module.wakala'])->name('wakala.summary');
    });

    /*
    |----------------------------------------------------------------------
    | Phase 6 — business documents
    |----------------------------------------------------------------------
    */
    Route::prefix('documents')->name('documents.')->group(function () {
        $d = '\\App\\Http\\Controllers\\Documents\\DocumentController';
        $s = '\\App\\Http\\Controllers\\Documents\\DocumentSettingsController';

        // Branding, numbering and templates
        Route::get('settings', [$s, 'edit'])->middleware('permission:documents.settings')->name('settings.edit');
        Route::put('settings', [$s, 'update'])->middleware('permission:documents.settings')->name('settings.update');
        Route::post('settings/image', [$s, 'uploadImage'])->middleware('permission:documents.settings')->name('settings.image');
        Route::delete('settings/image/{kind}', [$s, 'removeImage'])->middleware('permission:documents.settings')->whereIn('kind', ['logo', 'signature'])->name('settings.image.remove');
        Route::put('settings/numbering', [$s, 'numbering'])->middleware('permission:documents.settings')->name('settings.numbering');
        Route::post('templates', [$s, 'storeTemplate'])->middleware('permission:documents.settings')->name('templates.store');
        Route::put('templates/{template}', [$s, 'updateTemplate'])->middleware('permission:documents.settings')->name('templates.update');
        Route::delete('templates/{template}', [$s, 'destroyTemplate'])->middleware('permission:documents.settings')->name('templates.destroy');
        Route::get('templates/{template}/preview', [$s, 'previewTemplate'])->middleware('permission:documents.settings')->name('templates.preview');

        Route::middleware('plan.feature:module.sales')->group(function () use ($d) {
            Route::get('/', [$d, 'index'])->middleware('permission:documents.view')->name('index');
            Route::get('new/{type}', [$d, 'create'])->middleware('permission:documents.create')->whereIn('type', ['quotation', 'proforma', 'invoice', 'credit_note', 'delivery_note'])->name('create');
            Route::post('new/{type}', [$d, 'store'])->middleware(['permission:documents.create', 'throttle:60,1'])->whereIn('type', ['quotation', 'proforma', 'invoice', 'credit_note', 'delivery_note'])->name('store');
            Route::post('from-sale/{transid}', [$d, 'fromSale'])->middleware('permission:documents.create')->name('from-sale');
            Route::post('from-payment/{payment}', [$d, 'fromPayment'])->middleware('permission:documents.create')->name('from-payment');
            Route::post('statement', [$d, 'statement'])->middleware(['permission:documents.create', 'permission:receivables.manage'])->name('statement');
            Route::post('from-purchase-order/{po}', [$d, 'fromPurchaseOrder'])->middleware(['permission:documents.create', 'permission:purchases.view'])->name('from-po');
            Route::get('products', [$d, 'products'])->middleware('permission:documents.create')->name('products');

            Route::get('{document}', [$d, 'show'])->middleware('permission:documents.view')->whereNumber('document')->name('show');
            Route::get('{document}/edit', [$d, 'edit'])->middleware('permission:documents.create')->whereNumber('document')->name('edit');
            Route::put('{document}', [$d, 'update'])->middleware('permission:documents.create')->whereNumber('document')->name('update');
            Route::get('{document}/preview', [$d, 'preview'])->middleware('permission:documents.view')->whereNumber('document')->name('preview');
            Route::get('{document}/pdf', [$d, 'pdf'])->middleware(['permission:documents.view', 'throttle:30,1'])->whereNumber('document')->name('pdf');
            Route::post('{document}/issue', [$d, 'issue'])->middleware('permission:documents.issue')->whereNumber('document')->name('issue');
            Route::post('{document}/void', [$d, 'void'])->middleware('permission:documents.create|documents.void')->whereNumber('document')->name('void');
            Route::post('{document}/duplicate', [$d, 'duplicate'])->middleware('permission:documents.create')->whereNumber('document')->name('duplicate');
            Route::post('{document}/convert', [$d, 'convert'])->middleware('permission:documents.create')->whereNumber('document')->name('convert');
            Route::post('{document}/payment', [$d, 'payment'])->middleware('permission:receivables.manage')->whereNumber('document')->name('payment');
            Route::post('{document}/delivered', [$d, 'delivered'])->middleware('permission:documents.issue')->whereNumber('document')->name('delivered');
            Route::post('{document}/email', [$d, 'email'])->middleware(['permission:documents.send', 'throttle:20,1'])->whereNumber('document')->name('email');
            Route::post('{document}/share', [$d, 'share'])->middleware('permission:documents.send')->whereNumber('document')->name('share');
            Route::post('{document}/printed', [$d, 'printed'])->middleware('permission:documents.view')->whereNumber('document')->name('printed');
        });
    });

    Route::get('/reports/exports', [\App\Http\Controllers\BusinessExportController::class, 'index'])->middleware('permission:reports.export')->name('exports.index');
    Route::get('/reports/exports/{type}', [\App\Http\Controllers\BusinessExportController::class, 'download'])->middleware(['permission:reports.export', 'throttle:20,1'])->name('exports.download');

    /*
    | Phase 7 — reporting: directory, reports, exports, history, scheduled e-mails.
    | (Registered after /reports/exports so the CSV quick exports above keep their URLs.)
    */
    Route::prefix('reports')->name('reports.')->middleware('permission:reports.view')->group(function () {
        $r = \App\Http\Controllers\Reports\ReportController::class;
        Route::get('/', [$r, 'index'])->name('index');
        Route::get('history', [$r, 'history'])->middleware('permission:reports.export')->name('history');
        Route::get('history/{export}/download', [$r, 'download'])->middleware('permission:reports.export')->whereUuid('export')->name('download');
        Route::get('schedules', [$r, 'schedules'])->middleware('permission:reports.schedule')->name('schedules.index');
        Route::post('schedules', [$r, 'storeSchedule'])->middleware('permission:reports.schedule')->name('schedules.store');
        Route::post('schedules/{schedule}/toggle', [$r, 'toggleSchedule'])->middleware('permission:reports.schedule')->whereNumber('schedule')->name('schedules.toggle');
        Route::post('schedules/{schedule}/run', [$r, 'runSchedule'])->middleware(['permission:reports.schedule', 'throttle:10,1'])->whereNumber('schedule')->name('schedules.run');
        Route::delete('schedules/{schedule}', [$r, 'destroySchedule'])->middleware('permission:reports.schedule')->whereNumber('schedule')->name('schedules.destroy');
        Route::get('{report}', [$r, 'show'])->where('report', '[a-z0-9-]+')->name('show');
        Route::post('{report}/export', [$r, 'export'])->middleware(['permission:reports.export', 'throttle:20,1'])->where('report', '[a-z0-9-]+')->name('export');
    });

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
// The /api/v1 routes moved to routes/api.php in Phase 9 (same URLs, names and responses).


/*
|--------------------------------------------------------------------------
| Account-level routes (any signed-in user)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    // Phase 8: interface preferences
    Route::get('/preferences', [\App\Http\Controllers\PreferenceController::class, 'edit'])->name('preferences.edit');
    Route::put('/preferences', [\App\Http\Controllers\PreferenceController::class, 'update'])->name('preferences.update');
    Route::post('/preferences/theme', [\App\Http\Controllers\PreferenceController::class, 'theme'])->middleware('throttle:60,1')->name('preferences.theme');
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
        // Reconciliation against provider statements (M-Pesa, bank…)
        Route::get('payments/statements', [\App\Http\Controllers\Platform\PaymentStatementController::class, 'index'])->name('payments.statements.index');
        Route::get('payments/statements/template', [\App\Http\Controllers\Platform\PaymentStatementController::class, 'template'])->name('payments.statements.template');
        Route::get('payments/statements/{statement}', [\App\Http\Controllers\Platform\PaymentStatementController::class, 'show'])->whereNumber('statement')->name('payments.statements.show');
    });
    Route::middleware('platform:payments.record')->group(function () {
        Route::get('payments/create', [\App\Http\Controllers\Platform\PaymentController::class, 'create'])->name('payments.create');
        Route::post('payments', [\App\Http\Controllers\Platform\PaymentController::class, 'store'])->name('payments.store');
    });
    Route::middleware('platform:payments.verify')->group(function () {
        Route::post('payments/{payment}/verify', [\App\Http\Controllers\Platform\PaymentController::class, 'verify'])->name('payments.verify');
        Route::post('payments/{payment}/reject', [\App\Http\Controllers\Platform\PaymentController::class, 'reject'])->name('payments.reject');
        Route::post('payments/{payment}/reconcile', [\App\Http\Controllers\Platform\PaymentController::class, 'reconcile'])->name('payments.reconcile');
        Route::post('payments/statements', [\App\Http\Controllers\Platform\PaymentStatementController::class, 'store'])->middleware('throttle:20,1')->name('payments.statements.store');
        Route::post('payments/statements/{statement}/confirm', [\App\Http\Controllers\Platform\PaymentStatementController::class, 'confirm'])->name('payments.statements.confirm');
        Route::post('payments/statements/{statement}/rematch', [\App\Http\Controllers\Platform\PaymentStatementController::class, 'rematch'])->name('payments.statements.rematch');
        Route::post('payments/statements/{statement}/lines/{line}/link', [\App\Http\Controllers\Platform\PaymentStatementController::class, 'link'])->name('payments.statements.link');
        Route::post('payments/statements/{statement}/lines/{line}/ignore', [\App\Http\Controllers\Platform\PaymentStatementController::class, 'ignore'])->name('payments.statements.ignore');
    });
    Route::post('payments/{payment}/refund', [\App\Http\Controllers\Platform\PaymentController::class, 'refund'])->middleware('platform:payments.refund')->name('payments.refund');

    // Announcements, reports, settings
    // System and API documentation (docs/), for every platform role.
    Route::middleware('platform:platform.view')->prefix('docs')->name('docs.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Platform\DocumentationController::class, 'index'])->name('index');
        Route::get('api', [\App\Http\Controllers\Platform\DocumentationController::class, 'api'])->name('api');
        Route::get('download/{file}', [\App\Http\Controllers\Platform\DocumentationController::class, 'download'])->where('file', '[a-z]+')->name('download');
        Route::get('{doc}', [\App\Http\Controllers\Platform\DocumentationController::class, 'show'])->where('doc', '[a-z0-9-]+')->name('show');
    });
    // Where businesses pay their subscription (shown on Billing).
    Route::middleware('platform:payment_details.manage')->prefix('payment-details')->name('payment-details.')->group(function () {
        $pd = \App\Http\Controllers\Platform\PaymentDetailsController::class;
        Route::get('/', [$pd, 'index'])->name('index');
        Route::post('/', [$pd, 'store'])->name('store');
        Route::put('{account}', [$pd, 'update'])->name('update');
        Route::post('{account}/toggle', [$pd, 'toggle'])->name('toggle');
        Route::delete('{account}', [$pd, 'destroy'])->name('destroy');
    });
    // Website contact form inbox.
    Route::middleware('platform:messages.manage')->group(function () {
        Route::get('messages', [\App\Http\Controllers\Platform\MessageController::class, 'index'])->name('messages.index');
        Route::get('messages/{message}', [\App\Http\Controllers\Platform\MessageController::class, 'show'])->name('messages.show');
        Route::put('messages/{message}', [\App\Http\Controllers\Platform\MessageController::class, 'update'])->name('messages.update');
    });
    Route::middleware('platform:announcements.send')->group(function () {
        Route::get('announcements', [\App\Http\Controllers\Platform\AnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('announcements', [\App\Http\Controllers\Platform\AnnouncementController::class, 'store'])->middleware('throttle:10,1')->name('announcements.store');
    });
    Route::middleware('platform:reports.view')->group(function () {
        Route::get('reports', [\App\Http\Controllers\Platform\ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/{report}', [\App\Http\Controllers\Platform\ReportController::class, 'show'])->name('reports.show');
        Route::get('reports/{report}/export', [\App\Http\Controllers\Platform\ReportController::class, 'export'])->name('reports.export');
        // Phase 7: XLSX / PDF / CSV files through the export history
        Route::post('reports/{report}/file', [\App\Http\Controllers\Platform\ReportController::class, 'file'])->middleware('throttle:20,1')->name('reports.file');
        Route::get('reports-history', [\App\Http\Controllers\Platform\ReportController::class, 'history'])->name('reports.history');
        Route::get('reports-history/{export}/download', [\App\Http\Controllers\Platform\ReportController::class, 'download'])->name('reports.download');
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

/*
|--------------------------------------------------------------------------
| Phase 6 — public document verification (QR code) and secure download links
|--------------------------------------------------------------------------
| The token is 48 random characters; the PDF link additionally carries a
| time-limited signature. Neither needs a login.
*/
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/d/{token}', [\App\Http\Controllers\Documents\PublicDocumentController::class, 'verify'])->where('token', '[A-Za-z0-9]{40,64}')->name('documents.public.verify');
    Route::get('/d/{token}/pdf', [\App\Http\Controllers\Documents\PublicDocumentController::class, 'pdf'])->where('token', '[A-Za-z0-9]{40,64}')->middleware('signed')->name('documents.public.pdf');
});

// Phase 8: language switcher — works for guests (session) and signed-in users (saved).
Route::post('/language/{locale}', [\App\Http\Controllers\PreferenceController::class, 'language'])->middleware('throttle:30,1')->where('locale', '[a-z]{2}')->name('language.switch');

// Phase 8: unknown URLs get the 404 page through the web middleware, so it is shown in the
// visitor's language and theme (Laravel's own 404 for unmatched routes runs without the session).
Route::fallback(fn () => abort(404));
