<?php

use App\Services\Rbac\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3 — role-based access control (additive only).
 *
 *  permissions                 catalog (scope business|platform)
 *  roles                       system templates (businessid NULL) + custom roles per business / platform
 *  permission_role             role ↔ permission
 *  business_role_assignments   user ↔ role inside one business (same user may hold different roles per business)
 *  permission_changes          history of every role/permission/assignment change
 *  rbac_managed_users          users whose access in a business is governed by RBAC (set on first
 *                              role assignment; stays when every role is revoked, so revoking never
 *                              silently restores legacy access_rights)
 *
 * Platform-level user↔role assignments keep using the Phase 2 table
 * `platform_user_roles` (its `role` column holds the role key).
 *
 * Legacy `users.role` and `access_rights` are NOT modified: employees without
 * an RBAC assignment keep their legacy access, translated into granular
 * permissions by App\Services\Rbac\LegacyPermissionMapper (config rbac.legacy_map).
 */
return new class extends Migration
{
    private function utf8(Blueprint $t): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $t->charset = 'utf8mb4';
            $t->collation = 'utf8mb4_general_ci';
        }
    }

    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('scope', 20);   // business | platform
                $t->string('key', 80);
                $t->string('module', 60);
                $t->string('label', 200);
                $t->unsignedInteger('sort_order')->default(0);
                $t->timestamps();
                $t->unique(['scope', 'key'], 'permissions_scope_key_unique');
            });
        }

        if (! Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('scope', 20);
                $t->string('businessid', 100)->nullable(); // NULL = system template / platform role
                $t->string('key', 80);
                $t->string('name', 100);
                $t->string('description', 500)->nullable();
                $t->boolean('is_system')->default(false);
                $t->boolean('is_active')->default(true);
                $t->unsignedBigInteger('copied_from_role_id')->nullable();
                $t->integer('created_by')->nullable();
                $t->timestamps();
                $t->index(['scope', 'businessid'], 'roles_scope_business_idx');
                $t->unique(['scope', 'businessid', 'key'], 'roles_scope_business_key_unique');
            });
        }

        if (! Schema::hasTable('permission_role')) {
            Schema::create('permission_role', function (Blueprint $t) {
                $t->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
                $t->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
                $t->primary(['role_id', 'permission_id']);
            });
        }

        if (! Schema::hasTable('business_role_assignments')) {
            Schema::create('business_role_assignments', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('businessid', 100);
                $t->integer('user_id');
                $t->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
                $t->integer('assigned_by')->nullable();
                $t->timestamps();
                $t->unique(['businessid', 'user_id', 'role_id'], 'bra_unique');
                $t->index(['user_id', 'businessid'], 'bra_user_business_idx');
            });
        }

        if (! Schema::hasTable('permission_changes')) {
            Schema::create('permission_changes', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('scope', 20);
                $t->string('businessid', 100)->nullable();
                $t->integer('actor_id')->nullable();
                $t->string('subject_type', 20); // role | user
                $t->unsignedBigInteger('subject_id');
                $t->string('action', 40);
                $t->string('summary', 500);
                $t->text('before')->nullable();
                $t->text('after')->nullable();
                $t->timestamp('created_at')->nullable();
                $t->index(['scope', 'businessid', 'created_at'], 'pc_scope_business_idx');
            });
        }

        if (! Schema::hasTable('rbac_managed_users')) {
            Schema::create('rbac_managed_users', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('businessid', 100);
                $t->integer('user_id');
                $t->integer('managed_by')->nullable();
                $t->timestamps();
                $t->unique(['businessid', 'user_id'], 'rmu_unique');
            });
        }

        app(PermissionCatalog::class)->sync();
    }

    public function down(): void
    {
        foreach (['rbac_managed_users', 'permission_changes', 'business_role_assignments', 'permission_role', 'roles', 'permissions'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
