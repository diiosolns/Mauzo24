<?php

use App\Models\AccessRight;
use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use App\Models\Platform\BusinessSubscription;
use App\Models\Platform\PlatformUserRole;
use App\Models\Platform\SubscriptionPlanPrice;
use App\Models\Product;
use App\Models\Rbac\BusinessRoleAssignment;
use App\Models\Rbac\Permission;
use App\Models\Rbac\Role;
use App\Models\User;
use App\Services\Payments\PaymentService;
use App\Services\Rbac\BusinessAuthorizer;
use App\Services\Subscriptions\SubscriptionService;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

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

/*
|--------------------------------------------------------------------------
| Phase 2 (platform) fixtures
|--------------------------------------------------------------------------
*/

function seedPlans(): void
{
    (new SubscriptionPlanSeeder)->run();
}

/** A platform staff account (no business) with the given platform role. */
function platformUser(string $role = 'super_admin'): User
{
    $user = User::factory()->create(['role' => 'Owner', 'businessid' => 'MB000000']);
    PlatformUserRole::create(['user_id' => $user->id, 'role' => $role]);

    return $user->fresh();
}

function planPrice(string $plan = 'standard', string $cycle = 'monthly'): SubscriptionPlanPrice
{
    return SubscriptionPlanPrice::with('plan')
        ->whereHas('plan', fn ($q) => $q->where('code', $plan))->where('billing_cycle', $cycle)->firstOrFail();
}

function subscriptions(): SubscriptionService
{
    return app(SubscriptionService::class);
}

function payments(): PaymentService
{
    return app(PaymentService::class);
}

/** Put a business on a paid, ACTIVE plan via the real flow (request → verified payment). */
function activePaidSubscription(Business $business, string $plan = 'standard', string $cycle = 'monthly', ?User $actor = null): BusinessSubscription
{
    $actor ??= platformUser('finance');
    $result = subscriptions()->requestPlan($business->businessid, planPrice($plan, $cycle), $actor);
    $payment = payments()->record([
        'businessid' => $business->businessid, 'invoice_id' => $result['invoice']->id, 'method' => 'cash',
        'amount' => $result['invoice']->amount,
    ], $actor);
    payments()->verify($payment, $actor);

    return $result['subscription']->fresh(['plan', 'price']);
}

/*
|--------------------------------------------------------------------------
| Phase 3 (RBAC) fixtures
|--------------------------------------------------------------------------
*/

function systemRole(string $key, string $scope = 'business'): Role
{
    return Role::where('scope', $scope)->whereNull('businessid')->where('key', $key)->firstOrFail();
}

/** Member of $business holding the given system role key(s) (set up directly, bypassing the UI rules). */
function memberWithRole(Business $business, string|array $roleKeys, string $position = 'Worker'): User
{
    $user = User::factory()->create(['role' => $position, 'businessid' => $business->businessid]);
    BusinessMembership::create(['businessid' => $business->businessid, 'user_id' => $user->id, 'role' => $position, 'source' => 'created']);
    foreach ((array) $roleKeys as $key) {
        BusinessRoleAssignment::create(['businessid' => $business->businessid, 'user_id' => $user->id, 'role_id' => systemRole($key)->id]);
    }

    return $user->fresh();
}

/** Custom business role with exactly these permissions. */
function customRole(Business $business, array $permissions, string $name = 'Custom'): Role
{
    $role = Role::create(['scope' => 'business', 'businessid' => $business->businessid, 'key' => 'custom_'.uniqid(),
        'name' => $name, 'is_system' => false, 'is_active' => true]);
    $role->permissions()->sync(Permission::where('scope', 'business')->whereIn('key', $permissions)->pluck('id'));

    return $role;
}

function assignRole(User $user, Business $business, Role $role): void
{
    BusinessRoleAssignment::firstOrCreate(['businessid' => $business->businessid, 'user_id' => $user->id, 'role_id' => $role->id]);
}

function authorizer(): BusinessAuthorizer
{
    $a = app(BusinessAuthorizer::class);
    $a->forget();

    return $a;
}

/*
|--------------------------------------------------------------------------
| Phase 9 (REST API) fixtures
|--------------------------------------------------------------------------
*/

/** Sign in through the API and return the plain-text Bearer token. */
function apiToken(User $user, string $deviceId = 'test-device-0001', string $password = 'api-test-pass'): string
{
    if (! Hash::check($password, (string) $user->getAuthPassword())) {
        $user->forceFill(['password' => bcrypt($password)])->save();   // a NEW password revokes existing tokens (Phase 10)
    }
    $res = test()->postJson('/api/v1/auth/login', ['phone' => $user->phone, 'password' => $password, 'device_id' => $deviceId, 'device_name' => 'Test phone', 'platform' => 'android']);
    $res->assertCreated();
    auth()->forgetGuards();

    return $res->json('data.token');
}

/** @return array<string, string> */
function bearer(string $token, array $extra = []): array
{
    return ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'] + $extra;
}

function idem(string $token, ?string $key = null, array $extra = []): array
{
    return bearer($token, ['Idempotency-Key' => $key ?? (string) Str::uuid()] + $extra);
}
