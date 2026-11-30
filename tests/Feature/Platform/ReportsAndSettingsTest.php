<?php

use App\Models\AuditLog;
use App\Services\Platform\PlatformSettings;

beforeEach(function () {
    seedPlans();
    $this->admin = platformUser('super_admin');
    [, $this->biz] = ownerWithBusiness([], ['name' => 'Report Shop']);
    activePaidSubscription($this->biz, 'standard');
});

dataset('reports', ['registrations', 'revenue', 'collections', 'subscriptions', 'user-growth', 'audit']);

test('every report renders with real rows', function (string $report) {
    $this->actingAs($this->admin)->get(route('platform.reports.show', [$report, 'period' => 'this_year']))->assertOk();
})->with('reports');

test('reports contain the expected figures', function () {
    $this->actingAs($this->admin)->get(route('platform.reports.show', ['registrations', 'period' => 'this_month']))->assertSee('Report Shop');
    $this->actingAs($this->admin)->get(route('platform.reports.show', ['revenue', 'period' => 'this_month']))->assertSee('TZS 30,000.00');
    $this->actingAs($this->admin)->get(route('platform.reports.show', ['subscriptions', 'status' => 'active']))->assertSee('Report Shop')->assertSee('Standard');
});

test('CSV export streams headers and rows and is audited', function () {
    $response = $this->actingAs($this->admin)->get(route('platform.reports.export', ['registrations', 'period' => 'this_year']));
    $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    $csv = $response->streamedContent();

    expect($csv)->toContain('Business ID')->toContain('Report Shop')
        ->and(AuditLog::where('event', 'platform.report_exported')->exists())->toBeTrue();
});

test('CSV export neutralises spreadsheet formulas', function () {
    ownerWithBusiness([], ['name' => '=HYPERLINK("http://evil")']);

    $csv = $this->actingAs($this->admin)->get(route('platform.reports.export', ['registrations', 'period' => 'this_year']))->streamedContent();

    expect($csv)->toContain("'=HYPERLINK")->not->toContain(',=HYPERLINK');
});

test('the audit report needs the audit ability', function () {
    $this->actingAs(platformUser('finance'))->get(route('platform.reports.show', 'audit'))->assertForbidden();
    $this->actingAs(platformUser('finance'))->get(route('platform.reports.show', 'revenue'))->assertOk();
});

test('settings are saved, validated, audited and take effect', function () {
    $this->actingAs($this->admin)->put(route('platform.settings.update'), [
        'branding_platform_name' => 'Mauzo Pro', 'branding_primary_color' => '#112233',
        'notifications_renewal_reminder_days' => 5, 'subscriptions_trial_days' => 30, 'subscriptions_trial_plan' => 'premium',
        'subscriptions_grace_days' => 3, 'subscriptions_invoice_days_before' => 5, 'subscriptions_invoice_due_days' => 10,
        'subscriptions_enforcement' => 'enforce', 'support_phone' => '0800 110 110',
        'flags_registration_open' => '1', 'flags_trial_on_registration' => '1', 'flags_owner_billing_portal' => '1',
        'flags_owner_payment_submission' => '1', 'flags_announcements' => '1', 'notifications_mail_enabled' => '0',
    ])->assertSessionHas('success');

    $s = app(PlatformSettings::class);
    $s->flush();
    expect($s->get('branding.platform_name'))->toBe('Mauzo Pro')
        ->and($s->int('subscriptions.trial_days'))->toBe(30)
        ->and($s->bool('notifications.mail_enabled'))->toBeFalse()
        ->and(AuditLog::where('event', 'platform.settings_updated')->exists())->toBeTrue();

    $this->actingAs($this->admin)->get(route('platform.dashboard'))->assertSee('Mauzo Pro');

    // trial settings are used by the next registration
    $this->post('/logout');
    $this->post('/register', ['username' => 'Long Trial', 'phone' => '0712555000', 'password' => 'password-123', 'password_confirmation' => 'password-123']);
    $sub = subscriptions()->current(auth()->user()->businessid);
    expect($sub->plan->code)->toBe('premium')->and((int) round(now()->diffInDays($sub->ends_at)))->toBe(30);
});

test('invalid settings are rejected', function () {
    $this->actingAs($this->admin)->put(route('platform.settings.update'), [
        'branding_platform_name' => '', 'branding_primary_color' => 'red', 'subscriptions_enforcement' => 'nuke',
    ])->assertSessionHasErrors(['branding_platform_name', 'branding_primary_color', 'subscriptions_enforcement']);
});

test('only platform owners can change settings', function () {
    $this->actingAs(platformUser('admin'))->get(route('platform.settings.edit'))->assertForbidden();
});

test('plans and TZS prices can be edited; prices apply to new invoices only', function () {
    $plan = \App\Models\Platform\SubscriptionPlan::where('code', 'basic')->firstOrFail()->load('prices', 'features');
    [, $other] = ownerWithBusiness();
    $oldInvoice = subscriptions()->requestPlan($other->businessid, planPrice('basic'), null)['invoice'];
    $features = [];
    foreach (config('platform.features') as $key => $def) {
        $features[str_replace('.', '__', $key)] = ['enabled' => '1', 'limit' => $def['type'] === 'limit' ? 5 : null];
    }

    $this->actingAs($this->admin)->put(route('platform.plans.update', $plan), [
        'code' => 'basic', 'name' => 'Basic Plus', 'trial_days' => 7, 'sort_order' => 1, 'is_public' => '1', 'is_active' => '1',
        'prices' => ['monthly' => ['price' => 18000, 'active' => '1'], 'quarterly' => ['price' => '', 'active' => '0'], 'annual' => ['price' => 170000, 'active' => '1']],
        'features' => $features,
    ])->assertRedirect(route('platform.plans.index'));

    expect((float) planPrice('basic')->price)->toBe(18000.0)
        ->and(planPrice('basic', 'quarterly')->is_active)->toBeFalse()
        ->and((float) $oldInvoice->fresh()->amount)->toBe(15000.0)
        ->and($plan->fresh()->feature('module.wakala')->enabled)->toBeTrue();
});

test('new plans can be created', function () {
    $this->actingAs($this->admin)->post(route('platform.plans.store'), [
        'code' => 'enterprise', 'name' => 'Enterprise', 'trial_days' => 0, 'sort_order' => 9, 'is_public' => '0', 'is_active' => '1',
        'prices' => ['annual' => ['price' => 1200000, 'active' => '1']],
        'features' => ['module__wakala' => ['enabled' => '1']],
    ])->assertRedirect();

    expect((float) planPrice('enterprise', 'annual')->price)->toBe(1200000.0);
});
