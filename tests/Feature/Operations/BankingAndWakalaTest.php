<?php

use App\Models\BankInfo;
use App\Models\BankTrans;
use App\Models\WakalaInfo;
use App\Models\WakalaTrans;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
    $this->account = BankInfo::create(['businessid' => $this->biz->businessid, 'userid' => $this->owner->id, 'bank' => 'NMB', 'accno' => '1', 'accname' => 'Main', 'balance' => 1000, 'acctype' => 'Current', 'status' => 'Active']);
    $this->agent = WakalaInfo::create(['businessid' => $this->biz->businessid, 'userid' => $this->owner->id, 'operator' => 'M-Pesa', 'agentno' => '1', 'agentname' => 'A', 'capital' => 1000, 'balance' => 1000, 'service' => 'M-Pesa', 'status' => 'Active']);
});

test('deposit and withdrawal update the balance atomically', function () {
    $this->actingAs($this->owner)->post(route('banking.transaction.add'), ['transdate' => '2026-11-30', 'accid' => $this->account->id, 'amount' => 250.5, 'type' => 'Deposite'])
        ->assertRedirect(route('banking.index'));
    $this->actingAs($this->owner)->post(route('banking.transaction.add'), ['transdate' => '2026-11-30', 'accid' => $this->account->id, 'amount' => 50, 'type' => 'Withdraw']);

    expect((float) $this->account->fresh()->balance)->toBe(1200.5)
        ->and(BankTrans::count())->toBe(2)
        ->and(BankTrans::first()->transdate)->toBe('2026-11-30');
});

test('over-withdrawal is refused and nothing is written', function () {
    $this->actingAs($this->owner)->post(route('banking.transaction.add'), ['transdate' => '2026-11-30', 'accid' => $this->account->id, 'amount' => 5000, 'type' => 'Withdraw'])
        ->assertSessionHas('error');

    expect((float) $this->account->fresh()->balance)->toBe(1000.0)->and(BankTrans::count())->toBe(0);
});

test('negative amounts are rejected', function () {
    $this->actingAs($this->owner)->post(route('banking.transaction.add'), ['transdate' => '2026-11-30', 'accid' => $this->account->id, 'amount' => -100, 'type' => 'Deposite'])
        ->assertSessionHasErrors('amount');
});

test('deleting a bank transaction reverses it and keeps the entry (route used to crash)', function () {
    $this->actingAs($this->owner)->post(route('banking.transaction.add'), ['transdate' => '2026-11-30', 'accid' => $this->account->id, 'amount' => 300, 'type' => 'Deposite']);
    $t = BankTrans::sole();

    $this->actingAs($this->owner)->delete(route('banking.transaction.destroy', $t->id))->assertRedirect(route('banking.index'));

    expect((float) $this->account->fresh()->balance)->toBe(1000.0)->and($t->fresh()->status)->toBe('Reversed')
        ->and(BankTrans::countable()->count())->toBe(0);   // Phase 5: kept for audit, no longer counted
});

test('banking filter works (eager-loaded a non-existent relation before)', function () {
    $this->actingAs($this->owner)->post(route('banking.filter'), ['period' => 'CM'])->assertOk();
});

test('wakala cash-in / cash-out and reversal', function () {
    $this->actingAs($this->owner)->post(route('wakala.transaction.add'), ['transdate' => '2026-11-30', 'agentid' => $this->agent->id, 'amount' => 400, 'type' => 'Cash-In'])
        ->assertRedirect(route('wakala.transactions'));
    expect((float) $this->agent->fresh()->balance)->toBe(600.0);

    $t = WakalaTrans::sole();
    $this->actingAs($this->owner)->delete(route('wakala.transaction.destroy', $t->id))->assertRedirect();
    expect((float) $this->agent->fresh()->balance)->toBe(1000.0)->and($t->fresh()->status)->toBe('Reversed');
    $this->actingAs($this->owner)->delete(route('wakala.transaction.destroy', $t->id))->assertSessionHas('error');   // not twice
    expect((float) $this->agent->fresh()->balance)->toBe(1000.0);
});

test('wakala capital adjustment', function () {
    $this->actingAs($this->owner)->put(route('wakala.info.capital', $this->agent->id), ['type' => 'Float', 'amount' => 200, 'action' => 'increment'])
        ->assertSessionHas('success');

    expect((float) $this->agent->fresh()->capital)->toBe(1200.0)->and((float) $this->agent->fresh()->balance)->toBe(1200.0);
});
