<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>{{ __('Document verification') }}</title>
<style>
    :root { --bg: #f2f4f7; --card: #fff; --text: #1e2530; --soft: #667085; --ok: #067647; --okbg: #e3f8ec; --bad: #b42318; --badbg: #fee4e2; --line: #eaecf0; }
    @media (prefers-color-scheme: dark) { :root { --bg: #101318; --card: #1a1f27; --text: #e6e9ef; --soft: #98a2b3; --okbg: #0d3320; --ok: #6ce9a6; --badbg: #3e1512; --bad: #fda29b; --line: #2b313b; } }
    body { margin: 0; background: var(--bg); color: var(--text); font-family: -apple-system, 'Segoe UI', Roboto, Arial, sans-serif; }
    main { max-width: 520px; margin: 0 auto; padding: 24px 16px; }
    .card { background: var(--card); border-radius: 10px; padding: 22px; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
    .status { padding: 12px 14px; border-radius: 8px; font-weight: 600; margin-bottom: 18px; }
    .ok { background: var(--okbg); color: var(--ok); } .bad { background: var(--badbg); color: var(--bad); }
    dl { display: grid; grid-template-columns: max-content 1fr; gap: 8px 16px; margin: 0; }
    dt { color: var(--soft); } dd { margin: 0; font-weight: 500; text-align: right; word-break: break-word; }
    h1 { font-size: 1.2rem; margin: 0 0 4px; } .soft { color: var(--soft); font-size: .85rem; }
    hr { border: 0; border-top: 1px solid var(--line); margin: 16px 0; }
</style>
</head>
<body>
<main>
    <div class="card">
        @if ($doc->isVoid())
            <div class="status bad">{{ __('✕ This document has been VOIDED') }}{{ $doc->cancelled_at ? ' on '.\App\Support\Prefs::date($doc->cancelled_at) : '' }} {{ __('and is no longer valid.') }}</div>
        @elseif (! $intact)
            <div class="status bad">{{ __('✕ This document\'s record does not match its fingerprint. Contact') }} {{ $p['business']['name'] }}.</div>
        @else
            <div class="status ok">{{ __('✓ Genuine document issued by') }} {{ $p['business']['name'] }} {{ __('through Mauzo24.') }}</div>
        @endif
        <h1>{{ $label }} {{ $p['number'] }}</h1>
        <p class="soft">{{ $p['business']['name'] }}@if ($p['business']['tin']) {{ __('· TIN') }} {{ $p['business']['tin'] }}@endif</p>
        <hr>
        <dl>
            <dt>{{ __('Date issued') }}</dt><dd>{{ \App\Support\Prefs::date($p['issue_date']) }}</dd>
            @if ($p['party']['name'])<dt>{{ $p['type'] === 'purchase_order' ? __('Supplier') : __('Customer') }}</dt><dd>{{ $p['party']['name'] }}</dd>@endif
            @if (config('documents.types.'.$p['type'].'.priced'))<dt>{{ __('Total') }}</dt><dd>{{ $p['currency'] }} {{ \App\Support\Prefs::number((float) $p['totals']['total'], 2) }}</dd>@endif
            @if ($state && in_array($p['type'], ['invoice', 'sales_receipt'], true) && ! $doc->isVoid())<dt>{{ __('Payment status') }}</dt><dd>{{ ucfirst($state['state']) }}</dd>@endif
            <dt>{{ __('Fiscal status') }}</dt><dd>{{ ($p['fiscal']['status'] ?? '') === 'fiscalized' ? __('Fiscalized · ').$p['fiscal']['reference'] : __('Not a TRA fiscal receipt') }}</dd>
        </dl>
        <hr>
        <p class="soft">{{ __('This page confirms that the document exists in the issuer\'s records. Line items are shown only on the document itself.') }}@if ($doc->content_hash) {{ __('Fingerprint') }} {{ substr($doc->content_hash, 0, 12) }}.@endif</p>
    </div>
</main>
</body>
</html>
