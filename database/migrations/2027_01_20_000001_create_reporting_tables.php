<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Phase 7 — reporting and exports. Additive only.
 *
 *   report_exports     export history: who, which report, filters, format, status, protected file, expiry
 *   report_schedules   periodic e-mailed reports (Laravel scheduler + database queue)
 *
 * The `jobs` / `failed_jobs` tables used by the database queue already exist.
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
        if (! Schema::hasTable('report_exports')) {
            Schema::create('report_exports', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->uuid('uuid')->unique();
                $t->string('scope', 20)->default('business');   // business | platform
                $t->string('businessid', 100)->nullable();
                $t->unsignedBigInteger('user_id');
                $t->string('report_key', 60);
                $t->string('report_title', 150);
                $t->string('format', 10);                        // xlsx | pdf | csv
                $t->text('filters');                             // JSON: the exact filters used
                $t->string('status', 20)->default('queued');     // queued | running | completed | failed | expired
                $t->unsignedInteger('row_count')->nullable();
                $t->string('file_path', 255)->nullable();
                $t->unsignedBigInteger('file_size')->nullable();
                $t->text('error')->nullable();
                $t->unsignedBigInteger('schedule_id')->nullable();
                $t->unsignedInteger('download_count')->default(0);
                $t->timestamp('started_at')->nullable();
                $t->timestamp('completed_at')->nullable();
                $t->timestamp('downloaded_at')->nullable();
                $t->timestamp('expires_at')->nullable();
                $t->timestamps();
                $t->index(['businessid', 'created_at'], 'm24_repexp_biz_created');
                $t->index(['user_id', 'created_at'], 'm24_repexp_user_created');
                $t->index(['status', 'expires_at'], 'm24_repexp_status_expires');
            });
        }

        if (! Schema::hasTable('report_schedules')) {
            Schema::create('report_schedules', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('businessid', 100);
                $t->unsignedBigInteger('user_id');                // runs with this user's permissions
                $t->string('report_key', 60);
                $t->text('filters');                              // JSON; relative period (e.g. last_month) re-evaluated each run
                $t->string('format', 10)->default('xlsx');
                $t->string('frequency', 10);                      // daily | weekly | monthly
                $t->unsignedTinyInteger('day_of_week')->nullable();   // 1 = Monday … 7 = Sunday
                $t->unsignedTinyInteger('day_of_month')->nullable();  // 1 … 28
                $t->string('send_time', 5)->default('07:00');     // HH:MM, business time zone
                $t->text('recipients');                           // comma separated e-mails
                $t->boolean('is_active')->default(true);
                $t->timestamp('next_run_at')->nullable();
                $t->timestamp('last_run_at')->nullable();
                $t->string('last_status', 20)->nullable();
                $t->text('last_error')->nullable();
                $t->timestamps();
                $t->index(['is_active', 'next_run_at'], 'm24_repsch_due');
                $t->index('businessid', 'm24_repsch_biz');
            });
        }

        if (Schema::hasTable('permissions')) {
            app(\App\Services\Rbac\PermissionCatalog::class)->sync();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('report_schedules');
        Schema::dropIfExists('report_exports');
    }
};
