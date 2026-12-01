<?php

use App\Models\Asset;
use App\Models\Dropdown;
use App\Models\Electricity;
use App\Models\Expense;
use App\Models\WakalaInfo;
use App\Models\WakalaTrans;
use App\Services\Documents\DocumentService;
use App\Services\Finance\BankingOperations;
use App\Services\Finance\IncomeService;
use App\Services\Inventory\InventoryOperations;
use App\Services\Purchases\PurchaseService;
use App\Services\Sales\SaleService;
use App\Services\Specialized\ElectricityService;
use App\Services\Specialized\ProductionService;

/**
 * A business with activity in every module, with known figures:
 *   Soda: 50 @ 100 opening; purchase 10 @ 120 (avg cost → 103.33…)
 *   Sale A (cash, Juma): 4 Soda @ 250 = 1,000, paid in full
 *   Sale B (credit, Juma): 2 Soda @ 250 + discount 50 = 450, unpaid, due in 30 days
 *   Return of 1 Soda from sale A (refund cash)
 *   Expenses: Rent 300, Fuel 200   Other income 150
 */
function seedReporting(): array
{
    [$owner, $biz] = ownerWithBusiness([], ['name' => 'Report Duka']);
    $bid = $biz->businessid;
    test()->actingAs($owner);
    $soda = productFor($biz, ['name' => 'Soda', 'type' => 'Drinks', 'qnty' => 50, 'totalprice' => 5000, 'unitprice' => 100, 'selling_price' => 250, 'reorder_level' => 5]);
    $sugar = productFor($biz, ['name' => 'Sugar', 'type' => 'Food', 'qnty' => 2, 'totalprice' => 400, 'unitprice' => 200, 'reorder_level' => 10]);
    $flour = productFor($biz, ['name' => 'Flour', 'type' => 'Food', 'qnty' => 0, 'totalprice' => 0, 'unitprice' => 80]);
    $cake = productFor($biz, ['name' => 'Cake', 'type' => 'Bakery', 'qnty' => 0, 'totalprice' => 0, 'unitprice' => 0]);
    foreach ([$soda, $sugar, $flour, $cake] as $p) {
        app(\App\Services\Inventory\StockLedger::class)->recordOpening($p, $owner->id);   // as the product form / migration do
    }
    $customer = customerFor($biz);
    $customer->update(['name' => 'Juma Traders', 'phone' => '0712000000']);
    $supplier = customerFor($biz, 'Supplier');
    $supplier->update(['name' => 'Wholesaler Ltd']);
    $cash = app(BankingOperations::class)->openAccount($bid, ['bank' => 'Till', 'accno' => 'C1', 'accname' => 'Cash till', 'kind' => 'cash', 'opening_balance' => 1000], $owner);

    $purchases = app(PurchaseService::class);
    $grn = $purchases->receive($bid, $supplier->id, [['product_id' => $soda->id, 'qty' => 10, 'unit_cost' => 120], ['product_id' => $flour->id, 'qty' => 20, 'unit_cost' => 80]],
        ['supplier_invoice_no' => 'W-1', 'due_date' => now()->addDays(14)->toDateString()], $owner);

    $sales = app(SaleService::class);
    $a = $sales->create($bid, ['customer_id' => $customer->id, 'items' => [['product_id' => $soda->id, 'qty' => 4, 'unit_price' => 250]],
        'payments' => [['method' => 'cash', 'amount' => 1000, 'account_id' => $cash->id]]], $owner);
    $b = $sales->create($bid, ['customer_id' => $customer->id, 'items' => [['product_id' => $soda->id, 'qty' => 2, 'unit_price' => 250]], 'invoice_discount' => 50,
        'due_date' => now()->addDays(30)->toDateString()], $owner);
    $line = \App\Models\TransactionDetail::where('transid', $a->transid)->first();
    $ret = $sales->createReturn($a, [$line->id => 1], $owner, 'Damaged can', ['method' => 'cash', 'account_id' => $cash->id]);

    $rent = Dropdown::create(['businessid' => $bid, 'userid' => $owner->id, 'keyword' => 'Rent', 'rate' => 100, 'cat' => 'Reason']);
    $fuel = Dropdown::create(['businessid' => $bid, 'userid' => $owner->id, 'keyword' => 'Fuel', 'rate' => 100, 'cat' => 'Reason']);
    foreach ([[$rent, 'Shop rent', 300], [$fuel, 'Generator fuel', 200]] as [$cat, $name, $amt]) {
        Expense::create(['businessid' => $bid, 'userid' => $owner->id, 'category' => (string) $cat->id, 'orderno' => 'E'.$amt, 'itemid' => $cat->id, 'expensename' => $name,
            'qnty' => 1, 'unit' => '', 'amount' => $amt, 'remarks' => '', 'approval' => 'Accepted', 'status' => 'Closed', 'expdate' => now()->startOfDay()]);
    }
    $incCat = Dropdown::create(['businessid' => $bid, 'userid' => $owner->id, 'keyword' => 'Commission', 'rate' => 100, 'cat' => 'Income']);
    app(IncomeService::class)->record($bid, ['category_id' => $incCat->id, 'description' => 'Agent commission', 'amount' => 150, 'account_id' => $cash->id], $owner);

    $inv = app(InventoryOperations::class);
    $count = $inv->startCount($bid, null, 'Food', $owner);
    $sugarLine = $count->lines()->where('product_id', $sugar->id)->first();
    $inv->saveCounts($count, [$sugarLine->id => 1]);
    $inv->postCount($count->fresh(), $owner);

    app(ProductionService::class)->run($bid, $cake->id, 5, $owner, [$flour->id => 4]);
    $agent = WakalaInfo::create(['businessid' => $bid, 'userid' => $owner->id, 'operator' => 'M-Pesa', 'agentno' => '55', 'agentname' => 'Shop', 'capital' => 5000, 'balance' => 4200, 'service' => 'M-Pesa', 'status' => 'Active']);
    WakalaTrans::create(['businessid' => $bid, 'userid' => $owner->id, 'agentid' => $agent->id, 'phone' => '0754000000', 'service' => 'M-Pesa', 'amount' => 800, 'type' => 'Deposit',
        'status' => 'Active', 'transdate' => now(), 'commission' => 12]);
    $meter = Electricity::create(['businessid' => $bid, 'userid' => $owner->id, 'meter_no' => '9001', 'meter_name' => 'Shop', 'type' => 'Prepaid', 'phase' => 'Single', 'accumulative_units' => 0, 'remarks' => '', 'status' => 'Active']);
    app(ElectricityService::class)->buyToken($meter, 5000, 14, $owner, '1234-5678');
    Asset::create(['businessid' => $bid, 'userid' => $owner->id, 'name' => 'Fridge', 'buying_price' => '900000', 'current_value' => '700000', 'acquired_date' => now()->subYear()->toDateString(),
        'condition' => 'Used', 'working_status' => 'Working', 'need_repair' => 'No', 'qnty' => 1, 'status' => 'Active', 'category' => 'Equipment']);
    $docs = app(DocumentService::class);
    $docs->issue($docs->createDraft($bid, 'quotation', ['party_id' => $customer->id, 'lines' => [['product_id' => $soda->id, 'qty' => 1, 'unit_price' => 250]]], $owner), $owner);

    return compact('owner', 'biz', 'bid', 'soda', 'sugar', 'flour', 'cake', 'customer', 'supplier', 'cash', 'a', 'b', 'ret', 'grn', 'agent', 'meter');
}
