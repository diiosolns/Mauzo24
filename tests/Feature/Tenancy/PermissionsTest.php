<?php

use App\Models\AccessRight;
use App\Models\AuditLog;
use App\Models\BusinessMembership;
use App\Models\User;

test('workers cannot manage employees', function () {
    [, $biz] = ownerWithBusiness();
    $worker = employeeOf($biz, 'Worker');

    $this->actingAs($worker)->get(route('employee.index'))->assertForbidden();
    $this->actingAs($worker)->post(route('employee.store'), [
        'name' => 'Evil', 'phone' => '0700000001', 'password' => 'password1', 'role' => 'Owner',
    ])->assertForbidden();

    expect(User::where('phone', '0700000001')->exists())->toBeFalse();
});

test('owners create employees with default rights and membership', function () {
    [$owner, $biz] = ownerWithBusiness();

    $this->actingAs($owner)->post(route('employee.store'), [
        'name' => 'Asha', 'phone' => '0700000002', 'password' => 'password1', 'role' => 'Worker',
    ])->assertRedirect(route('employee.index'));

    $emp = User::where('phone', '0700000002')->firstOrFail();
    expect($emp->businessid)->toBe($biz->businessid)
        ->and($emp->expdate)->not->toBeEmpty() // was NULL into a NOT NULL column
        ->and(AccessRight::where('userid', $emp->id)->where('businessid', $biz->businessid)->value('sales'))->toBe(1)
        ->and(BusinessMembership::where('user_id', $emp->id)->value('role'))->toBe('Worker')
        ->and(AuditLog::where('event', 'employee.created')->exists())->toBeTrue();
});

test('owners cannot assign the platform admin role', function () {
    [$owner] = ownerWithBusiness();

    $this->actingAs($owner)->post(route('employee.store'), [
        'name' => 'Root', 'phone' => '0700000003', 'password' => 'password1', 'role' => 'admin',
    ])->assertSessionHasErrors('role');

    expect(User::where('phone', '0700000003')->exists())->toBeFalse();
});

test('the business owner cannot be demoted or deleted through employee management', function () {
    [$owner, $biz] = ownerWithBusiness();

    $this->actingAs($owner)->put(route('employee.update', $owner->id), [
        'name' => $owner->name, 'phone' => $owner->phone, 'role' => 'Worker',
    ])->assertSessionHasErrors('role');
    expect($owner->fresh()->role)->toBe('Owner');
});

test('employee management is limited to the current business', function () {
    [$ownerA] = ownerWithBusiness();
    [, $bizB] = ownerWithBusiness();
    $workerB = employeeOf($bizB);

    $this->actingAs($ownerA)->get(route('employee.show', $workerB->id))->assertNotFound();
    $this->actingAs($ownerA)->delete(route('employee.destroy', $workerB->id))->assertNotFound();
    expect(User::find($workerB->id))->not->toBeNull();
});

test('access-rights routes now require authentication', function () {
    $this->get('/access-rights/create/1')->assertRedirect('/login');
    $this->get('/access-rights/edit/1')->assertRedirect('/login');
});

test('access rights run in audit mode by default (no behaviour change)', function () {
    [, $biz] = ownerWithBusiness();
    $viewOnly = employeeOf($biz, 'Worker', level: 1);
    $customer = customerFor($biz);
    $product = productFor($biz);

    $this->actingAs($viewOnly)->post(route('sales.store_easy'), [
        'transdate' => now()->toDateString(), 'customerid' => $customer->id, 'amounttotal' => 100, 'itemid' => $product->id,
    ])->assertSessionHasNoErrors();

    expect(AuditLog::where('event', 'authz.permission_would_deny')->exists())->toBeTrue();
});

test('access rights are enforced when MAUZO_ENFORCE_ACCESS_RIGHTS is on', function () {
    config(['mauzo.enforce_access_rights' => true]);
    [$owner, $biz] = ownerWithBusiness();
    $viewOnly = employeeOf($biz, 'Worker', level: 1);
    $noAccess = employeeOf($biz, 'Worker', level: 0);

    $this->actingAs($viewOnly)->get(route('sales.index'))->assertOk();
    $this->actingAs($viewOnly)->post(route('sales.store_easy'), [])->assertForbidden();
    $this->actingAs($noAccess)->get(route('sales.index'))->assertForbidden();
    // Owners always have full access.
    $this->actingAs($owner)->get(route('sales.index'))->assertOk();
});

test('platform admin area is closed to business users', function () {
    [$owner] = ownerWithBusiness();

    $this->actingAs($owner)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($owner)->get(route('platform.dashboard'))->assertForbidden();
});

test('platform admins get the admin area but no implicit tenant access', function () {
    [, $biz] = ownerWithBusiness();
    $admin = User::factory()->create(['role' => 'admin', 'businessid' => 'MB000000']);

    $this->actingAs($admin)->get(route('admin.users.index'))->assertRedirect('/platform/users'); // Phase 2
    $this->actingAs($admin)->get(route('platform.users.index'))->assertOk();
    $this->actingAs($admin)->get(route('dashboard.switch', $biz->businessid))->assertForbidden();
});
