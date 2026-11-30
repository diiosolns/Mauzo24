<?php

use Illuminate\Database\Migrations\Migration;

/**
 * NEUTRALISED (Phase 1).
 *
 * This was an empty scaffold stub that created a placeholder table 'electricity_expenses'
 * (id + timestamps only) and whose down() called Schema::dropIfExists('electricity_expenses').
 * Several stub names collide with real production tables (e.g. transactions,
 * expenses, bank_trans, access_rights, wakala_trans, cache_locks), so a
 * rollback would have DROPPED LIVE BUSINESS DATA, and running up() against
 * production would have failed with "table already exists".
 *
 * The real schema is now defined by 0000_00_00_000000_create_legacy_mauzo24_schema.php.
 * The file is kept (not deleted) so any existing row in the migrations table
 * still resolves to a file. Both directions are deliberate no-ops.
 */
return new class extends Migration
{
    public function up(): void
    {
        // no-op
    }

    public function down(): void
    {
        // no-op: never drop tables
    }
};
