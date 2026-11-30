<?php

use App\Models\Platform\PlatformUserRole;
use App\Models\Rbac\Role;
use App\Services\Platform\PlatformAccess;

test('platform system roles carry the expected abilities', function () {
    $access = app(PlatformAccess::class);
    $auditor = platformUser('auditor');
    $finance = platformUser('finance');

    expect($access->can($auditor, 'audit.view'))->toBeTrue()
        ->and($access->can($auditor, 'payments.verify'))->toBeFalse()
        ->and($access->can($auditor, 'businesses.manage'))->toBeFalse()
        ->and($access->can($finance, 'payments.verify'))->toBeTrue()
        ->and($access->can($finance, 'roles.manage'))->toBeFalse()
        ->and($access->roleLabel('auditor'))->toBe('Read Only Auditor');
});

test('the read-only auditor can view but not change platform records', function () {
    $auditor = platformUser('auditor');
    [, $biz] = ownerWithBusiness();

    $this->actingAs($auditor)->get(route('platform.dashboard'))->assertOk();
    $this->actingAs($auditor)->get(route('platform.businesses.index'))->assertOk();
    $this->actingAs($auditor)->get(route('platform.businesses.edit', $biz->id))->assertForbidden();
    $this->actingAs($auditor)->get(route('platform.settings.edit'))->assertForbidden();
    $this->actingAs($auditor)->get(route('platform.roles.index'))->assertForbidden();
});

test('platform owners create custom platform roles that grant exactly their abilities', function () {
    $owner = platformUser('super_admin');
    $this->actingAs($owner)->get(route('platform.roles.index'))->assertOk()->assertSee('Read Only Auditor');
    $this->actingAs($owner)->get(route('platform.roles.create'))->assertOk()->assertSee('payments.verify');

    $this->actingAs($owner)->post(route('platform.roles.store'), ['name' => 'Billing clerk', 'permissions' => ['platform.view', 'payments.view']])->assertRedirect();
    $role = Role::where('scope', 'platform')->where('name', 'Billing clerk')->firstOrFail();
    expect($role->businessid)->toBeNull();

    $clerk = \App\Models\User::factory()->create();
    $this->actingAs($owner)->post(route('platform.users.roles.grant', $clerk->id), ['role' => $role->key])->assertSessionHas('success');
    app(PlatformAccess::class)->forget();

    $this->actingAs($clerk->fresh())->get(route('platform.payments.index'))->assertOk();
    $this->actingAs($clerk->fresh())->get(route('platform.businesses.index'))->assertForbidden();

    // Disable the role → the clerk loses platform access; it cannot be granted again while disabled.
    $this->actingAs($owner)->post(route('platform.roles.toggle', $role->id));
    app(PlatformAccess::class)->forget();
    $this->actingAs($clerk->fresh())->get(route('platform.payments.index'))->assertForbidden();
    $other = \App\Models\User::factory()->create();
    $this->actingAs($owner)->post(route('platform.users.roles.grant', $other->id), ['role' => $role->key]);
    expect(PlatformUserRole::where('user_id', $other->id)->exists())->toBeFalse();
});

test('platform administrators cannot escalate themselves or others beyond their abilities', function () {
    $admin = platformUser('admin');
    $access = app(PlatformAccess::class);
    expect($access->can($admin, 'roles.manage'))->toBeTrue();

    // Self-grant blocked.
    $this->actingAs($admin)->post(route('platform.users.roles.grant', $admin->id), ['role' => 'super_admin'])->assertForbidden();
    // Granting a role with abilities the admin lacks (settings.manage) is blocked.
    $target = \App\Models\User::factory()->create();
    $this->actingAs($admin)->post(route('platform.users.roles.grant', $target->id), ['role' => 'super_admin'])->assertForbidden();
    expect(PlatformUserRole::where('user_id', $target->id)->exists())->toBeFalse();
    // Custom role with abilities beyond theirs is blocked.
    $this->actingAs($admin)->post(route('platform.roles.store'), ['name' => 'Sneaky', 'permissions' => ['settings.manage']])->assertSessionHas('error');
    expect(Role::where('name', 'Sneaky')->exists())->toBeFalse();
    // Unknown role key.
    $this->actingAs($admin)->post(route('platform.users.roles.grant', $target->id), ['role' => 'god_mode'])->assertSessionHas('error');
    // A subset role is fine.
    $this->actingAs($admin)->post(route('platform.users.roles.grant', $target->id), ['role' => 'support'])->assertSessionHas('success');
});

test('system platform roles cannot be edited, and revoking needs roles.manage', function () {
    $owner = platformUser('super_admin');
    $this->actingAs($owner)->put(route('platform.roles.update', systemRole('auditor', 'platform')->id), ['name' => 'X', 'permissions' => ['settings.manage']])->assertSessionHas('error');
    expect(systemRole('auditor', 'platform')->permissionKeys())->not->toContain('settings.manage');

    $support = platformUser('support');
    $finance = platformUser('finance');
    $this->actingAs($support)->delete(route('platform.users.roles.revoke', [$finance->id, 'finance']))->assertForbidden();
    expect(PlatformUserRole::where('user_id', $finance->id)->exists())->toBeTrue();
});

test('a platform owner gets no business permissions from the platform role', function () {
    [, $biz] = ownerWithBusiness();
    $root = platformUser('super_admin');

    expect(authorizer()->effective($root, $biz->businessid)->source)->toBe('none');
    $this->actingAs($root)->get(route('dashboard.switch', $biz->businessid))->assertForbidden();
    $this->actingAs($root)->getJson(route('api.sales.index'))->assertForbidden();
});
