<?php

use App\Models\BankInfo;
use App\Models\BankTrans;
use App\Models\Operations\StockBatch;
use App\Models\Operations\StockLocation;
use App\Models\Operations\StockMovement;
use App\Models\Transaction;
use App\Services\Finance\AccountLedger;
use App\Services\Finance\DocumentPayments;
use App\Services\Finance\InsufficientBalance;
use App\Services\Inventory\InsufficientStock;
use App\Services\Inventory\StockLedger;
use App\Services\Operations\BusinessSettings;
use App\Services\Operations\Idempotency;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
    $this->actingAs($this->owner);
    $this->bid = $this->biz->businessid;
    $this->ledger = app(StockLedger::class);
});

test('receipts and issues write immutable movements and keep product stock and value at average cost', function () {
    $p = productFor($this->biz, ['qnty' => 0, 'totalprice' => 0, 'unitprice' => 100]);

    $this->ledger->receive($p, 10, 100, 'purchase', 'purchase', 'B1');
    $this->ledger->receive($p, 10, 160, 'purchase', 'purchase', 'B2');   // avg = 130
    $out = $this->ledger->issue($p, 5, 'sale', 'sale', 'S1');

    $p->refresh();
    expect((float) $p->qnty)->toBe(15.0)->and((float) $p->totalprice)->toBe(1950.0)   // 2600 − 5 × 130
        ->and($out->unit_cost)->toBe(130.0)->and($out->total_cost)->toBe(-650.0)->and($out->qty_after)->toBe(15.0)
        ->and($out->user_id)->toBe($this->owner->id);
    expect(StockMovement::where('product_id', $p->id)->sum('quantity'))->toEqual(15.0);

    expect(fn () => $out->update(['quantity' => 1]))->toThrow(LogicException::class);
    expect(fn () => $out->delete())->toThrow(LogicException::class);
});

test('negative stock is refused unless the business allows it', function () {
    $p = productFor($this->biz, ['qnty' => 0, 'totalprice' => 0]);
    $this->ledger->receive($p, 2, 50, 'purchase');

    expect(fn () => $this->ledger->issue($p, 3, 'sale'))->toThrow(InsufficientStock::class);
    expect((float) $p->fresh()->qnty)->toBe(2.0);

    app(BusinessSettings::class)->set($this->bid, ['stock.allow_negative' => true]);
    $this->ledger->issue($p, 3, 'sale');
    expect((float) $p->fresh()->qnty)->toBe(-1.0);
});

test('services hold no stock', function () {
    $svc = productFor($this->biz, ['cat' => 'Service', 'qnty' => 0, 'totalprice' => 0]);
    expect(fn () => $this->ledger->receive($svc, 1, 10, 'purchase'))->toThrow(RuntimeException::class);
});

test('batch-tracked products are consumed first-expiry-first-out', function () {
    $p = productFor($this->biz, ['qnty' => 0, 'totalprice' => 0, 'track_batches' => true]);
    $this->ledger->receive($p, 5, 10, 'purchase', null, null, ['batch_no' => 'LATE', 'expiry_date' => '2027-06-01']);
    $this->ledger->receive($p, 5, 10, 'purchase', null, null, ['batch_no' => 'SOON', 'expiry_date' => '2027-01-01']);
    $this->ledger->issue($p, 7, 'sale');

    expect(StockBatch::where('batch_no', 'SOON')->value('qty_remaining'))->toEqual(0.0)
        ->and(StockBatch::where('batch_no', 'LATE')->value('qty_remaining'))->toEqual(3.0);
});

test('transfers move stock between locations without changing the total', function () {
    $p = productFor($this->biz, ['qnty' => 0, 'totalprice' => 0]);
    $main = $this->ledger->defaultLocation($this->bid);
    $shop = StockLocation::create(['businessid' => $this->bid, 'name' => 'Shop 2', 'is_active' => true]);
    $this->ledger->receive($p, 10, 20, 'purchase');
    $this->ledger->transfer($p, 4, $main->id, $shop->id, 'restock');

    expect((float) $p->fresh()->qnty)->toBe(10.0)
        ->and($this->ledger->locationBalance($p->fresh(), $main->id))->toBe(6.0)
        ->and($this->ledger->locationBalance($p->fresh(), $shop->id))->toBe(4.0);
    expect(fn () => $this->ledger->transfer($p, 5, $shop->id, $main->id))->toThrow(InsufficientStock::class);
});

test('reversing a reference posts opposite movements once', function () {
    $p = productFor($this->biz, ['qnty' => 0, 'totalprice' => 0]);
    $this->ledger->receive($p, 10, 30, 'purchase');
    $this->ledger->issue($p, 4, 'sale', 'sale', 'X1');

    expect($this->ledger->reverse($this->bid, 'sale', 'X1'))->toBe(1)
        ->and($this->ledger->reverse($this->bid, 'sale', 'X1'))->toBe(0);
    expect((float) $p->fresh()->qnty)->toBe(10.0)->and((float) $p->fresh()->totalprice)->toBe(300.0);
});

test('existing stock gets an opening-balance movement so the ledger reconciles', function () {
    $p = productFor($this->biz, ['qnty' => 7, 'totalprice' => 700]);
    // Simulates a product created before the ledger: re-run the migration's backfill.
    (require database_path('migrations/2026_12_25_000001_create_business_operations_tables.php'))->up();

    $opening = StockMovement::where('product_id', $p->id)->where('movement_type', 'opening')->first();
    expect($opening->quantity)->toBe(7.0)->and($opening->total_cost)->toBe(700.0);
    // Idempotent
    (require database_path('migrations/2026_12_25_000001_create_business_operations_tables.php'))->up();
    expect(StockMovement::where('product_id', $p->id)->count())->toBe(1);
    // MySQL DDL implicitly commits: clean up this test's rows.
    DB::table('stock_movements')->where('businessid', $this->bid)->delete();
});

test('legacy sales and purchases screens now write stock movements', function () {
    $p = productFor($this->biz, ['qnty' => 10, 'totalprice' => 1000, 'unitprice' => 100]);
    $c = customerFor($this->biz);
    $this->post(route('sales.store'), ['transdate' => now()->toDateString(), 'duedate' => now()->toDateString(), 'customerid' => $c->id,
        'delivery' => 'Done', 'amounttotal' => 300, 'amountpaid' => 300, 'items' => [['itemid' => $p->id, 'qnty' => 2, 'total_amount' => 300]]])->assertRedirect();

    $m = StockMovement::where('product_id', $p->id)->where('movement_type', 'sale')->firstOrFail();
    expect($m->quantity)->toBe(-2.0)->and($m->reference_id)->toBe(Transaction::latest('id')->value('transid'));
    expect((float) $p->fresh()->qnty)->toBe(8.0);
});

test('account ledger posts, transfers and reverses without deleting rows', function () {
    $cash = BankInfo::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'bank' => 'Till', 'accno' => 'CASH', 'accname' => 'Cash till', 'balance' => 0, 'acctype' => 'Cash', 'status' => 'Active', 'kind' => 'cash']);
    $bank = BankInfo::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'bank' => 'CRDB', 'accno' => '0150', 'accname' => 'Main', 'balance' => 0, 'acctype' => 'Current', 'status' => 'Active', 'kind' => 'bank']);
    $ledger = app(AccountLedger::class);

    $ledger->post($this->bid, $cash->id, 'in', 1000, ['category' => 'opening']);
    [$out, $in] = $ledger->transfer($this->bid, $cash->id, $bank->id, 400, 'Banking');
    expect((float) $cash->fresh()->balance)->toBe(600.0)->and((float) $bank->fresh()->balance)->toBe(400.0)->and($out->transfer_group)->toBe($in->transfer_group);
    expect(fn () => $ledger->post($this->bid, $cash->id, 'out', 5000))->toThrow(InsufficientBalance::class);

    $ledger->reverse($out);
    expect((float) $cash->fresh()->balance)->toBe(1000.0)->and((float) $bank->fresh()->balance)->toBe(0.0)
        ->and(BankTrans::where('transfer_group', $out->transfer_group)->pluck('status')->unique()->all())->toBe(['Reversed'])
        ->and($ledger->balanceAt($cash->fresh(), now()->subDay()->toDateString()))->toBe(0.0);
});

test('document payments update the legacy amount paid, post to the account and reverse cleanly', function () {
    $cash = BankInfo::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'bank' => 'Till', 'accno' => 'CASH', 'accname' => 'Cash till', 'balance' => 0, 'acctype' => 'Cash', 'status' => 'Active', 'kind' => 'cash']);
    $sale = Transaction::create(['businessid' => $this->bid, 'transid' => '24990001', 'transname' => 'Sales', 'unit' => '', 'itemid' => 0, 'productid' => 0, 'userid' => $this->owner->id,
        'customerid' => 0, 'category' => 'Invoice', 'type' => 'Income', 'amounttotal' => 1000, 'amountpaid' => 200, 'transdate' => now(), 'status' => 'Closed']);
    $payments = app(DocumentPayments::class);

    $pmt = $payments->record($sale, ['method' => 'cash', 'amount' => 500, 'account_id' => $cash->id]);
    expect($pmt->receipt_no)->toStartWith('RCPT-')->and((float) $sale->fresh()->amountpaid)->toBe(700.0)->and((float) $cash->fresh()->balance)->toBe(500.0);
    expect(fn () => $payments->record($sale, ['method' => 'cash', 'amount' => 301]))->toThrow(RuntimeException::class);

    $payments->reverse($pmt, 'Wrong invoice');
    expect((float) $sale->fresh()->amountpaid)->toBe(200.0)->and((float) $cash->fresh()->balance)->toBe(0.0)->and($pmt->fresh()->status)->toBe('reversed');
});

test('the idempotency guard runs a posting once per key', function () {
    $runs = 0;
    $guard = app(Idempotency::class);
    [$a, $createdA] = $guard->once($this->bid, 'abc-123', 'test', function () use (&$runs) {
        $runs++;

        return 'DOC-1';
    });
    [$b, $createdB] = $guard->once($this->bid, 'abc-123', 'test', function () use (&$runs) {
        $runs++;

        return 'DOC-2';
    });

    expect([$a, $createdA, $b, $createdB, $runs])->toBe(['DOC-1', true, 'DOC-1', false, 1]);
});
