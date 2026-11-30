<?php

namespace App\Console\Commands;

use App\Models\Platform\PlatformUserRole;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Platform\PlatformAccess;
use Illuminate\Console\Command;

/**
 * Bootstrap the first platform owner from the server (cPanel Terminal / SSH).
 * Afterwards, roles are managed in Platform → Users by a platform owner.
 */
class GrantPlatformOwner extends Command
{
    protected $signature = 'mauzo:platform-owner {phone : Phone number of an existing user} {--role=super_admin}';

    protected $description = 'Grant a platform role (default: platform owner) to an existing user';

    public function handle(PlatformAccess $access, AuditLogger $audit): int
    {
        $role = $this->option('role');
        if (! array_key_exists($role, config('platform.roles'))) {
            $this->error('Unknown role. Valid: '.implode(', ', array_keys(config('platform.roles'))));

            return self::FAILURE;
        }
        $user = User::where('phone', $this->argument('phone'))->orderBy('id')->first();
        if (! $user) {
            $this->error('No user with that phone number.');

            return self::FAILURE;
        }

        PlatformUserRole::firstOrCreate(['user_id' => $user->id, 'role' => $role]);
        $access->forget($user);
        $audit->log('platform.role_granted', $user, new: ['role' => $role], meta: ['via' => 'console'], businessid: '', userId: null);
        $this->info("Granted {$role} to {$user->name} ({$user->phone}).");

        return self::SUCCESS;
    }
}
