<?php

namespace App\Support\Console;

use Illuminate\Console\Prohibitable;
use Illuminate\Database\Console\Migrations\RollbackCommand;

/**
 * Laravel 11's DB::prohibitDestructiveCommands() does not cover migrate:rollback.
 * In Mauzo24 a rollback is exactly what would have executed the old scaffold
 * down() methods (DROP TABLE transactions / expenses / users ...), so it is
 * guarded by the same switch (see AppServiceProvider).
 */
class GuardedRollbackCommand extends RollbackCommand
{
    use Prohibitable;

    public function handle()
    {
        if ($this->isProhibited()) {
            return self::FAILURE;
        }

        return parent::handle();
    }
}
