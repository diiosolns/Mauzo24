<?php

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessMembership;

test('an owner can switch between their own businesses', function () {
    [$owner, $first] = ownerWithBusiness();
    $second = Business::factory()->create(['userid' => $owner->id]);

    $this->actingAs($owner)->get(route('dashboard.switch', $second->businessid))
        ->assertRedirect(route('dashboard'));

    expect($owner->fresh()->businessid)->toBe($second->businessid)
        ->and(session('business.businessid'))->toBe($second->businessid)
        ->and(AuditLog::where('event', 'business.switched')->exists())->toBeTrue();
});

test('switching also works via POST', function () {
    [$owner] = ownerWithBusiness();
    $second = Business::factory()->create(['userid' => $owner->id]);

    $this->actingAs($owner)->post(route('dashboard.switch', $second->businessid))->assertRedirect();
    expect($owner->fresh()->businessid)->toBe($second->businessid);
});

test('a member (non-owner) can switch into a business they belong to', function () {
    [$owner, $home] = ownerWithBusiness();
    [, $other] = ownerWithBusiness();
    BusinessMembership::create(['businessid' => $other->businessid, 'user_id' => $owner->id, 'role' => 'Worker']);

    $this->actingAs($owner)->get(route('dashboard.switch', $other->businessid))->assertRedirect();
    expect($owner->fresh()->businessid)->toBe($other->businessid);
});

test('users cannot switch into a business they do not own or belong to', function () {
    [$attacker, $own] = ownerWithBusiness();
    [, $victim] = ownerWithBusiness();

    $this->actingAs($attacker)->get(route('dashboard.switch', $victim->businessid))->assertForbidden();

    expect($attacker->fresh()->businessid)->toBe($own->businessid)
        ->and(AuditLog::where('event', 'business.switch_denied')->where('user_id', $attacker->id)->exists())->toBeTrue();
});

test('suspended memberships do not grant access', function () {
    [$user] = ownerWithBusiness();
    [, $other] = ownerWithBusiness();
    BusinessMembership::create(['businessid' => $other->businessid, 'user_id' => $user->id, 'role' => 'Worker', 'status' => 'Suspended']);

    $this->actingAs($user)->get(route('dashboard.switch', $other->businessid))->assertForbidden();
});

test('workers cannot switch themselves into another business', function () {
    [, $employer] = ownerWithBusiness();
    [, $other] = ownerWithBusiness();
    $worker = employeeOf($employer);

    $this->actingAs($worker)->get(route('dashboard.switch', $other->businessid))->assertForbidden();
    expect($worker->fresh()->businessid)->toBe($employer->businessid);
});

test('a user with no authorised business gets 403 on tenant pages', function () {
    $orphan = \App\Models\User::factory()->create(['businessid' => 'MB000000', 'role' => 'Worker']);

    $this->actingAs($orphan)->get('/sales')->assertForbidden();
});
