<?php

use App\Models\Asset;
use App\Models\BankInfo;
use App\Models\Dropdown;
use App\Models\Electricity;
use App\Models\Expense;
use App\Models\Operations\Attachment;
use App\Models\Operations\GoodsReceipt;
use App\Models\Operations\IncomeEntry;
use App\Models\Operations\PurchaseOrder;
use App\Models\Operations\RecurringExpense;
use App\Models\Operations\StockCount;
use App\Models\Operations\StockLocation;
use App\Models\Operations\StockMovement;
use App\Models\Production;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Services\Analytics\AnalyticsFilter;
use App\Services\Analytics\BusinessAnalytics;
use App\Services\Sales\SaleService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
    $this->bid = $this->biz->businessid;
    $this->soda = productFor($this->biz, ['name' => 'Soda', 'qnty' => 20, 'totalprice' => 2000, 'unitprice' => 100, 'selling_price' => 150]);
    $this->customer = customerFor($this->biz);
    $this->supplier = customerFor($this->biz, 'Supplier');
    $this->cash = BankInfo::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'bank' => 'Till', 'accno' => 'C1', 'accname' => 'Cash till',
        'balance' => 10000, 'acctype' => 'Cash', 'status' => 'Active', 'kind' => 'cash']);
    $this->actingAs($this->owner);
});

test('every operations page renders for the owner', function () {
    $sale = app(SaleService::class)->create($this->bid, ['customer_id' => $this->customer->id, 'items' => [['product_id' => $this->soda->id, 'qty' => 1, 'unit_price' => 150]]], $this->owner);
    $asset = Asset::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'name' => 'Laptop', 'buying_price' => '900000', 'current_value' => '900000',
        'acquired_date' => now()->subYear()->toDateString(), 'condition' => 'New', 'working_status' => 'Working', 'need_repair' => 'No', 'qnty' => 1, 'status' => 'Active']);
    foreach ([
        route('ops.pos'), route('ops.sales.show', $sale->transid), route('ops.sales.receipt', [$sale->transid, 'noprint' => 1]), route('ops.sales.approvals'),
        route('ops.receivables.index'), route('ops.customers.statement', $this->customer->id), route('ops.customers.statement', [$this->customer->id, 'print' => 1]),
        route('ops.suppliers.index'), route('ops.suppliers.show', $this->supplier->id), route('ops.payables.index'), route('ops.po.index'), route('ops.po.create'),
        route('ops.grn.index'), route('ops.grn.create'), route('ops.stock.index'), route('ops.stock.movements'), route('ops.stock.card', $this->soda->id),
        route('ops.stock.valuation'), route('ops.stock.alerts'), route('ops.stock.batches'), route('ops.locations.index'), route('ops.counts.index'),
        route('ops.production.index'), route('ops.production.create', ['product' => $this->soda->id]), route('ops.production.recipes'),
        route('ops.recurring.index'), route('ops.electricity.index'), route('ops.income.index'), route('ops.accounts.index'), route('ops.accounts.show', $this->cash->id),
        route('ops.accounts.cashflow'), route('ops.assets.show', $asset->id), route('ops.wakala.summary'), route('ops.settings.edit'),
    ] as $url) {
        $this->get($url)->assertOk();
    }
    $this->get(route('sales.show', $sale->transid))->assertRedirect(route('ops.sales.show', $sale->transid));
    $this->get(route('dashboard'))->assertSee(route('ops.pos'), false)->assertSee(route('ops.stock.index'), false)->assertSee(route('ops.accounts.index'), false);
});

test('the POS endpoint creates one sale per idempotency key and reports stock errors as JSON', function () {
    $payload = ['items' => [['product_id' => $this->soda->id, 'qty' => 2, 'unit_price' => 150]],
        'payments' => [['method' => 'cash', 'amount' => 500, 'account_id' => $this->cash->id]], 'idempotency_key' => 'k-123'];
    $first = $this->postJson(route('ops.pos.store'), $payload)->assertOk()->assertJsonPath('status', 'Closed')->json();
    $second = $this->postJson(route('ops.pos.store'), $payload)->assertOk()->json();

    expect($second['transid'])->toBe($first['transid'])->and(Transaction::count())->toBe(1)
        ->and((float) $this->soda->fresh()->qnty)->toBe(18.0)->and((float) $this->cash->fresh()->balance)->toBe(10300.0);   // 500 tendered, 200 change

    $this->postJson(route('ops.pos.store'), ['items' => [['product_id' => $this->soda->id, 'qty' => 99, 'unit_price' => 150]], 'payments' => [['method' => 'cash', 'amount' => 99999]]])
        ->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'Not enough stock'));
    $this->getJson(route('ops.pos.products', ['q' => $this->soda->barcode]))->assertOk()->assertJsonPath('exact', true)->assertJsonPath('results.0.price', 150);
});

test('sale actions work over HTTP: payment, return with refund, cancellation', function () {
    $sale = app(SaleService::class)->create($this->bid, ['customer_id' => $this->customer->id, 'items' => [['product_id' => $this->soda->id, 'qty' => 4, 'unit_price' => 150]]], $this->owner);
    $this->post(route('ops.sales.payment', $sale->transid), ['amount' => 600, 'method' => 'cash', 'account_id' => $this->cash->id])->assertSessionHas('success');
    expect((float) $sale->fresh()->amountpaid)->toBe(600.0)->and($sale->fresh()->payment)->toBe('Paid');

    $line = TransactionDetail::where('transid', $sale->transid)->first();
    $this->post(route('ops.sales.return', $sale->transid), ['qty' => [$line->id => 1], 'reason' => 'Leaking', 'settlement' => 'refund', 'refund_method' => 'cash', 'refund_account_id' => $this->cash->id, 'restock' => 1])
        ->assertRedirect();
    expect((float) $this->soda->fresh()->qnty)->toBe(17.0)->and((float) $this->cash->fresh()->balance)->toBe(10450.0);

    $other = app(SaleService::class)->create($this->bid, ['items' => [['product_id' => $this->soda->id, 'qty' => 2, 'unit_price' => 150]], 'payments' => [['method' => 'cash', 'amount' => 300]]], $this->owner);
    $this->post(route('ops.sales.cancel', $other->transid), ['reason' => 'Wrong items'])->assertSessionHas('success');
    expect($other->fresh()->status)->toBe('Cancelled')->and((float) $this->soda->fresh()->qnty)->toBe(17.0);
});

test('only sales approvers can approve, and documents of other businesses are not reachable', function () {
    $cashier = memberWithRole($this->biz, 'cashier');
    $this->customer->update(['credit_limit' => 0]);
    $this->actingAs($cashier)->postJson(route('ops.pos.store'), ['customer_id' => $this->customer->id, 'items' => [['product_id' => $this->soda->id, 'qty' => 1, 'unit_price' => 150]]])
        ->assertJsonPath('status', 'Pending');
    $held = Transaction::where('status', 'Pending')->firstOrFail();
    $this->actingAs($cashier)->post(route('ops.sales.approve', $held->transid))->assertForbidden();
    $this->actingAs($cashier)->get(route('ops.counts.index'))->assertForbidden();
    $this->actingAs($cashier)->post(route('ops.stock.adjust'), ['product_id' => $this->soda->id, 'type' => 'receive', 'qty' => 5, 'reason' => 'x'])->assertForbidden();
    $this->actingAs($this->owner)->get(route('ops.sales.approvals'))->assertOk()->assertSee($held->transid);
    $this->actingAs($this->owner)->post(route('ops.sales.approve', $held->transid))->assertSessionHas('success');
    expect($held->fresh()->status)->toBe('Closed');

    [$otherOwner, $otherBiz] = ownerWithBusiness();
    $theirs = productFor($otherBiz);
    $this->actingAs($otherOwner)->get(route('ops.sales.show', $held->transid))->assertNotFound();
    $this->actingAs($otherOwner)->get(route('ops.stock.card', $this->soda->id))->assertNotFound();
    $this->actingAs($otherOwner)->get(route('ops.customers.statement', $this->customer->id))->assertNotFound();
    $this->actingAs($otherOwner)->get(route('ops.accounts.show', $this->cash->id))->assertNotFound();
    $this->actingAs($this->owner)->post(route('ops.stock.adjust'), ['product_id' => $theirs->id, 'type' => 'receive', 'qty' => 1, 'reason' => 'x'])->assertNotFound();
    $this->actingAs($this->owner)->postJson(route('ops.pos.store'), ['items' => [['product_id' => $theirs->id, 'qty' => 1, 'unit_price' => 1]]])->assertStatus(422);
});

test('receivables: statement, allocation and credit terms over HTTP', function () {
    app(SaleService::class)->create($this->bid, ['customer_id' => $this->customer->id, 'items' => [['product_id' => $this->soda->id, 'qty' => 2, 'unit_price' => 150]]], $this->owner);
    $this->put(route('ops.customers.terms', $this->customer->id), ['credit_limit' => 5000, 'discount_rate' => 5, 'payment_terms_days' => 14])->assertSessionHas('success');
    expect((float) $this->customer->fresh()->credit_limit)->toBe(5000.0);
    $this->get(route('ops.receivables.index'))->assertSee($this->customer->name)->assertSee('300');
    $this->post(route('ops.customers.payment', $this->customer->id), ['amount' => 300, 'method' => 'mobile_money'])->assertSessionHas('success');
    $this->get(route('ops.customers.statement', $this->customer->id))->assertOk()->assertSee('Invoice')->assertSee('Payment')->assertSee('Closing balance');
    expect(app(SaleService::class)->customerBalance($this->bid, $this->customer->id))->toBe(0.0);
});

test('purchasing over HTTP: order, partial receipt, payment, return, supplier profile', function () {
    $this->post(route('ops.po.store'), ['supplier_id' => $this->supplier->id, 'lines' => [['product_id' => $this->soda->id, 'qty' => 10, 'unit_cost' => 90]], 'action' => 'order', 'idempotency_key' => 'po-1'])->assertRedirect();
    $po = PurchaseOrder::firstOrFail();
    $this->post(route('ops.grn.store'), ['purchase_order_id' => $po->id, 'supplier_id' => $this->supplier->id, 'supplier_invoice_no' => 'S-9',
        'lines' => [['product_id' => $this->soda->id, 'purchase_order_line_id' => $po->lines->first()->id, 'qty' => 4, 'unit_cost' => 90]],
        'pay_amount' => 100, 'pay_method' => 'cash', 'pay_account_id' => $this->cash->id])->assertRedirect();
    $grn = GoodsReceipt::firstOrFail();
    expect($po->fresh()->status)->toBe('partially_received')->and((float) $this->soda->fresh()->qnty)->toBe(24.0)->and((float) $this->cash->fresh()->balance)->toBe(9900.0);
    $this->get(route('ops.po.show', $po->id))->assertSee($grn->grn_number);
    $this->get(route('ops.bills.show', $grn->transid))->assertOk()->assertSee('S-9');
    $this->post(route('ops.bills.payment', $grn->transid), ['amount' => 260, 'method' => 'bank_transfer'])->assertSessionHas('success');
    expect(Transaction::where('transid', $grn->transid)->value('payment'))->toBe('Paid');

    $line = TransactionDetail::where('transid', $grn->transid)->first();
    $this->post(route('ops.bills.return', $grn->transid), ['qty' => [$line->id => 1], 'reason' => 'Damaged', 'settlement' => 'credit'])->assertRedirect();
    expect((float) $this->soda->fresh()->qnty)->toBe(23.0);
    $this->post(route('ops.po.close', $po->id))->assertSessionHas('success');
    $this->put(route('ops.suppliers.update', $this->supplier->id), ['contact_person' => 'Asha', 'payment_terms_days' => 30, 'tin' => '123-456'])->assertSessionHas('success');
    $this->get(route('ops.suppliers.show', $this->supplier->id))->assertSee('Asha')->assertSee($grn->transid);
    $this->get(route('ops.payables.index'))->assertOk();
});

test('inventory over HTTP: adjustments, transfers, locations and a stock count', function () {
    $this->post(route('ops.stock.adjust'), ['product_id' => $this->soda->id, 'type' => 'damaged', 'qty' => 2, 'reason' => 'Dropped crate'])->assertSessionHas('success');
    expect((float) $this->soda->fresh()->qnty)->toBe(18.0);
    $this->post(route('ops.locations.store'), ['name' => 'Branch 2', 'code' => 'B2'])->assertSessionHas('success');
    $branch = StockLocation::where('name', 'Branch 2')->firstOrFail();
    $main = StockLocation::where('businessid', $this->bid)->where('is_default', true)->firstOrFail();
    $this->post(route('ops.stock.transfer'), ['product_id' => $this->soda->id, 'qty' => 5, 'from_location_id' => $main->id, 'to_location_id' => $branch->id])->assertSessionHasNoErrors()->assertSessionMissing('error')->assertSessionHas('success');
    $this->get(route('ops.stock.card', $this->soda->id))->assertSee('Branch 2');
    $this->put(route('ops.locations.update', $branch->id), ['name' => 'Branch 2', 'is_active' => 0])->assertSessionHas('error');   // still holds stock

    $this->post(route('ops.counts.store'), ['location_id' => $main->id])->assertRedirect();
    $count = StockCount::firstOrFail();
    $line = $count->lines()->where('product_id', $this->soda->id)->first();
    $this->post(route('ops.counts.post', $count->id), ['counted' => [$line->id => 12]])->assertSessionHas('success');
    expect($count->fresh()->status)->toBe('posted')->and((float) $this->soda->fresh()->qnty)->toBe(17.0);
    $this->get(route('ops.stock.movements', ['product' => $this->soda->id, 'type' => 'count']))->assertSee('Stock count');
});

test('money pages over HTTP: accounts, transfer, reconcile, income, expenses, recurring, electricity, attachments', function () {
    Storage::fake('local');
    $this->post(route('ops.accounts.store'), ['kind' => 'bank', 'bank' => 'NMB', 'accname' => 'Main', 'accno' => '22', 'opening_balance' => 5000])->assertSessionHas('success');
    $bank = BankInfo::where('accname', 'Main')->firstOrFail();
    $this->post(route('ops.accounts.transfer'), ['from_account_id' => $this->cash->id, 'to_account_id' => $bank->id, 'amount' => 2000])->assertSessionHas('success');
    $this->post(route('ops.accounts.movement', $bank->id), ['direction' => 'out', 'amount' => 100, 'category' => 'bank_charges'])->assertSessionHas('success');
    $this->post(route('ops.accounts.reconcile', $bank->id), ['statement_date' => now()->toDateString(), 'statement_balance' => 6900])->assertSessionHas('success');
    expect((float) $bank->fresh()->balance)->toBe(6900.0);
    $this->get(route('ops.accounts.cashflow'))->assertSee('Bank charges');

    $this->post(route('ops.income.categories.store'), ['keyword' => 'Interest'])->assertSessionHas('success');
    $cat = Dropdown::where('cat', 'Income')->firstOrFail();
    $this->post(route('ops.income.store'), ['category_id' => $cat->id, 'description' => 'Bank interest', 'amount' => 700, 'account_id' => $bank->id])->assertSessionHas('success');
    $entry = IncomeEntry::firstOrFail();
    $this->post(route('ops.income.reverse', $entry->id), ['reason' => 'Duplicate'])->assertSessionHas('success');

    $reason = Dropdown::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'keyword' => 'Rent', 'rate' => 100, 'cat' => 'Reason']);
    $this->post(route('expense.store'), ['category' => $reason->id, 'expensename' => 'Water', 'qnty' => 1, 'amount' => 400, 'date' => now()->toDateString(), 'account_id' => $this->cash->id])->assertRedirect();
    $expense = Expense::firstOrFail();
    expect((int) $expense->account_id)->toBe($this->cash->id)->and((float) $this->cash->fresh()->balance)->toBe(7600.0);
    $this->post(route('ops.attachments.store'), ['type' => 'expense', 'id' => $expense->id, 'file' => UploadedFile::fake()->create('receipt.pdf', 40, 'application/pdf')])->assertSessionHasNoErrors()->assertSessionMissing('error')->assertSessionHas('success');
    $file = Attachment::firstOrFail();
    $this->get(route('ops.attachments.download', $file->id))->assertOk()->assertDownload('receipt.pdf');
    $this->post(route('ops.expenses.reverse', $expense->id), ['reason' => 'Paid twice'])->assertSessionHas('success');
    expect($expense->fresh()->status)->toBe('Reversed')->and((float) $this->cash->fresh()->balance)->toBe(8000.0);

    $this->post(route('ops.recurring.store'), ['category' => $reason->id, 'expensename' => 'Rent', 'amount' => 1000, 'frequency' => 'monthly', 'next_run_date' => now()->toDateString()])->assertSessionHas('success');
    $this->post(route('ops.recurring.run'))->assertSessionHas('success');
    expect(Expense::where('recurring_expense_id', RecurringExpense::first()->id)->count())->toBe(1);

    $this->post(route('ops.electricity.meters.store'), ['meter_no' => '9001', 'meter_name' => 'Shop', 'phase' => 'Single Phase'])->assertSessionHas('success');
    $this->post(route('ops.electricity.tokens.store'), ['electricity_id' => Electricity::first()->id, 'amount' => 5000, 'units' => 14])->assertSessionHas('success');
    $this->get(route('ops.electricity.index'))->assertSee('9001');

    [$otherOwner] = ownerWithBusiness();
    $this->actingAs($otherOwner)->get(route('ops.attachments.download', $file->id))->assertNotFound();
});

test('assets, production and settings over HTTP', function () {
    $asset = Asset::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'name' => 'Fridge', 'buying_price' => '800000', 'current_value' => '800000',
        'acquired_date' => now()->subYears(2)->toDateString(), 'condition' => 'New', 'working_status' => 'Working', 'need_repair' => 'No', 'qnty' => 1, 'status' => 'Active']);
    $this->put(route('ops.assets.update', $asset->id), ['name' => 'Fridge', 'buying_price' => 800000, 'acquired_date' => now()->subYears(2)->toDateString(), 'qnty' => 1,
        'condition' => 'New', 'working_status' => 'Working', 'need_repair' => 'No', 'useful_life_years' => 4, 'salvage_value' => 0])->assertSessionHas('success');
    $this->post(route('ops.assets.depreciate', $asset->id))->assertSessionHas('success');
    expect(round((float) $asset->fresh()->current_value, -3))->toBe(400000.0);
    $this->post(route('ops.assets.dispose', $asset->id), ['proceeds' => 450000, 'reason' => 'Sold', 'account_id' => $this->cash->id])->assertSessionHas('success');
    expect($asset->fresh()->status)->toBe('Disposed');

    $bread = productFor($this->biz, ['name' => 'Bread', 'qnty' => 0, 'totalprice' => 0]);
    $this->post(route('ops.production.recipes.save'), ['product_id' => $bread->id, 'material_id' => $this->soda->id, 'material_qty' => 1, 'output_qty' => 2])->assertSessionHas('success');
    $this->post(route('ops.production.store'), ['product_id' => $bread->id, 'qty' => 10, 'use_recipe' => 1])->assertRedirect();
    $run = Production::firstOrFail();
    expect((float) $bread->fresh()->qnty)->toBe(10.0)->and((float) $this->soda->fresh()->qnty)->toBe(15.0);
    $this->post(route('ops.production.cancel', $run->id), ['reason' => 'Test'])->assertSessionHas('success');

    $this->put(route('ops.settings.update'), ['tax_enabled' => 1, 'tax_name' => 'VAT', 'tax_rate' => 18, 'tax_prices_include_tax' => 1, 'stock_allow_negative' => 0,
        'stock_expiry_alert_days' => 30, 'sales_max_discount_percent' => 10, 'sales_credit_limit_action' => 'block', 'sales_approve_all_credit' => 0])->assertSessionHas('success');
    $sale = app(SaleService::class)->create($this->bid, ['items' => [['product_id' => $this->soda->id, 'qty' => 1, 'unit_price' => 118]], 'payments' => [['method' => 'cash', 'amount' => 118]]], $this->owner);
    expect((float) $sale->tax)->toBe(18.0);
    $cashier = memberWithRole($this->biz, 'cashier');
    $this->actingAs($cashier)->get(route('ops.settings.edit'))->assertForbidden();
});

test('analytics count returns, exclude pending sales and include other income', function () {
    $svc = app(SaleService::class);
    $sale = $svc->create($this->bid, ['customer_id' => $this->customer->id, 'items' => [['product_id' => $this->soda->id, 'qty' => 4, 'unit_price' => 150]],
        'payments' => [['method' => 'cash', 'amount' => 600]]], $this->owner);
    $line = TransactionDetail::where('transid', $sale->transid)->first();
    $svc->createReturn($sale, [$line->id => 1], $this->owner, 'Return', ['method' => 'cash']);
    $this->customer->update(['credit_limit' => 0]);
    $svc->create($this->bid, ['customer_id' => $this->customer->id, 'items' => [['product_id' => $this->soda->id, 'qty' => 1, 'unit_price' => 150]]], memberWithRole($this->biz, 'cashier'));   // pending
    $cat = Dropdown::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'keyword' => 'Rent received', 'rate' => 100, 'cat' => 'Income']);
    app(\App\Services\Finance\IncomeService::class)->record($this->bid, ['category_id' => $cat->id, 'description' => 'Sublet', 'amount' => 1000], $this->owner);

    $k = app(BusinessAnalytics::class)->kpis(AnalyticsFilter::fromRequest(Request::create('/d'), $this->owner, $this->bid));
    expect($k['sales_revenue'])->toEqual(450.0)        // 600 − 150 returned; pending sale excluded
        ->and($k['cogs'])->toEqual(300.0)              // 4 − 1 units at 100
        ->and($k['other_income'])->toEqual(1000.0)->and($k['income_entries'])->toEqual(1000.0)
        ->and($k['total_revenue'])->toEqual(1450.0)
        ->and($k['cash_received'])->toEqual(450.0)      // 600 paid − 150 refunded
        ->and($k['sales_count'])->toBe(1);              // the credit note is not a sale
});

test('a product added through the product form gets an opening ledger entry at the main store', function () {
    $this->post(route('product.store'), ['name' => 'Rice 1kg', 'type' => 'Food', 'cat' => 'Product', 'qnty' => 12, 'unitprice' => 2000, 'totalprice' => 24000])->assertRedirect(route('product.index'));
    $rice = \App\Models\Product::where('name', 'Rice 1kg')->firstOrFail();
    $opening = StockMovement::where('product_id', $rice->id)->sole();
    expect($opening->movement_type)->toBe('opening')->and((float) $opening->quantity)->toBe(12.0)->and((float) $opening->unit_cost)->toBe(2000.0);
    $main = StockLocation::where('businessid', $this->bid)->where('is_default', true)->firstOrFail();
    expect(app(\App\Services\Inventory\StockLedger::class)->locationBalance($rice, $main->id))->toBe(12.0);
});
