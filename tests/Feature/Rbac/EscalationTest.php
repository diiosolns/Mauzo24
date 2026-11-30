<?php

use App\Models\AuditLog;
use App\Models\Rbac\BusinessRoleAssignment;
use App\Models\Rbac\Role;
use App\Models\User;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
    // A delegated role manager who holds only sales permissions.
    $this->delegate = memberWithRole($this->biz, []);
    assignRole($this->delegate, $this->biz, $this->delegateRole = customRole($this->biz, ['roles.manage', 'sales.view', 'sales.create'], 'Sales roles admin'));
});

test('users without roles.manage cannot reach any role or assignment endpoint', function () {
    $cashier = memberWithRole($this->biz, 'cashier');
    $other = memberWithRole($this->biz, []);
    $role = customRole($this->biz, ['sales.view']);

    $this->actingAs($cashier)->get(route('roles.index'))->assertForbidden();
    $this->actingAs($cashier)->post(route('roles.store'), ['name' => 'X', 'permissions' => ['sales.view']])->assertForbidden();
    $this->actingAs($cashier)->put(route('roles.update', $role->id), ['name' => 'X', 'permissions' => ['*']])->assertForbidden();
    $this->actingAs($cashier)->post(route('employee.roles.assign', $other->id), ['role_id' => $role->id])->assertForbidden();
    $this->actingAs($cashier)->get(route('employee.access', $other->id))->assertForbidden();
    expect(Role::where('name', 'X')->exists())->toBeFalse()->and(BusinessRoleAssignment::where('user_id', $other->id)->exists())->toBeFalse();
});

test('a role manager cannot create or edit roles with permissions they do not hold', function () {
    $this->actingAs($this->delegate)->post(route('roles.store'), ['name' => 'Big', 'permissions' => ['sales.view', 'expenses.view']])
        ->assertSessionHas('error');
    expect(Role::where('name', 'Big')->exists())->toBeFalse();
    expect(AuditLog::where('event', 'authz.escalation_blocked')->exists())->toBeTrue();

    $this->actingAs($this->delegate)->post(route('roles.store'), ['name' => 'Small', 'permissions' => ['sales.view']])->assertRedirect();
    $small = Role::where('name', 'Small')->firstOrFail();
    $this->actingAs($this->delegate)->put(route('roles.update', $small->id), ['name' => 'Small', 'permissions' => ['sales.view', 'users.manage']])->assertSessionHas('error');
    expect($small->fresh()->permissionKeys())->toBe(['sales.view']);

    $powerful = customRole($this->biz, ['sales.view', 'banking.view'], 'Banker');
    $this->actingAs($this->delegate)->put(route('roles.update', $powerful->id), ['name' => 'Banker', 'permissions' => ['sales.view']])->assertSessionHas('error');
    $this->actingAs($this->delegate)->post(route('roles.toggle', $powerful->id))->assertSessionHas('error');
    expect($powerful->fresh()->permissionKeys())->toBe(['banking.view', 'sales.view']);
});

test('a role manager cannot assign roles more powerful than themselves', function () {
    $emp = memberWithRole($this->biz, []);
    $this->actingAs($this->delegate)->post(route('employee.roles.assign', $emp->id), ['role_id' => systemRole('manager')->id])->assertSessionHas('error');
    $this->actingAs($this->delegate)->post(route('employee.roles.assign', $emp->id), ['role_id' => systemRole('business_admin')->id])->assertSessionHas('error');
    expect(BusinessRoleAssignment::where('user_id', $emp->id)->exists())->toBeFalse();

    $sub = customRole($this->biz, ['sales.view']);
    $this->actingAs($this->delegate)->post(route('employee.roles.assign', $emp->id), ['role_id' => $sub->id])->assertSessionHas('success');
});

test('nobody can change their own roles', function () {
    $this->actingAs($this->delegate)->post(route('employee.roles.assign', $this->delegate->id), ['role_id' => customRole($this->biz, ['sales.view'])->id])->assertSessionHas('error');
    $this->actingAs($this->delegate)->delete(route('employee.roles.revoke', [$this->delegate->id, $this->delegateRole->id]))->assertSessionHas('error');

    $admin = memberWithRole($this->biz, 'business_admin');
    $this->actingAs($admin)->post(route('employee.roles.assign', $admin->id), ['role_id' => systemRole('business_owner')->id])->assertSessionHas('error');
    expect(BusinessRoleAssignment::where('user_id', $admin->id)->count())->toBe(1);
});

test('only the owner may assign the Business Owner role; the owner cannot be demoted', function () {
    $admin = memberWithRole($this->biz, 'business_admin');
    $emp = memberWithRole($this->biz, []);

    $this->actingAs($admin)->post(route('employee.roles.assign', $emp->id), ['role_id' => systemRole('business_owner')->id])->assertSessionHas('error');
    $this->actingAs($admin)->post(route('employee.roles.assign', $this->owner->id), ['role_id' => systemRole('read_only')->id])->assertSessionHas('error');
    $this->actingAs($this->owner)->post(route('employee.roles.assign', $emp->id), ['role_id' => systemRole('business_owner')->id])->assertSessionHas('success');
    expect(authorizer()->effective($this->owner, $this->biz->businessid)->source)->toBe('owner');
});

test('a role manager cannot edit or delete a more powerful colleague, or make anyone an Owner', function () {
    $manager = memberWithRole($this->biz, 'manager');
    $junior = memberWithRole($this->biz, []);
    assignRole($junior, $this->biz, customRole($this->biz, ['sales.view']));
    $delegate = memberWithRole($this->biz, []);
    assignRole($delegate, $this->biz, customRole($this->biz, ['users.manage', 'sales.view', 'sales.create']));

    $this->actingAs($delegate)->delete(route('employee.destroy', $manager->id))->assertForbidden();
    expect(User::find($manager->id))->not->toBeNull();
    $this->actingAs($delegate)->put(route('employee.update', $manager->id), ['name' => 'Renamed', 'phone' => $manager->phone, 'role' => 'Worker'])->assertForbidden();

    $this->actingAs($delegate)->put(route('employee.update', $junior->id), ['name' => $junior->name, 'phone' => $junior->phone, 'role' => 'Owner']);
    expect($junior->fresh()->role)->not->toBe('Owner');
    $this->actingAs($delegate)->post(route('employee.store'), ['name' => 'Co Owner', 'phone' => '0711222333', 'password' => 'secret123', 'role' => 'Owner']);
    expect(User::where('phone', '0711222333')->value('role'))->not->toBe('Owner');
});

test('roles and employees of another business are invisible', function () {
    [$otherOwner, $otherBiz] = ownerWithBusiness();
    $foreignRole = customRole($otherBiz, ['sales.view'], 'Foreign');
    $foreignEmp = memberWithRole($otherBiz, []);
    $mine = memberWithRole($this->biz, []);

    $this->actingAs($this->owner)->get(route('roles.show', $foreignRole->id))->assertNotFound();
    $this->actingAs($this->owner)->put(route('roles.update', $foreignRole->id), ['name' => 'Stolen', 'permissions' => []])->assertNotFound();
    $this->actingAs($this->owner)->delete(route('roles.destroy', $foreignRole->id))->assertNotFound();
    $this->actingAs($this->owner)->post(route('employee.roles.assign', $mine->id), ['role_id' => $foreignRole->id])->assertNotFound();
    $this->actingAs($this->owner)->post(route('employee.roles.assign', $foreignEmp->id), ['role_id' => systemRole('cashier')->id])->assertNotFound();
    $this->actingAs($this->owner)->get(route('employee.access', $foreignEmp->id))->assertNotFound();
    $this->actingAs($this->owner)->get(route('roles.index'))->assertDontSee('Foreign');

    expect($foreignRole->fresh()->name)->toBe('Foreign')->and(BusinessRoleAssignment::where('user_id', $foreignEmp->id)->exists())->toBeFalse();
});

test('the RoleManager service itself enforces the rules (not only the UI)', function () {
    $rm = app(\App\Services\Rbac\RoleManager::class);
    $cashier = memberWithRole($this->biz, 'cashier');
    expect(fn () => $rm->create('business', $this->biz->businessid, ['name' => 'Z', 'permissions' => ['sales.view']], $cashier))
        ->toThrow(\Illuminate\Auth\Access\AuthorizationException::class);
    [, $otherBiz] = ownerWithBusiness();
    expect(fn () => $rm->create('business', $otherBiz->businessid, ['name' => 'Z', 'permissions' => []], $this->owner))
        ->toThrow(\Illuminate\Auth\Access\AuthorizationException::class);
});
