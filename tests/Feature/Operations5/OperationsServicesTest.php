<?php

use App\Models\Asset;
use App\Models\BankTrans;
use App\Models\Dropdown;
use App\Models\Electricity;
use App\Models\Expense;
use App\Models\Operations\RecurringExpense;
use App\Models\Operations\StockBatch;
use App\Services\Finance\BankingOperations;
use App\Services\Finance\ExpenseOperations;
use App\Services\Finance\IncomeService;
use App\Services\Inventory\InventoryOperations;
use App\Services\Specialized\AssetService;
use App\Services\Specialized\ElectricityService;
use App\Services\Specialized\ProductionService;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
    $this->actingAs($this->owner);
    $this->bid = $this->biz->businessid;
    $this->cash = app(BankingOperations::class)->openAccount($this->bid, ['bank' => 'Till', 'accno' => 'CASH', 'accname' => 'Cash till', 'kind' => 'cash', 'opening_balance' => 50000], $this->owner);
});

test('accounts open with an opening balance movement', function () {
    expect((float) $this->cash->balance)->toBe(50000.0)->and($this->cash->kind)->toBe('cash')
        ->and(BankTrans::where('accid', $this->cash->id)->value('category'))->toBe('opening');
});

test('adjustments, write-offs and stock counts post auditable movements', function () {
    $inv = app(InventoryOperations::class);
    $p = productFor($this->biz, ['name' => 'Milk', 'qnty' => 0, 'totalprice' => 0, 'unitprice' => 1000, 'track_batches' => true]);
    $inv->adjust($p, 'receive', 10, 1000, 'Opening count', null, null, ['batch_no' => 'M1', 'expiry_date' => now()->subDay()->toDateString()]);
    $batch = StockBatch::where('batch_no', 'M1')->first();

    $alerts = $inv->alerts($this->bid);
    expect($alerts['expired'])->toHaveCount(1);
    $inv->adjust($p->fresh(), 'expired', 4, null, 'Expired on shelf', null, $batch->id);
    expect((float) $p->fresh()->qnty)->toBe(6.0)->and((float) $batch->fresh()->qty_remaining)->toBe(6.0);
    expect(fn () => $inv->adjust($p->fresh(), 'damaged', 1, null, ''))->toThrow(RuntimeException::class, 'reason');

    $count = $inv->startCount($this->bid, null, null, $this->owner);
    $line = $count->lines->firstWhere('product_id', $p->id);
    expect($line->system_qty)->toBe(6.0);
    $inv->saveCounts($count, [$line->id => 5]);
    $result = $inv->postCount($count->fresh('lines'), $this->owner);
    expect($result)->toMatchArray(['lines' => 1, 'loss' => 1000.0])->and((float) $p->fresh()->qnty)->toBe(5.0)
        ->and($count->fresh()->status)->toBe('posted');
    expect(fn () => $inv->postCount($count->fresh(), $this->owner))->toThrow(RuntimeException::class);

    $val = $inv->valuation($this->bid);
    expect($val['value'])->toBe(5000.0);
});

test('other income posts to the account and reverses', function () {
    $cat = Dropdown::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'keyword' => 'Rent received', 'rate' => 100, 'cat' => 'Income']);
    $svc = app(IncomeService::class);
    $entry = $svc->record($this->bid, ['category_id' => $cat->id, 'description' => 'Shop sublet', 'amount' => 20000, 'account_id' => $this->cash->id], $this->owner);
    expect($entry->income_number)->toStartWith('INC-')->and((float) $this->cash->fresh()->balance)->toBe(70000.0);

    $svc->reverse($entry, $this->owner, 'Entered twice');
    expect($entry->fresh()->status)->toBe('reversed')->and((float) $this->cash->fresh()->balance)->toBe(50000.0);
    expect(fn () => $svc->reverse($entry->fresh(), $this->owner, 'again'))->toThrow(RuntimeException::class);
});

test('expenses are paid from accounts, reversed without deletion and recur on schedule', function () {
    $ops = app(ExpenseOperations::class);
    $rent = Dropdown::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'keyword' => 'Rent', 'rate' => 100, 'cat' => 'Reason']);
    $t = RecurringExpense::create(['businessid' => $this->bid, 'category' => $rent->id, 'expensename' => 'Shop rent', 'amount' => 30000, 'account_id' => $this->cash->id,
        'frequency' => 'monthly', 'next_run_date' => now()->subDays(2)->toDateString(), 'is_active' => true, 'user_id' => $this->owner->id]);

    Artisan::call('mauzo:post-recurring-expenses');
    $expense = Expense::where('recurring_expense_id', $t->id)->firstOrFail();
    expect((float) $expense->amount)->toBe(30000.0)->and((float) $this->cash->fresh()->balance)->toBe(20000.0)
        ->and($t->fresh()->next_run_date->toDateString())->toBe(now()->subDays(2)->addMonthNoOverflow()->toDateString());
    Artisan::call('mauzo:post-recurring-expenses');
    expect(Expense::where('recurring_expense_id', $t->id)->count())->toBe(1);   // not due again yet

    $ops->reverse($expense, $this->owner, 'Landlord waived it');
    expect($expense->fresh()->status)->toBe('Reversed')->and((float) $this->cash->fresh()->balance)->toBe(50000.0)
        ->and(Expense::whereKey($expense->id)->exists())->toBeTrue();
});

test('reconciliation compares the statement with the book balance and locks reconciled rows', function () {
    $ops = app(BankingOperations::class);
    $rec = $ops->reconcile($this->cash->fresh(), now()->toDateString(), 49500, $this->owner, 'Cash count');
    expect($rec->book_balance)->toBe(50000.0)->and($rec->difference)->toBe(-500.0)->and($rec->status)->toBe('difference');
    $row = BankTrans::where('accid', $this->cash->id)->first();
    expect($row->reconciliation_id)->toBe($rec->id);
    expect(fn () => app(\App\Services\Finance\AccountLedger::class)->reverse($row))->toThrow(RuntimeException::class, 'reconciliation');

    $flow = $ops->cashFlow($this->bid, now()->startOfMonth()->toDateString(), now()->toDateString());
    expect($flow['inflow'])->toBe(50000.0)->and($flow['closing'])->toBe(50000.0);
});

test('assets depreciate straight-line and disposal records the gain or loss', function () {
    // Ages are measured from a date-only acquisition date: pin the clock to midnight so the result
    // does not depend on the time of day the suite runs (exactly 2 of 4 years elapsed).
    $this->travelTo(now()->startOfDay());
    $asset = Asset::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'name' => 'Freezer', 'buying_price' => '1,200,000', 'current_value' => '1200000',
        'acquired_date' => now()->subYears(2)->toDateString(), 'condition' => 'New', 'working_status' => 'Working', 'need_repair' => 'No', 'qnty' => 1, 'status' => 'Active',
        'useful_life_years' => 4, 'salvage_value' => 200000]);
    $svc = app(AssetService::class);
    $event = $svc->depreciate($asset, $this->owner);
    expect(round($event->value_after, -3))->toBe(700000.0);   // 1.2M − 1.0M × 2/4

    $svc->dispose($asset->fresh(), 800000, 'Sold to staff', $this->owner, $this->cash->id);
    expect($asset->fresh()->status)->toBe('Disposed')->and((float) $this->cash->fresh()->balance)->toBe(850000.0);
    expect(fn () => $svc->dispose($asset->fresh(), 1, 'x', $this->owner))->toThrow(RuntimeException::class);
});

test('production consumes materials at cost by recipe and puts output into stock', function () {
    $flour = productFor($this->biz, ['name' => 'Flour', 'qnty' => 50, 'totalprice' => 50000, 'unitprice' => 1000]);
    $sugar = productFor($this->biz, ['name' => 'Sugar', 'qnty' => 10, 'totalprice' => 20000, 'unitprice' => 2000]);
    $bread = productFor($this->biz, ['name' => 'Bread', 'qnty' => 0, 'totalprice' => 0, 'unitprice' => 0]);
    $svc = app(ProductionService::class);
    $svc->saveRecipeLine($this->bid, $bread->id, $flour->id, 2, 10, $this->owner);   // 0.2 kg flour per loaf
    $svc->saveRecipeLine($this->bid, $bread->id, $sugar->id, 1, 20, $this->owner);   // 0.05 kg sugar per loaf

    $run = $svc->run($this->bid, $bread->id, 100, $this->owner, null, 5000);
    expect((float) $flour->fresh()->qnty)->toBe(30.0)->and((float) $sugar->fresh()->qnty)->toBe(5.0)
        ->and((float) $bread->fresh()->qnty)->toBe(100.0)->and((float) $run->totalprice)->toBe(35000.0)   // 20 000 + 10 000 + 5 000 extra
        ->and((float) $run->unit_cost)->toBe(350.0);
    expect(fn () => $svc->run($this->bid, $bread->id, 1000, $this->owner))->toThrow(\App\Services\Inventory\InsufficientStock::class);

    $svc->cancel($run, $this->owner, 'Wrong batch size');
    expect((float) $flour->fresh()->qnty)->toBe(50.0)->and((float) $bread->fresh()->qnty)->toBe(0.0);
});

test('electricity tokens are recorded as expenses and update the meter', function () {
    $meter = Electricity::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'meter_no' => '0412', 'meter_name' => 'Shop', 'type' => 'LUKU', 'phase' => 'Single Phase', 'accumulative_units' => '0', 'remarks' => '', 'status' => 'Active']);
    $svc = app(ElectricityService::class);
    $buy = $svc->buyToken($meter, 20000, 55.5, $this->owner, '1234-5678', $this->cash->id);

    expect($meter->fresh()->accumulative_units)->toBe('55.5')->and((float) $this->cash->fresh()->balance)->toBe(30000.0)
        ->and(Expense::find($buy->expense_id)->expensename)->toBe('Electricity · Shop');
    expect($svc->summary($this->bid, now()->startOfMonth()->toDateString(), now()->toDateString())[0])->toMatchArray(['units' => 55.5, 'amount' => 20000.0, 'cost_per_unit' => 360.36]);

    $svc->reverse($buy, $this->owner, 'Typo');
    expect($meter->fresh()->accumulative_units)->toBe('0')->and((float) $this->cash->fresh()->balance)->toBe(50000.0);
});
