<?php

use App\Models\Business;
use App\Models\Platform\BusinessSubscription;
use App\Models\Platform\PaymentTransaction;
use App\Services\Platform\PlatformMetrics;
use App\Support\Platform\Period;

beforeEach(fn () => seedPlans());

test('KPIs are computed from real data (verified revenue only, refunds deducted)', function () {
    [, $a] = ownerWithBusiness();
    [, $b] = ownerWithBusiness();
    [, $c] = ownerWithBusiness();
    $c->update(['status' => 'Suspended']);

    $finance = platformUser('finance');
    activePaidSubscription($a, 'standard', 'monthly', $finance);          // 30,000 verified
    $pending = subscriptions()->requestPlan($b->businessid, planPrice('basic'), $finance); // 15,000 invoice
    payments()->record(['businessid' => $b->businessid, 'invoice_id' => $pending['invoice']->id, 'method' => 'cash', 'amount' => 15000], $finance); // pending
    $verified = PaymentTransaction::where('status', 'verified')->firstOrFail();
    payments()->refund($verified, 5000, 'goodwill', null, $finance);
    subscriptions()->startTrial($c->businessid);

    $k = app(PlatformMetrics::class)->kpis(Period::make('this_month'));

    expect($k['businesses_total'])->toBe(3)
        ->and($k['businesses_active'])->toBe(2)
        ->and($k['businesses_suspended'])->toBe(1)
        ->and($k['revenue_period'])->toBe(25000.0)            // 30,000 - 5,000 refund; pending excluded
        ->and($k['payments_pending'])->toBe(1)
        ->and($k['outstanding_amount'])->toBe(20000.0)        // 15,000 unpaid + 5,000 re-opened by the refund
        ->and($k['subscriptions_active'])->toBe(2)            // active + trial
        ->and($k['subscriptions_trial'])->toBe(1)
        ->and($k['subscriptions_pending'])->toBe(1)
        ->and($k['registrations_period'])->toBe(3)
        ->and($k['activations_period'])->toBeGreaterThanOrEqual(1);
});

test('period filters restrict flow figures', function () {
    [, $old] = ownerWithBusiness();
    Business::whereKey($old->id)->update(['created_at' => now()->subDay()]);
    ownerWithBusiness();

    $m = app(PlatformMetrics::class);
    expect($m->kpis(Period::make('today'))['registrations_period'])->toBe(1)
        ->and($m->kpis(Period::make('yesterday'))['registrations_period'])->toBe(1)
        ->and($m->kpis(Period::make('last7'))['registrations_period'])->toBe(2)
        ->and($m->kpis(Period::make('custom', now()->subDays(10)->toDateString(), now()->subDays(5)->toDateString()))['registrations_period'])->toBe(0);
});

test('chart series have consistent shapes', function () {
    [, $a] = ownerWithBusiness();
    activePaidSubscription($a);

    $c = app(PlatformMetrics::class)->charts(Period::make('this_year'));

    expect($c['revenue']['labels'])->toHaveCount(12)
        ->and($c['revenue']['data'])->toHaveCount(12)
        ->and(array_sum($c['revenue']['data']))->toBe(30000.0)
        ->and($c['plans']['labels'])->toContain('Standard')
        ->and($c['collection']['verified'])->toHaveCount(12)
        ->and($c['growth']['cumulative'][11])->toBe(1)
        ->and(array_filter($c['growth']['retention']))->not->toBeEmpty();
});

test('the dashboard renders with filters and real numbers', function () {
    [, $a] = ownerWithBusiness(bizAttrs: ['name' => 'Duka la Mama']);
    activePaidSubscription($a);

    $this->actingAs(platformUser())->get(route('platform.dashboard', ['period' => 'last7']))
        ->assertOk()->assertSee('TZS 30,000')->assertSee('Duka la Mama')->assertSee('chartRevenue');
    $this->actingAs(platformUser())->get(route('platform.dashboard', ['period' => 'custom', 'from' => '2026-01-01', 'to' => '2026-01-31']))->assertOk();
});
