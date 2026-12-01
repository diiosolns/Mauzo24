@php
    $type = $p['type'];
    $b = $p['business'];
    $cur = $p['currency'] ?? 'TZS';
    $priced = (bool) config('documents.types.'.$type.'.priced');
    $lineTypes = ['quotation', 'proforma', 'invoice', 'credit_note', 'sales_receipt', 'purchase_order', 'delivery_note'];
    $hasDiscount = collect($p['lines'])->contains(fn ($l) => $l['discount'] > 0);
    $hasTax = ($p['tax']['enabled'] ?? false) && collect($p['lines'])->contains(fn ($l) => $l['tax'] != 0);
    $modern = $template->layout === 'modern';
    $partyLabel = match ($type) { 'purchase_order' => $t['supplier'], 'payment_receipt' => $t['received_from'], 'delivery_note' => $t['deliver_to'], 'statement' => $t['customer'], default => $t['bill_to'] };
    $showPay = in_array($type, ['quotation', 'proforma', 'invoice'], true) && (trim((string) $b['bank_details']) !== '' || trim((string) $b['mobile_money_details']) !== '');
    $fiscalNote = in_array($type, ['invoice', 'sales_receipt', 'payment_receipt'], true) && ($p['fiscal']['status'] ?? 'not_fiscalized') !== 'fiscalized';
@endphp
<!DOCTYPE html>
<html lang="{{ $p['language'] ?? 'en' }}">
<head>
<meta charset="utf-8">
<title>{{ $title }} {{ $p['number'] ?? $doc->displayNumber() }}</title>
<style>
    @page { margin: 14mm 13mm 16mm 13mm; }
    * { box-sizing: border-box; }
    body { font-family: 'DejaVu Sans', 'Helvetica Neue', Arial, sans-serif; font-size: 9.5pt; color: #1e2530; margin: 0; line-height: 1.35; }
    @if ($mode === 'screen')
    html { background: #e9ecf1; }
    body { background: #fff; width: 210mm; min-height: 297mm; margin: 16px auto; padding: 14mm 13mm 16mm; box-shadow: 0 2px 14px rgba(0,0,0,.12); }
    @media print { html { background: #fff; } body { margin: 0; box-shadow: none; width: auto; min-height: 0; padding: 0; } }
    @media (max-width: 820px) { body { width: auto; min-height: 0; margin: 0; padding: 18px 14px; box-shadow: none; } }
    @endif
    table { border-collapse: collapse; width: 100%; }
    td, th { vertical-align: top; }
    .muted { color: #667085; }
    .small { font-size: 8pt; }
    .right { text-align: right; }
    .center { text-align: center; }
    .accent { color: {{ $accent }}; }
    .brand-name { font-size: 15pt; font-weight: bold; color: {{ $modern ? '#1e2530' : $accent }}; margin: 0 0 2px; }
    .doc-title { font-size: {{ $modern ? '20pt' : '17pt' }}; font-weight: bold; letter-spacing: .5px; color: {{ $accent }}; margin: 0 0 6px; text-transform: uppercase; }
    .meta td { padding: 1px 0 1px 10px; font-size: 9pt; }
    .meta td.k { color: #667085; text-align: right; }
    .band { {{ $modern ? 'background:'.$accent.';height:6px;' : 'border-bottom:2px solid '.$accent.';height:0;' }} margin: 10px 0 14px; }
    .box-label { font-size: 7.5pt; text-transform: uppercase; letter-spacing: .6px; color: #667085; margin-bottom: 3px; font-weight: bold; }
    .party-name { font-size: 11pt; font-weight: bold; }
    .lines { margin-top: 14px; }
    .lines th { background: {{ $modern ? $accent : '#f2f4f7' }}; color: {{ $modern ? '#fff' : '#344054' }}; font-size: 8pt; text-transform: uppercase; letter-spacing: .3px; padding: 6px 6px; text-align: left; border-bottom: 1px solid #d0d5dd; }
    .lines td { padding: 6px; border-bottom: 1px solid #eaecf0; }
    .lines tr.alt td { background: #fafbfc; }
    .totals { width: 46%; margin-left: 54%; margin-top: 8px; }
    .totals td { padding: 3px 6px; }
    .totals tr.grand td { font-size: 11.5pt; font-weight: bold; border-top: 2px solid {{ $accent }}; padding-top: 6px; color: {{ $accent }}; }
    .totals tr.due td { font-weight: bold; background: #fff4e5; }
    .section { margin-top: 16px; }
    .panel { border: 1px solid #eaecf0; padding: 8px 10px; border-radius: 4px; }
    .big-amount { font-size: 20pt; font-weight: bold; color: {{ $accent }}; }
    .sig-line { border-top: 1px solid #98a2b3; margin-top: 34px; padding-top: 3px; font-size: 8pt; color: #667085; }
    .watermark { position: fixed; top: 38%; left: 8%; width: 84%; text-align: center; font-size: 90pt; font-weight: bold; color: {{ $doc->isVoid() ? 'rgba(217,45,32,.13)' : 'rgba(102,112,133,.12)' }}; transform: rotate(-30deg); z-index: -1; }
    .footer { margin-top: 18px; padding-top: 8px; border-top: 1px solid #eaecf0; font-size: 8pt; color: #667085; }
    .badge { display: inline-block; padding: 2px 7px; border-radius: 3px; font-size: 7.5pt; font-weight: bold; text-transform: uppercase; }
    .badge-paid { background: #e3f8ec; color: #067647; } .badge-partial { background: #fff4e5; color: #b54708; } .badge-unpaid, .badge-overdue { background: #fee4e2; color: #b42318; }
    .pre { white-space: pre-line; }
</style>
</head>
<body>
@if ($watermark)<div class="watermark">{{ $watermark }}</div>@endif

<table>
    <tr>
        <td style="width: 55%;">
            @if ($logo)<img src="{{ $logo }}" alt="" style="max-height: 62px; max-width: 200px; margin-bottom: 6px;"><br>@endif
            <div class="brand-name">{{ $b['name'] }}</div>
            <div class="small muted pre">@if ($b['address']){{ $b['address'] }}
@endif @if ($b['phone']){{ $t['phone'] }}: {{ $b['phone'] }}@endif @if ($b['email']) · {{ $b['email'] }}@endif</div>
            @if ($b['tin'] || $b['vrn'])<div class="small muted">@if ($b['tin']){{ $t['tin'] }}: {{ $b['tin'] }}@endif @if ($b['vrn']) · {{ $t['vrn'] }}: {{ $b['vrn'] }}@endif</div>@endif
        </td>
        <td class="right" style="width: 45%;">
            <div class="doc-title">{{ $title }}</div>
            <table class="meta" style="width: auto; margin-left: auto;">
                <tr><td class="k">{{ $t['number'] }}</td><td><strong>{{ $p['number'] ?? $doc->displayNumber() }}</strong></td></tr>
                <tr><td class="k">{{ $t['date'] }}</td><td>{{ $date($p['issue_date']) }}</td></tr>
                @if ($p['due_date'])<tr><td class="k">{{ $t['due_date'] }}</td><td>{{ $date($p['due_date']) }}</td></tr>@endif
                @if ($p['valid_until'])<tr><td class="k">{{ $t['valid_until'] }}</td><td>{{ $date($p['valid_until']) }}</td></tr>@endif
                @if ($type === 'purchase_order' && !empty($p['meta']['expected_date']))<tr><td class="k">{{ $t['expected'] }}</td><td>{{ $date($p['meta']['expected_date']) }}</td></tr>@endif
                @if ($type === 'statement')<tr><td class="k">{{ $t['period'] }}</td><td>{{ $date($p['period_from']) }} – {{ $date($p['period_to']) }}</td></tr>@endif
                @if ($p['reference'])<tr><td class="k">{{ $t['reference'] }}</td><td>{{ $p['reference'] }}</td></tr>@endif
                @if ($state && $type !== 'credit_note')<tr><td class="k"></td><td><span class="badge badge-{{ $state['state'] }}">{{ ucfirst($state['state']) }}</span></td></tr>@endif
            </table>
        </td>
    </tr>
</table>
<div class="band"></div>

<table>
    <tr>
        <td style="width: 55%;">
            <div class="box-label">{{ $partyLabel }}</div>
            <div class="party-name">{{ $p['party']['name'] ?: '—' }}</div>
            <div class="small muted">
                @if ($p['party']['contact']){{ $p['party']['contact'] }}<br>@endif
                @if ($p['party']['address']){{ $p['party']['address'] }}<br>@endif
                @if ($p['party']['phone']){{ $t['phone'] }}: {{ $p['party']['phone'] }}@endif @if ($p['party']['email']) · {{ $p['party']['email'] }}@endif
                @if ($p['party']['tin'])<br>{{ $t['tin'] }}: {{ $p['party']['tin'] }}@endif
            </div>
        </td>
        <td style="width: 45%;" class="right">
            @if ($type === 'credit_note' && !empty($p['meta']['against']))
                <div class="box-label">{{ $t['against_invoice'] }}</div>
                <div><strong>{{ collect($p['related'])->firstWhere('relation', 'credit_note')['number'] ?? '#'.$p['meta']['against'] }}</strong></div>
            @endif
            @if ($type === 'payment_receipt')
                <div class="box-label">{{ $t['amount_paid'] }}</div>
                <div class="big-amount">{{ $cur }} {{ $money($p['totals']['total']) }}</div>
                <div class="small muted">{{ $t['method'] }}: {{ collect($p['meta']['methods'] ?? [$p['meta']['method'] ?? ''])->map(fn ($m) => config('operations.payment_methods.'.$m, ucfirst(str_replace('_', ' ', $m))))->implode(', ') }}</div>
            @endif
        </td>
    </tr>
</table>

{{-- Lines --}}
@if (in_array($type, $lineTypes, true))
<table class="lines">
    <thead>
    <tr>
        <th style="width: 4%;">#</th>
        <th>{{ $t['item'] }}</th>
        <th class="right" style="width: 9%;">{{ $t['qty'] }}</th>
        @if ($priced)
            <th class="right" style="width: 14%;">{{ $t['unit_price'] }}</th>
            @if ($hasDiscount)<th class="right" style="width: 11%;">{{ $t['discount'] }}</th>@endif
            @if ($hasTax)<th class="right" style="width: 11%;">{{ $t['tax'] }}</th>@endif
            <th class="right" style="width: 15%;">{{ $t['amount'] }}</th>
        @else
            <th style="width: 12%;">{{ $t['unit'] }}</th>
        @endif
    </tr>
    </thead>
    <tbody>
    @foreach ($p['lines'] as $i => $l)
        <tr class="{{ $i % 2 ? 'alt' : '' }}">
            <td class="muted">{{ $i + 1 }}</td>
            <td>{{ $l['description'] }}</td>
            <td class="right">{{ $qty($l['qty']) }}@if ($priced && $l['unit']) <span class="muted small">{{ $l['unit'] }}</span>@endif</td>
            @if ($priced)
                <td class="right">{{ $money($l['unit_price']) }}</td>
                @if ($hasDiscount)<td class="right">{{ $l['discount'] > 0 ? $money($l['discount']) : '—' }}</td>@endif
                @if ($hasTax)<td class="right">{{ $money($l['tax']) }}</td>@endif
                <td class="right">{{ $money($p['tax']['inclusive'] ?? true ? $l['total'] : $l['net']) }}</td>
            @else
                <td>{{ $l['unit'] }}</td>
            @endif
        </tr>
    @endforeach
    </tbody>
</table>

@if ($priced)
<table class="totals">
    @if ($p['totals']['discount'] > 0)
        <tr><td>{{ $t['subtotal'] }}</td><td class="right">{{ $money($p['totals']['subtotal']) }}</td></tr>
        <tr><td>{{ $t['discount'] }}</td><td class="right">− {{ $money($p['totals']['discount']) }}</td></tr>
    @endif
    @if ($p['tax']['enabled'] && $p['totals']['tax'] != 0)
        @if (! $p['tax']['inclusive'])<tr><td>{{ $t['subtotal'] }} ({{ $t['tax'] }} excl.)</td><td class="right">{{ $money($p['totals']['total'] - $p['totals']['tax']) }}</td></tr>@endif
        <tr><td>{{ $p['tax']['name'] }} {{ rtrim(rtrim(number_format($p['tax']['rate'], 2), '0'), '.') }}%{{ $p['tax']['inclusive'] ? ' (incl.)' : '' }}</td><td class="right">{{ $money($p['totals']['tax']) }}</td></tr>
    @endif
    <tr class="grand"><td>{{ $t['total'] }}</td><td class="right">{{ $cur }} {{ $money($p['totals']['total']) }}</td></tr>
    @if ($state && in_array($type, ['invoice', 'sales_receipt'], true))
        <tr><td>{{ $t['amount_paid'] }}</td><td class="right">{{ $money($state['paid']) }}</td></tr>
        <tr class="due"><td>{{ $t['balance_due'] }}</td><td class="right">{{ $cur }} {{ $money($state['balance']) }}</td></tr>
    @endif
</table>
@endif
@endif

{{-- Payment receipt: what was paid against which invoice --}}
@if ($type === 'payment_receipt')
<table class="lines">
    <thead><tr><th>{{ $t['reference'] }}</th><th>{{ $t['invoice_no'] }}</th><th>{{ $t['method'] }}</th><th>{{ $t['date'] }}</th><th class="right">{{ $t['amount'] }}</th></tr></thead>
    <tbody>
    @foreach ($p['meta']['payments'] ?? [] as $i => $pay)
        <tr class="{{ $i % 2 ? 'alt' : '' }}"><td>{{ $pay['receipt_no'] }}@if ($pay['reference'])<br><span class="small muted">{{ $pay['reference'] }}</span>@endif</td>
            <td>{{ $pay['invoice'] ?? '#'.$pay['transid'] }}</td><td>{{ config('operations.payment_methods.'.$pay['method'], ucfirst(str_replace('_', ' ', $pay['method']))) }}</td>
            <td>{{ $date($pay['paid_at']) }}</td><td class="right">{{ $money($pay['amount']) }}</td></tr>
    @endforeach
    </tbody>
</table>
<table class="totals">
    <tr class="grand"><td>{{ $t['total'] }}</td><td class="right">{{ $cur }} {{ $money($p['totals']['total']) }}</td></tr>
    @foreach ($p['meta']['balance_after'] ?? [] as $bal)
        <tr><td class="small">{{ $t['balance_due'] }} · {{ $bal['invoice'] ?? '#'.$bal['transid'] }}</td><td class="right small">{{ $money($bal['balance']) }}</td></tr>
    @endforeach
</table>
@endif

{{-- Statement of account --}}
@if ($type === 'statement')
<table class="lines">
    <thead><tr><th style="width: 12%;">{{ $t['date'] }}</th><th style="width: 16%;">{{ $t['type'] }}</th><th>{{ $t['reference'] }}</th><th class="right" style="width: 14%;">{{ $t['debit'] }}</th><th class="right" style="width: 14%;">{{ $t['credit'] }}</th><th class="right" style="width: 15%;">{{ $t['balance'] }}</th></tr></thead>
    <tbody>
        <tr><td>{{ $date($p['period_from']) }}</td><td colspan="4"><strong>{{ $t['opening_balance'] }}</strong></td><td class="right"><strong>{{ $money($p['meta']['opening'] ?? 0) }}</strong></td></tr>
        @foreach ($p['meta']['rows'] ?? [] as $i => $r)
            <tr class="{{ $i % 2 ? 'alt' : '' }}"><td>{{ $date($r['date']) }}</td><td>{{ $r['type'] }}</td><td class="small">{{ $r['ref'] }}</td>
                <td class="right">{{ $r['debit'] ? $money($r['debit']) : '' }}</td><td class="right">{{ $r['credit'] ? $money($r['credit']) : '' }}</td><td class="right">{{ $money($r['balance']) }}</td></tr>
        @endforeach
    </tbody>
</table>
<table class="totals">
    <tr><td>{{ $t['debit'] }}</td><td class="right">{{ $money($p['meta']['debits'] ?? 0) }}</td></tr>
    <tr><td>{{ $t['credit'] }}</td><td class="right">{{ $money($p['meta']['credits'] ?? 0) }}</td></tr>
    <tr class="grand"><td>{{ $t['closing_balance'] }}</td><td class="right">{{ $cur }} {{ $money($p['meta']['closing'] ?? 0) }}</td></tr>
</table>
@endif

{{-- Payment details, notes, terms --}}
<table class="section">
    <tr>
        <td style="width: 58%; padding-right: 14px;">
            @if ($showPay)
                <div class="panel" style="margin-bottom: 10px;">
                    <div class="box-label">{{ $t['payment_details'] }}</div>
                    @if (trim((string) $b['bank_details']) !== '')<div class="small pre"><strong>{{ $t['bank'] }}:</strong> {{ $b['bank_details'] }}</div>@endif
                    @if (trim((string) $b['mobile_money_details']) !== '')<div class="small pre"><strong>{{ $t['mobile_money'] }}:</strong> {{ $b['mobile_money_details'] }}</div>@endif
                </div>
            @endif
            @if ($p['notes'])<div class="box-label">{{ $type === 'credit_note' ? $t['reason'] : $t['notes'] }}</div><div class="small pre" style="margin-bottom: 8px;">{{ $p['notes'] }}</div>@endif
            @if ($p['terms'])<div class="box-label">{{ $t['terms'] }}</div><div class="small muted pre">{{ $p['terms'] }}</div>@endif
            @if ($template->header_note)<div class="small muted pre" style="margin-top: 6px;">{{ $template->header_note }}</div>@endif
        </td>
        <td style="width: 42%;" class="right">
            @if ($type === 'delivery_note')
                <table><tr>
                    <td style="padding-right: 10px;"><div class="sig-line">{{ $t['delivered_by'] }}</div></td>
                    <td><div class="sig-line">{{ $t['received_by'] }}@if ($p['received_by'])<br><strong style="color:#1e2530">{{ $p['received_by'] }}</strong>@endif</div></td>
                </tr></table>
            @elseif (in_array($type, ['quotation', 'proforma', 'invoice', 'purchase_order', 'credit_note', 'statement'], true))
                @if ($signature)<img src="{{ $signature }}" alt="" style="max-height: 48px; max-width: 170px;"><br>@endif
                <div class="sig-line" style="{{ $signature ? 'margin-top: 2px;' : '' }}">{{ $t['authorised_signature'] }}@if ($b['signatory_name'])<br><strong style="color:#1e2530">{{ $b['signatory_name'] }}</strong>@if ($b['signatory_title']), {{ $b['signatory_title'] }}@endif @endif</div>
            @endif
        </td>
    </tr>
</table>

<table class="footer">
    <tr>
        <td>
            @if ($p['footer'])<div class="pre">{{ $p['footer'] }}</div>@endif
            @if ($fiscalNote)<div style="margin-top: 3px;">{{ $t['not_fiscal'] }}</div>@elseif (!empty($p['fiscal']['reference']))<div>{{ $t['fiscal_ref'] }}: {{ $p['fiscal']['reference'] }}</div>@endif
            @if ($p['issued_by'])<div style="margin-top: 3px;">{{ $p['number'] ?? $doc->displayNumber() }} · {{ $p['issued_by'] }} · {{ $date($p['issued_at']) }}</div>@endif
        </td>
        @if ($qr)
        <td class="right" style="width: 90px;">
            <img src="{{ $qr }}" alt="QR" style="width: 76px; height: 76px;"><br><span style="font-size: 6.5pt;">{{ $t['verify'] }}</span>
        </td>
        @endif
    </tr>
</table>
</body>
</html>
