@php
    $fmt = fn ($col, $v) => $col->format($v);
    $kfmt = function ($k) {
        $v = $k['value'];
        if (! is_numeric($v)) return (string) $v;
        return match ($k['type'] ?? 'text') { 'money' => number_format((float) $v, 2), 'percent' => number_format((float) $v, 1).'%', 'int' => number_format((int) $v), 'qty' => rtrim(rtrim(number_format((float) $v, 3), '0'), '.'), default => (string) $v };
    };
    $group = null; $sums = [];
@endphp
<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>{{ __($h->title) }}</title>
<style>
    @page { margin: 16mm 11mm 16mm 11mm; }
    body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 7.6pt; color: #1e2530; }
    table { border-collapse: collapse; width: 100%; }
    .head td { vertical-align: top; }
    .org { font-size: 13pt; font-weight: bold; color: #1f3a68; }
    .muted { color: #667085; }
    .title { font-size: 12pt; font-weight: bold; margin: 2px 0; }
    .filters td { padding: 1px 8px 1px 0; font-size: 7.4pt; }
    .filters td.k { color: #667085; }
    .kpis td { border: 1px solid #e4e7ec; padding: 5px 7px; width: 25%; }
    .kpis .v { font-size: 10pt; font-weight: bold; }
    .grid { margin-top: 8px; }
    .grid th { background: #e8edf5; color: #1e2530; text-align: left; padding: 4px 4px; font-size: 7pt; border-bottom: 1px solid #c8d0dc; }
    .grid td { padding: 3px 4px; border-bottom: 1px solid #eef0f3; }
    .grid tr.z td { background: #fafbfc; }
    .num { text-align: right; white-space: nowrap; }
    .b td { font-weight: bold; }
    .sub td { font-weight: bold; background: #f5f6f8; }
    .tot td { font-weight: bold; background: #e8edf5; border-top: 1.5px solid #1f3a68; }
    .head-row td { font-weight: bold; padding-top: 6px; color: #1f3a68; }
    .note { margin-top: 6px; padding: 5px 7px; background: #fff8e6; border: 1px solid #f5d48a; font-size: 7pt; }
    .warn { margin-top: 6px; padding: 5px 7px; background: #fee4e2; border: 1px solid #fda29b; font-size: 7.4pt; }
    .foot { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 6.8pt; color: #667085; }
</style></head>
<body>
<div class="foot">{{ __('Generated') }} {{ $h->generatedAt }} {{ __('by') }} {{ $h->generatedBy }} · {{ $h->organisation }} {{ __('· Mauzo24') }}</div>
<table class="head"><tr>
    <td style="width: 60%;">
        @if ($h->logo)<img src="{{ $h->logo }}" alt="" style="max-height: 38px; max-width: 150px;"><br>@endif
        <div class="org">{{ $h->organisation }}</div>
        @if ($h->address)<div class="muted">{{ $h->address }}</div>@endif
        <div class="title">{{ __($h->title) }}</div>
    </td>
    <td style="width: 40%;">
        <table class="filters">
            @foreach ($h->filters as $k => $v)<tr><td class="k">{{ __($k) }}</td><td>{{ __($v) }}</td></tr>@endforeach
            <tr><td class="k">{{ __('Currency') }}</td><td>{{ $h->currency }}</td></tr>
        </table>
    </td>
</tr></table>

@if ($kpis)
<table class="kpis" style="margin-top: 8px;"><tr>
    @foreach (array_slice($kpis, 0, 4) as $k)<td><div class="muted">{{ __($k['label']) }}</div><div class="v">{{ $kfmt($k) }}</div>@if (! empty($k['hint']))<div class="muted">{{ __($k['hint']) }}</div>@endif</td>@endforeach
</tr></table>
@endif
@if ($h->note)<div class="note">{{ __($h->note) }}</div>@endif
@if ($truncated)<div class="warn">{{ __('This PDF shows the first') }} {{ number_format($max) }} {{ __('of') }} {{ number_format($total) }} {{ __('rows. Totals cover all rows. Export to Excel or CSV for the complete list.') }}</div>@endif

<table class="grid">
    <thead><tr>@foreach ($columns as $col)<th class="{{ $col->isNumeric() ? 'num' : '' }}">{{ __($col->label) }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse ($rows as $row)
        @if ($loop->index > 0 && $loop->index % 100 === 0)
            {{-- dompdf lays out each table in memory: smaller tables use far less (header repeated) --}}
            </tbody></table><table class="grid"><thead><tr>@foreach ($columns as $col)<th class="{{ $col->isNumeric() ? 'num' : '' }}">{{ __($col->label) }}</th>@endforeach</tr></thead><tbody>
        @endif
        @if ($sub && $group !== null && ($row[$sub] ?? null) !== $group)
            <tr class="sub">@foreach ($columns as $i => $col)<td class="{{ $col->isNumeric() ? 'num' : '' }}">{{ $i === 0 ? __('Subtotal: ').$group : ($col->total ? number_format($sums[$col->key] ?? 0, 2) : '') }}</td>@endforeach</tr>
            @php $sums = []; @endphp
        @endif
        @php
            $group = $sub ? ($row[$sub] ?? null) : null;
            foreach ($columns as $col) { if ($col->total) { $sums[$col->key] = ($sums[$col->key] ?? 0) + (float) ($row[$col->key] ?? 0); } }
            $style = $row['_style'] ?? null;
        @endphp
        <tr class="{{ $style === 'heading' ? 'head-row' : (in_array($style, ['total', 'grand'], true) ? 'b' : ($loop->odd ? '' : 'z')) }}">
            @foreach ($columns as $col)<td class="{{ $col->isNumeric() ? 'num' : '' }}">{{ $fmt($col, $row[$col->key] ?? null) }}</td>@endforeach
        </tr>
    @empty
        <tr><td colspan="{{ count($columns) }}" class="muted" style="text-align: center; padding: 14px;">{{ __('No data for these filters.') }}</td></tr>
    @endforelse
    @if ($sub && $group !== null)
        <tr class="sub">@foreach ($columns as $i => $col)<td class="{{ $col->isNumeric() ? 'num' : '' }}">{{ $i === 0 ? __('Subtotal: ').$group : ($col->total ? number_format($sums[$col->key] ?? 0, 2) : '') }}</td>@endforeach</tr>
    @endif
    @if ($totals)
        <tr class="tot">@foreach ($columns as $i => $col)<td class="{{ $col->isNumeric() ? 'num' : '' }}">{{ $i === 0 ? __('Total (').number_format($total).' rows)' : (array_key_exists($col->key, $totals) ? $col->format($totals[$col->key]) : '') }}</td>@endforeach</tr>
    @endif
    </tbody>
</table>
</body></html>
