<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2 — notifications, preferences, announcements, platform settings.
 * `notifications` uses Laravel's standard database-notification structure.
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
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $t) {
                $this->utf8($t);
                $t->uuid('id')->primary();
                $t->string('type');
                $t->string('notifiable_type');
                $t->unsignedBigInteger('notifiable_id');
                $t->text('data');
                $t->timestamp('read_at')->nullable();
                $t->timestamps();
                $t->index(['notifiable_type', 'notifiable_id'], 'notifications_notifiable_idx');
            });
        }

        if (! Schema::hasTable('notification_preferences')) {
            Schema::create('notification_preferences', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->integer('user_id');
                $t->string('notification_key', 60);
                $t->boolean('via_database')->default(true);
                $t->boolean('via_mail')->default(true);
                $t->timestamps();
                $t->unique(['user_id', 'notification_key'], 'notif_pref_unique');
            });
        }

        if (! Schema::hasTable('platform_announcements')) {
            Schema::create('platform_announcements', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('title', 200);
                $t->text('body');
                $t->string('audience', 20)->default('all'); // all, owners, admins
                $t->string('level', 20)->default('info');   // info, warning, critical
                $t->integer('recipients_count')->default(0);
                $t->integer('created_by')->nullable();
                $t->timestamp('sent_at')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('platform_settings')) {
            Schema::create('platform_settings', function (Blueprint $t) {
                $this->utf8($t);
                $t->id();
                $t->string('key', 100)->unique();
                $t->text('value')->nullable();
                $t->integer('updated_by')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (['platform_settings', 'platform_announcements', 'notification_preferences', 'notifications'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
