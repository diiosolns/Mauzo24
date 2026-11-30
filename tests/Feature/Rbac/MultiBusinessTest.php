<?php

use App\Models\BusinessMembership;

test('the same user holds different roles in different businesses', function () {
    [$ownerA, $bizA] = ownerWithBusiness();
    [$ownerB, $bizB] = ownerWithBusiness();
    $user = memberWithRole($bizA, 'cashier');
    BusinessMembership::create(['businessid' => $bizB->businessid, 'user_id' => $user->id, 'role' => 'Worker', 'source' => 'created']);
    assignRole($user, $bizB, systemRole('accountant'));

    // Active business A: cashier.
    $this->actingAs($user)->get(route('sales.add'))->assertOk();
    $this->actingAs($user)->get(route('expense.index'))->assertForbidden();

    // Switch to B: accountant.
    $this->actingAs($user)->get(route('dashboard.switch', $bizB->businessid))->assertRedirect(route('dashboard'));
    $user->refresh();
    expect($user->businessid)->toBe($bizB->businessid);
    $this->actingAs($user)->get(route('expense.index'))->assertOk();
    $this->actingAs($user)->get(route('sales.add'))->assertForbidden();

    expect(authorizer()->effective($user, $bizA->businessid)->roles)->toBe(['Sales Officer / Cashier'])
        ->and(authorizer()->effective($user, $bizB->businessid)->roles)->toBe(['Accountant']);
});

test('roles assigned in one business never leak into another', function () {
    [, $bizA] = ownerWithBusiness();
    [, $bizB] = ownerWithBusiness();
    $user = memberWithRole($bizA, 'business_admin');

    expect(authorizer()->effective($user, $bizB->businessid)->keys)->toBe([]);
    $this->actingAs($user)->get(route('dashboard.switch', $bizB->businessid))->assertForbidden();

    // An assignment row pointing at a business the user is not a member of grants nothing.
    assignRole($user, $bizB, systemRole('business_admin'));
    expect(authorizer()->effective($user, $bizB->businessid)->keys)->toBe([]);
});

test('a custom role of business A attached to a business B assignment grants nothing', function () {
    [, $bizA] = ownerWithBusiness();
    [, $bizB] = ownerWithBusiness();
    $user = memberWithRole($bizB, []);
    \App\Models\Rbac\BusinessRoleAssignment::create(['businessid' => $bizB->businessid, 'user_id' => $user->id,
        'role_id' => customRole($bizA, ['sales.view', 'expenses.view'])->id]);

    expect(authorizer()->effective($user, $bizB->businessid)->keys)->toBe([])
        ->and(authorizer()->effective($user, $bizB->businessid)->source)->toBe('rbac');
});
