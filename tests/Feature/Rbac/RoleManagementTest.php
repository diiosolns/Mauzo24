<?php

use App\Models\Rbac\PermissionChange;
use App\Models\Rbac\Role;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
});

test('the roles list, permission matrix and history pages render', function () {
    $this->actingAs($this->owner)->get(route('roles.index'))->assertOk()->assertSee('Sales Officer / Cashier')->assertSee('Read Only User');
    $this->actingAs($this->owner)->get(route('roles.create'))->assertOk()
        ->assertSee('sales.refund')->assertSee('wakala.agents.manage')->assertSee('Banking')->assertSee('data-search', false);
    $this->actingAs($this->owner)->get(route('roles.show', systemRole('manager')->id))->assertOk()->assertSee('Manager');
    $this->actingAs($this->owner)->get(route('roles.history'))->assertOk();
});

test('owners create, edit, disable, re-enable and delete custom roles with full history', function () {
    $this->actingAs($this->owner)->post(route('roles.store'), [
        'name' => 'Shift lead', 'description' => 'Evening shift', 'permissions' => ['sales.view', 'sales.create', 'not.a.permission'],
    ])->assertRedirect();
    $role = Role::where('name', 'Shift lead')->firstOrFail();
    expect($role->businessid)->toBe($this->biz->businessid)->and($role->permissionKeys())->toBe(['sales.create', 'sales.view']);

    $this->actingAs($this->owner)->put(route('roles.update', $role->id), [
        'name' => 'Shift supervisor', 'description' => 'All shifts', 'permissions' => ['sales.view', 'sales.refund'],
    ])->assertRedirect(route('roles.show', $role->id));
    $role->refresh();
    expect($role->name)->toBe('Shift supervisor')->and($role->permissionKeys())->toBe(['sales.refund', 'sales.view']);

    $this->actingAs($this->owner)->post(route('roles.toggle', $role->id));
    expect($role->fresh()->is_active)->toBeFalse();
    $this->actingAs($this->owner)->post(route('roles.toggle', $role->id));
    expect($role->fresh()->is_active)->toBeTrue();

    $this->actingAs($this->owner)->delete(route('roles.destroy', $role->id))->assertRedirect(route('roles.index'));
    expect(Role::find($role->id))->toBeNull();

    $actions = PermissionChange::where('businessid', $this->biz->businessid)->orderBy('id')->pluck('action')->all();
    expect($actions)->toBe(['created', 'permissions_changed', 'disabled', 'enabled', 'deleted']);
    expect(PermissionChange::where('action', 'permissions_changed')->value('summary'))->toContain('granted sales.refund')->toContain('revoked sales.create');
    $this->actingAs($this->owner)->get(route('roles.history'))->assertSee('granted sales.refund');
});

test('system roles cannot be edited but can be copied into an editable role', function () {
    $cashier = systemRole('cashier');
    $this->actingAs($this->owner)->get(route('roles.edit', $cashier->id))->assertRedirect(route('roles.show', $cashier->id));
    $this->actingAs($this->owner)->put(route('roles.update', $cashier->id), ['name' => 'Hacked', 'permissions' => ['*']])->assertSessionHas('error');
    $this->actingAs($this->owner)->post(route('roles.toggle', $cashier->id))->assertSessionHas('error');
    expect($cashier->fresh()->name)->toBe('Sales Officer / Cashier')->and($cashier->fresh()->is_active)->toBeTrue();

    $this->actingAs($this->owner)->post(route('roles.copy', $cashier->id), ['name' => 'Senior cashier'])->assertRedirect();
    $copy = Role::where('name', 'Senior cashier')->firstOrFail();
    expect($copy->is_system)->toBeFalse()->and($copy->copied_from_role_id)->toBe($cashier->id)
        ->and($copy->permissionKeys())->toBe($cashier->permissionKeys());
});

test('assigned roles cannot be deleted', function () {
    $role = customRole($this->biz, ['sales.view']);
    assignRole(memberWithRole($this->biz, []), $this->biz, $role);

    $this->actingAs($this->owner)->delete(route('roles.destroy', $role->id))->assertSessionHas('error');
    expect(Role::find($role->id))->not->toBeNull();
});

test('owners assign roles to employees and see effective permissions with their source', function () {
    $emp = employeeOf($this->biz, 'Worker', level: 1);
    $this->actingAs($this->owner)->get(route('employee.access', $emp->id))->assertOk()->assertSee('Legacy');

    $this->actingAs($this->owner)->post(route('employee.roles.assign', $emp->id), ['role_id' => systemRole('inventory_officer')->id])->assertSessionHas('success');
    $this->actingAs($this->owner)->post(route('employee.roles.assign', $emp->id), ['role_id' => systemRole('cashier')->id])->assertSessionHas('success');

    $eff = authorizer()->effective($emp, $this->biz->businessid);
    expect($eff->roles)->toEqualCanonicalizing(['Inventory Officer', 'Sales Officer / Cashier'])
        ->and($eff->has('inventory.adjust'))->toBeTrue()->and($eff->has('sales.create'))->toBeTrue()->and($eff->has('expenses.view'))->toBeFalse();
    $this->actingAs($this->owner)->get(route('employee.access', $emp->id))->assertOk()->assertSee('Inventory Officer')->assertSee('inventory.adjust');
});

test('employees can be created with an access role', function () {
    $this->actingAs($this->owner)->post(route('employee.store'), [
        'name' => 'New Cashier', 'phone' => '0711000999', 'password' => 'secret123', 'role' => 'Worker', 'access_role_id' => systemRole('cashier')->id,
    ])->assertRedirect();
    $user = \App\Models\User::where('phone', '0711000999')->firstOrFail();

    expect(authorizer()->effective($user, $this->biz->businessid)->roles)->toBe(['Sales Officer / Cashier']);
});

test('custom roles only take effect when enabled', function () {
    $role = customRole($this->biz, ['expenses.view']);
    $emp = memberWithRole($this->biz, []);
    assignRole($emp, $this->biz, $role);
    $this->actingAs($emp)->get(route('expense.index'))->assertOk();

    $this->actingAs($this->owner)->post(route('roles.toggle', $role->id));
    $this->actingAs($emp->fresh())->get(route('expense.index'))->assertForbidden();

    $this->actingAs($this->owner)->post(route('employee.roles.assign', $emp->id), ['role_id' => $role->id])->assertSessionHas('error');
});

test('role names must be unique within the business, including system role names', function () {
    customRole($this->biz, ['sales.view'], 'Shift lead');
    $this->actingAs($this->owner)->post(route('roles.store'), ['name' => 'shift LEAD', 'permissions' => []])->assertSessionHasErrors('name');
    $this->actingAs($this->owner)->post(route('roles.store'), ['name' => 'Manager', 'permissions' => []])->assertSessionHasErrors('name');
    $this->actingAs($this->owner)->post(route('roles.copy', systemRole('cashier')->id), ['name' => 'Accountant'])->assertSessionHasErrors('name');

    // Another business may reuse the name.
    [$other, $otherBiz] = ownerWithBusiness();
    $this->actingAs($other)->post(route('roles.store'), ['name' => 'Shift lead', 'permissions' => []])->assertSessionHasNoErrors();
    expect(\App\Models\Rbac\Role::where('name', 'Shift lead')->count())->toBe(2);
});
