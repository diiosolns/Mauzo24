<?php

use App\Models\AccessRight;
use App\Models\BusinessMembership;
use App\Models\Rbac\BusinessRoleAssignment;
use App\Models\Rbac\Permission;
use App\Models\Rbac\Role;
use App\Services\Rbac\EffectivePermissions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('the migration syncs the permission catalog and system roles', function () {
    expect(Permission::where('scope', 'business')->count())->toBe(count(app(\App\Services\Rbac\PermissionCatalog::class)->keys('business')))
        ->and(Role::where('scope', 'business')->whereNull('businessid')->where('is_system', true)->pluck('key')->sort()->values()->all())
        ->toBe(['accountant', 'business_admin', 'business_owner', 'cashier', 'inventory_officer', 'manager', 'purchasing_officer', 'read_only'])
        ->and(Role::where('scope', 'platform')->where('is_system', true)->pluck('name')->sort()->values()->all())
        ->toBe(['Finance Officer', 'Platform Administrator', 'Platform Owner', 'Read Only Auditor', 'Support Officer']);

    expect(systemRole('cashier')->permissionKeys())->toBe(['customers.manage', 'dashboard.view', 'documents.create', 'documents.issue', 'documents.send', 'documents.view', 'inventory.view', 'receipts.manage', 'receivables.manage', 'sales.create', 'sales.view'])
        ->and(systemRole('read_only')->permissionKeys())->each->toMatch('/\.view$/')
        ->and(systemRole('business_admin')->permissionKeys())->toContain('roles.manage');
});

test('rbac-sync is idempotent and repairs tampered system roles', function () {
    systemRole('cashier')->permissions()->detach();
    Artisan::call('mauzo:rbac-sync');
    Artisan::call('mauzo:rbac-sync');

    expect(systemRole('cashier')->permissionKeys())->toContain('sales.create')
        ->and(Role::where('scope', 'business')->whereNull('businessid')->count())->toBe(8);
});

test('owners always hold every permission', function () {
    [$owner, $biz] = ownerWithBusiness();
    $eff = authorizer()->effective($owner, $biz->businessid);

    expect($eff->source)->toBe(EffectivePermissions::OWNER)->and($eff->has('roles.manage'))->toBeTrue()->and($eff->has('banking.accounts.manage'))->toBeTrue();
});

test('legacy access levels map to granular permissions', function () {
    [, $biz] = ownerWithBusiness();
    $worker = employeeOf($biz, 'Worker', level: 1);
    AccessRight::where('userid', $worker->id)->update(['sales' => 2, 'expenses' => 3, 'banking' => 0, 'store' => 1]);

    $eff = authorizer()->effective($worker, $biz->businessid);
    expect($eff->source)->toBe('legacy')
        ->and($eff->has('sales.view'))->toBeTrue()->and($eff->has('sales.create'))->toBeTrue()->and($eff->has('sales.delete'))->toBeFalse()
        ->and($eff->has('expenses.approve'))->toBeTrue()
        ->and($eff->has('banking.view'))->toBeFalse()
        ->and($eff->has('inventory.view'))->toBeTrue()->and($eff->has('inventory.adjust'))->toBeFalse()
        ->and($eff->has('users.manage'))->toBeFalse()
        ->and($eff->legacyLevels['expenses'])->toBe(3);
});

test('legacy employees without an access_rights row keep full module access but no administration', function () {
    [, $biz] = ownerWithBusiness();
    $worker = \App\Models\User::factory()->create(['role' => 'Worker', 'businessid' => $biz->businessid]);
    BusinessMembership::create(['businessid' => $biz->businessid, 'user_id' => $worker->id, 'role' => 'Worker']);

    $eff = authorizer()->effective($worker, $biz->businessid);
    expect($eff->has('sales.delete'))->toBeTrue()->and($eff->has('wakala.agents.manage'))->toBeTrue()
        ->and($eff->has('users.manage'))->toBeFalse()->and($eff->has('roles.manage'))->toBeFalse();
});

test('legacy co-owner position maps to Business Administrator', function () {
    [, $biz] = ownerWithBusiness();
    $coOwner = employeeOf($biz, 'Owner', level: 1);

    expect(authorizer()->effective($coOwner, $biz->businessid)->has('roles.manage'))->toBeTrue();
    $this->actingAs($coOwner)->get(route('employee.index'))->assertOk();
});

test('legacy audit mode allows module actions but always enforces administration', function () {
    [, $biz] = ownerWithBusiness();
    $viewOnly = employeeOf($biz, 'Worker', level: 1);

    $this->actingAs($viewOnly)->get(route('sales.add'))->assertOk();          // would-deny, audited
    $this->actingAs($viewOnly)->get(route('employee.index'))->assertForbidden(); // strict
    $this->actingAs($viewOnly)->get(route('billing.index'))->assertForbidden();  // strict
    expect(\App\Models\AuditLog::where('event', 'authz.permission_would_deny')->exists())->toBeTrue();

    config(['mauzo.enforce_access_rights' => true]);
    $this->actingAs($viewOnly)->get(route('sales.add'))->assertForbidden();
    $this->actingAs($viewOnly)->get(route('sales.index'))->assertOk();
});

test('an RBAC assignment replaces legacy access and is always enforced', function () {
    [, $biz] = ownerWithBusiness();
    $worker = employeeOf($biz, 'Worker', level: 3); // legacy full access
    assignRole($worker, $biz, systemRole('cashier'));

    $this->actingAs($worker)->get(route('sales.add'))->assertOk();
    $this->actingAs($worker)->get(route('expense.index'))->assertForbidden();
    $this->actingAs($worker)->get(route('banking.index'))->assertForbidden();
    expect(authorizer()->effective($worker, $biz->businessid)->source)->toBe('rbac');
});

test('disabling the only assigned role removes access instead of restoring legacy rights', function () {
    [, $biz] = ownerWithBusiness();
    $worker = employeeOf($biz, 'Worker', level: 3);
    $role = customRole($biz, ['sales.view', 'dashboard.view']);
    assignRole($worker, $biz, $role);
    $role->update(['is_active' => false]);

    expect(authorizer()->effective($worker, $biz->businessid)->keys)->toBe([]);
    $this->actingAs($worker)->get(route('sales.index'))->assertForbidden();
});

test('legacy conversion command creates editable roles with identical permissions', function () {
    [, $biz] = ownerWithBusiness();
    $a = employeeOf($biz, 'Worker', level: 1);
    $b = employeeOf($biz, 'Worker', level: 1);
    $c = employeeOf($biz, 'Worker2', level: 3);
    $before = [$a->id => authorizer()->effective($a, $biz->businessid)->keys, $c->id => authorizer()->effective($c, $biz->businessid)->keys];

    Artisan::call('mauzo:rbac-convert-legacy', ['--dry-run' => true]);
    expect(BusinessRoleAssignment::count())->toBe(0);

    Artisan::call('mauzo:rbac-convert-legacy');
    $after = fn ($u) => collect(authorizer()->effective($u, $biz->businessid)->keys)->sort()->values()->all();
    expect(Role::where('businessid', $biz->businessid)->count())->toBe(2) // a & b share one role
        ->and($after($a))->toBe(collect($before[$a->id])->sort()->values()->all())
        ->and($after($c))->toBe(collect($before[$c->id])->sort()->values()->all())
        ->and(authorizer()->effective($a, $biz->businessid)->source)->toBe('rbac')
        ->and(AccessRight::where('userid', $a->id)->exists())->toBeTrue(); // legacy data untouched
});

test('the RBAC migration is additive and reversible; legacy columns survive', function () {
    [, $biz] = ownerWithBusiness();
    employeeOf($biz, 'Worker', level: 2);
    $file = database_path('migrations/2026_12_15_000001_create_rbac_tables.php');

    (require $file)->down();
    expect(Schema::hasTable('roles'))->toBeFalse()
        ->and(Schema::hasColumns('access_rights', ['businessid', 'userid', 'store', 'sales', 'expenses', 'banking', 'assets', 'settings', 'dashboard', 'wakala', 'income']))->toBeTrue()
        ->and(Schema::hasColumn('users', 'role'))->toBeTrue()
        ->and(DB::table('access_rights')->count())->toBe(1);

    (require $file)->up();
    (require $file)->up();
    expect(Role::where('is_system', true)->count())->toBe(13);

    // MySQL/MariaDB DDL implicitly commits the RefreshDatabase transaction: remove this test's rows explicitly.
    $ids = DB::table('business_user')->where('businessid', $biz->businessid)->pluck('user_id')->push($biz->userid)->unique()->all();
    DB::table('access_rights')->where('businessid', $biz->businessid)->delete();
    DB::table('business_user')->where('businessid', $biz->businessid)->delete();
    DB::table('audit_logs')->where('businessid', $biz->businessid)->delete();
    DB::table('business')->where('businessid', $biz->businessid)->delete();
    DB::table('users')->whereIn('id', $ids)->delete();
});
