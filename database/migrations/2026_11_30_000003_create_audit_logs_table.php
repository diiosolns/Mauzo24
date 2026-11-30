<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * New table: append-only audit trail for sensitive operations
 * (authentication, business switching, financial writes, employee/role changes).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('audit_logs')) {
            return;
        }

        Schema::create('audit_logs', function (Blueprint $table) {
            if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_general_ci';
            }
            $table->id();
            $table->string('businessid', 100)->nullable();
            $table->integer('user_id')->nullable();
            $table->string('event', 100);
            $table->string('auditable_type', 150)->nullable();
            $table->string('auditable_id', 100)->nullable();
            $table->text('old_values')->nullable();
            $table->text('new_values')->nullable();
            $table->text('meta')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['businessid', 'created_at'], 'audit_logs_business_idx');
            $table->index(['user_id', 'created_at'], 'audit_logs_user_idx');
            $table->index('event', 'audit_logs_event_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
