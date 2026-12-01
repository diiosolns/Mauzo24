@php use App\Support\Money; $cur = $business?->currency ?: 'TZS'; $m = fn ($v) => Money::format((float) $v, $cur); @endphp
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ __('Receipt #') }}{{ $sale->transid }}</title>
<style>
    body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #111; background: #fff; margin: 0; }
    .r { max-width: 320px; margin: 12px auto; padding: 12px; font-size: 13px; }
    h1 { font-size: 16px; margin: 0; text-align: center; } .c { text-align: center; } .s { color: #555; font-size: 11px; }
    table { width: 100%; border-collapse: collapse; margin-top: 8px; } td { padding: 3px 0; vertical-align: top; } .n { text-align: right; white-space: nowrap; }
    .line { border-top: 1px dashed #999; margin: 8px 0; } .tot td { font-weight: 700; font-size: 15px; }
    @media print { .np { display: none; } .r { margin: 0; } }
</style></head>
<body onload="if (!location.search.includes('noprint')) window.print()">
<div class="r">
    <h1>{{ $business?->name }}</h1>
    <div class="c s">{{ trim(($business?->street ? $business->street.', ' : '').($business?->city ?? '')) }}{{ $business?->phone ? ' · '.$business->phone : '' }}</div>
    <div class="line"></div>
    <div>{{ $sale->category === 'Return' ? 'CREDIT NOTE' : (($sale->status === 'Pending') ? 'SALE (AWAITING APPROVAL)' : 'SALES RECEIPT') }} #{{ $sale->transid }}</div>
    <div class="s">{{ \Carbon\Carbon::parse($sale->transdate)->format('d M Y H:i') }} · {{ $customer?->name ?? __('Walk-in customer') }}</div>
    <table>
        @foreach ($lines as $l)
            <tr><td>{{ $l->name }}<div class="s">{{ Money::qty($l->qnty) }} × {{ number_format((float) ($l->unit_price ?? $l->unit_cost)) }}{{ $l->discount_amount ? ' − '.number_format((float) $l->discount_amount) : '' }}</div></td>
                <td class="n">{{ number_format((float) $l->total_amount + (float) $l->tax_amount) }}</td></tr>
        @endforeach
    </table>
    <div class="line"></div>
    <table>
        @if ((float) $sale->discount)<tr><td>{{ __('Discount') }}</td><td class="n">{{ $m($sale->discount) }}</td></tr>@endif
        @if ((float) $sale->tax)<tr><td>{{ $settings['tax.name'] }}{{ $settings['tax.prices_include_tax'] ? ' (included)' : '' }}</td><td class="n">{{ $m($sale->tax) }}</td></tr>@endif
        <tr class="tot"><td>{{ __('Total') }}</td><td class="n">{{ $m($sale->amounttotal) }}</td></tr>
        @foreach ($payments as $p)<tr><td>{{ config('operations.payment_methods')[$p->method] ?? ucfirst(str_replace('_', ' ', $p->method)) }}{{ $p->reference ? ' ('.$p->reference.')' : '' }}</td><td class="n">{{ $m($p->amount) }}</td></tr>@endforeach
        @php $bal = (float) $sale->amounttotal - (float) $sale->amountpaid; @endphp
        @if (abs($bal) > 0.009)<tr><td>{{ $bal > 0 ? __('Balance due') : __('Credit') }}</td><td class="n">{{ $m(abs($bal)) }}</td></tr>@endif
    </table>
    <div class="line"></div>
    <div class="c s">{{ $settings['sales.receipt_footer'] }}</div>
    <div class="c np" style="margin-top:12px"><button onclick="window.print()">{{ __('Print') }}</button> <button onclick="window.close()">{{ __('Close') }}</button></div>
</div>
</body></html>
