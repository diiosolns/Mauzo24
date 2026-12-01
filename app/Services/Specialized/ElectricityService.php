<?php

namespace App\Services\Specialized;

use App\Models\Dropdown;
use App\Models\Electricity;
use App\Models\ElectricityExpense;
use App\Models\Expense;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Finance\ExpenseOperations;
use App\Services\Finance\TransactionNumber;
use App\Support\Legacy\LegacyMoney;
use App\Support\Legacy\LegacyStatus;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Electricity (LUKU prepaid meters) on the legacy `electricity` /
 * `electricity_expense` tables. Each token purchase is also an operating
 * expense (category "Electricity"), optionally paid from an account, so it
 * appears in expenses, cash flow and the dashboard.
 */
class ElectricityService
{
    public function __construct(private ExpenseOperations $expenses, private AuditLogger $audit) {}

    public function buyToken(Electricity $meter, float $amount, float $units, User $user, ?string $token = null, ?int $accountId = null, ?string $date = null, ?string $remarks = null): ElectricityExpense
    {
        if ($amount <= 0 || $units <= 0) {
            throw new RuntimeException(__('Amount and units must be greater than zero.'));
        }

        return DB::transaction(function () use ($meter, $amount, $units, $user, $token, $accountId, $date, $remarks) {
            $meter = Electricity::where('businessid', $meter->businessid)->whereKey($meter->id)->lockForUpdate()->firstOrFail();
            $category = Dropdown::firstOrCreate(['businessid' => $meter->businessid, 'cat' => 'Reason', 'keyword' => 'Electricity'], ['userid' => $user->id, 'rate' => 100]);
            $date ??= now()->toDateString();
            $expense = Expense::create([
                'businessid' => $meter->businessid, 'userid' => $user->id, 'category' => $category->id, 'orderno' => TransactionNumber::PLACEHOLDER,
                'itemid' => $category->id, 'expensename' => 'Electricity · '.$meter->meter_name, 'qnty' => $units, 'unit' => 'kWh', 'amount' => $amount,
                'remarks' => trim('Meter '.$meter->meter_no.($token ? ' · token '.$token : '').($remarks ? ' · '.$remarks : '')),
                'approval' => 'Accepted', 'status' => LegacyStatus::CLOSED, 'expdate' => $date,
            ]);
            TransactionNumber::assign($expense, 'orderno');
            if ($accountId) {
                $this->expenses->postToAccount($expense, $accountId);
            }
            $accumulated = LegacyMoney::parse($meter->accumulative_units) + $units;
            $purchase = ElectricityExpense::create([
                'businessid' => $meter->businessid, 'userid' => $user->id, 'electricityid' => $meter->id, 'meter_no' => $meter->meter_no,
                'amount' => (string) round($amount, 2), 'unit' => (string) round($units, 2), 'accumulative_units' => (string) round($accumulated, 2),
                'remarks' => $remarks ?? '', 'status' => 'Active', 'expense_id' => $expense->id, 'token' => $token, 'purchased_at' => $date, 'account_id' => $accountId,
            ]);
            $meter->forceFill(['accumulative_units' => (string) round($accumulated, 2)])->save();
            $this->audit->log('electricity.token_bought', $purchase, new: ['meter' => $meter->meter_no, 'amount' => $amount, 'units' => $units]);

            return $purchase;
        });
    }

    /** Reverse a token purchase: its expense is reversed and units are taken off the meter total. */
    public function reverse(ElectricityExpense $purchase, User $user, string $reason): void
    {
        DB::transaction(function () use ($purchase, $user, $reason) {
            $purchase = ElectricityExpense::where('businessid', $purchase->businessid)->whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            if ($purchase->status === 'Reversed') {
                throw new RuntimeException(__('Already reversed.'));
            }
            if ($purchase->expense_id && ($expense = Expense::find($purchase->expense_id)) && $expense->status !== 'Reversed') {
                $this->expenses->reverse($expense, $user, 'Electricity token reversed: '.$reason);
            }
            $meter = Electricity::whereKey($purchase->electricityid)->lockForUpdate()->first();
            if ($meter) {
                $meter->forceFill(['accumulative_units' => (string) max(0, round(LegacyMoney::parse($meter->accumulative_units) - LegacyMoney::parse($purchase->unit), 2))])->save();
            }
            $purchase->forceFill(['status' => 'Reversed', 'remarks' => trim($purchase->remarks.' · Reversed: '.$reason)])->save();
            $this->audit->log('electricity.token_reversed', $purchase, meta: ['reason' => $reason]);
        });
    }

    /** Units bought, amount and average cost per unit per meter for a period. */
    public function summary(string $businessid, string $from, string $to): array
    {
        $rows = ElectricityExpense::where('businessid', $businessid)->where('status', 'Active')
            ->whereBetween(DB::raw('DATE(COALESCE(purchased_at, created_at))'), [$from, $to])->get()->groupBy('electricityid');
        $meters = Electricity::where('businessid', $businessid)->orderBy('meter_name')->get();

        return $meters->map(function ($m) use ($rows) {
            $list = $rows[$m->id] ?? collect();
            $amount = $list->sum(fn ($r) => LegacyMoney::parse($r->amount));
            $units = $list->sum(fn ($r) => LegacyMoney::parse($r->unit));

            return ['meter' => $m, 'purchases' => $list->count(), 'amount' => round($amount, 2), 'units' => round($units, 2),
                'cost_per_unit' => $units > 0 ? round($amount / $units, 2) : null];
        })->all();
    }
}
