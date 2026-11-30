<?php

use App\Models\Business;
use App\Models\Platform\BusinessSubscription;
use App\Models\Platform\PlatformUserRole;
use App\Models\Platform\SubscriptionPlan;
use App\Services\Platform\PlatformAccess;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('platform-setup seeds plans idempotently and grandfathers existing businesses', function () {
    [, $a] = ownerWithBusiness();
    [, $b] = ownerWithBusiness();

    expect(Artisan::call('mauzo:platform-setup'))->toBe(0);
    expect(Artisan::call('mauzo:platform-setup'))->toBe(0);

    expect(SubscriptionPlan::count())->toBe(4)
        ->and(BusinessSubscription::count())->toBe(2)
        ->and(BusinessSubscription::where('businessid', $a->businessid)->sole()->plan->code)->toBe('legacy');
});

test('the seeder never overwrites edited prices', function () {
    seedPlans();
    planPrice('basic')->update(['price' => 99999]);
    seedPlans();

    expect((float) planPrice('basic')->price)->toBe(99999.0);
});

test('the production seeder no longer creates a test user', function () {
    Artisan::call('db:seed', ['--force' => true]);

    expect(\App\Models\User::count())->toBe(0)->and(SubscriptionPlan::count())->toBe(4);
});

test('the first platform owner can be bootstrapped from the console', function () {
    [$owner] = ownerWithBusiness();

    expect(Artisan::call('mauzo:platform-owner', ['phone' => $owner->phone]))->toBe(0)
        ->and(app(PlatformAccess::class)->isSuperAdmin($owner))->toBeTrue()
        ->and(Artisan::call('mauzo:platform-owner', ['phone' => 'nope']))->toBe(1);
});

test('the lifecycle command is scheduled daily', function () {
    $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events());

    expect($events->contains(fn ($e) => str_contains($e->command, 'mauzo:subscriptions:process')))->toBeTrue();
});

test('phase 2 migrations are additive, keep legacy data, and are reversible', function () {
    DB::table('subscription_payment')->insert(['userid' => 1, 'invoiceno' => 'KEEP', 'controlno' => '1', 'amount' => 1, 'period' => 1,
        'paymethod' => 'x', 'expcreated_at' => 'x']);
    $usersColumnsBefore = ['businessid', 'name', 'phone', 'email', 'username', 'password', 'role', 'userimg', 'online', 'expdate'];

    foreach (array_reverse(glob(database_path('migrations/2026_12_01_*.php'))) as $file) {
        (require $file)->down();
    }
    foreach (['platform_user_roles', 'subscription_plans', 'business_subscriptions', 'payment_transactions', 'notifications', 'platform_settings'] as $t) {
        expect(Schema::hasTable($t))->toBeFalse();
    }
    expect(Schema::hasColumn('users', 'status'))->toBeFalse()
        ->and(Schema::hasColumns('users', $usersColumnsBefore))->toBeTrue()
        ->and(DB::table('subscription_payment')->where('invoiceno', 'KEEP')->exists())->toBeTrue();

    foreach (glob(database_path('migrations/2026_12_01_*.php')) as $file) {
        (require $file)->up();
        (require $file)->up(); // idempotent
    }
    expect(Schema::hasTable('business_subscriptions'))->toBeTrue()->and(Schema::hasColumn('users', 'status'))->toBeTrue()
        ->and(DB::table('subscription_payment')->where('invoiceno', 'KEEP')->exists())->toBeTrue();

    // MySQL/MariaDB DDL implicitly commits the RefreshDatabase transaction: clean up explicitly.
    DB::table('subscription_payment')->where('invoiceno', 'KEEP')->delete();
});

test('existing users default to Active after the migration', function () {
    [$owner] = ownerWithBusiness();

    expect($owner->fresh()->status)->toBe('Active');
});
