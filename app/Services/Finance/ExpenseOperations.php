<?php

namespace App\Services\Finance;

use App\Models\Expense;
use App\Models\Operations\Attachment;
use App\Models\Operations\RecurringExpense;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\Legacy\LegacyStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Expense operations (Phase 5): payment-account posting, reversal (instead of
 * deletion), recurring expenses and receipt attachments.
 */
class ExpenseOperations
{
    public function __construct(private AccountLedger $accounts, private AuditLogger $audit) {}

    /** Pay an expense from a cash / bank / mobile-money account. */
    public function postToAccount(Expense $expense, int $accountId): void
    {
        $this->accounts->post($expense->businessid, $accountId, 'out', (float) $expense->amount, [
            'category' => 'expense', 'reference_type' => 'expense', 'reference_id' => $expense->id,
            'remarks' => 'Expense '.$expense->orderno.' · '.$expense->expensename, 'date' => \Carbon\Carbon::parse($expense->expdate ?? now())->toDateString(),
        ]);
        $expense->forceFill(['account_id' => $accountId])->save();
    }

    /** Reverse an expense: the row stays (status Reversed), the money goes back to its account. */
    public function reverse(Expense $expense, User $user, string $reason): Expense
    {
        return DB::transaction(function () use ($expense, $user, $reason) {
            $expense = Expense::where('businessid', $expense->businessid)->whereKey($expense->id)->lockForUpdate()->firstOrFail();
            if ($expense->status === 'Reversed') {
                throw new RuntimeException(__('This expense has already been reversed.'));
            }
            $this->accounts->reverseReference($expense->businessid, 'expense', $expense->id);
            $old = $expense->only(['status', 'approval']);
            $expense->forceFill(['status' => 'Reversed', 'reversed_by' => $user->id, 'reversed_at' => now(), 'reversal_reason' => $reason])->save();
            $this->audit->log('expense.reversed', $expense, $old, ['status' => 'Reversed'], meta: ['reason' => $reason]);

            return $expense;
        });
    }

    /** Create the expense for one recurring template and move it to the next date. */
    public function postRecurring(RecurringExpense $template, ?User $by = null): ?Expense
    {
        return DB::transaction(function () use ($template, $by) {
            $t = RecurringExpense::whereKey($template->id)->lockForUpdate()->firstOrFail();
            if (! $t->is_active || $t->next_run_date->gt(now()->startOfDay()) || ($t->end_date && $t->next_run_date->gt($t->end_date))) {
                return null;
            }
            // Never post the same period twice.
            if (Expense::where('businessid', $t->businessid)->where('recurring_expense_id', $t->id)->whereDate('expdate', $t->next_run_date)->exists()) {
                $this->advance($t);

                return null;
            }
            $expense = Expense::create([
                'businessid' => $t->businessid, 'userid' => $by?->id ?? $t->user_id, 'category' => $t->category, 'orderno' => TransactionNumber::PLACEHOLDER,
                'itemid' => $t->category, 'expensename' => $t->expensename, 'qnty' => 1, 'unit' => '', 'amount' => $t->amount,
                'remarks' => trim('Recurring ('.$t->frequency.')'.($t->remarks ? ' · '.$t->remarks : '')), 'approval' => 'Accepted',
                'status' => LegacyStatus::CLOSED, 'expdate' => $t->next_run_date, 'recurring_expense_id' => $t->id,
            ]);
            TransactionNumber::assign($expense, 'orderno');
            if ($t->account_id) {
                $this->postToAccount($expense, (int) $t->account_id);
            }
            $this->advance($t);
            $this->audit->log('expense.recurring_posted', $expense, new: $expense->only(['orderno', 'expensename', 'amount']), businessid: $t->businessid, userId: $by?->id);

            return $expense;
        });
    }

    public function advance(RecurringExpense $t): void
    {
        $next = match ($t->frequency) {
            'weekly' => $t->next_run_date->copy()->addWeek(),
            'quarterly' => $t->next_run_date->copy()->addMonthsNoOverflow(3),
            'yearly' => $t->next_run_date->copy()->addYearNoOverflow(),
            default => $t->next_run_date->copy()->addMonthNoOverflow(),
        };
        $t->update(['next_run_date' => $next, 'last_posted_at' => now(), 'is_active' => ! ($t->end_date && $next->gt($t->end_date))]);
    }

    /** Store an uploaded receipt / document privately for a business record. */
    public function attach(string $businessid, string $type, string|int $id, UploadedFile $file, User $user): Attachment
    {
        $disk = config('operations.attachments.disk');
        $path = $file->store('attachments/'.$businessid.'/'.$type, $disk);

        return Attachment::create(['businessid' => $businessid, 'attachable_type' => $type, 'attachable_id' => (string) $id, 'disk' => $disk,
            'path' => $path, 'original_name' => mb_substr($file->getClientOriginalName(), 0, 255), 'mime' => $file->getMimeType(),
            'size' => $file->getSize(), 'user_id' => $user->id]);
    }

    public function detach(Attachment $attachment): void
    {
        Storage::disk($attachment->disk)->delete($attachment->path);
        $attachment->delete();
    }
}
