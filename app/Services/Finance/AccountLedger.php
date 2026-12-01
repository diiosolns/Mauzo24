<?php

namespace App\Services\Finance;

use App\Models\BankInfo;
use App\Models\BankTrans;
use App\Support\Legacy\LegacyMoney;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Cash / bank / mobile-money accounts (legacy `bank_info` + `bank_trans`).
 *
 * Every money movement on an account is one bank_trans row in the legacy
 * vocabulary ('Deposite' = in, 'Withdraw' = out) so the original banking
 * screens keep working, plus Phase 5 metadata: category, reference to the
 * source document, transfer group, running balance and reversal stamp.
 * Rows are never deleted: reversal() marks the row 'Reversed' and undoes
 * its effect on the balance.
 */
class AccountLedger
{
    public const IN = 'Deposite';   // legacy spelling kept on purpose

    public const OUT = 'Withdraw';

    public function lock(string $businessid, int|string $accountId): BankInfo
    {
        return BankInfo::forBusiness($businessid)->whereKey($accountId)->lockForUpdate()->first()
            ?? throw new RuntimeException(__('Account not found in this business.'));
    }

    /**
     * @param  array{category?: string, reference_type?: string, reference_id?: string|int, remarks?: string, date?: string, transfer_group?: string, user_id?: int|null, allow_overdraft?: bool}  $opts
     */
    public function post(string $businessid, int|string $accountId, string $direction, float $amount, array $opts = []): BankTrans
    {
        if ($amount <= 0) {
            throw new RuntimeException(__('Amount must be greater than zero.'));
        }

        return $this->inTransaction(function () use ($businessid, $accountId, $direction, $amount, $opts) {
            $account = $this->lock($businessid, $accountId);
            $in = $direction === 'in';
            if (! $in && ! ($opts['allow_overdraft'] ?? false) && (float) $account->balance + 1e-9 < $amount) {
                throw new InsufficientBalance(__('Insufficient balance in :v1: :v2 available.', ['v1' => $account->accname, 'v2' => number_format((float)$account->balance,2)]));
            }
            $account->balance = LegacyMoney::round((float) $account->balance + ($in ? $amount : -$amount));
            $account->save();

            return BankTrans::create([
                'businessid' => $businessid, 'userid' => $opts['user_id'] ?? Auth::id() ?? 0, 'accid' => $account->id,
                'amount' => $amount, 'type' => $in ? self::IN : self::OUT, 'remarks' => $opts['remarks'] ?? null,
                'status' => 'Active', 'transdate' => $opts['date'] ?? now()->toDateString(),
                'category' => $opts['category'] ?? ($in ? 'deposit' : 'withdrawal'),
                'reference_type' => $opts['reference_type'] ?? null, 'reference_id' => isset($opts['reference_id']) ? (string) $opts['reference_id'] : null,
                'transfer_group' => $opts['transfer_group'] ?? null, 'balance_after' => (float) $account->balance,
            ]);
        });
    }

    /** Move money between two accounts of the same business (two linked rows). */
    public function transfer(string $businessid, int $fromId, int $toId, float $amount, ?string $remarks = null, ?string $date = null): array
    {
        if ($fromId === $toId) {
            throw new RuntimeException(__('Choose two different accounts.'));
        }

        return $this->inTransaction(function () use ($businessid, $fromId, $toId, $amount, $remarks, $date) {
            $group = 'TRF-'.now()->format('YmdHis').'-'.bin2hex(random_bytes(2));
            // Lock both accounts in id order to avoid deadlocks.
            foreach (collect([$fromId, $toId])->sort() as $id) {
                $this->lock($businessid, $id);
            }
            $out = $this->post($businessid, $fromId, 'out', $amount, ['category' => 'transfer_out', 'transfer_group' => $group, 'remarks' => $remarks, 'date' => $date]);
            $in = $this->post($businessid, $toId, 'in', $amount, ['category' => 'transfer_in', 'transfer_group' => $group, 'remarks' => $remarks, 'date' => $date]);

            return [$out, $in];
        });
    }

    /** Undo one row (and its transfer partner). The rows stay, marked Reversed. */
    public function reverse(BankTrans $trans, ?int $userId = null): void
    {
        $this->inTransaction(function () use ($trans, $userId) {
            $rows = $trans->transfer_group
                ? BankTrans::where('businessid', $trans->businessid)->where('transfer_group', $trans->transfer_group)->lockForUpdate()->get()
                : collect([BankTrans::whereKey($trans->id)->lockForUpdate()->first()]);
            foreach ($rows as $row) {
                if ($row->status === 'Reversed') {
                    continue;
                }
                if ($row->reconciliation_id) {
                    throw new RuntimeException(__('This transaction is part of a completed reconciliation and cannot be reversed.'));
                }
                $account = $this->lock($row->businessid, $row->accid);
                $wasIn = $row->type === self::IN || $row->type === 'Deposit';
                if ($wasIn && (float) $account->balance + 1e-9 < (float) $row->amount) {
                    throw new InsufficientBalance(__('Insufficient balance to reverse this deposit.'));
                }
                $account->balance = LegacyMoney::round((float) $account->balance + ($wasIn ? -(float) $row->amount : (float) $row->amount));
                $account->save();
                $row->forceFill(['status' => 'Reversed', 'reversed_by' => $userId ?? Auth::id(), 'reversed_at' => now()])->save();
            }
        });
    }

    /** Reverse every active row posted for a source document (e.g. a reversed expense). */
    public function reverseReference(string $businessid, string $refType, string|int $refId): void
    {
        BankTrans::where('businessid', $businessid)->where('reference_type', $refType)->where('reference_id', (string) $refId)
            ->where('status', 'Active')->get()->each(fn ($t) => $this->reverse($t));
    }

    /** Book balance at the end of a date: current balance minus active movements after that date. */
    public function balanceAt(BankInfo $account, string $date): float
    {
        $after = BankTrans::where('businessid', $account->businessid)->where('accid', $account->id)->where('status', 'Active')
            ->where('transdate', '>', $date)
            ->selectRaw("COALESCE(SUM(CASE WHEN type IN ('Deposite','Deposit') THEN amount ELSE -amount END), 0) AS net")->value('net');

        return round((float) $account->balance - (float) $after, 2);
    }

    private function inTransaction(callable $fn): mixed
    {
        return DB::transactionLevel() > 0 ? $fn() : DB::transaction($fn);
    }
}
