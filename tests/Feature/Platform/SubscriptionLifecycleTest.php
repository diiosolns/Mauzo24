<?php

use App\Models\Platform\BusinessSubscription as Sub;
use App\Models\Platform\SubscriptionEvent;
use App\Models\Platform\SubscriptionInvoice;
use App\Notifications\RenewalUpcoming;
use App\Notifications\SubscriptionActivated;
use App\Notifications\SubscriptionExpired;
use App\Services\Platform\PlatformSettings;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    seedPlans();
    $this->finance = platformUser('finance');
    [$this->owner, $this->biz] = ownerWithBusiness();
});

test('self-registration starts a free trial on the configured plan', function () {
    $this->post('/register', ['username' => 'Trial Shop', 'phone' => '0712340000', 'password' => 'password-123', 'password_confirmation' => 'password-123']);

    $sub = Sub::where('businessid', auth()->user()->businessid)->sole();
    expect($sub->status)->toBe('trial')->and($sub->plan->code)->toBe('standard')
        ->and((int) round(now()->diffInDays($sub->ends_at)))->toBe(14);
});

test('requesting a plan creates a pending subscription and an invoice; recording a payment does not activate it', function () {
    $r = subscriptions()->requestPlan($this->biz->businessid, planPrice('standard', 'quarterly'), $this->owner);
    expect($r['subscription']->status)->toBe('pending')
        ->and((float) $r['invoice']->amount)->toBe(85000.0)
        ->and($r['invoice']->invoice_number)->toStartWith('INV-');

    $p = payments()->record(['businessid' => $this->biz->businessid, 'invoice_id' => $r['invoice']->id, 'method' => 'mobile_money',
        'provider' => 'mpesa', 'provider_reference' => 'QK1', 'amount' => 85000], $this->owner, 'owner');

    expect($p->status)->toBe('pending')
        ->and($r['subscription']->fresh()->status)->toBe('pending')
        ->and($r['invoice']->fresh()->status)->toBe('unpaid');
});

test('verifying the full payment activates the plan for the cycle length and notifies the owner', function () {
    Notification::fake();
    $r = subscriptions()->requestPlan($this->biz->businessid, planPrice('standard', 'quarterly'), $this->owner);
    $p = payments()->record(['businessid' => $this->biz->businessid, 'invoice_id' => $r['invoice']->id, 'method' => 'cash', 'amount' => 85000], $this->finance);
    payments()->verify($p, $this->finance);

    $sub = $r['subscription']->fresh();
    expect($sub->status)->toBe('active')
        ->and($sub->ends_at->toDateString())->toBe(now()->addMonthsNoOverflow(3)->toDateString())
        ->and($r['invoice']->fresh()->status)->toBe('paid')
        ->and($p->fresh()->receipt_number)->toStartWith('RCT-');
    Notification::assertSentTo($this->owner, SubscriptionActivated::class);
});

test('partial payments leave the invoice partially paid and the subscription pending', function () {
    $r = subscriptions()->requestPlan($this->biz->businessid, planPrice('basic'), $this->owner);
    $p = payments()->record(['businessid' => $this->biz->businessid, 'invoice_id' => $r['invoice']->id, 'method' => 'cash', 'amount' => 5000], $this->finance);
    payments()->verify($p, $this->finance);

    expect($r['invoice']->fresh()->status)->toBe('partially_paid')->and($r['subscription']->fresh()->status)->toBe('pending');

    $p2 = payments()->record(['businessid' => $this->biz->businessid, 'invoice_id' => $r['invoice']->id, 'method' => 'cash', 'amount' => 10000], $this->finance);
    payments()->verify($p2, $this->finance);
    expect($r['subscription']->fresh()->status)->toBe('active');
});

test('a new paid plan replaces the trial', function () {
    $trial = subscriptions()->startTrial($this->biz->businessid);
    $sub = activePaidSubscription($this->biz, 'basic');

    expect($trial->fresh()->status)->toBe('cancelled')->and($sub->status)->toBe('active')
        ->and(subscriptions()->current($this->biz->businessid)->id)->toBe($sub->id);
});

test('manual approval activates without payment and keeps the invoice outstanding', function () {
    $r = subscriptions()->requestPlan($this->biz->businessid, planPrice('premium'), $this->owner);

    $this->actingAs(platformUser('admin'))->post(route('platform.subscriptions.approve', $r['subscription']))->assertSessionHas('success');

    expect($r['subscription']->fresh()->status)->toBe('active')->and($r['invoice']->fresh()->status)->toBe('unpaid')
        ->and(SubscriptionEvent::where('event', 'approved')->exists())->toBeTrue();
});

test('renewal extends from the current end date and applies a scheduled downgrade', function () {
    $sub = activePaidSubscription($this->biz, 'premium', 'monthly');
    $originalEnd = $sub->ends_at->copy();

    // Owner chooses a cheaper plan → scheduled, not immediate
    $r = subscriptions()->requestPlan($this->biz->businessid, planPrice('basic', 'monthly'), $this->owner);
    expect($r['outcome'])->toBe('downgrade_scheduled')->and($sub->fresh()->plan->code)->toBe('premium');

    $invoice = subscriptions()->issueRenewalInvoice($sub->fresh());
    expect((float) $invoice->amount)->toBe(15000.0)->and($invoice->kind)->toBe('renewal');

    $p = payments()->record(['businessid' => $this->biz->businessid, 'invoice_id' => $invoice->id, 'method' => 'cash', 'amount' => 15000], $this->finance);
    payments()->verify($p, $this->finance);

    $sub = $sub->fresh(['plan']);
    expect($sub->plan->code)->toBe('basic')
        ->and($sub->ends_at->toDateString())->toBe($originalEnd->copy()->addMonthsNoOverflow(1)->toDateString())
        ->and(SubscriptionEvent::where('event', 'renewed')->exists())->toBeTrue()
        ->and(SubscriptionEvent::where('event', 'downgraded')->exists())->toBeTrue();
});

test('upgrades are credited with the unused value of the current paid period', function () {
    $sub = activePaidSubscription($this->biz, 'basic', 'monthly');           // 15,000
    Sub::whereKey($sub->id)->update(['starts_at' => now()->subDays(15), 'ends_at' => now()->addDays(15)]);

    $r = subscriptions()->requestPlan($this->biz->businessid, planPrice('premium', 'monthly'), $this->owner); // 60,000
    $invoice = $r['invoice'];

    expect($r['outcome'])->toBe('upgrade')
        ->and((float) $invoice->credit)->toEqualWithDelta(7500, 50)
        ->and((float) $invoice->amount)->toEqualWithDelta(52500, 50);

    $p = payments()->record(['businessid' => $this->biz->businessid, 'invoice_id' => $invoice->id, 'method' => 'cash', 'amount' => $invoice->amount], $this->finance);
    payments()->verify($p, $this->finance);
    expect(subscriptions()->current($this->biz->businessid)->plan->code)->toBe('premium')
        ->and($sub->fresh()->status)->toBe('cancelled')
        ->and(SubscriptionEvent::where('event', 'upgraded')->exists())->toBeTrue();
});

test('the lifecycle command moves expired periods to grace, then expired, and expires trials', function () {
    Notification::fake();
    app(PlatformSettings::class)->set('subscriptions.grace_days', 5);
    $sub = activePaidSubscription($this->biz, 'basic');
    Sub::whereKey($sub->id)->update(['ends_at' => now()->subDay()]);
    [$trialOwner, $trialBiz] = ownerWithBusiness();
    $trial = subscriptions()->startTrial($trialBiz->businessid);
    Sub::whereKey($trial->id)->update(['ends_at' => now()->subMinute()]);

    Artisan::call('mauzo:subscriptions:process');

    expect($sub->fresh()->status)->toBe('grace')
        ->and($sub->fresh()->grace_ends_at->toDateString())->toBe(now()->subDay()->addDays(5)->toDateString())
        ->and($trial->fresh()->status)->toBe('expired');
    Notification::assertSentTo($this->owner, SubscriptionExpired::class, fn ($n) => $n->graceStarted);
    Notification::assertSentTo($trialOwner, SubscriptionExpired::class);

    Sub::whereKey($sub->id)->update(['grace_ends_at' => now()->subMinute()]);
    Artisan::call('mauzo:subscriptions:process');
    expect($sub->fresh()->status)->toBe('expired');

    // paying the renewal invoice reactivates from today
    $invoice = $sub->fresh()->invoices()->where('kind', 'renewal')->first() ?? subscriptions()->issueRenewalInvoice($sub->fresh());
    $p = payments()->record(['businessid' => $this->biz->businessid, 'invoice_id' => $invoice->id, 'method' => 'cash', 'amount' => $invoice->amount], $this->finance);
    payments()->verify($p, $this->finance);
    expect($sub->fresh()->status)->toBe('active')->and($sub->fresh()->ends_at->isFuture())->toBeTrue();
});

test('renewal invoices and reminders are issued once ahead of expiry', function () {
    Notification::fake();
    $sub = activePaidSubscription($this->biz, 'standard');
    Sub::whereKey($sub->id)->update(['ends_at' => now()->addDays(3)]);

    Artisan::call('mauzo:subscriptions:process');
    Artisan::call('mauzo:subscriptions:process');

    expect(SubscriptionInvoice::where('business_subscription_id', $sub->id)->where('kind', 'renewal')->count())->toBe(1);
    Notification::assertSentToTimes($this->owner, RenewalUpcoming::class, 1);
});

test('admin actions: suspend, reactivate, extend, cancel', function () {
    $admin = platformUser('admin');
    $sub = activePaidSubscription($this->biz, 'basic');

    $this->actingAs($admin)->post(route('platform.subscriptions.suspend', $sub), ['reason' => 'Chargeback'])->assertSessionHas('success');
    expect($sub->fresh()->status)->toBe('suspended');
    $this->actingAs($admin)->post(route('platform.subscriptions.reactivate', $sub))->assertSessionHas('success');
    expect($sub->fresh()->status)->toBe('active');

    $end = $sub->fresh()->ends_at;
    $this->actingAs($admin)->post(route('platform.subscriptions.extend', $sub), ['days' => 10, 'reason' => 'Downtime credit']);
    expect($sub->fresh()->ends_at->toDateString())->toBe($end->copy()->addDays(10)->toDateString());

    $renewal = subscriptions()->issueRenewalInvoice($sub->fresh());
    $this->actingAs($admin)->post(route('platform.subscriptions.cancel', $sub), ['reason' => 'Customer request'])->assertSessionHas('success');
    expect($sub->fresh()->status)->toBe('cancelled')->and($renewal->fresh()->status)->toBe('void');
});

test('assigning a plan from the platform UI issues an invoice', function () {
    $this->actingAs(platformUser('admin'))->post(route('platform.subscriptions.store'), [
        'businessid' => $this->biz->businessid, 'plan_price_id' => planPrice('basic', 'annual')->id,
    ])->assertRedirect();

    expect(SubscriptionInvoice::where('businessid', $this->biz->businessid)->value('amount'))->toEqual('150000.00');
});
