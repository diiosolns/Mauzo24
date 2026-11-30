<?php

namespace App\Console\Commands;

use App\Services\Tenancy\MembershipBackfill;
use Illuminate\Console\Command;

/**
 * Idempotent: (re)applies the membership backfill rules and lists users whose
 * active-business pointer is NOT trusted (possible abuse of the old,
 * unauthenticated business switch). Only inserts into business_user.
 */
class SyncMemberships extends Command
{
    protected $signature = 'mauzo:sync-memberships';

    protected $description = 'Backfill business_user memberships from legacy data and report untrusted business pointers';

    public function handle(MembershipBackfill $backfill): int
    {
        $r = $backfill->run();

        $this->info("Inserted: owner={$r['owner']} access_rights={$r['access_rights']} home={$r['home']}");

        if ($r['flagged']) {
            $this->warn(count($r['flagged']).' user(s) point at a business they do not own and have no access_rights for.');
            $this->warn('They will be moved back to their own business on next request. Review manually:');
            $this->table(['user_id', 'role', 'users.businessid'], $r['flagged']);
        }

        return self::SUCCESS;
    }
}
