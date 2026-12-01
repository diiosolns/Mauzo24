<?php

namespace App\Services\Sales;

use App\Models\Customer;
use App\Models\Operations\TransactionPayment;
use App\Models\Transaction;
use App\Support\Legacy\TransactionTypes;
use App\Support\Operations\DocumentStatus;
use Carbon\CarbonImmutable;

/**
 * Customer statement of account from real records: invoices (debit), credit
 * notes, payments and refunds, with opening balance and running balance.
 * Used by the receivables statement page and by statement documents.
 */
class CustomerStatement
{
    /**
     * @return array{rows: \Illuminate\Support\Collection, opening: float, closing: float, from: CarbonImmutable, to: CarbonImmutable}
     */
    public function build(string $businessid, Customer $customer, CarbonImmutable $from, CarbonImmutable $to): array
    {
        if ($from->gt($to)) {
            [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
        }
        $docs = Transaction::where('businessid', $businessid)->where('customerid', $customer->id)->whereIn('type', TransactionTypes::SALE_ALIASES)
            ->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', [DocumentStatus::PENDING, DocumentStatus::CANCELLED, DocumentStatus::REJECTED, 'Reversed', 'Void', 'Deleted']))
            ->orderBy('transdate')->orderBy('id')->get();
        $payments = TransactionPayment::where('businessid', $businessid)->whereIn('transid', $docs->pluck('transid'))->where('status', 'active')->get()->groupBy('transid');

        $entries = collect();
        foreach ($docs as $d) {
            $isReturn = $d->category === DocumentStatus::RETURN;
            $date = CarbonImmutable::parse($d->transdate);
            $entries->push(['date' => $date, 'type' => $isReturn ? 'Credit note' : 'Invoice', 'ref' => $d->transid, 'debit' => $isReturn ? 0.0 : (float) $d->amounttotal,
                'credit' => $isReturn ? -(float) $d->amounttotal : 0.0, 'link' => route('ops.sales.show', $d->transid), 'due' => $d->duedate]);
            $recorded = 0.0;
            foreach ($payments[$d->transid] ?? [] as $p) {
                $recorded += (float) $p->amount;
                $entries->push(['date' => CarbonImmutable::parse($p->paid_at ?? $p->created_at), 'type' => $isReturn ? ($p->method === 'credit_note' ? 'Credit applied' : 'Refund') : ($p->method === 'credit_note' ? 'Credit note applied' : 'Payment'),
                    'ref' => $p->receipt_no.' · '.(config('operations.payment_methods')[$p->method] ?? str_replace('_', ' ', $p->method)), 'debit' => $isReturn ? (float) $p->amount : 0.0,
                    'credit' => $isReturn ? 0.0 : (float) $p->amount, 'link' => null, 'due' => null]);
            }
            // Amount paid at the time of sale on legacy / quick sales (no payment rows).
            $atSale = round(abs((float) $d->amountpaid) - $recorded, 2);
            if ($atSale > 0.009) {
                $entries->push(['date' => $date, 'type' => $isReturn ? 'Refund' : 'Paid at sale', 'ref' => $d->transid, 'debit' => $isReturn ? $atSale : 0.0,
                    'credit' => $isReturn ? 0.0 : $atSale, 'link' => null, 'due' => null]);
            }
        }
        $entries = $entries->sortBy(fn ($e) => $e['date']->format('YmdHis').($e['type'] === 'Invoice' ? '0' : '1'))->values();
        $opening = round($entries->filter(fn ($e) => $e['date']->lt($from))->sum(fn ($e) => $e['debit'] - $e['credit']), 2);
        $running = $opening;
        $rows = $entries->filter(fn ($e) => ! $e['date']->lt($from) && ! $e['date']->gt($to))->map(function ($e) use (&$running) {
            $running = round($running + $e['debit'] - $e['credit'], 2);

            return $e + ['balance' => $running];
        })->values();

        return ['rows' => $rows, 'opening' => $opening, 'closing' => $running, 'from' => $from, 'to' => $to];
    }
}
