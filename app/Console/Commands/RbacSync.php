<?php

namespace App\Console\Commands;

use App\Services\Rbac\PermissionCatalog;
use Illuminate\Console\Command;

class RbacSync extends Command
{
    protected $signature = 'mauzo:rbac-sync';

    protected $description = 'Sync permissions and system roles from config/rbac.php (idempotent; custom roles untouched)';

    public function handle(PermissionCatalog $catalog): int
    {
        $catalog->sync();
        $this->info('Permission catalog and system roles are in sync.');

        return self::SUCCESS;
    }
}
