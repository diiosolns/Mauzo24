<?php

use Illuminate\Database\Migrations\Migration;

/**
 * NEUTRALISED (Phase 1).
 *
 * Originally the Laravel skeleton migration. In Mauzo24 these framework tables
 * (users / password_reset_tokens / sessions / cache / cache_locks / jobs /
 * job_batches / failed_jobs) already exist in production, and `users` is the
 * LEGACY Mauzo users table — not Laravel's default structure. The original
 * down() dropped `users`, which would have destroyed every account.
 *
 * All of these tables are now created (only if missing) by
 * 0000_00_00_000000_create_legacy_mauzo24_schema.php with the production
 * column layout. This file is kept so existing migration records resolve.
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
