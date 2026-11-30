<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Dropdown;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon; // Import Carbon for date handling

class TransactionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
         // Get the logged-in user's businessid
        $businessId = Auth::user()->businessid;
        $period = "Today";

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
        $businessId = Auth::user()->businessid;
        $period = "Today";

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

    public function analytics()
    {
        
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Get the logged-in user's businessid
        $businessId = Auth::user()->businessid;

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
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //dd($request->input('transdate'));
        // Step 1: Validate the input data
        $request->validate([
            'transdate' => 'required|date', // Validate transdate
            'customerid' => 'required|exists:customer,id',
            'duedate' => 'required|date',
            'transdate' => 'required|date',
            'delivery' => 'required|string',
            'remarks' => 'nullable|string',
            'amounttotal' => 'required|numeric|min:0',
            'amountpaid' => 'required|numeric|min:0',

            // Validate each item in the "items" array
            'items.*.itemid' => 'required|exists:product,id',
            'items.*.qnty' => 'required|integer|min:1',
            'items.*.total_amount' => 'required|numeric|min:0',

            // Validate each service in the "services" array
            'services.*.serviceid' => 'required|exists:dropdown,id',
            'services.*.qnty' => 'nullable|integer|min:1',
            'services.*.total_amount' => 'nullable|numeric|min:0',
        ]);

        // Step 2: Begin database transaction for atomicity
        DB::beginTransaction();

        //Get transaction ID
        $transid = '00000000';

        try {
            // Step 3: Create the Transaction
            $transaction = Transaction::create([
                'businessid' => auth()->user()->businessid,
                'transid' => $transid,
                'transname' => 'Sales',
                'qnty' => 0,
                'unit' => '',
                'amounttotal' => $request->input('amounttotal'),
                'amountpaid' => $request->input('amountpaid'),
                'tax' => 0,
                'itemid' => 0,
                'productid' => 0,
                'customerid' => $request->input('customerid'),
                'duedate' => $request->input('duedate'),
                'delivery' => $request->input('delivery'),
                'remarks' => $request->input('remarks'),
                'type' => 'Income',
                'category' => 'Invoice', 
                'payment' => 'Paid', 
                'approval' => 'Accepted',
                'status' => 'Closed',
                'userid' => auth()->user()->id,
                'transdate' => Carbon::parse($request->input('transdate')), // Store transdate in created_at
            ]);

            // Generate businessid in the format MB + 6-digit user ID
            $transaction->transid = '24' . str_pad($transaction->id, 6, '0', STR_PAD_LEFT);
            $transaction->save();  // Save the updated businessid

            // Step 4: Process Sold Items (items array)
            if (is_array($request->items) && !empty($request->items)) {
                foreach ($request->items as $item) {
                    // Check if quantity exceeds the available stock in Product
                    $product = Product::find($item['itemid']);
                    if ($item['qnty'] > $product->qnty) {
                        throw new \Exception("Quantity exceeds available stock for product: " . $product->name);
                    }

                    if ($item['qnty'] == 0) {
                        throw new \Exception("Quantity can not be zero: " . $product->name);
                    }

                    //Calculate the current unit price
                    $unitprice = 0; 
                    if ($product->qnty != 0) {
                        $unitprice = $product->totalprice / $product->qnty;
                    } else {
                        $unitprice = 0; 
                    }

                    // Insert the transaction details for sold items
                    TransactionDetail::create([
                        'businessid' => auth()->user()->businessid,
                        'userid' => auth()->user()->id,
                        'transid' => $transaction->transid,
                        'itemid' => $item['itemid'],
                        'name' => $product->name,
                        'qnty' => $item['qnty'],
                        'unit_cost' => $item['total_amount']/$item['qnty'],
                        'total_amount' => $item['total_amount'],
                        'material_cost' => ($item['qnty']*$unitprice),
                        'profit_bex' => $item['total_amount']-($item['qnty']*$unitprice),
                        'type' => 'Sale',
                        'status' => 'Active',
                        'transdate' => Carbon::parse($request->input('transdate')), // Store transdate in created_at
                    ]);

                    // Update product stock after the sale
                    $product->qnty -= $item['qnty'];
                    if ($product->qnty < 0) {
                        $product->qnty = 0;
                    }

                    $product->totalprice -= ($item['qnty'] * $product->unitprice);
                    if ($product->totalprice < 0) {
                        $product->totalprice = 0;
                    }

                    /*if ($product->qnty != 0) {
                        $product->unitprice = $product->totalprice / $product->qnty;
                    } else {
                        $product->unitprice = 0; 
                    }*/
                    $product->save();
                }
            }       

            //dd($request->services);

            // Step 5: Process Other Services (services array)
            if (is_array($request->services) && !empty($request->services)) {
                foreach ($request->services as $service) {
                    $my_service = Dropdown::find($service['serviceid']);
                    //dd($my_service);
                    if ($service['qnty'] == 0) {
                        $unit_cost = 0;
                    } else {
                        $unit_cost = $service['total_amount'] / $service['qnty'];
                    }
                    TransactionDetail::create([
                        'businessid' => auth()->user()->businessid,
                        'userid' => auth()->user()->id,
                        'transid' => $transaction->transid,
                        'itemid' => $service['serviceid'],
                        'name' => $my_service->keyword,
                        'qnty' => $service['qnty'],
                        'unit_cost' => $unit_cost,
                        'total_amount' => $service['total_amount'],
                        'material_cost' => ($service['total_amount']*(1-($my_service->rate/100))),
                        'profit_bex' => ($service['total_amount']*($my_service->rate/100)),
                        'type' => 'Income',
                        'status' => 'Active',
                        'transdate' => Carbon::parse($request->input('transdate')), // Store transdate in created_at
                    ]);
                }
            }

            // Step 6: Commit the transaction
            DB::commit();

            // Step 7: Redirect with success message
            return redirect()->route('sales.index')->with('success', 'Transaction recorded successfully!');

        } catch (\Exception $e) {
            // Rollback the transaction in case of any failure
            DB::rollBack();
            //dd($e->getMessage());
            // Return back with the error message
            return back()->withErrors(['error' => 'An error occurred: ' . $e->getMessage()]);
        }
    }

    public function store_easy(Request $request)
    {
        //dd($request->input('transdate'));
        // Step 1: Validate the input data
        $request->validate([
            'transdate' => 'required|date', // Validate transdate
            'customerid' => 'required|exists:customer,id',
            'amounttotal' => 'required|numeric|min:0',
            'itemid' => 'required|exists:product,id',
        ]);

        // Step 2: Begin database transaction for atomicity
        DB::beginTransaction();

        //Get transaction ID
        $transid = '00000000';
        $userid = Auth::user()->id;

        try {
            // Step 3: Create the Transaction
            $transaction = Transaction::create([
                'businessid' => auth()->user()->businessid,
                'transid' => $transid,
                'transname' => 'Sales',
                'qnty' => 0,
                'unit' => '',
                'amounttotal' => $request->input('amounttotal'),
                'amountpaid' => $request->input('amounttotal'),
                'tax' => 0,
                'itemid' => 0,
                'productid' => 0,
                'customerid' => $request->input('customerid'),
                'duedate' => $request->input('transdate'),
                'delivery' => 'Done',
                'remarks' => 'Multiple items',
                'type' => 'Income',
                'category' => 'Invoice', 
                'payment' => 'Paid', 
                'approval' => 'Accepted',
                'status' => 'Closed',
                'userid' => $userid,
                'transdate' => Carbon::parse($request->input('transdate')), // Store transdate in created_at
            ]);

            // Generate businessid in the format MB + 6-digit user ID
            $transaction->transid = '24' . str_pad($transaction->id, 6, '0', STR_PAD_LEFT);
            $transaction->save();  // Save the updated businessid

            // Step 4: Process Sold Items (items array)
            // Insert the transaction details for sold items
            $product = Product::find($request->input('itemid'));
            TransactionDetail::create([
                'businessid' => auth()->user()->businessid,
                'userid' => $userid,
                'transid' => $transaction->transid,
                'itemid' => $request->input('itemid'),
                'name' => $product->name,
                'qnty' => 1,
                'unit_cost' => $request->input('amounttotal'),
                'total_amount' => $request->input('amounttotal'),
                'material_cost' => $request->input('amounttotal')*(0.80),
                'profit_bex' => $request->input('amounttotal')*(0.20),
                'type' => 'Sale',
                'status' => 'Active',
                'transdate' => Carbon::parse($request->input('transdate')), // Store transdate in created_at
            ]);

            // Step 6: Commit the transaction
            DB::commit();

            // Step 7: Redirect with success message
            return redirect()->back()->with('success', 'Transaction recorded successfully!');

        } catch (\Exception $e) {
            // Rollback the transaction in case of any failure
            DB::rollBack();
            //dd($e->getMessage());
            // Return back with the error message
            return back()->withErrors(['error' => 'An error occurred: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        // Get the logged-in user's businessid
        $businessId = Auth::user()->businessid;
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
        $businessId = Auth::user()->businessid;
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
    public function edit( $id)
    {
        // Get the logged-in user's businessid
        $businessId = Auth::user()->businessid;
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
     * Update the specified resource in storage.
     */
    public function update(Request $request, $transid)
    {
        $businessid = Auth::user()->businessid;

        Transaction::where('transid', $transid)
            ->where('businessid', $businessid)
            ->update([
                'transname'   => $request->transname,
                'type'        => $request->type,
                'payment'     => $request->payment,
                'amountpaid'  => $request->amountpaid,
                'tax'         => $request->tax,
                'transdate'   => $request->transdate,
                'duedate'     => $request->duedate,
                'remarks'     => $request->remarks,
            ]);

        return redirect()
            ->route('transaction.edit', $transid)
            ->with('success', 'Transaction updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($transid)
    {
        // Get logged-in businessid
        $businessid = Auth::user()->businessid;

        // Delete Transaction Details first
        TransactionDetail::where('transid', $transid)
            ->where('businessid', $businessid)
            ->delete();

        // Delete Transactions
        Transaction::where('transid', $transid)
            ->where('businessid', $businessid)
            ->delete();

        // Redirect to transactions index
        //return redirect()
        //    ->back()
         //   ->with('success', 'Transaction deleted successfully.');

        // Redirect safely to index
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
        $businessId = Auth::user()->businessid;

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
                'product:id,product_name,price'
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
    public function scan_store(Request $request)
    {
        //dd($request->input('transdate'));
        // Step 1: Validate the input data
        $request->validate([
            'transdate' => 'required|date', // Validate transdate
            'customerid' => 'required|exists:customer,id',
            'transdate' => 'required|date',
            'type' => 'required|string',
            'amounttotal' => 'required|numeric|min:0',
            'amountpaid' => 'required|numeric|min:0',

            // Validate each item in the "items" array
            'items.*.itemid' => 'required|exists:product,id',
            'items.*.qnty' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        // Step 2: Begin database transaction for atomicity
        DB::beginTransaction();

        //Get transaction ID
        //$transid = '00000000';
        $transid = now()->format('ymdHis');

        try {
            // Step 3: Create the Transaction
            $transaction = Transaction::create([
                'businessid' => auth()->user()->businessid,
                'transid' => $transid,
                'transname' => $request->input('type'),
                'qnty' => 0,
                'unit' => '',
                'amounttotal' => $request->input('amounttotal'),
                'amountpaid' => $request->input('amountpaid'),
                'tax' => 0,
                'itemid' => 0,
                'productid' => 0,
                'customerid' => $request->input('customerid'),
                'duedate' => $request->input('transdate'),
                'delivery' => 'Done',
                'remarks' => '',
                'type' => $request->input('type'),
                'category' => $request->input('type'), 
                'payment' => 'Paid', 
                'approval' => 'Accepted',
                'status' => 'Closed',
                'userid' => auth()->user()->id,
                'transdate' => Carbon::parse($request->input('transdate')), 
            ]);

            // Generate businessid in the format MB + 6-digit user ID
            $transaction->transid = '24' . str_pad($transaction->id, 6, '0', STR_PAD_LEFT);
            $transaction->save();  // Save the updated businessid

            // Step 4: Process Sold Items (items array)
            if (is_array($request->items) && !empty($request->items)) {
                foreach ($request->items as $item) {
                    // Check if quantity exceeds the available stock in Product
                    $product = Product::find($item['itemid']);
                    if (($product->cat === 'Item') && ($item['qnty'] > $product->qnty)) {
                        throw new \Exception("Quantity exceeds available stock for product: " . $product->name);
                    }

                    if ($item['qnty'] == 0) {
                        throw new \Exception("Quantity can not be zero: " . $product->name);
                    }

                    //Calculate the current unit price
                    $unitprice = 0; 
                    if (($product->cat === 'Item') && ($product->qnty != 0)) {
                        $unitprice = $product->totalprice / $product->qnty;
                    } else {
                        $unitprice = 0; 
                    }
                    $totalamount = $item['price'] * $item['qnty']; 

                    // Insert the transaction details for sold items
                    TransactionDetail::create([
                        'businessid' => auth()->user()->businessid,
                        'userid' => auth()->user()->id,
                        'transid' => $transaction->transid,
                        'itemid' => $item['itemid'],
                        'name' => $product->name,
                        'qnty' => $item['qnty'],
                        'unit_cost' => $item['price'],
                        'total_amount' => $item['price'] * $item['qnty'],
                        'material_cost' => ($item['qnty']*$unitprice),
                        'profit_bex' => $totalamount-($item['qnty']*$unitprice),
                        'type' => $request->input('type'),
                        'status' => 'Active',
                        'transdate' => Carbon::parse($request->input('transdate')), // Store transdate in created_at
                    ]);

                    // Update product stock after the sale
                    if ($product->cat === 'Item') {
                        if($request->input('type') === 'Income') {
                            $product->qnty -= $item['qnty'];
                            if ($product->qnty < 0) {
                                $product->qnty = 0;
                            }

                            $product->totalprice -= ($item['qnty'] * $product->unitprice);
                            if ($product->totalprice < 0) {
                                $product->totalprice = 0;
                            }

                            $product->save();

                        } else if($request->input('type') === 'Purchase') {
                            $product->qnty += $item['qnty'];
                            if ($product->qnty < 0) {
                                $product->qnty = 0;
                            }

                            $product->totalprice += ($item['qnty'] * $product->unitprice);
                            if ($product->totalprice < 0) {
                                $product->totalprice = 0;
                            }

                            $product->save();
                        } 
                    }  
                    
                }
            }       

            //dd($request->services);

            // Step 5: Commit the transaction
            DB::commit();

            // Step 6: Redirect with success message
            //return redirect()->route('sales.index')->with('success', 'Transaction recorded successfully!');
            return back()->with(['success' => 'Transaction recorded successfully!']);

        } catch (\Exception $e) {
            // Rollback the transaction in case of any failure
            DB::rollBack();
            //dd($e->getMessage());
            // Return back with the error message
            return back()->withErrors(['error' => 'An error occurred: ' . $e->getMessage()]);
        }
    }

    /**
     * Filter a listing of the resource.
     */
    public function filter(Request $request)
    {
         // Get the logged-in user's businessid
        $businessId = Auth::user()->businessid;
        $period = "Today";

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
                    $period = "Today";
                    break;
                case 'LD': // Yesterday
                    $query->whereDate('transdate', $today->copy()->subDay());
                    $period = "Yesterday";
                    break;
                case 'CW': // Current Week
                    $query->whereBetween('transdate', [
                        $today->copy()->startOfWeek(),
                        $today->copy()->endOfWeek()
                    ]);
                    $period = "Current Week";
                    break;
                case 'LW': // Last Week
                    $query->whereBetween('transdate', [
                        $today->copy()->subWeek()->startOfWeek(),
                        $today->copy()->subWeek()->endOfWeek()
                    ]);
                    $period = "Last Week";
                    break;
                case 'CM': // Current Month
                    $query->whereBetween('transdate', [
                        $today->copy()->startOfMonth(),
                        $today->copy()->endOfMonth()
                    ]);
                    $period = "Current Month";
                    break;
                case 'LM': // Last Month
                    $query->whereBetween('transdate', [
                        $today->copy()->subMonth()->startOfMonth(),
                        $today->copy()->subMonth()->endOfMonth()
                    ]);
                    $period = "Last Month";
                    break;
                case 'CY': // Current Year
                    $query->whereBetween('transdate', [
                        $today->copy()->startOfYear(),
                        $today->copy()->endOfYear()
                    ]);
                    $period = "Current Year";
                    break;
                case 'LY': // Last Year
                    $query->whereBetween('transdate', [
                        $today->copy()->subYear()->startOfYear(),
                        $today->copy()->subYear()->endOfYear()
                    ]);
                    $period = "Last Year";
                    break;
                case 'LT': // Life Time (all records)
                    // No date filter needed, returns all records
                    $period = "Life Time (all records)";
                    break;
            }

            $transactions = $query->get();

        } else if ($request->has('stdate') && $request->has('endate')) {
            $stdate = $request->input('stdate');
            $endate = $request->input('endate');
            $period = "From ".$stdate." To ".$endate;
            $startDate = Carbon::parse($request->input('stdate'))->startOfDay();
            $endDate = Carbon::parse($request->input('endate'))->endOfDay();

            // Fetch transactions created today for the logged-in user's businessid
            $transactions = Transaction::where('businessid', $businessId)
                ->whereIn('type', ['Sales', 'Income'])
                ->whereBetween('transdate', [$startDate, $endDate])
                ->with('transactionDetails.product')  // Eager load the related details and products
                ->get();

        } else if ($request->has('transdate')) {
            $transdate = $request->input('transdate');
            $period = "As of ".$transdate;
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
        $businessId = Auth::user()->businessid;
        $period = "Today";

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
                    $period = "Today";
                    break;
                case 'LD': // Yesterday
                    $query->whereDate('transdate', $today->copy()->subDay());
                    $period = "Yesterday";
                    break;
                case 'CW': // Current Week
                    $query->whereBetween('transdate', [
                        $today->copy()->startOfWeek(),
                        $today->copy()->endOfWeek()
                    ]);
                    $period = "Current Week";
                    break;
                case 'LW': // Last Week
                    $query->whereBetween('transdate', [
                        $today->copy()->subWeek()->startOfWeek(),
                        $today->copy()->subWeek()->endOfWeek()
                    ]);
                    $period = "Last Week";
                    break;
                case 'CM': // Current Month
                    $query->whereBetween('transdate', [
                        $today->copy()->startOfMonth(),
                        $today->copy()->endOfMonth()
                    ]);
                    $period = "Current Month";
                    break;
                case 'LM': // Last Month
                    $query->whereBetween('transdate', [
                        $today->copy()->subMonth()->startOfMonth(),
                        $today->copy()->subMonth()->endOfMonth()
                    ]);
                    $period = "Last Month";
                    break;
                case 'CY': // Current Year
                    $query->whereBetween('transdate', [
                        $today->copy()->startOfYear(),
                        $today->copy()->endOfYear()
                    ]);
                    $period = "Current Year";
                    break;
                case 'LY': // Last Year
                    $query->whereBetween('transdate', [
                        $today->copy()->subYear()->startOfYear(),
                        $today->copy()->subYear()->endOfYear()
                    ]);
                    $period = "Last Year";
                    break;
                case 'LT': // Life Time (all records)
                    // No date filter needed, returns all records
                    $period = "Life Time (all records)";
                    break;
            }

            $transactions = $query->get();

        } else if ($request->has('stdate') && $request->has('endate')) {
            $stdate = $request->input('stdate');
            $endate = $request->input('endate');
            $period = "From ".$stdate." To ".$endate;
            $startDate = Carbon::parse($request->input('stdate'))->startOfDay();
            $endDate = Carbon::parse($request->input('endate'))->endOfDay();

            // Fetch transactions created today for the logged-in user's businessid
            $transactions = Transaction::where('businessid', $businessId)
                ->whereIn('type', ['Sales', 'Income', 'Purchase'])
                ->whereBetween('transdate', [$startDate, $endDate])
                ->with('transactionDetails.product')  // Eager load the related details and products
                ->get();

        } else if ($request->has('transdate')) {
            $transdate = $request->input('transdate');
            $period = "As of ".$transdate;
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
