<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2 — platform access & account lifecycle (additive only).
 *
 *  - platform_user_roles   : platform roles (super_admin, admin, finance, support)
 *  - users.status/...      : account suspension & login tracking (new nullable/defaulted columns)
 *  - business_status_history: activate / suspend / reactivate / archive trail
 *  - access_reset_tokens   : admin-issued one-time password reset links
 *
 * Legacy users with users.role = 'admin' keep platform access (treated as super_admin).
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
        if (! Schema::hasTable('platform_user_roles')) {
            Schema::create('platform_user_roles', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->integer('user_id');
                $t->string('role', 30);
                $t->integer('granted_by')->nullable();
                $t->timestamps();
                $t->unique(['user_id', 'role'], 'platform_user_roles_unique');
            });
        }

        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'status')) {
                $t->string('status', 20)->default('Active');
            }
            if (! Schema::hasColumn('users', 'suspended_at')) {
                $t->timestamp('suspended_at')->nullable();
            }
            if (! Schema::hasColumn('users', 'suspension_reason')) {
                $t->string('suspension_reason', 255)->nullable();
            }
            if (! Schema::hasColumn('users', 'last_login_at')) {
                $t->timestamp('last_login_at')->nullable();
            }
            if (! Schema::hasColumn('users', 'last_login_ip')) {
                $t->string('last_login_ip', 45)->nullable();
            }
        });

        if (! Schema::hasTable('business_status_history')) {
            Schema::create('business_status_history', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('businessid', 100);
                $t->string('from_status', 20)->nullable();
                $t->string('to_status', 20);
                $t->string('reason', 500)->nullable();
                $t->integer('changed_by')->nullable();
                $t->timestamp('created_at')->nullable();
                $t->index(['businessid', 'created_at'], 'bsh_business_idx');
            });
        }

        if (! Schema::hasTable('access_reset_tokens')) {
            Schema::create('access_reset_tokens', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->integer('user_id');
                $t->string('token_hash', 64)->unique();
                $t->timestamp('expires_at');
                $t->timestamp('used_at')->nullable();
                $t->integer('created_by')->nullable();
                $t->timestamps();
                $t->index('user_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('access_reset_tokens');
        Schema::dropIfExists('business_status_history');
        Schema::table('users', function (Blueprint $t) {
            foreach (['status', 'suspended_at', 'suspension_reason', 'last_login_at', 'last_login_ip'] as $c) {
                if (Schema::hasColumn('users', $c)) {
                    $t->dropColumn($c);
                }
            }
        });
        Schema::dropIfExists('platform_user_roles');
    }
};
