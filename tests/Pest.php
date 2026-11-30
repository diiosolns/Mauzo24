<?php

use App\Models\AccessRight;
use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->extend(Tests\TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(Tests\TestCase::class)->in('Unit');

/*
|--------------------------------------------------------------------------
| Mauzo24 test fixtures (legacy schema)
|--------------------------------------------------------------------------
*/

/** Owner + their business, with membership and active pointer set. */
function ownerWithBusiness(array $userAttrs = [], array $bizAttrs = []): array
{
    $user = User::factory()->create(array_merge(['role' => 'Owner'], $userAttrs));
    $business = Business::factory()->create(array_merge(['userid' => $user->id], $bizAttrs));
    BusinessMembership::create(['businessid' => $business->businessid, 'user_id' => $user->id, 'role' => 'Owner', 'source' => 'owner']);
    $user->forceFill(['businessid' => $business->businessid])->save();

    return [$user->fresh(), $business];
}

/** Employee of a business (users.businessid + access_rights + membership). */
function employeeOf(Business $business, string $role = 'Worker', int $level = 3): User
{
    $user = User::factory()->create(['role' => $role, 'businessid' => $business->businessid]);
    AccessRight::create(array_merge(
        ['businessid' => $business->businessid, 'userid' => $user->id],
        array_fill_keys(['store', 'production', 'sales', 'expenses', 'banking', 'assets', 'settings', 'dashboard', 'wakala', 'income'], $level)
    ));
    BusinessMembership::create(['businessid' => $business->businessid, 'user_id' => $user->id, 'role' => $role, 'source' => 'created']);

    return $user;
}

function productFor(Business $business, array $attrs = []): Product
{
    static $n = 0;
    $n++;

    return Product::create(array_merge([
        'barcode' => 'T'.str_pad((string) $n, 7, '0', STR_PAD_LEFT).uniqid(),
        'businessid' => $business->businessid,
        'name' => 'Product '.$n,
        'type' => 'General',
        'cat' => 'Item',
        'qnty' => 10,
        'unitprice' => 100,
        'totalprice' => 1000,
        'remarks' => '',
        'userid' => $business->userid,
        'approval' => 'Accepted',
        'status' => 'Closed',
    ], $attrs));
}

function customerFor(Business $business, string $type = 'Customer'): Customer
{
    return Customer::create([
        'businessid' => $business->businessid,
        'userid' => $business->userid,
        'name' => $type.' '.uniqid(),
        'type' => $type,
        'status' => 'Active',
    ]);
}
