@php
    $type = $p['type'];
    $b = $p['business'];
    $cur = $p['currency'] ?? 'TZS';
    $narrow = $template->paper === 'thermal58';
    $priced = (bool) config('documents.types.'.$type.'.priced');
    $fiscalNote = in_array($type, ['invoice', 'sales_receipt', 'payment_receipt'], true) && ($p['fiscal']['status'] ?? 'not_fiscalized') !== 'fiscalized';
@endphp
<!DOCTYPE html>
<html lang="{{ $p['language'] ?? 'en' }}">
<head>
<meta charset="utf-8">
<title>{{ $title }} {{ $p['number'] ?? $doc->displayNumber() }}</title>
<style>
    @page { margin: 4mm 3mm; }
    body { font-family: 'DejaVu Sans', 'Courier New', monospace; font-size: {{ $narrow ? '6.8pt' : '8pt' }}; color: #000; margin: 0; line-height: 1.3; }
    @if ($mode === 'screen')
    html { background: #e9ecf1; }
    body { background: #fff; width: {{ $narrow ? '58mm' : '80mm' }}; margin: 16px auto; padding: 4mm 3mm; box-shadow: 0 2px 14px rgba(0,0,0,.12); }
    @media print { html { background: #fff; } body { margin: 0; box-shadow: none; } }
    @endif
    table { border-collapse: collapse; width: 100%; }
    td { vertical-align: top; padding: 1px 0; }
    .c { text-align: center; } .r { text-align: right; } .b { font-weight: bold; }
    .hr { border-top: 1px dashed #000; margin: 4px 0; height: 0; }
    .title { font-size: {{ $narrow ? '8pt' : '9.5pt' }}; font-weight: bold; text-transform: uppercase; }
    .name { font-size: {{ $narrow ? '9pt' : '11pt' }}; font-weight: bold; }
    .grand td { font-size: {{ $narrow ? '8.5pt' : '10pt' }}; font-weight: bold; }
    .muted { color: #333; }
    .wm { text-align: center; font-weight: bold; border: 1px solid #000; margin: 3px 0; }
    .pre { white-space: pre-line; }
</style>
</head>
<body>
<div class="c">
    @if ($logo)<img src="{{ $logo }}" alt="" style="max-height: 40px; max-width: 70%;"><br>@endif
    <div class="name">{{ $b['name'] }}</div>
    @if ($b['address'])<div>{{ $b['address'] }}</div>@endif
    @if ($b['phone'])<div>{{ $t['phone'] }}: {{ $b['phone'] }}</div>@endif
    @if ($b['tin'])<div>{{ $t['tin'] }}: {{ $b['tin'] }}@if ($b['vrn']) {{ $t['vrn'] }}: {{ $b['vrn'] }}@endif</div>@endif
</div>
<div class="hr"></div>
<div class="c title">{{ $title }}</div>
@if ($watermark)<div class="wm">{{ $watermark }}</div>@endif
<table>
    <tr><td>{{ $t['number'] }}</td><td class="r b">{{ $p['number'] ?? $doc->displayNumber() }}</td></tr>
    <tr><td>{{ $t['date'] }}</td><td class="r">{{ \Carbon\Carbon::parse($p['issued_at'] ?? $p['issue_date'])->format('d/m/Y H:i') }}</td></tr>
    @if ($p['party']['name'])<tr><td>{{ $type === 'payment_receipt' ? $t['received_from'] : $t['customer'] }}</td><td class="r">{{ $p['party']['name'] }}</td></tr>@endif
    @if ($p['transid'])<tr><td>{{ $t['reference'] }}</td><td class="r">#{{ $p['transid'] }}</td></tr>@endif
</table>
<div class="hr"></div>

@if ($type === 'payment_receipt')
    <table>
        @foreach ($p['meta']['payments'] ?? [] as $pay)
            <tr><td colspan="2">{{ $pay['invoice'] ?? '#'.$pay['transid'] }} · {{ config('operations.payment_methods.'.$pay['method'], ucfirst(str_replace('_', ' ', $pay['method']))) }}@if ($pay['reference']) · {{ $pay['reference'] }}@endif</td></tr>
            <tr><td class="muted">{{ $pay['receipt_no'] }}</td><td class="r">{{ $money($pay['amount']) }}</td></tr>
        @endforeach
    </table>
    <div class="hr"></div>
    <table><tr class="grand"><td>{{ $t['amount_paid'] }}</td><td class="r">{{ $cur }} {{ $money($p['totals']['total']) }}</td></tr>
        @foreach ($p['meta']['balance_after'] ?? [] as $bal)<tr><td>{{ $t['balance_due'] }} {{ $bal['invoice'] ?? '#'.$bal['transid'] }}</td><td class="r">{{ $money($bal['balance']) }}</td></tr>@endforeach
    </table>
@else
    <table>
        @foreach ($p['lines'] as $l)
            <tr><td colspan="2">{{ $l['description'] }}</td></tr>
            <tr><td class="muted">{{ $qty($l['qty']) }}@if ($priced) × {{ $money($l['unit_price']) }}@if ($l['discount'] > 0) − {{ $money($l['discount']) }}@endif @endif</td>
                <td class="r">@if ($priced){{ $money($p['tax']['inclusive'] ?? true ? $l['total'] : $l['net']) }}@endif</td></tr>
        @endforeach
    </table>
    @if ($priced)
    <div class="hr"></div>
    <table>
        @if ($p['totals']['discount'] > 0)<tr><td>{{ $t['discount'] }}</td><td class="r">− {{ $money($p['totals']['discount']) }}</td></tr>@endif
        @if ($p['tax']['enabled'] && $p['totals']['tax'] != 0)<tr><td>{{ $p['tax']['name'] }} {{ rtrim(rtrim(number_format($p['tax']['rate'], 2), '0'), '.') }}%{{ $p['tax']['inclusive'] ? ' (incl.)' : '' }}</td><td class="r">{{ $money($p['totals']['tax']) }}</td></tr>@endif
        <tr class="grand"><td>{{ $t['total'] }}</td><td class="r">{{ $cur }} {{ $money($p['totals']['total']) }}</td></tr>
        @if ($state && in_array($type, ['invoice', 'sales_receipt'], true))
            <tr><td>{{ $t['paid'] }}</td><td class="r">{{ $money($state['paid']) }}</td></tr>
            @if ($state['balance'] > 0)<tr class="b"><td>{{ $t['balance_due'] }}</td><td class="r">{{ $money($state['balance']) }}</td></tr>@endif
        @endif
    </table>
    @endif
@endif

<div class="hr"></div>
<div class="c">
    @if ($p['issued_by'])<div>{{ $t['served_by'] }}: {{ $p['issued_by'] }}</div>@endif
    @if ($p['footer'])<div class="pre">{{ $p['footer'] }}</div>@else<div>{{ $t['thank_you'] }}</div>@endif
    @if ($qr)<img src="{{ $qr }}" alt="QR" style="width: {{ $narrow ? '62px' : '78px' }}; height: {{ $narrow ? '62px' : '78px' }}; margin-top: 3px;"><br><span style="font-size: 6pt;">{{ $t['verify'] }}</span>@endif
    @if ($fiscalNote)<div style="font-size: 6pt; margin-top: 3px;">{{ $t['not_fiscal'] }}</div>@elseif (!empty($p['fiscal']['reference']))<div>{{ $t['fiscal_ref'] }}: {{ $p['fiscal']['reference'] }}</div>@endif
</div>
</body>
</html>
