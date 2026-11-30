<?php

use App\Services\Tenancy\MembershipBackfill;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * New table: explicit user <-> business membership.
 *
 * Legacy Mauzo24 had no membership model: `users.businessid` doubled as both
 * "home business" and "currently selected business", and switching simply
 * overwrote it without any ownership check. This table records which
 * businesses a user is authorised for. It keys on the existing string
 * `businessid` identifier (not business.id) to stay compatible.
 *
 * The backfill only INSERTS rows into this new table; it never modifies
 * legacy tables. down() drops only this new table.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('business_user')) {
            Schema::create('business_user', function (Blueprint $table) {
                if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                    // Match business.businessid collation to avoid "illegal mix of collations".
                    $table->charset = 'utf8mb4';
                    $table->collation = 'utf8mb4_general_ci';
                }
                $table->id();
                $table->string('businessid', 100);
                $table->integer('user_id');
                $table->string('role', 20)->default('Worker');
                $table->string('status', 20)->default('Active'); // Active, Suspended
                $table->string('source', 30)->default('created'); // owner, access_rights, home, created
                $table->timestamps();

                $table->unique(['businessid', 'user_id'], 'business_user_unique');
                $table->index('user_id', 'business_user_user_idx');
            });
        }

        (new MembershipBackfill)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('business_user');
    }
};
