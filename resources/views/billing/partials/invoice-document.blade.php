{{-- Printable invoice body shared by the platform and the owner billing portal. --}}
<div class="card" id="invoiceDocument">
    <div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-3 mb-4">
            <div>
                <h4 class="mb-0">{{ $settings->get('branding.platform_name') }}</h4>
                <div class="small text-soft">{{ $settings->get('support.address') }}</div>
                <div class="small text-soft">{{ $settings->get('support.phone') }} {{ $settings->get('support.email') }}</div>
            </div>
            <div class="text-md-end">
                <h5 class="mb-1">{{ __('INVOICE') }}</h5>
                <div class="fw-bold">{{ $invoice->invoice_number }}</div>
                <div class="small">{{ __('Issued') }} {{ $invoice->issued_at?->format('d M Y') }} {{ __('· Due') }} {{ $invoice->due_at?->format('d M Y') }}</div>
                <div class="mt-1">@include('platform.partials.status', ['status' => $invoice->status])</div>
            </div>
        </div>
        <div class="mb-4">
            <div class="small text-soft text-uppercase">{{ __('Bill to') }}</div>
            <div class="fw-bold">{{ $invoice->business?->name ?? $invoice->businessid }}</div>
            <div class="small">{{ $invoice->businessid }} · {{ $invoice->business?->city }} {{ $invoice->business?->country }}</div>
            @if ($invoice->business?->owner)<div class="small">{{ $invoice->business->owner->name }} · {{ $invoice->business->owner->phone }}</div>@endif
        </div>
        <table class="table table-sm">
            <thead><tr><th>{{ __('Description') }}</th><th class="text-end">{{ __('Amount (TZS)') }}</th></tr></thead>
            <tbody>
                <tr>
                    <td>
                        @if ($invoice->kind === 'manual') {{ $invoice->notes }}
                        @else {{ $invoice->plan?->name }} {{ __('plan —') }} {{ ucfirst((string) $invoice->billing_cycle) }} ({{ $invoice->kind }})
                            @if ($invoice->period_start)<div class="small text-soft">{{ $invoice->period_start->format('d M Y') }} – {{ $invoice->period_end?->format('d M Y') }}</div>@endif
                        @endif
                    </td>
                    <td class="text-end">{{ number_format((float) $invoice->subtotal, 2) }}</td>
                </tr>
                @if ((float) $invoice->credit > 0)
                    <tr><td>{{ __('Credit for unused time on previous plan') }}</td><td class="text-end">-{{ number_format((float) $invoice->credit, 2) }}</td></tr>
                @endif
            </tbody>
            <tfoot>
                <tr><th>{{ __('Total') }}</th><th class="text-end">{{ number_format((float) $invoice->amount, 2) }}</th></tr>
                <tr><td>{{ __('Paid (verified)') }}</td><td class="text-end">{{ number_format((float) $invoice->amount_paid, 2) }}</td></tr>
                <tr class="fw-bold"><td>{{ __('Balance due') }}</td><td class="text-end">{{ number_format($invoice->balance(), 2) }}</td></tr>
            </tfoot>
        </table>
        @if ($invoice->isOutstanding() && ($invAccounts = \App\Models\Platform\PlatformPaymentAccount::active())->isNotEmpty())
            <div class="mb-3"><div class="fw-bold small mb-2">{{ __('Where to pay') }}</div>@include('billing.partials.how-to-pay', ['accounts' => $invAccounts, 'reference' => $invoice->invoice_number])</div>
        @endif
        @if ($invoice->isOutstanding() && $settings->get('support.payment_instructions'))
            <div class="alert alert-light small mb-0"><strong>{{ __('How to pay:') }}</strong> {{ $settings->get('support.payment_instructions') }} {{ __('Quote invoice') }} <strong>{{ $invoice->invoice_number }}</strong>.</div>
        @endif
    </div>
</div>
