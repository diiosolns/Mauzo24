<?php

namespace App\Console\Commands;

use App\Models\Operations\RecurringExpense;
use App\Services\Finance\ExpenseOperations;
use Illuminate\Console\Command;

/**
 * Posts every due recurring expense (and catches up missed periods).
 * Scheduled daily; on cPanel add the Laravel scheduler cron:
 *   * * * * * php /home/USER/mauzo24/artisan schedule:run >> /dev/null 2>&1
 */
class PostRecurringExpenses extends Command
{
    protected $signature = 'mauzo:post-recurring-expenses {--business= : Only this businessid}';

    protected $description = 'Create the expenses for recurring expense templates that are due';

    public function handle(ExpenseOperations $ops): int
    {
        $posted = 0;
        RecurringExpense::where('is_active', true)->whereDate('next_run_date', '<=', now()->toDateString())
            ->when($this->option('business'), fn ($q, $b) => $q->where('businessid', $b))
            ->orderBy('id')->each(function (RecurringExpense $t) use ($ops, &$posted) {
                for ($guard = 0; $guard < 60; $guard++) {   // catch up, at most 60 periods per run
                    if (! $ops->postRecurring($t->fresh())) {
                        break;
                    }
                    $posted++;
                }
            });
        $this->info("Posted {$posted} recurring expense(s).");

        return self::SUCCESS;
    }
}
