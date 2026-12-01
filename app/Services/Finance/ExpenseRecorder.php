<?php

namespace App\Services\Finance;

use App\Models\Expense;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\Legacy\LegacyStatus;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Recording an expense, shared by the web form and the API (Phase 9): numbering, approval rule
 * (self-approved only when the recorder may approve expenses) and the optional account posting.
 */
class ExpenseRecorder
{
    public function __construct(private ExpenseOperations $ops, private AuditLogger $audit) {}

    public function record(string $businessid, array $data, User $user, bool $canApprove, array $auditMeta = []): Expense
    {
        $expense = DB::transaction(function () use ($businessid, $data, $user, $canApprove) {
            $expense = Expense::create([
                'businessid' => $businessid,
                'userid' => $user->id,
                'category' => $data['category'] ?? 1,
                'orderno' => TransactionNumber::PLACEHOLDER,
                'itemid' => $data['category'] ?? 1,
                'expensename' => $data['expensename'],
                'qnty' => $data['qnty'] ?? 1,
                'unit' => '',
                'amount' => $data['amount'],
                'remarks' => $data['remarks'] ?? null,
                'approval' => $canApprove ? 'Accepted' : 'Pending',
                'status' => LegacyStatus::CLOSED,
                'expdate' => Carbon::parse($data['date']),
            ]);
            TransactionNumber::assign($expense, 'orderno');
            if (! empty($data['account_id'])) {
                $this->ops->postToAccount($expense, (int) $data['account_id']);
            }

            return $expense;
        });
        $this->audit->log('expense.created', $expense, new: $expense->only(['orderno', 'expensename', 'amount', 'account_id']), meta: $auditMeta);

        return $expense;
    }
}
