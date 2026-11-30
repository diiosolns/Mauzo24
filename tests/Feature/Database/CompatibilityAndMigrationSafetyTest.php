<?php

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\User;
use App\Services\Tenancy\BusinessIdGenerator;
use App\Services\Tenancy\MembershipBackfill;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

const LEGACY_TABLES = [
    'access_rights', 'asset', 'bank_info', 'bank_trans', 'business', 'business_cat', 'business_type',
    'cache', 'cache_locks', 'country', 'customer', 'doc', 'dropdown', 'electricity', 'electricity_expense',
    'expenses', 'failed_jobs', 'inventory', 'item_family', 'jobs', 'job_batches', 'password_reset_tokens',
    'payment', 'product', 'production', 'prod_detail', 'ratios', 'record_id', 'sessions',
    'subscription_payment', 'sysconfig', 'transactions', 'trans_detail', 'units', 'users', 'users_laravel',
    'wakala_info', 'wakala_trans',
];

test('every table from the reference dump exists with the legacy columns', function () {
    foreach (LEGACY_TABLES as $table) {
        expect(Schema::hasTable($table))->toBeTrue("missing {$table}");
    }

    expect(Schema::hasColumns('users', ['businessid', 'phone', 'username', 'password', 'role', 'expdate']))->toBeTrue()
        ->and(Schema::hasColumns('transactions', ['transid', 'amounttotal', 'amountpaid', 'type', 'category', 'transdate']))->toBeTrue()
        ->and(Schema::hasColumns('users_laravel', ['upcreated_atd_at']))->toBeTrue()          // typo preserved
        ->and(Schema::hasColumns('subscription_payment', ['expcreated_at']))->toBeTrue()
        ->and(Schema::hasColumns('trans_detail', ['material_cost', 'profit_bex']))->toBeTrue();

    // No scaffold placeholder tables
    foreach (['assets', 'businesses', 'customers', 'products', 'employees', 'tests', 'wakala_balances'] as $junk) {
        expect(Schema::hasTable($junk))->toBeFalse("unexpected placeholder table {$junk}");
    }
});

test('rolling back the neutralised and legacy migrations never drops a table', function () {
    $files = array_merge(
        glob(database_path('migrations/0000_*.php')),
        glob(database_path('migrations/0001_*.php')),
        glob(database_path('migrations/2024_10_18_*.php')),
    );
    expect($files)->not->toBeEmpty();

    foreach ($files as $file) {
        (require $file)->down();
    }

    foreach (LEGACY_TABLES as $table) {
        expect(Schema::hasTable($table))->toBeTrue("{$table} was dropped by a down() method");
    }
});

test('the legacy schema migration is idempotent', function () {
    $migration = require database_path('migrations/0000_00_00_000000_create_legacy_mauzo24_schema.php');
    $migration->up();
    $migration->up();

    expect(Schema::hasTable('transactions'))->toBeTrue();
});

test('the new Phase 1 migrations are reversible and only remove what they added', function () {
    foreach (array_reverse(glob(database_path('migrations/2026_11_30_*.php'))) as $file) {
        (require $file)->down();
    }

    expect(Schema::hasTable('business_user'))->toBeFalse()
        ->and(Schema::hasTable('audit_logs'))->toBeFalse()
        ->and(Schema::hasColumn('users', 'remember_token'))->toBeFalse()
        ->and(Schema::hasIndex('transactions', 'm24_transactions_transid'))->toBeFalse();
    foreach (LEGACY_TABLES as $table) {
        expect(Schema::hasTable($table))->toBeTrue();
    }

    foreach (glob(database_path('migrations/2026_11_30_*.php')) as $file) {
        (require $file)->up();
    }
    expect(Schema::hasTable('business_user'))->toBeTrue()->and(Schema::hasIndex('transactions', 'm24_transactions_transid'))->toBeTrue();
});

test('destructive database commands are prohibited outside the testing environment', function () {
    DB::prohibitDestructiveCommands(true);
    \App\Support\Console\GuardedRollbackCommand::prohibit(true);

    try {
        expect(Artisan::call('migrate:fresh', ['--force' => true]))->toBe(1)
            ->and(Artisan::call('db:wipe', ['--force' => true]))->toBe(1)
            ->and(Artisan::call('migrate:rollback', ['--force' => true]))->toBe(1);
        expect(Schema::hasTable('transactions'))->toBeTrue();
    } finally {
        DB::prohibitDestructiveCommands(false);
        \App\Support\Console\GuardedRollbackCommand::prohibit(false);
    }
});

test('membership backfill follows the documented trust rules', function () {
    BusinessMembership::query()->delete();

    $owner = User::factory()->create();
    $biz = Business::factory()->create(['userid' => $owner->id, 'businessid' => 'MB259001']);
    $owner->forceFill(['businessid' => 'MB259001'])->save();

    // Legacy employee (no access_rights row): trusted via home business
    $legacyWorker = User::factory()->create(['role' => 'Worker', 'businessid' => 'MB259001']);

    // Employee with access_rights in the business
    $worker = User::factory()->create(['role' => 'Worker2', 'businessid' => 'MB259001']);
    DB::table('access_rights')->insert(['businessid' => 'MB259001', 'userid' => $worker->id] + array_fill_keys(['store', 'production', 'sales', 'expenses', 'banking', 'assets', 'settings', 'dashboard', 'wakala', 'income'], 1));

    // Owner of another business pointing at MB259001 (old insecure switch): NOT trusted
    $other = User::factory()->create();
    Business::factory()->create(['userid' => $other->id, 'businessid' => 'MB259002']);
    $other->forceFill(['businessid' => 'MB259001'])->save();

    $report = (new MembershipBackfill)->run();

    $role = fn (User $u) => BusinessMembership::where('user_id', $u->id)->where('businessid', 'MB259001')->value('role');
    expect($role($owner))->toBe('Owner')
        ->and($role($legacyWorker))->toBe('Worker')
        ->and($role($worker))->toBe('Worker2')
        ->and($role($other))->toBeNull()
        ->and(collect($report['flagged'])->pluck('user_id'))->toContain($other->id);

    // Idempotent
    $again = (new MembershipBackfill)->run();
    expect($again['owner'] + $again['access_rights'] + $again['home'])->toBe(0);
});

test('business id generation avoids collisions with legacy identifiers', function () {
    $owner = User::factory()->create();
    $b = Business::factory()->create(['userid' => $owner->id, 'businessid' => 'TMP']);
    Business::factory()->create(['userid' => $owner->id, 'businessid' => 'MB25'.str_pad((string) $b->id, 4, '0', STR_PAD_LEFT)]);

    expect((new BusinessIdGenerator)->forBusiness($b))->toBe('MB25'.str_pad((string) $b->id, 4, '0', STR_PAD_LEFT).'-1');
});

test('data audit command runs read-only', function () {
    [$owner, $biz] = ownerWithBusiness();
    $before = DB::table('business')->count();

    expect(Artisan::call('mauzo:audit-data', ['--json' => true]))->toBe(0);
    expect(DB::table('business')->count())->toBe($before);
});
