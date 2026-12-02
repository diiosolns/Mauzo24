<?php

use App\Services\Rbac\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Marketing site — messages sent from the public contact form (/contactus).
 * Additive only: one new table, plus the new platform permission messages.manage.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('contact_messages')) {
            Schema::create('contact_messages', function (Blueprint $t) {
                if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                    $t->charset = 'utf8mb4';
                    $t->collation = 'utf8mb4_general_ci';
                }
                $t->id();
                $t->string('name', 120);
                $t->string('phone', 30)->nullable();
                $t->string('email', 190)->nullable();
                $t->string('business_name', 150)->nullable();
                $t->string('subject', 30)->default('other');
                $t->text('message');
                $t->string('locale', 5)->nullable();
                $t->string('ip', 45)->nullable();
                $t->string('user_agent', 255)->nullable();
                $t->string('status', 20)->default('new');            // new | handled
                $t->unsignedBigInteger('handled_by')->nullable();
                $t->timestamp('handled_at')->nullable();
                $t->text('notes')->nullable();                         // internal follow-up notes
                $t->timestamps();
                $t->index(['status', 'created_at'], 'm24_contact_status');
            });
        }

        if (Schema::hasTable('permissions')) {
            app(PermissionCatalog::class)->sync();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
