<?php

use App\Models\Customer;
use App\Models\Platform\BusinessSubscription as Sub;
use App\Models\Platform\PaymentTransaction;
use App\Models\Platform\SubscriptionInvoice;
use App\Models\Platform\SubscriptionPlanFeature;
use App\Models\User;
use App\Services\Platform\PlatformSettings;

beforeEach(function () {
    seedPlans();
    [$this->owner, $this->biz] = ownerWithBusiness();
});

test('businesses without any subscription keep full access (deploy-safe)', function () {
    app(PlatformSettings::class)->set('subscriptions.enforcement', 'enforce');

    $this->actingAs($this->owner)->get(route('wakala.transactions'))->assertOk();
    $this->actingAs($this->owner)->post(route('customer.store'), ['name' => 'X', 'type' => 'Customer'])->assertRedirect(route('customer.index'));
});

test('grandfathered businesses get every feature with no expiry', function () {
    $sub = subscriptions()->grandfather($this->biz->businessid);

    expect($sub->plan->code)->toBe('legacy')->and($sub->ends_at)->toBeNull();
    $this->actingAs($this->owner)->get(route('wakala.transactions'))->assertOk();
    $this->actingAs($this->owner)->get(route('banking.index'))->assertOk();
});

test('plan features gate modules', function () {
    activePaidSubscription($this->biz, 'basic'); // no wakala / banking / assets

    $this->actingAs($this->owner)->get(route('wakala.transactions'))->assertRedirect(route('billing.index'))->assertSessionHas('error');
    $this->actingAs($this->owner)->get(route('banking.index'))->assertRedirect(route('billing.index'));
    $this->actingAs($this->owner)->get(route('sales.index'))->assertOk();

    $worker = employeeOf($this->biz);
    $this->actingAs($worker)->get(route('wakala.transactions'))->assertRedirect(route('dashboard'));
});

test('plan limits block new users and products beyond the limit', function () {
    activePaidSubscription($this->biz, 'basic'); // 3 users, 300 products
    SubscriptionPlanFeature::whereHas('plan', fn ($q) => $q->where('code', 'basic'))
        ->where('feature_key', 'limit.products')->update(['limit_value' => 1]);
    employeeOf($this->biz);
    employeeOf($this->biz); // owner + 2 = 3 members

    $this->actingAs($this->owner)->post(route('employee.store'), ['name' => 'Fourth', 'phone' => '0700999888', 'password' => 'password1', 'role' => 'Worker'])
        ->assertSessionHas('error');
    expect(User::where('phone', '0700999888')->exists())->toBeFalse();

    productFor($this->biz);
    $this->actingAs($this->owner)->post(route('product.store'), ['name' => 'Two', 'type' => 'General', 'cat' => 'Item', 'qnty' => 1, 'unitprice' => 1, 'totalprice' => 1])
        ->assertSessionHas('error');
});

test('enforcement modes: warn shows a banner, enforce makes the account read-only', function () {
    $sub = activePaidSubscription($this->biz, 'standard');
    $sub->update(['status' => Sub::EXPIRED]);
    $settings = app(PlatformSettings::class);

    $settings->set('subscriptions.enforcement', 'warn');
    $this->actingAs($this->owner)->get(route('sales.index'))->assertOk()->assertSee('Subscription expired');
    $this->actingAs($this->owner)->post(route('customer.store'), ['name' => 'Allowed', 'type' => 'Customer'])->assertRedirect(route('customer.index'));

    $settings->set('subscriptions.enforcement', 'enforce');
    $this->actingAs($this->owner)->get(route('sales.index'))->assertOk()->assertSee('read-only');
    $this->actingAs($this->owner)->post(route('customer.store'), ['name' => 'Blocked', 'type' => 'Customer'])->assertRedirect(route('billing.index'));
    expect(Customer::where('name', 'Blocked')->exists())->toBeFalse();

    // Billing stays reachable so the owner can pay
    $this->actingAs($this->owner)->get(route('billing.index'))->assertOk();

    $settings->set('subscriptions.enforcement', 'off');
    $this->actingAs($this->owner)->get(route('sales.index'))->assertDontSee('Subscription expired');
});

test('owners see their billing page; workers cannot', function () {
    subscriptions()->startTrial($this->biz->businessid);
    $worker = employeeOf($this->biz);

    $this->actingAs($this->owner)->get(route('billing.index'))->assertOk()->assertSee('Free trial ends')->assertSee('Premium');
    $this->actingAs($worker)->get(route('billing.index'))->assertForbidden();
});

test('owner requests a plan and submits a payment reference that stays pending', function () {
    $this->actingAs($this->owner)->post(route('billing.request'), ['plan_price_id' => planPrice('basic')->id])->assertSessionHas('success');
    $invoice = SubscriptionInvoice::where('businessid', $this->biz->businessid)->sole();

    $this->actingAs($this->owner)->post(route('billing.payments.store'), [
        'invoice_id' => $invoice->id, 'method' => 'mobile_money', 'provider' => 'mpesa', 'provider_reference' => 'QK7788',
        'amount' => 15000, 'paid_at' => now()->toDateTimeString(),
    ])->assertRedirect(route('billing.index'));

    $p = PaymentTransaction::sole();
    expect($p->status)->toBe('pending')->and($p->source)->toBe('owner')
        ->and(subscriptions()->pending($this->biz->businessid))->not->toBeNull()
        ->and(subscriptions()->current($this->biz->businessid))->toBeNull();
});

test('owners cannot pay or view another business\'s invoice', function () {
    [, $other] = ownerWithBusiness();
    $foreign = subscriptions()->requestPlan($other->businessid, planPrice('basic'), null)['invoice'];

    $this->actingAs($this->owner)->get(route('billing.invoice', $foreign))->assertNotFound();
    $this->actingAs($this->owner)->post(route('billing.payments.store'), [
        'invoice_id' => $foreign->id, 'method' => 'mobile_money', 'provider' => 'mpesa', 'provider_reference' => 'X1', 'amount' => 1, 'paid_at' => now()->toDateTimeString(),
    ])->assertSessionHasErrors('invoice_id');
    expect(PaymentTransaction::count())->toBe(0);
});

test('feature flags switch owner billing features off', function () {
    $settings = app(PlatformSettings::class);
    $settings->set('flags.owner_payment_submission', false);
    $invoice = subscriptions()->requestPlan($this->biz->businessid, planPrice('basic'), null)['invoice'];

    $this->actingAs($this->owner)->post(route('billing.payments.store'), [
        'invoice_id' => $invoice->id, 'method' => 'mobile_money', 'provider' => 'mpesa', 'provider_reference' => 'X', 'amount' => 1, 'paid_at' => now()->toDateTimeString(),
    ])->assertForbidden();

    $settings->set('flags.owner_billing_portal', false);
    $this->actingAs($this->owner)->get(route('billing.index'))->assertNotFound();
});

test('closing registrations blocks the sign-up form', function () {
    app(PlatformSettings::class)->set('flags.registration_open', false);

    $this->get('/register')->assertRedirect(route('login'));
    $this->post('/register', ['username' => 'X', 'phone' => '0712000999', 'password' => 'password-123', 'password_confirmation' => 'password-123']);
    expect(User::where('phone', '0712000999')->exists())->toBeFalse();
});

test('a paid plan close to its end shows the owner a renewal banner with the days left and the invoice', function () {
    // Each real request starts with a fresh request-scoped subscription cache; reproduce that here.
    $this->fresh = function () {
        app()->forgetScopedInstances();

        return $this;
    };
    $sub = activePaidSubscription($this->biz, 'standard');
    $settings = app(PlatformSettings::class);
    $settings->set('notifications.renewal_reminder_days', 7);

    $sub->update(['ends_at' => now()->addDays(20)]);
    $this->actingAs($this->owner)->get(route('sales.index'))->assertOk()->assertDontSee('Your plan ends');

    $sub->update(['ends_at' => now()->addDays(5)->endOfDay()]);
    ($this->fresh)()->get(route('sales.index'))->assertSee('Your plan ends in 5 day(s)')->assertSee('Renew from Billing to avoid interruption')
        ->assertSee(route('billing.index'), false);

    $invoice = subscriptions()->issueRenewalInvoice($sub->fresh());
    ($this->fresh)()->get(route('sales.index'))->assertSee('Pay invoice '.$invoice->invoice_number.' to avoid interruption');

    payments()->record(['businessid' => $this->biz->businessid, 'invoice_id' => $invoice->id, 'method' => 'mobile_money', 'provider' => 'mpesa',
        'provider_reference' => 'RENEWQK1', 'amount' => (float) $invoice->amount], null, 'owner');
    ($this->fresh)()->get(route('sales.index'))->assertSee('waiting for verification')->assertDontSee('Pay invoice');

    $sub->update(['ends_at' => now()->endOfDay()]);
    ($this->fresh)()->get(route('sales.index'))->assertSee('Your plan ends today');

    // Staff are not shown the payment banner; the banner follows the language.
    app()->forgetScopedInstances();
    $this->actingAs(employeeOf($this->biz))->get(route('sales.index'))->assertDontSee('Your plan ends');
    $this->actingAs($this->owner)->post(route('language.switch', 'sw'));
    ($this->fresh)()->get(route('sales.index'))->assertSee('Mpango wako unaisha leo');
});
