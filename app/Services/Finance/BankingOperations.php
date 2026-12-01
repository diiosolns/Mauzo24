<?php

namespace App\Services\Finance;

use App\Models\BankInfo;
use App\Models\BankTrans;
use App\Models\Operations\AccountReconciliation;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Cash, bank and mobile-money accounts (Phase 5): account kinds and opening
 * balances, reconciliation against statements, and cash-flow reporting.
 * Platform subscription payments are a separate ledger (payment_transactions)
 * and never appear here.
 */
class BankingOperations
{
    public function __construct(private AccountLedger $ledger, private AuditLogger $audit) {}

    /** Create an account; a non-zero opening balance is posted as its first movement. */
    public function openAccount(string $businessid, array $data, User $user): BankInfo
    {
        return DB::transaction(function () use ($businessid, $data, $user) {
            $opening = round((float) ($data['opening_balance'] ?? 0), 2);
            $account = BankInfo::create([
                'businessid' => $businessid, 'userid' => $user->id, 'bank' => $data['bank'], 'accno' => $data['accno'], 'accname' => $data['accname'],
                'balance' => 0, 'acctype' => $data['acctype'] ?? (config('operations.account_kinds')[$data['kind']] ?? 'Account'), 'remarks' => $data['remarks'] ?? null,
                'status' => 'Active', 'kind' => $data['kind'], 'opening_balance' => $opening, 'opening_date' => $data['opening_date'] ?? now()->toDateString(),
            ]);
            if ($opening > 0) {
                $this->ledger->post($businessid, $account->id, 'in', $opening, ['category' => 'opening', 'remarks' => 'Opening balance',
                    'date' => $account->opening_date->toDateString(), 'reference_type' => 'opening', 'reference_id' => $account->id]);
            }
            $this->audit->log('account.opened', $account, new: $account->only(['bank', 'accname', 'kind', 'opening_balance']));

            return $account->fresh();
        });
    }

    /**
     * Reconcile an account at a statement date: compares the statement balance
     * with the book balance at that date and locks the active movements up to
     * that date (they can no longer be reversed).
     */
    public function reconcile(BankInfo $account, string $statementDate, float $statementBalance, User $user, ?string $notes = null): AccountReconciliation
    {
        return DB::transaction(function () use ($account, $statementDate, $statementBalance, $user, $notes) {
            $book = $this->ledger->balanceAt($account->fresh(), $statementDate);
            $rec = AccountReconciliation::create([
                'businessid' => $account->businessid, 'account_id' => $account->id, 'statement_date' => $statementDate,
                'statement_balance' => round($statementBalance, 2), 'book_balance' => $book, 'difference' => round($statementBalance - $book, 2),
                'status' => abs($statementBalance - $book) < 0.005 ? 'balanced' : 'difference', 'notes' => $notes, 'user_id' => $user->id,
            ]);
            BankTrans::where('businessid', $account->businessid)->where('accid', $account->id)->where('status', 'Active')
                ->whereNull('reconciliation_id')->where('transdate', '<=', $statementDate)->update(['reconciliation_id' => $rec->id]);
            $this->audit->log('account.reconciled', $rec, new: $rec->only(['statement_date', 'statement_balance', 'book_balance', 'difference']));

            return $rec;
        });
    }

    /**
     * Money in / out per account and category for a period.
     *
     * @return array{accounts: array, categories: array, inflow: float, outflow: float, net: float, opening: float, closing: float}
     */
    public function cashFlow(string $businessid, string $from, string $to): array
    {
        $accounts = BankInfo::where('businessid', $businessid)->orderBy('accname')->get();
        $rows = BankTrans::where('businessid', $businessid)->where('status', 'Active')->whereBetween(DB::raw('DATE(transdate)'), [$from, $to])
            ->selectRaw("accid, COALESCE(category, '') AS category, SUM(CASE WHEN type IN ('Deposite','Deposit') THEN amount ELSE 0 END) AS inflow,
                SUM(CASE WHEN type IN ('Deposite','Deposit') THEN 0 ELSE amount END) AS outflow")
            ->groupBy('accid', DB::raw("COALESCE(category, '')"))->get();
        $perAccount = [];
        $perCategory = [];
        foreach ($rows as $r) {
            $perAccount[$r->accid]['inflow'] = ($perAccount[$r->accid]['inflow'] ?? 0) + (float) $r->inflow;
            $perAccount[$r->accid]['outflow'] = ($perAccount[$r->accid]['outflow'] ?? 0) + (float) $r->outflow;
            $cat = $r->category === '' ? 'uncategorised' : $r->category;
            $perCategory[$cat]['inflow'] = ($perCategory[$cat]['inflow'] ?? 0) + (float) $r->inflow;
            $perCategory[$cat]['outflow'] = ($perCategory[$cat]['outflow'] ?? 0) + (float) $r->outflow;
        }
        $list = [];
        $opening = 0.0;
        $closing = 0.0;
        $dayBefore = \Carbon\Carbon::parse($from)->subDay()->toDateString();
        foreach ($accounts as $a) {
            $open = $this->ledger->balanceAt($a, $dayBefore);
            $close = $this->ledger->balanceAt($a, $to);
            $opening += $open;
            $closing += $close;
            $list[] = ['id' => $a->id, 'name' => $a->accname, 'bank' => $a->bank, 'kind' => $a->kind, 'opening' => $open,
                'inflow' => round($perAccount[$a->id]['inflow'] ?? 0, 2), 'outflow' => round($perAccount[$a->id]['outflow'] ?? 0, 2), 'closing' => $close];
        }
        ksort($perCategory);
        $in = round(array_sum(array_column($list, 'inflow')), 2);
        $out = round(array_sum(array_column($list, 'outflow')), 2);

        return ['accounts' => $list, 'categories' => $perCategory, 'inflow' => $in, 'outflow' => $out, 'net' => round($in - $out, 2),
            'opening' => round($opening, 2), 'closing' => round($closing, 2)];
    }
}
