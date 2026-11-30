<?php

namespace App\Http\Controllers;

use App\Http\Requests\Sales\ScanStoreRequest;
use App\Http\Requests\Sales\StoreEasySaleRequest;
use App\Http\Requests\Sales\StoreSaleRequest;
use App\Http\Requests\Sales\UpdateTransactionRequest;
use App\Models\Customer;
use App\Models\Dropdown;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Services\Audit\AuditLogger;
use App\Services\Finance\TransactionNumber;
use App\Services\Inventory\StockService;
use App\Support\Legacy\TransactionTypes;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB; // Import Carbon for date handling

class TransactionController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Get the logged-in user's businessid
        $businessId = $this->businessId();
        $period = 'Today';

        // Fetch transactions created today for the logged-in user's businessid
        $transactions = Transaction::where('businessid', $businessId)
            ->whereIn('type', ['Sales', 'Income'])
            ->whereDate('transdate', Carbon::today())
            ->with('transactionDetails.product')  // Eager load the related details and products
            ->get();

        // Calculate total Sales and Income
        $totalSalesPaid = $transactions->where('type', 'Sale')->sum('amountpaid');
        $totalIncomePaid = $transactions->where('type', 'Income')->sum('amountpaid');

        // Extract transaction details from the transactions
        $transactionDetails = $transactions->flatMap->transactionDetails;

        // Calculate total Sales and Income
        $totalSales = $transactionDetails->where('type', 'Sale')->sum('total_amount');
        $totalIncome = $transactionDetails->where('type', 'Income')->sum('total_amount');

        return view('backend.sales.index', [
            'transactions' => $transactions,
            'transactionDetails' => $transactionDetails,
            'totalSales' => $totalSales,
            'totalIncome' => $totalIncome,
            'totalSalesPaid' => $totalSalesPaid,
            'totalIncomePaid' => $totalIncomePaid,
            'period' => $period,
        ]);
    }

    public function index_transactions()
    {
        // Get the logged-in user's businessid
        $businessId = $this->businessId();
        $period = 'Today';

        // Fetch transactions created today for the logged-in user's businessid
        $transactions = Transaction::where('businessid', $businessId)
            ->whereIn('type', ['Sales', 'Income', 'Purchase'])
            ->whereDate('transdate', Carbon::today())
            ->with('transactionDetails.product')  // Eager load the related details and products
            ->get();

        // Calculate total Sales and Income
        $totalSalesPaid = $transactions->where('type', 'Sale')->sum('amountpaid');
        $totalIncomePaid = $transactions->where('type', 'Income')->sum('amountpaid');
        $totalPurchasePaid = $transactions->where('type', 'Purchase')->sum('amountpaid');

        // Extract transaction details from the transactions
        $transactionDetails = $transactions->flatMap->transactionDetails;

        // Calculate total Sales and Income
        $totalSales = $transactionDetails->where('type', 'Sale')->sum('total_amount');
        $totalIncome = $transactionDetails->where('type', 'Income')->sum('total_amount');
        $totalPurchase = $transactionDetails->where('type', 'Purchase')->sum('total_amount');

        return view('backend.transaction.index', [
            'transactions' => $transactions,
            'transactionDetails' => $transactionDetails,
            'totalSales' => $totalSales,
            'totalIncome' => $totalIncome,
            'totalPurchase' => $totalPurchase,
            'totalSalesPaid' => $totalSalesPaid,
            'totalIncomePaid' => $totalIncomePaid,
            'totalPurchasePaid' => $totalPurchasePaid,
            'period' => $period,
        ]);
    }

    public function analytics() {}

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Get the logged-in user's businessid
        $businessId = $this->businessId();

        // Get active customers
        $Customers = Customer::where('businessid', $businessId)
            ->whereIn('type', ['Customer'])
            ->whereIn('status', ['Active'])
            ->orderBy('name', 'asc')
            ->get();
        $customerCount = $Customers->count(); // Count customers

        // Get dropdowns for 'Source' category
        $Dropdowns = Dropdown::where('businessid', $businessId)
            ->whereIn('cat', ['Source'])
            ->orderBy('keyword', 'asc')
            ->get();
        $dropdownCount = $Dropdowns->count(); // Count dropdowns

        // Get active products
        $Products = Product::where('businessid', $businessId)
            ->whereIn('status', ['Closed'])
            ->orderBy('name', 'asc')
            ->get();
        $productCount = $Products->count(); // Count products

        // Pass the counts along with the data to the view
        return view('backend.sales.add', [
            'Customers' => $Customers,
            'Dropdowns' => $Dropdowns,
            'Products' => $Products,
            'customerCount' => $customerCount,
            'dropdownCount' => $dropdownCount,
            'productCount' => $productCount,
        ]);
    }

    /**
     * Record a sale (products and/or services) atomically.
     *
     * Phase 1: products/services/customers are validated against the CURRENT
     * business (previously any business's ids were accepted and that other
     * business's stock was decremented), product rows are locked to prevent
     * overselling, and stock arithmetic is unchanged from the legacy code.
     */
    public function store(StoreSaleRequest $request, StockService $stock)
    {
        $businessid = $this->businessId();
        $userid = Auth::id();
        $transdate = Carbon::parse($request->input('transdate'));

        try {
            $transaction = DB::transaction(function () use ($request, $stock, $businessid, $userid, $transdate) {
                $transaction = Transaction::create([
                    'businessid' => $businessid,
                    'transid' => TransactionNumber::PLACEHOLDER,
                    'transname' => 'Sales',
                    'qnty' => 0,
                    'unit' => '',
                    'amounttotal' => $request->input('amounttotal'),
                    'amountpaid' => $request->input('amountpaid'),
                    'payment_method' => $request->input('payment_method'),
                    'tax' => 0,
                    'itemid' => 0,
                    'productid' => 0,
                    'customerid' => $request->input('customerid'),
                    'duedate' => $request->input('duedate'),
                    'delivery' => $request->input('delivery'),
                    'remarks' => $request->input('remarks'),
                    'type' => TransactionTypes::SALE,
                    'category' => 'Invoice',
                    'payment' => 'Paid',
                    'approval' => 'Accepted',
                    'status' => 'Closed',
                    'userid' => $userid,
                    'transdate' => $transdate,
                ]);
                TransactionNumber::assign($transaction, 'transid');

                foreach ((array) $request->input('items', []) as $item) {
                    $qnty = (float) $item['qnty'];
                    $product = $stock->lockProduct($businessid, $item['itemid']);
                    $stock->assertAvailable($product, $qnty);
                    $unitprice = $stock->averageCost($product);

                    TransactionDetail::create([
                        'businessid' => $businessid,
                        'userid' => $userid,
                        'transid' => $transaction->transid,
                        'itemid' => $product->id,
                        'name' => $product->name,
                        'qnty' => $qnty,
                        'unit_cost' => $item['total_amount'] / $qnty,
                        'total_amount' => $item['total_amount'],
                        'material_cost' => $qnty * $unitprice,
                        'profit_bex' => $item['total_amount'] - ($qnty * $unitprice),
                        'type' => TransactionTypes::DETAIL_PRODUCT_SALE,
                        'status' => 'Active',
                        'transdate' => $transdate,
                    ]);

                    $stock->removeForSale($product, $qnty);
                }

                foreach ((array) $request->input('services', []) as $service) {
                    $my_service = Dropdown::forBusiness($businessid)->findOrFail($service['serviceid']);
                    $qnty = (float) ($service['qnty'] ?? 0);
                    $total = (float) ($service['total_amount'] ?? 0);

                    TransactionDetail::create([
                        'businessid' => $businessid,
                        'userid' => $userid,
                        'transid' => $transaction->transid,
                        'itemid' => $my_service->id,
                        'name' => $my_service->keyword,
                        'qnty' => $qnty,
                        'unit_cost' => $qnty == 0.0 ? 0 : $total / $qnty,
                        'total_amount' => $total,
                        'material_cost' => $total * (1 - ($my_service->rate / 100)),
                        'profit_bex' => $total * ($my_service->rate / 100),
                        'type' => TransactionTypes::DETAIL_SERVICE,
                        'status' => 'Active',
                        'transdate' => $transdate,
                    ]);
                }

                return $transaction;
            });
        } catch (\Throwable $e) {
            return $this->failed($e);
        }

        $this->audit->log('sale.created', $transaction, new: $transaction->only(['transid', 'amounttotal', 'amountpaid', 'customerid']));

        return redirect()->route('sales.index')->with('success', 'Transaction recorded successfully!');
    }

    /**
     * Quick single-line sale (Worker2 dashboard). Legacy behaviour kept:
     * qnty 1, 80/20 cost/profit split, no stock movement.
     */
    public function store_easy(StoreEasySaleRequest $request)
    {
        $businessid = $this->businessId();
        $userid = Auth::id();
        $transdate = Carbon::parse($request->input('transdate'));
        $amount = (float) $request->input('amounttotal');

        try {
            $transaction = DB::transaction(function () use ($request, $businessid, $userid, $transdate, $amount) {
                $product = Product::forBusiness($businessid)->findOrFail($request->input('itemid'));

                $transaction = Transaction::create([
                    'businessid' => $businessid,
                    'transid' => TransactionNumber::PLACEHOLDER,
                    'transname' => 'Sales',
                    'qnty' => 0,
                    'unit' => '',
                    'amounttotal' => $amount,
                    'amountpaid' => $amount,
                    'tax' => 0,
                    'itemid' => 0,
                    'productid' => 0,
                    'customerid' => $request->input('customerid'),
                    'duedate' => $transdate,
                    'delivery' => 'Done',
                    'remarks' => 'Multiple items',
                    'type' => TransactionTypes::SALE,
                    'category' => 'Invoice',
                    'payment' => 'Paid',
                    'approval' => 'Accepted',
                    'status' => 'Closed',
                    'userid' => $userid,
                    'transdate' => $transdate,
                ]);
                TransactionNumber::assign($transaction, 'transid');

                TransactionDetail::create([
                    'businessid' => $businessid,
                    'userid' => $userid,
                    'transid' => $transaction->transid,
                    'itemid' => $product->id,
                    'name' => $product->name,
                    'qnty' => 1,
                    'unit_cost' => $amount,
                    'total_amount' => $amount,
                    'material_cost' => $amount * 0.80,
                    'profit_bex' => $amount * 0.20,
                    'type' => TransactionTypes::DETAIL_PRODUCT_SALE,
                    'status' => 'Active',
                    'transdate' => $transdate,
                ]);

                return $transaction;
            });
        } catch (\Throwable $e) {
            return $this->failed($e);
        }

        $this->audit->log('sale.created', $transaction, new: $transaction->only(['transid', 'amounttotal']) + ['mode' => 'easy']);

        return redirect()->back()->with('success', 'Transaction recorded successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        // Get the logged-in user's businessid
        $businessId = $this->businessId();
        $period = $id;

        // Fetch the specific transaction by id for the logged-in user's businessid
        $transactions = Transaction::where('businessid', $businessId)
            ->where('transid', $id)
            ->with('transactionDetails.product')  // Eager load transaction details and related products
            ->firstOrFail();  // Retrieve the first record or fail if not found

        // Calculate total amounts for the transaction
        $totalSales = $transactions->type == 'Sales' ? $transactions->amounttotal : 0;
        $totalIncome = $transactions->type == 'Income' ? $transactions->amounttotal : 0;
        $totalSalesPaid = $transactions->type == 'Sales' ? $transactions->amountpaid : 0;
        $totalIncomePaid = $transactions->type == 'Income' ? $transactions->amountpaid : 0;

        // Get the related transaction details
        $transactionDetails = $transactions->transactionDetails;

        return view('backend.sales.index', [
            'transactions' => $transactions,
            'transactionDetails' => $transactionDetails,
            'totalSales' => $totalSales,
            'totalIncome' => $totalIncome,
            'totalSalesPaid' => $totalSalesPaid,
            'totalIncomePaid' => $totalIncomePaid,
            'period' => $period,
        ]);
    }

    /**
     * Display the specified transaction.
     */
    public function show_transaction($id)
    {
        // Get the logged-in user's businessid
        $businessId = $this->businessId();
        $period = $id;

        // Fetch the specific transaction by id for the logged-in user's businessid
        $transaction = Transaction::where('businessid', $businessId)
            ->where('transid', $id)
            ->with('transactionDetails.product')  // Eager load transaction details and related products
            ->firstOrFail();  // Retrieve the first record or fail if not found

        // Get the related transaction details
        $transactionDetails = $transaction->transactionDetails;
        $totalAmount = $transactionDetails->sum('total_amount');

        return view('backend.transaction.show', [
            'trans' => $transaction,
            'transactionDetails' => $transactionDetails,
            'totalAmount' => $totalAmount,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        // Get the logged-in user's businessid
        $businessId = $this->businessId();
        $period = $id;

        // Fetch the specific transaction by id for the logged-in user's businessid
        $transaction = Transaction::where('businessid', $businessId)
            ->where('transid', $id)
            ->with('transactionDetails.product')  // Eager load transaction details and related products
            ->firstOrFail();  // Retrieve the first record or fail if not found

        // Get the related transaction details
        $transactionDetails = $transaction->transactionDetails;
        $totalAmount = $transactionDetails->sum('total_amount');

        return view('backend.transaction.edit', [
            'trans' => $transaction,
            'transactionDetails' => $transactionDetails,
            'totalAmount' => $totalAmount,
        ]);
    }

    /**
     * Update transaction header fields (validated; previously raw input).
     * Line items and stock are not touched (legacy behaviour).
     */
    public function update(UpdateTransactionRequest $request, $transid)
    {
        $businessid = $this->businessId();

        $transaction = Transaction::forBusiness($businessid)->where('transid', $transid)->firstOrFail();
        // Phase 3: invoice managers, or the type-specific update permission.
        $this->requirePermission('invoices.manage', TransactionTypes::normalise($transaction->type) === 'purchase' ? 'purchases.update' : 'sales.update');
        $old = $transaction->only(['transname', 'type', 'payment', 'amountpaid', 'payment_method', 'tax', 'transdate', 'duedate', 'remarks']);

        // The edit form offers "Sales", but dashboards/reports only count type 'Income'.
        // Saving "Sales" made a sale silently disappear from the dashboard totals.
        $type = TransactionTypes::normalise($request->type) === 'sale' ? TransactionTypes::SALE : TransactionTypes::PURCHASE;

        $transaction->update([
            'transname' => $request->transname,
            'type' => $type,
            'payment' => $request->payment,
            'amountpaid' => $request->amountpaid,
            'payment_method' => $request->input('payment_method', $transaction->payment_method),
            'tax' => $request->input('tax', 0) ?? 0,
            'transdate' => $request->transdate,
            'duedate' => $request->duedate,
            'remarks' => $request->remarks,
        ]);

        $this->audit->log('transaction.updated', $transaction, $old, $transaction->only(array_keys($old)));

        return redirect()
            ->route('transaction.edit', $transid)
            ->with('success', 'Transaction updated successfully.');
    }

    /**
     * Delete a transaction and its lines (scoped to the current business).
     * NOTE: legacy behaviour retained - stock is NOT restored on delete.
     * Restoring stock is listed in docs/APPROVALS_REQUIRED.md.
     */
    public function destroy($transid)
    {
        $businessid = $this->businessId();

        $transaction = Transaction::forBusiness($businessid)->where('transid', $transid)->firstOrFail();
        // Phase 3: deleting a sale needs sales.delete, a purchase purchases.delete (whatever URL was used).
        $this->requirePermission(TransactionTypes::normalise($transaction->type) === 'purchase' ? 'purchases.delete' : 'sales.delete');
        $details = TransactionDetail::forBusiness($businessid)->where('transid', $transid)->get();

        DB::transaction(function () use ($businessid, $transid) {
            TransactionDetail::forBusiness($businessid)->where('transid', $transid)->delete();
            Transaction::forBusiness($businessid)->where('transid', $transid)->delete();
        });

        $this->audit->log('transaction.deleted', $transaction, $transaction->toArray() + [
            'lines' => $details->map->only(['itemid', 'name', 'qnty', 'total_amount', 'type'])->all(),
        ]);

        return redirect()
            ->route('transaction.index')
            ->with('success', 'Transaction deleted successfully.');
    }

    /**
     * Scan QR Code.
     */
    public function scan()
    {
        // Get the logged-in user's businessid
        $businessId = $this->businessId();

        // Get active customers
        $Customers = Customer::where('businessid', $businessId)
            //->whereIn('type', ['Customer'])
            ->whereIn('status', ['Active'])
            ->orderBy('name', 'asc')
            ->get();
        $customerCount = $Customers->count(); // Count customers

        // Get dropdowns for 'Source' category
        $Dropdowns = Dropdown::where('businessid', $businessId)
            ->whereIn('cat', ['Source'])
            ->orderBy('keyword', 'asc')
            ->get();
        $dropdownCount = $Dropdowns->count(); // Count dropdowns

        // Get active products
        $Products = Product::where('businessid', $businessId)
            ->whereIn('status', ['Closed'])
            ->orderBy('name', 'asc')
            ->get();
        $productCount = $Products->count(); // Count products

        $ScannedItems = TransactionDetail::with([
            // was 'product:id,product_name,price' - columns that do not exist (SQL error)
            'product:id,name,unitprice',
        ])
            ->where('businessid', $businessId)
            ->where('transid', '00000000')
            ->get();

        // Pass the counts along with the data to the view
        return view('backend.transaction.scan', [
            'Customers' => $Customers,
            'Dropdowns' => $Dropdowns,
            'Products' => $Products,
            'customerCount' => $customerCount,
            'dropdownCount' => $dropdownCount,
            'productCount' => $productCount,
            'ScannedItems' => $ScannedItems,
        ]);
    }

    /**
     * Store Scanned Items a newly created resource in storage.
     */
    /**
     * Store scanned (barcode) items as a sale ('Income') or purchase ('Purchase').
     * Phase 1: `type` restricted to those two values (was free text written to
     * transactions.type), tenant-scoped product lookup, row locks.
     */
    public function scan_store(ScanStoreRequest $request, StockService $stock)
    {
        $businessid = $this->businessId();
        $userid = Auth::id();
        $type = $request->input('type');
        $transdate = Carbon::parse($request->input('transdate'));
        // Phase 3: scanned receipts create a sale or a purchase.
        $this->requirePermission($type === TransactionTypes::PURCHASE ? 'purchases.create' : 'sales.create');

        try {
            $transaction = DB::transaction(function () use ($request, $stock, $businessid, $userid, $type, $transdate) {
                $transaction = Transaction::create([
                    'businessid' => $businessid,
                    'transid' => now()->format('ymdHis'),
                    'transname' => $type,
                    'qnty' => 0,
                    'unit' => '',
                    'amounttotal' => $request->input('amounttotal'),
                    'amountpaid' => $request->input('amountpaid'),
                    'payment_method' => $request->input('payment_method'),
                    'tax' => 0,
                    'itemid' => 0,
                    'productid' => 0,
                    'customerid' => $request->input('customerid'),
                    'duedate' => $transdate,
                    'delivery' => 'Done',
                    'remarks' => '',
                    'type' => $type,
                    'category' => $type,
                    'payment' => 'Paid',
                    'approval' => 'Accepted',
                    'status' => 'Closed',
                    'userid' => $userid,
                    'transdate' => $transdate,
                ]);
                TransactionNumber::assign($transaction, 'transid');

                foreach ((array) $request->input('items', []) as $item) {
                    $qnty = (float) $item['qnty'];
                    $price = (float) $item['price'];
                    $product = $stock->lockProduct($businessid, $item['itemid']);
                    $isStockItem = $product->cat === 'Item';

                    if ($isStockItem && $type === TransactionTypes::SALE) {
                        $stock->assertAvailable($product, $qnty);
                    }

                    $unitprice = $isStockItem ? $stock->averageCost($product) : 0;
                    $totalamount = $price * $qnty;

                    TransactionDetail::create([
                        'businessid' => $businessid,
                        'userid' => $userid,
                        'transid' => $transaction->transid,
                        'itemid' => $product->id,
                        'name' => $product->name,
                        'qnty' => $qnty,
                        'unit_cost' => $price,
                        'total_amount' => $totalamount,
                        'material_cost' => $qnty * $unitprice,
                        'profit_bex' => $totalamount - ($qnty * $unitprice),
                        'type' => $type,
                        'status' => 'Active',
                        'transdate' => $transdate,
                    ]);

                    if ($isStockItem) {
                        $type === TransactionTypes::SALE
                            ? $stock->removeForSale($product, $qnty)
                            : $stock->addAtUnitPrice($product, $qnty);
                    }
                }

                return $transaction;
            });
        } catch (\Throwable $e) {
            return $this->failed($e);
        }

        $this->audit->log('transaction.scan_created', $transaction, new: $transaction->only(['transid', 'type', 'amounttotal']));

        return back()->with(['success' => 'Transaction recorded successfully!']);
    }

    /**
     * Filter a listing of the resource.
     */
    public function filter(Request $request)
    {
        // Get the logged-in user's businessid
        $businessId = $this->businessId();
        $period = 'Today';

        if ($request->has('period')) {
            $key = $request->input('period');
            //dd($key);

            $today = Carbon::today();
            $query = Transaction::where('businessid', $businessId)
                ->whereIn('type', ['Sales', 'Income'])
                ->with('transactionDetails.product');  // Eager load related details and products

            switch ($key) {
                case 'TD': // Today
                    $query->whereDate('transdate', $today);
                    $period = 'Today';
                    break;
                case 'LD': // Yesterday
                    $query->whereDate('transdate', $today->copy()->subDay());
                    $period = 'Yesterday';
                    break;
                case 'CW': // Current Week
                    $query->whereBetween('transdate', [
                        $today->copy()->startOfWeek(),
                        $today->copy()->endOfWeek(),
                    ]);
                    $period = 'Current Week';
                    break;
                case 'LW': // Last Week
                    $query->whereBetween('transdate', [
                        $today->copy()->subWeek()->startOfWeek(),
                        $today->copy()->subWeek()->endOfWeek(),
                    ]);
                    $period = 'Last Week';
                    break;
                case 'CM': // Current Month
                    $query->whereBetween('transdate', [
                        $today->copy()->startOfMonth(),
                        $today->copy()->endOfMonth(),
                    ]);
                    $period = 'Current Month';
                    break;
                case 'LM': // Last Month
                    $query->whereBetween('transdate', [
                        $today->copy()->subMonth()->startOfMonth(),
                        $today->copy()->subMonth()->endOfMonth(),
                    ]);
                    $period = 'Last Month';
                    break;
                case 'CY': // Current Year
                    $query->whereBetween('transdate', [
                        $today->copy()->startOfYear(),
                        $today->copy()->endOfYear(),
                    ]);
                    $period = 'Current Year';
                    break;
                case 'LY': // Last Year
                    $query->whereBetween('transdate', [
                        $today->copy()->subYear()->startOfYear(),
                        $today->copy()->subYear()->endOfYear(),
                    ]);
                    $period = 'Last Year';
                    break;
                case 'LT': // Life Time (all records)
                    // No date filter needed, returns all records
                    $period = 'Life Time (all records)';
                    break;
            }

            $transactions = $query->get();

        } elseif ($request->has('stdate') && $request->has('endate')) {
            $stdate = $request->input('stdate');
            $endate = $request->input('endate');
            $period = 'From '.$stdate.' To '.$endate;
            $startDate = Carbon::parse($request->input('stdate'))->startOfDay();
            $endDate = Carbon::parse($request->input('endate'))->endOfDay();

            // Fetch transactions created today for the logged-in user's businessid
            $transactions = Transaction::where('businessid', $businessId)
                ->whereIn('type', ['Sales', 'Income'])
                ->whereBetween('transdate', [$startDate, $endDate])
                ->with('transactionDetails.product')  // Eager load the related details and products
                ->get();

        } elseif ($request->has('transdate')) {
            $transdate = $request->input('transdate');
            $period = 'As of '.$transdate;
            $Date = Carbon::parse($request->input('transdate'))->startOfDay();

            // Fetch transactions created today for the logged-in user's businessid
            $transactions = Transaction::where('businessid', $businessId)
                ->whereIn('type', ['Sales', 'Income'])
                ->whereDate('transdate', $Date)
                ->with('transactionDetails.product')  // Eager load the related details and products
                ->get();

        } else {
            // Fetch transactions created today for the logged-in user's businessid
            $transactions = Transaction::where('businessid', $businessId)
                ->whereIn('type', ['Sales', 'Income'])
                ->whereDate('transdate', Carbon::today())
                ->with('transactionDetails.product')  // Eager load the related details and products
                ->get();
        }

        // Calculate total Sales and Income
        $totalSalesPaid = $transactions->where('type', 'Sale')->sum('amountpaid');
        $totalIncomePaid = $transactions->where('type', 'Income')->sum('amountpaid');

        // Extract transaction details from the transactions
        $transactionDetails = $transactions->flatMap->transactionDetails;

        // Calculate total Sales and Income
        $totalSales = $transactionDetails->where('type', 'Sale')->sum('total_amount');
        $totalIncome = $transactionDetails->where('type', 'Income')->sum('total_amount');

        return view('backend.sales.index', [
            'transactions' => $transactions,
            'transactionDetails' => $transactionDetails,
            'totalSales' => $totalSales,
            'totalIncome' => $totalIncome,
            'totalSalesPaid' => $totalSalesPaid,
            'totalIncomePaid' => $totalIncomePaid,
            'period' => $period,
        ]);
    }

    /**
     * Filter a listing of the resource.
     */
    public function filter_transactions(Request $request)
    {
        // Get the logged-in user's businessid
        $businessId = $this->businessId();
        $period = 'Today';

        if ($request->has('period')) {
            $key = $request->input('period');
            //dd($key);

            $today = Carbon::today();
            $query = Transaction::where('businessid', $businessId)
                ->whereIn('type', ['Sales', 'Income', 'Purchase'])
                ->with('transactionDetails.product');  // Eager load related details and products

            switch ($key) {
                case 'TD': // Today
                    $query->whereDate('transdate', $today);
                    $period = 'Today';
                    break;
                case 'LD': // Yesterday
                    $query->whereDate('transdate', $today->copy()->subDay());
                    $period = 'Yesterday';
                    break;
                case 'CW': // Current Week
                    $query->whereBetween('transdate', [
                        $today->copy()->startOfWeek(),
                        $today->copy()->endOfWeek(),
                    ]);
                    $period = 'Current Week';
                    break;
                case 'LW': // Last Week
                    $query->whereBetween('transdate', [
                        $today->copy()->subWeek()->startOfWeek(),
                        $today->copy()->subWeek()->endOfWeek(),
                    ]);
                    $period = 'Last Week';
                    break;
                case 'CM': // Current Month
                    $query->whereBetween('transdate', [
                        $today->copy()->startOfMonth(),
                        $today->copy()->endOfMonth(),
                    ]);
                    $period = 'Current Month';
                    break;
                case 'LM': // Last Month
                    $query->whereBetween('transdate', [
                        $today->copy()->subMonth()->startOfMonth(),
                        $today->copy()->subMonth()->endOfMonth(),
                    ]);
                    $period = 'Last Month';
                    break;
                case 'CY': // Current Year
                    $query->whereBetween('transdate', [
                        $today->copy()->startOfYear(),
                        $today->copy()->endOfYear(),
                    ]);
                    $period = 'Current Year';
                    break;
                case 'LY': // Last Year
                    $query->whereBetween('transdate', [
                        $today->copy()->subYear()->startOfYear(),
                        $today->copy()->subYear()->endOfYear(),
                    ]);
                    $period = 'Last Year';
                    break;
                case 'LT': // Life Time (all records)
                    // No date filter needed, returns all records
                    $period = 'Life Time (all records)';
                    break;
            }

            $transactions = $query->get();

        } elseif ($request->has('stdate') && $request->has('endate')) {
            $stdate = $request->input('stdate');
            $endate = $request->input('endate');
            $period = 'From '.$stdate.' To '.$endate;
            $startDate = Carbon::parse($request->input('stdate'))->startOfDay();
            $endDate = Carbon::parse($request->input('endate'))->endOfDay();

            // Fetch transactions created today for the logged-in user's businessid
            $transactions = Transaction::where('businessid', $businessId)
                ->whereIn('type', ['Sales', 'Income', 'Purchase'])
                ->whereBetween('transdate', [$startDate, $endDate])
                ->with('transactionDetails.product')  // Eager load the related details and products
                ->get();

        } elseif ($request->has('transdate')) {
            $transdate = $request->input('transdate');
            $period = 'As of '.$transdate;
            $Date = Carbon::parse($request->input('transdate'))->startOfDay();

            // Fetch transactions created today for the logged-in user's businessid
            $transactions = Transaction::where('businessid', $businessId)
                ->whereIn('type', ['Sales', 'Income', 'Purchase'])
                ->whereDate('transdate', $Date)
                ->with('transactionDetails.product')  // Eager load the related details and products
                ->get();

        } else {
            // Fetch transactions created today for the logged-in user's businessid
            $transactions = Transaction::where('businessid', $businessId)
                ->whereIn('type', ['Sales', 'Income', 'Purchase'])
                ->whereDate('transdate', Carbon::today())
                ->with('transactionDetails.product')  // Eager load the related details and products
                ->get();
        }

        // Calculate total Sales and Income
        $totalSalesPaid = $transactions->where('type', 'Sale')->sum('amountpaid');
        $totalIncomePaid = $transactions->where('type', 'Income')->sum('amountpaid');
        $totalPurchasePaid = $transactions->where('type', 'Purchase')->sum('amountpaid');

        // Extract transaction details from the transactions
        $transactionDetails = $transactions->flatMap->transactionDetails;

        // Calculate total Sales and Income
        $totalSales = $transactionDetails->where('type', 'Sale')->sum('total_amount');
        $totalIncome = $transactionDetails->where('type', 'Income')->sum('total_amount');
        $totalPurchase = $transactionDetails->where('type', 'Purchase')->sum('total_amount');

        return view('backend.transaction.index', [
            'transactions' => $transactions,
            'transactionDetails' => $transactionDetails,
            'totalSales' => $totalSales,
            'totalIncome' => $totalIncome,
            'totalPurchase' => $totalPurchase,
            'totalSalesPaid' => $totalSalesPaid,
            'totalIncomePaid' => $totalIncomePaid,
            'totalPurchasePaid' => $totalPurchasePaid,
            'period' => $period,
        ]);
    }
}
