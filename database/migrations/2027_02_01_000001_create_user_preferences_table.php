<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Phase 8 — per-user interface preferences (language, theme, timezone, date
 * and number format). Additive: the users table is not changed. Guests keep
 * their language in the session. Notification preferences stay in the
 * Phase 2 notification_preferences table.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_preferences')) {
            Schema::create('user_preferences', function (Blueprint $t) {
                if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                    $t->charset = 'utf8mb4';
                    $t->collation = 'utf8mb4_general_ci';
                }
                $t->id();
                $t->unsignedBigInteger('user_id')->unique();
                $t->string('locale', 5)->nullable();          // sw | en
                $t->string('theme', 10)->nullable();          // auto | light | dark
                $t->string('timezone', 64)->nullable();       // IANA, default Africa/Dar_es_Salaam
                $t->string('date_format', 20)->nullable();    // key of config('preferences.date_formats')
                $t->string('number_format', 20)->nullable();  // key of config('preferences.number_formats')
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_preferences');
    }
};
