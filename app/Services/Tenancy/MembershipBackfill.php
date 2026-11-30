<?php

namespace App\Services\Tenancy;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Populates `business_user` from legacy data. Idempotent (INSERT IGNORE on the
 * unique (businessid, user_id) key) and read-only towards legacy tables.
 *
 * Rules (see docs/ARCHITECTURE.md §Membership):
 *  1. business.userid owns business.businessid               -> role Owner, source owner
 *  2. every access_rights (businessid, userid) row            -> users.role, source access_rights
 *  3. users who own NO business and have no access_rights row  -> users.businessid (if that business exists),
 *     source home. These are employees created before access_rights existed.
 *  4. users who own a business but whose users.businessid points to a business
 *     they neither own nor have access_rights for are NOT trusted: the legacy
 *     switch endpoint let anyone point users.businessid anywhere. They are
 *     reported as "flagged" for manual review.
 *
 * Uses the query builder only (no Eloquent models) so it is safe inside migrations.
 */
class MembershipBackfill
{
    /**
     * @return array{owner:int, access_rights:int, home:int, flagged: array<int, array<string, mixed>>}
     */
    public function run(): array
    {
        $report = ['owner' => 0, 'access_rights' => 0, 'home' => 0, 'flagged' => []];

        if (! Schema::hasTable('business_user') || ! Schema::hasTable('business') || ! Schema::hasTable('users')) {
            return $report;
        }

        $now = now();
        $assignable = config('mauzo.assignable_business_roles', ['Owner', 'Worker', 'Worker2']);
        $normaliseRole = fn (?string $role) => in_array($role, $assignable, true) ? $role : 'Worker';

        $existingBusinessIds = DB::table('business')->pluck('businessid')->map(fn ($v) => (string) $v)->flip();

        // 1. Owners.
        foreach (DB::table('business')->select('businessid', 'userid')->orderBy('id')->get() as $b) {
            $report['owner'] += DB::table('business_user')->insertOrIgnore([
                'businessid' => $b->businessid,
                'user_id' => $b->userid,
                'role' => 'Owner',
                'status' => 'Active',
                'source' => 'owner',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $roles = DB::table('users')->pluck('role', 'id');

        // 2. Access rights.
        if (Schema::hasTable('access_rights')) {
            foreach (DB::table('access_rights')->select('businessid', 'userid')->orderBy('id')->get() as $ar) {
                if (! isset($existingBusinessIds[(string) $ar->businessid]) || ! isset($roles[$ar->userid])) {
                    continue;
                }
                $report['access_rights'] += DB::table('business_user')->insertOrIgnore([
                    'businessid' => $ar->businessid,
                    'user_id' => $ar->userid,
                    'role' => $normaliseRole($roles[$ar->userid]),
                    'status' => 'Active',
                    'source' => 'access_rights',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $owners = DB::table('business')->pluck('userid')->flip();
        $withAccessRights = Schema::hasTable('access_rights')
            ? DB::table('access_rights')->pluck('userid')->flip()
            : collect();

        foreach (DB::table('users')->select('id', 'businessid', 'role')->orderBy('id')->get() as $u) {
            $home = (string) $u->businessid;
            if (! isset($existingBusinessIds[$home])) {
                continue;
            }

            $isMember = DB::table('business_user')
                ->where('user_id', $u->id)->where('businessid', $home)->exists();
            if ($isMember) {
                continue;
            }

            if (! isset($owners[$u->id]) && ! isset($withAccessRights[$u->id])) {
                // 3. Legacy employee: trust the home business.
                $report['home'] += DB::table('business_user')->insertOrIgnore([
                    'businessid' => $home,
                    'user_id' => $u->id,
                    'role' => $normaliseRole($u->role),
                    'status' => 'Active',
                    'source' => 'home',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                continue;
            }

            // 4. Untrusted pointer.
            $report['flagged'][] = ['user_id' => $u->id, 'role' => $u->role, 'users.businessid' => $home];
        }

        return $report;
    }
}
