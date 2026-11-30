<?php

use App\Models\Platform\PlatformUserRole;
use App\Models\User;
use App\Services\Platform\PlatformAccess;

beforeEach(fn () => seedPlans());

dataset('platform pages', [
    'platform.dashboard', 'platform.businesses.index', 'platform.businesses.create', 'platform.catalog.index',
    'platform.users.index', 'platform.plans.index', 'platform.subscriptions.index', 'platform.invoices.index',
    'platform.payments.index', 'platform.payments.legacy', 'platform.payments.create', 'platform.announcements.index',
    'platform.reports.index', 'platform.settings.edit',
]);

test('business owners and workers can never open platform pages', function (string $route) {
    [$owner, $biz] = ownerWithBusiness();
    $worker = employeeOf($biz);

    $this->actingAs($owner)->get(route($route))->assertForbidden();
    $this->actingAs($worker)->get(route($route))->assertForbidden();
})->with('platform pages');

test('guests are redirected to login', function () {
    $this->get(route('platform.dashboard'))->assertRedirect('/login');
});

test('a super admin can open every platform page', function (string $route) {
    $this->actingAs(platformUser('super_admin'))->get(route($route))->assertOk();
})->with('platform pages');

test('legacy users.role = admin keeps platform owner access', function () {
    $legacy = User::factory()->create(['role' => 'admin', 'businessid' => 'MB000000']);

    $this->actingAs($legacy)->get(route('platform.settings.edit'))->assertOk();
    expect(app(PlatformAccess::class)->isSuperAdmin($legacy))->toBeTrue();
});

test('role abilities are enforced per route', function () {
    $support = platformUser('support');
    $finance = platformUser('finance');
    [, $biz] = ownerWithBusiness();

    // support: read businesses/users, no payments verification, no settings, no plans
    $this->actingAs($support)->get(route('platform.businesses.show', $biz))->assertOk();
    $this->actingAs($support)->get(route('platform.settings.edit'))->assertForbidden();
    $this->actingAs($support)->get(route('platform.plans.index'))->assertForbidden();
    $this->actingAs($support)->get(route('platform.payments.create'))->assertForbidden();
    $this->actingAs($support)->post(route('platform.businesses.status', $biz), ['action' => 'suspend', 'reason' => 'x'])->assertForbidden();

    // finance: payments & subscriptions, but not users/businesses management
    $this->actingAs($finance)->get(route('platform.payments.create'))->assertOk();
    $this->actingAs($finance)->get(route('platform.users.index'))->assertForbidden();
    $this->actingAs($finance)->post(route('platform.businesses.status', $biz), ['action' => 'suspend', 'reason' => 'x'])->assertForbidden();
    expect($biz->fresh()->status)->toBe('Active');
});

test('sidebar only shows sections the role may open', function () {
    $this->actingAs(platformUser('support'))->get(route('platform.dashboard'))
        ->assertSee('Businesses')->assertDontSee('Plans &amp; pricing', false)->assertDontSee('>Settings<', false);
});

test('only a platform owner can grant the platform owner role', function () {
    $admin = platformUser('admin');
    $target = User::factory()->create();

    $this->actingAs($admin)->post(route('platform.users.roles.grant', $target), ['role' => 'super_admin'])->assertForbidden();
    expect(PlatformUserRole::where('user_id', $target->id)->exists())->toBeFalse();

    $this->actingAs($admin)->post(route('platform.users.roles.grant', $target), ['role' => 'support'])->assertRedirect();
    expect(PlatformUserRole::where('user_id', $target->id)->value('role'))->toBe('support');

    $owner = platformUser('super_admin');
    $this->actingAs($owner)->post(route('platform.users.roles.grant', $target), ['role' => 'super_admin'])->assertRedirect();
    expect(app(PlatformAccess::class)->isSuperAdmin($target->fresh()))->toBeTrue();
});

test('support and finance cannot manage roles at all', function () {
    $target = User::factory()->create();

    $this->actingAs(platformUser('support'))->post(route('platform.users.roles.grant', $target), ['role' => 'support'])->assertForbidden();
    $this->actingAs(platformUser('finance'))->post(route('platform.users.roles.grant', $target), ['role' => 'finance'])->assertForbidden();
});

test('the last platform owner cannot be revoked', function () {
    $owner = platformUser('super_admin');

    $this->actingAs($owner)->delete(route('platform.users.roles.revoke', [$owner, 'super_admin']))->assertSessionHas('error');
    expect(app(PlatformAccess::class)->isSuperAdmin($owner->fresh()))->toBeTrue();
});

test('platform roles grant no access to a business\'s own screens', function () {
    [, $biz] = ownerWithBusiness();
    productFor($biz, ['name' => 'SECRET-PRODUCT']);
    $staff = platformUser('super_admin');

    // No membership: the switch is refused and tenant pages show nothing of the business.
    $this->actingAs($staff)->get(route('dashboard.switch', $biz->businessid))->assertForbidden();
    $this->actingAs($staff)->get(route('platform.businesses.show', $biz))->assertOk()->assertDontSee('SECRET-PRODUCT');
});

test('suspended platform staff lose platform access', function () {
    $staff = platformUser('admin');
    $staff->forceFill(['status' => 'Suspended'])->save();

    $this->actingAs($staff)->get(route('platform.dashboard'))->assertRedirect(route('login'));
});
