<?php

use App\Models\Platform\LegacySubscriptionPayment;
use App\Models\Platform\PaymentTransaction;
use App\Notifications\PaymentFailed;
use App\Notifications\PaymentReceived;
use App\Notifications\PaymentSubmitted;
use App\Services\Payments\GatewayResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    seedPlans();
    $this->finance = platformUser('finance');
    [$this->owner, $this->biz] = ownerWithBusiness();
    $this->request = subscriptions()->requestPlan($this->biz->businessid, planPrice('basic'), $this->owner);
    $this->invoice = $this->request['invoice'];
});

function recordPayment($test, array $overrides = []): PaymentTransaction
{
    return payments()->record(array_merge([
        'businessid' => $test->biz->businessid, 'invoice_id' => $test->invoice->id, 'method' => 'mobile_money',
        'provider' => 'mpesa', 'provider_reference' => 'REF'.uniqid(), 'amount' => 15000,
    ], $overrides), $test->finance);
}

test('recording notifies verifiers; verification requires an authorised user and a pending payment', function () {
    Notification::fake();

    $this->actingAs($this->finance)->post(route('platform.payments.store'), [
        'businessid' => $this->biz->businessid, 'invoice_id' => $this->invoice->id, 'method' => 'mobile_money',
        'provider' => 'mpesa', 'provider_reference' => 'QK99', 'amount' => 15000, 'paid_at' => now()->toDateTimeString(),
    ])->assertRedirect();
    $p = PaymentTransaction::sole();
    expect($p->status)->toBe('pending')->and($p->reference)->toStartWith('PAY-');
    Notification::assertSentTo($this->finance, PaymentSubmitted::class);

    $this->actingAs(platformUser('support'))->post(route('platform.payments.verify', $p))->assertForbidden();
    $this->actingAs($this->finance)->post(route('platform.payments.verify', $p))->assertSessionHas('success');
    $this->actingAs($this->finance)->post(route('platform.payments.verify', $p))->assertSessionHas('error'); // not pending any more
    Notification::assertSentTo($this->owner, PaymentReceived::class);
    expect($this->request['subscription']->fresh()->status)->toBe('active');
});

test('mobile money and bank payments need a provider reference', function () {
    $this->actingAs($this->finance)->post(route('platform.payments.store'), [
        'businessid' => $this->biz->businessid, 'method' => 'bank_transfer', 'provider' => 'crdb', 'amount' => 100, 'paid_at' => now()->toDateTimeString(),
    ])->assertSessionHasErrors('provider_reference');
});

test('duplicate provider references are refused', function () {
    recordPayment($this, ['provider_reference' => 'DUP1']);

    expect(fn () => recordPayment($this, ['provider_reference' => 'DUP1']))->toThrow(RuntimeException::class, 'already been recorded');
});

test('rejection notifies the owner and never activates', function () {
    Notification::fake();
    $p = recordPayment($this);

    $this->actingAs($this->finance)->post(route('platform.payments.reject', $p), ['reason' => 'Not on statement'])->assertSessionHas('success');

    expect($p->fresh()->status)->toBe('rejected')->and($this->request['subscription']->fresh()->status)->toBe('pending');
    Notification::assertSentTo($this->owner, PaymentFailed::class);
});

test('the manual gateway never confirms a payment by itself', function () {
    $p = recordPayment($this);

    payments()->checkWithGateway($p, 'manual');

    expect($p->fresh()->status)->toBe('pending')->and($this->invoice->fresh()->status)->toBe('unpaid');
});

test('gateway confirmations are accepted only when confirmed with a matching amount', function () {
    $p = recordPayment($this);

    payments()->confirmFromGateway($p, new GatewayResult(GatewayResult::CONFIRMED, 'MP123', 999.0));
    expect($p->fresh()->status)->toBe('pending'); // amount mismatch

    payments()->confirmFromGateway($p->fresh(), GatewayResult::pending());
    expect($p->fresh()->status)->toBe('pending');

    payments()->confirmFromGateway($p->fresh(), new GatewayResult(GatewayResult::CONFIRMED, 'MP123', 15000.0));
    expect($p->fresh()->status)->toBe('verified')->and($this->request['subscription']->fresh()->status)->toBe('active');
});

test('gateway failures mark the payment failed', function () {
    $p = recordPayment($this);
    payments()->confirmFromGateway($p, new GatewayResult(GatewayResult::FAILED, null, null, 'Insufficient funds'));

    expect($p->fresh()->status)->toBe('failed')->and($p->fresh()->rejection_reason)->toBe('Insufficient funds');
});

test('refunds are bounded and update payment and invoice', function () {
    $p = recordPayment($this);
    payments()->verify($p, $this->finance);

    $this->actingAs($this->finance)->post(route('platform.payments.refund', $p), ['amount' => 20000, 'reason' => 'too much'])->assertSessionHas('error');
    $this->actingAs($this->finance)->post(route('platform.payments.refund', $p), ['amount' => 5000, 'reason' => 'Overcharge', 'refund_reference' => 'RF1'])->assertSessionHas('success');

    expect($p->fresh()->status)->toBe('partially_refunded')
        ->and((float) $this->invoice->fresh()->amount_paid)->toBe(10000.0)
        ->and($this->invoice->fresh()->status)->toBe('partially_paid');

    payments()->refund($p->fresh(), 10000, 'Cancelled', null, $this->finance);
    expect($p->fresh()->status)->toBe('refunded')->and($this->invoice->fresh()->status)->toBe('refunded');
});

test('unallocated verified payments can be reconciled to an invoice', function () {
    $p = recordPayment($this, ['invoice_id' => null]);
    payments()->verify($p, $this->finance);
    expect($this->request['subscription']->fresh()->status)->toBe('pending');

    $this->actingAs($this->finance)->post(route('platform.payments.reconcile', $p), ['invoice_id' => $this->invoice->id])->assertSessionHas('success');

    expect($p->fresh()->invoice_id)->toBe($this->invoice->id)->and($p->fresh()->reconciled_at)->not->toBeNull()
        ->and($this->invoice->fresh()->status)->toBe('paid')
        ->and($this->request['subscription']->fresh()->status)->toBe('active');
});

test('payments cannot be reconciled across businesses', function () {
    [, $other] = ownerWithBusiness();
    $otherInvoice = subscriptions()->requestPlan($other->businessid, planPrice('basic'), $this->owner)['invoice'];
    $p = recordPayment($this, ['invoice_id' => null]);
    payments()->verify($p, $this->finance);

    $this->actingAs($this->finance)->post(route('platform.payments.reconcile', $p), ['invoice_id' => $otherInvoice->id])->assertSessionHas('error');
});

test('legacy subscription_payment records stay readable', function () {
    DB::table('subscription_payment')->insert(['userid' => $this->owner->id, 'invoiceno' => 'OLD-INV-7', 'controlno' => '9911', 'amount' => 20000,
        'period' => 1, 'paymethod' => 'M-Pesa', 'paid' => 'Yes', 'receipt' => 'Received', 'status' => 'Accepted', 'expcreated_at' => '2025-01-31']);

    $this->actingAs($this->finance)->get(route('platform.payments.legacy'))->assertOk()->assertSee('OLD-INV-7')->assertSee('TZS 20,000.00');
    expect(LegacySubscriptionPayment::where('invoiceno', 'OLD-INV-7')->sole()->isPaid())->toBeTrue();
});
