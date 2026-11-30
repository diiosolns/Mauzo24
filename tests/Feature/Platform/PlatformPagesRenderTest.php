<?php

use App\Models\BusinessType;
use App\Models\Platform\BusinessSubscription;
use App\Models\Platform\PaymentTransaction;
use App\Models\Platform\SubscriptionInvoice;
use App\Models\Platform\SubscriptionPlan;

beforeEach(function () {
    seedPlans();
    BusinessType::create(['type' => 'Shop', 'remarks' => '', 'status' => 'Active']);
    [$this->owner, $this->biz] = ownerWithBusiness();
    $this->employee = employeeOf($this->biz);
    $this->sub = activePaidSubscription($this->biz, 'standard');
    $this->admin = platformUser('super_admin');
});

test('detail pages render with data', function () {
    $invoice = SubscriptionInvoice::firstOrFail();
    $payment = PaymentTransaction::firstOrFail();
    $pages = [
        route('platform.businesses.show', $this->biz), route('platform.businesses.edit', $this->biz),
        route('platform.users.show', $this->owner), route('platform.users.show', $this->employee),
        route('platform.subscriptions.show', $this->sub), route('platform.invoices.show', $invoice),
        route('platform.payments.show', $payment), route('platform.plans.edit', SubscriptionPlan::first()),
        route('platform.plans.create'), route('platform.subscriptions.index', ['expiring' => 1]),
        route('platform.invoices.index', ['status' => 'outstanding']), route('platform.payments.index', ['unallocated' => 1]),
        route('platform.payments.create', ['invoice' => $invoice->id]), route('notifications.index'), route('notifications.preferences'),
    ];
    foreach ($pages as $url) {
        $this->actingAs($this->admin)->get($url)->assertOk();
    }
});

test('owner billing pages render', function () {
    $invoice = SubscriptionInvoice::firstOrFail();

    $this->actingAs($this->owner)->get(route('billing.index'))->assertOk()->assertSee('Standard')->assertSee('Payments')
        ->assertSee('.m24-modal-backdrop { position: fixed', false); // modal CSS must load in the business layout too
    $this->actingAs($this->owner)->get(route('billing.invoice', $invoice))->assertOk()->assertSee($invoice->invoice_number);
    $this->actingAs($this->owner)->get(route('notifications.index'))->assertOk();
});

test('confirmation modals guard destructive actions', function () {
    $this->actingAs($this->admin)->get(route('platform.businesses.show', $this->biz))
        ->assertSee('data-confirm=', false)->assertSee('data-confirm-reason=', false)->assertSee('id="m24Confirm"', false);
});

test('empty states are meaningful', function () {
    BusinessSubscription::query()->delete();
    $this->actingAs($this->admin)->get(route('platform.subscriptions.index', ['status' => 'grace']))->assertSee('No subscriptions match');
    $this->actingAs($this->admin)->get(route('platform.announcements.index'))->assertSee('No announcements sent yet');
});

test('legacy admin URLs redirect into the platform', function () {
    $this->actingAs($this->admin)->get('/admin/dashboard')->assertRedirect('/platform');
    $this->actingAs($this->admin)->get('/admin/users/'.$this->owner->id)->assertRedirect(route('platform.users.show', $this->owner));
});

test('platform staff without a business land on the platform dashboard', function () {
    $this->actingAs($this->admin)->get(route('dashboard'))->assertRedirect(route('platform.dashboard'));
});
