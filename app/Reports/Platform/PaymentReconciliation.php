<?php

namespace App\Reports\Platform;

use App\Reports\Column;
use App\Reports\Report;
use App\Reports\ReportContext;
use Illuminate\Support\Facades\DB;

class PaymentReconciliation extends Report
{
    public string $key = 'reconciliation';

    public string $title = 'Payment reconciliation';

    public string $group = 'platform';

    public string $scope = 'platform';

    public string $description = 'Subscription payments against their invoices: verified, pending, rejected and not yet reconciled.';

    public array $permissions = ['reports.view', 'payments.view'];

    public array $filters = ['period', 'status', 'method', 'search'];

    public ?string $defaultSort = 'paid';

    public string $orientation = 'landscape';

    public array $searchColumns = ['p.reference', "COALESCE(p.provider_reference, '')", "COALESCE(b.name, '')", "COALESCE(i.invoice_number, '')"];

    public function columns(ReportContext $c): array
    {
        return [Column::datetime('paid', 'Paid', 'p.paid_at'), Column::text('reference', 'Reference', true, 'p.reference'), Column::text('business', 'Business', true, 'b.name'),
            Column::text('invoice', 'Invoice', false), Column::money('invoice_amount', 'Invoice amount'), Column::money('amount', 'Paid', true, 'p.amount'),
            Column::money('difference', 'Difference'), Column::text('method', 'Method', true, 'p.method'), Column::text('provider_reference', 'Provider ref.', false),
            Column::text('status', 'Status', true, 'p.status'), Column::text('reconciled', 'Reconciled', false)];
    }

    public function query(ReportContext $c)
    {
        $q = DB::table('payment_transactions as p')->leftJoin('business as b', 'b.businessid', '=', 'p.businessid')
            ->leftJoin('subscription_invoices as i', 'i.id', '=', 'p.invoice_id')
            ->whereBetween('p.paid_at', [$c->from, $c->to])
            ->selectRaw('p.paid_at AS paid, p.reference, b.name AS business, i.invoice_number AS invoice, COALESCE(i.amount, 0) AS invoice_amount, p.amount,
                p.amount - COALESCE(i.amount, 0) AS difference, p.method, p.provider_reference, p.status, p.reconciled_at');
        match ($c->filter('status')) {
            'unreconciled' => $q->whereIn('p.status', ['verified', 'partially_refunded', 'refunded'])->whereNull('p.reconciled_at'),
            'mismatch' => $q->whereRaw('ABS(p.amount - COALESCE(i.amount, 0)) > 0.009'),
            null, '' => null,
            default => $q->where('p.status', $c->filter('status')),
        };
        if ($m = $c->filter('method')) {
            $q->where('p.method', $m);
        }

        return $q;
    }

    public function map(object|array $row, ReportContext $c): array
    {
        $r = (array) $row;
        $r['reconciled'] = $r['reconciled_at'] ? \Carbon\Carbon::parse($r['reconciled_at'])->format('d M Y') : 'No';
        $r['status'] = ucfirst(str_replace('_', ' ', (string) $r['status']));
        unset($r['reconciled_at']);

        return $r;
    }

    public function summary(ReportContext $c): array
    {
        $base = DB::table('payment_transactions')->whereBetween('paid_at', [$c->from, $c->to]);
        $by = (clone $base)->groupBy('status')->selectRaw('status, SUM(amount) AS t')->pluck('t', 'status');

        return [['label' => 'Verified', 'value' => (float) ($by['verified'] ?? 0) + (float) ($by['partially_refunded'] ?? 0) + (float) ($by['refunded'] ?? 0), 'type' => 'money'],
            ['label' => 'Pending', 'value' => (float) ($by['pending'] ?? 0), 'type' => 'money'], ['label' => 'Rejected / failed', 'value' => (float) ($by['rejected'] ?? 0) + (float) ($by['failed'] ?? 0), 'type' => 'money'],
            ['label' => 'Verified, not reconciled', 'value' => (clone $base)->whereIn('status', ['verified', 'partially_refunded', 'refunded'])->whereNull('reconciled_at')->count(), 'type' => 'int']];
    }

    public function options(ReportContext $c): array
    {
        return ['status' => ['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected', 'failed' => 'Failed', 'unreconciled' => 'Verified, not reconciled', 'mismatch' => 'Amount differs from invoice'],
            'method' => ['mobile_money' => 'Mobile money', 'bank_transfer' => 'Bank transfer', 'cash' => 'Cash', 'card' => 'Card']];
    }
}
