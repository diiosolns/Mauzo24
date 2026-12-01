<?php

namespace App\Services\Finance;

use App\Models\Operations\TransactionPayment;
use App\Models\Transaction;
use App\Services\Audit\AuditLogger;
use App\Services\Operations\DocumentNumbers;
use App\Support\Legacy\TransactionTypes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Payments against sale and purchase documents (transaction_payments).
 *
 *  direction 'in'  = money received (customer payment on a sale)
 *  direction 'out' = money paid     (supplier payment on a bill, refund on a return)
 *
 * The legacy cache transactions.amountpaid is kept equal to
 *   legacy amount paid at creation + Σ active payments recorded here,
 * so every existing screen and the analytics keep reading the right figure.
 * A payment with an account also posts to that cash / bank / mobile-money
 * account. Reversal keeps the row (status 'reversed') and undoes both effects.
 */
class DocumentPayments
{
    public function __construct(private AccountLedger $accounts, private DocumentNumbers $numbers, private AuditLogger $audit) {}

    /**
     * @param  array{method: string, amount: float, account_id?: int|null, reference?: string|null, paid_at?: string|null, notes?: string|null, update_cache?: bool, allow_overpay?: bool}  $p
     */
    public function record(Transaction $doc, array $p): TransactionPayment
    {
        $amount = round((float) $p['amount'], 2);
        if ($amount <= 0) {
            throw new RuntimeException(__('Payment amount must be greater than zero.'));
        }
        $isSale = TransactionTypes::normalise($doc->type) === 'sale';
        $isReturn = $doc->category === 'Return';
        // Sales receive money; purchases pay money; returns reverse the flow (refunds).
        $direction = ($isSale xor $isReturn) ? 'in' : 'out';

        return $this->inTransaction(function () use ($doc, $p, $amount, $direction, $isReturn) {
            $locked = Transaction::where('businessid', $doc->businessid)->whereKey($doc->id)->lockForUpdate()->firstOrFail();
            $outstanding = abs((float) $locked->amounttotal) - abs((float) $locked->amountpaid);
            if (! ($p['allow_overpay'] ?? false) && ($p['update_cache'] ?? true) && $amount > round($outstanding, 2) + 0.009) {
                throw new RuntimeException(__('Payment of :v1 exceeds the balance of :v2 on #:v3.', ['v1' => number_format($amount,2), 'v2' => number_format(max(0,$outstanding),2), 'v3' => $locked->transid]));
            }

            $payment = TransactionPayment::create([
                'businessid' => $locked->businessid, 'receipt_no' => DocumentNumbers::placeholder(), 'transid' => $locked->transid,
                'direction' => $direction, 'method' => $p['method'], 'account_id' => $p['account_id'] ?? null, 'amount' => $amount,
                'reference' => $p['reference'] ?? null, 'paid_at' => $p['paid_at'] ?? now(), 'status' => 'active',
                'customer_id' => $locked->customerid ?: null, 'notes' => $p['notes'] ?? null, 'user_id' => Auth::id(),
            ]);
            $this->numbers->assign($payment, 'receipt_no', $direction === 'in' ? 'RCPT' : 'PAY');

            if ($p['update_cache'] ?? true) {
                // Returns carry negative totals: refunds make amountpaid more negative.
                $locked->amountpaid = round((float) $locked->amountpaid + ($isReturn ? -$amount : $amount), 2);
                $locked->save();
            }
            if (! empty($p['account_id'])) {
                $this->accounts->post($locked->businessid, $p['account_id'], $direction, $amount, [
                    'category' => $direction === 'in' ? 'customer_payment' : ($isReturn ? 'refund' : 'supplier_payment'),
                    'reference_type' => 'payment', 'reference_id' => $payment->id,
                    'remarks' => ($direction === 'in' ? 'Payment received' : 'Payment made').' · '.$payment->receipt_no.' · #'.$locked->transid,
                    'date' => \Carbon\Carbon::parse($payment->paid_at)->toDateString(),
                ]);
            }
            $this->audit->log('payment.recorded', $payment, new: $payment->only(['receipt_no', 'transid', 'direction', 'method', 'amount', 'account_id']));

            return $payment;
        });
    }

    public function reverse(TransactionPayment $payment, string $reason, bool $updateCache = true): void
    {
        $this->inTransaction(function () use ($payment, $reason, $updateCache) {
            $row = TransactionPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($row->status !== 'active') {
                return;
            }
            $doc = Transaction::where('businessid', $row->businessid)->where('transid', $row->transid)->lockForUpdate()->first();
            if ($doc && $updateCache) {
                $isReturn = $doc->category === 'Return';
                $doc->amountpaid = round((float) $doc->amountpaid - ($isReturn ? -(float) $row->amount : (float) $row->amount), 2);
                $doc->save();
            }
            if ($row->account_id) {
                $this->accounts->reverseReference($row->businessid, 'payment', $row->id);
            }
            $row->forceFill(['status' => 'reversed', 'notes' => trim(($row->notes ? $row->notes.' · ' : '').'Reversed: '.$reason)])->save();
            $this->audit->log('payment.reversed', $row, ['status' => 'active'], ['status' => 'reversed'], meta: ['reason' => $reason]);
        });
    }

    /** Reverse every active payment of a document (used by cancellation / rejection). */
    public function reverseAll(Transaction $doc, string $reason): float
    {
        $total = 0.0;
        TransactionPayment::where('businessid', $doc->businessid)->where('transid', $doc->transid)->where('status', 'active')->get()
            ->each(function ($pmt) use ($reason, &$total) {
                $total += (float) $pmt->amount;
                $this->reverse($pmt, $reason);
            });

        return $total;
    }

    private function inTransaction(callable $fn): mixed
    {
        return DB::transactionLevel() > 0 ? $fn() : DB::transaction($fn);
    }
}
