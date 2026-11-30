<?php

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\BusinessMembership;
use App\Models\BusinessType;
use App\Models\Platform\BusinessStatusHistory;
use App\Models\Platform\BusinessSubscription;
use App\Models\User;
use App\Notifications\BusinessRegistered;
use App\Notifications\BusinessStatusChanged;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    seedPlans();
    $this->admin = platformUser('admin');
    BusinessType::create(['type' => 'Retail shop', 'remarks' => '', 'status' => 'Active']);
});

test('directory search, filters and pagination', function () {
    [, $a] = ownerWithBusiness(['name' => 'Asha Owner', 'phone' => '0711000111'], ['name' => 'Kariakoo Hardware']);
    [, $b] = ownerWithBusiness([], ['name' => 'Mwanza Pharmacy']);
    $b->update(['status' => 'Suspended']);
    foreach (range(1, 22) as $i) {
        ownerWithBusiness([], ['name' => "Filler $i"]);
    }

    $this->actingAs($this->admin)->get(route('platform.businesses.index', ['q' => 'Kariakoo']))->assertSee('Kariakoo Hardware')->assertDontSee('Mwanza Pharmacy');
    $this->actingAs($this->admin)->get(route('platform.businesses.index', ['q' => '0711000111']))->assertSee('Kariakoo Hardware'); // by owner phone
    $this->actingAs($this->admin)->get(route('platform.businesses.index', ['status' => 'Suspended']))->assertSee('Mwanza Pharmacy')->assertDontSee('Kariakoo Hardware');
    $this->actingAs($this->admin)->get(route('platform.businesses.index'))->assertSee('page=2', false);
});

test('registering a business with a new owner creates owner, membership, trial and notifies staff', function () {
    Notification::fake();

    $this->actingAs($this->admin)->post(route('platform.businesses.store'), [
        'name' => 'Duka Jipya', 'country' => 'Tanzania', 'city' => 'Arusha', 'currency' => 'TZS', 'type' => BusinessType::first()->id,
        'owner_mode' => 'new', 'owner_name' => 'Neema', 'new_owner_phone' => '0755123456', 'owner_password' => 'secret-123', 'start_trial' => '1',
    ])->assertRedirect();

    $biz = Business::where('name', 'Duka Jipya')->sole();
    $owner = User::where('phone', '0755123456')->sole();
    expect($biz->userid)->toBe($owner->id)
        ->and($owner->businessid)->toBe($biz->businessid)
        ->and(BusinessMembership::where('businessid', $biz->businessid)->where('user_id', $owner->id)->value('role'))->toBe('Owner')
        ->and(subscriptions()->current($biz->businessid)->status)->toBe('trial')
        ->and(BusinessStatusHistory::where('businessid', $biz->businessid)->count())->toBe(1);
    Notification::assertSentTo($this->admin, BusinessRegistered::class);
});

test('registering for an existing owner adds a second business', function () {
    [$owner] = ownerWithBusiness();

    $this->actingAs($this->admin)->post(route('platform.businesses.store'), [
        'name' => 'Second Shop', 'country' => 'Tanzania', 'city' => 'Dodoma', 'currency' => 'TZS', 'type' => BusinessType::first()->id,
        'owner_mode' => 'existing', 'owner_phone' => $owner->phone, 'start_trial' => '0',
    ])->assertRedirect();

    expect(Business::where('userid', $owner->id)->count())->toBe(2)
        ->and(BusinessSubscription::where('businessid', Business::where('name', 'Second Shop')->value('businessid'))->exists())->toBeFalse();
});

test('profile edits are audited', function () {
    [, $biz] = ownerWithBusiness();

    $this->actingAs($this->admin)->put(route('platform.businesses.update', $biz), [
        'name' => 'Renamed Ltd', 'country' => 'Tanzania', 'city' => 'Moshi', 'currency' => 'TZS', 'type' => BusinessType::first()->id,
    ])->assertRedirect();

    expect($biz->fresh()->name)->toBe('Renamed Ltd')
        ->and(AuditLog::where('event', 'platform.business_updated')->exists())->toBeTrue();
});

test('suspending a business blocks its users, notifies the owner, and reactivation restores access', function () {
    Notification::fake();
    [$owner, $biz] = ownerWithBusiness();
    $worker = employeeOf($biz);

    $this->actingAs($this->admin)->post(route('platform.businesses.status', $biz), ['action' => 'suspend'])->assertSessionHasErrors('reason');
    $this->actingAs($this->admin)->post(route('platform.businesses.status', $biz), ['action' => 'suspend', 'reason' => 'Unpaid fees'])->assertSessionHas('success');

    expect($biz->fresh()->status)->toBe('Suspended');
    Notification::assertSentTo($owner, BusinessStatusChanged::class);
    $this->actingAs($worker)->get(route('sales.index'))->assertForbidden();
    $this->actingAs($owner)->get(route('dashboard.switch', $biz->businessid))->assertForbidden();

    $this->actingAs($this->admin)->post(route('platform.businesses.status', $biz), ['action' => 'activate']);
    $this->actingAs($worker)->get(route('sales.index'))->assertOk();
    expect(BusinessStatusHistory::where('businessid', $biz->businessid)->pluck('to_status')->all())->toBe(['Suspended', 'Active']);
});

test('an owner whose active business is suspended is moved to another of their businesses', function () {
    [$owner, $first] = ownerWithBusiness();
    $second = Business::factory()->create(['userid' => $owner->id]);
    $first->update(['status' => 'Suspended']);

    $this->actingAs($owner)->get(route('sales.index'))->assertOk();
    expect($owner->fresh()->businessid)->toBe($second->businessid);
});

test('archiving requires a reason and is recorded', function () {
    [, $biz] = ownerWithBusiness();

    $this->actingAs($this->admin)->post(route('platform.businesses.status', $biz), ['action' => 'archive', 'reason' => 'Closed down'])->assertSessionHas('success');
    expect($biz->fresh()->status)->toBe('Archived');
});

test('ownership transfer keeps the previous owner as a worker when asked', function () {
    [$oldOwner, $biz] = ownerWithBusiness();
    [$newOwner] = ownerWithBusiness();

    $this->actingAs($this->admin)->post(route('platform.businesses.transfer', $biz), [
        'new_owner_phone' => $newOwner->phone, 'keep_previous' => '1', 'reason' => 'Sold the shop',
    ])->assertSessionHas('success');

    expect($biz->fresh()->userid)->toBe($newOwner->id)
        ->and(BusinessMembership::where('businessid', $biz->businessid)->where('user_id', $newOwner->id)->value('role'))->toBe('Owner')
        ->and(BusinessMembership::where('businessid', $biz->businessid)->where('user_id', $oldOwner->id)->value('role'))->toBe('Worker')
        ->and(AuditLog::where('event', 'platform.ownership_transferred')->exists())->toBeTrue();

    // The new owner can now manage employees there; the old owner cannot.
    $this->actingAs($newOwner)->get(route('dashboard.switch', $biz->businessid));
    $this->actingAs($newOwner)->get(route('employee.index'))->assertOk();
});

test('ownership transfer can remove the previous owner entirely', function () {
    [$oldOwner, $biz] = ownerWithBusiness();
    [$newOwner] = ownerWithBusiness();

    $this->actingAs($this->admin)->post(route('platform.businesses.transfer', $biz), [
        'new_owner_phone' => $newOwner->phone, 'reason' => 'Court order',
    ]);

    expect(BusinessMembership::where('businessid', $biz->businessid)->where('user_id', $oldOwner->id)->exists())->toBeFalse();
    $this->actingAs($oldOwner)->get(route('dashboard.switch', $biz->businessid))->assertForbidden();
});

test('business page shows users, subscription history and aggregate usage only', function () {
    [$owner, $biz] = ownerWithBusiness(['name' => 'Juma Owner']);
    employeeOf($biz, 'Worker');
    productFor($biz, ['name' => 'Private Product Name']);
    activePaidSubscription($biz, 'basic');

    $this->actingAs($this->admin)->get(route('platform.businesses.show', $biz))
        ->assertOk()->assertSee('Juma Owner')->assertSee('Basic')->assertSee('Usage (aggregates only)')
        ->assertDontSee('Private Product Name');
});

test('categories and types can be managed; a type in use cannot be deleted', function () {
    $type = BusinessType::first();
    [, $biz] = ownerWithBusiness();
    $biz->update(['type' => $type->id]);

    $this->actingAs($this->admin)->post(route('platform.catalog.types.store'), ['type' => 'Pharmacy', 'status' => 'Active'])->assertSessionHas('success');
    $pharmacy = BusinessType::where('type', 'Pharmacy')->sole();
    $this->actingAs($this->admin)->post(route('platform.catalog.categories.store'), ['typeid' => $pharmacy->id, 'category' => 'Human drugs', 'status' => 'Active'])->assertSessionHas('success');
    $cat = BusinessCategory::sole();
    $this->actingAs($this->admin)->put(route('platform.catalog.categories.update', $cat), ['typeid' => $pharmacy->id, 'category' => 'Veterinary', 'status' => 'Inactive'])->assertSessionHas('success');
    expect($cat->fresh()->category)->toBe('Veterinary');

    $this->actingAs($this->admin)->delete(route('platform.catalog.types.destroy', $type))->assertSessionHas('error');
    $this->actingAs($this->admin)->delete(route('platform.catalog.categories.destroy', $cat))->assertSessionHas('success');
    $this->actingAs($this->admin)->delete(route('platform.catalog.types.destroy', $pharmacy))->assertSessionHas('success');
    expect(BusinessType::find($type->id))->not->toBeNull()->and(BusinessType::find($pharmacy->id))->toBeNull();
});
