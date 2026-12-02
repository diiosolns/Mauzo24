@extends($routes['layout'])
@php
    $isPlatform = $report->scope === 'platform';
    $filterLabels = ['category' => 'Category', 'status' => 'Status', 'customer' => 'Customer', 'supplier' => 'Supplier', 'employee' => 'Employee', 'account' => 'Account',
        'method' => 'Payment method', 'type' => $report->key === 'inventory-valuation' ? 'Location' : ($report->key === 'electricity-expenses' ? 'Meter' : ($report->key === 'audit' ? 'Event starts with' : 'Type')),
        'product' => 'Product', 'business_filter' => 'Business ID'];
    $kfmt = function ($k) use ($currency) {
        $v = $k['value'];
        if (! is_numeric($v)) return e((string) $v);
        return match ($k['type'] ?? 'text') { 'money' => '<span class="small text-soft">'.e($currency).'</span> '.number_format((float) $v, 2), 'percent' => number_format((float) $v, 1).'%',
            'int' => number_format((int) $v), 'qty' => rtrim(rtrim(number_format((float) $v, 3), '0'), '.'), default => e((string) $v) };
    };
    $sortLink = function ($col) use ($ctx, $routes, $report) {
        $dir = $ctx->sort === $col->key && $ctx->dir === 'desc' ? 'asc' : 'desc';
        return route($routes['show'], [$report->key] + $ctx->query(['sort' => $col->key, 'dir' => $dir, 'page' => null]) + (request('business') ? ['business' => request('business')] : []));
    };
    $exportParams = $ctx->query() + (request('business') ? ['business' => request('business')] : []);
@endphp
@section('title', __($report->title))
@section('subtitle'){{ __($report->description) }}@endsection
@section('actions')
<div class="d-flex flex-wrap gap-2">
    <a href="{{ route($routes['index']) }}" class="btn btn-light"><em class="icon ni ni-arrow-left"></em><span>{{ __('All reports') }}</span></a>
    @if ($canExport && ! $missing)
        <div class="btn-group">
            @foreach (config('reports.exports.formats') as $fmt => $label)
                <form method="POST" action="{{ route($routes['export'], $report->key) }}" class="d-inline">@csrf
                    @foreach ($exportParams as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                    <input type="hidden" name="format" value="{{ $fmt }}">
                    <button class="btn {{ $fmt === 'xlsx' ? 'btn-primary' : 'btn-light' }} {{ $loop->first ? '' : 'ms-1' }}" data-export="{{ $fmt }}"><em class="icon ni {{ $fmt === 'pdf' ? 'ni-file-pdf' : ($fmt === 'xlsx' ? 'ni-file-xls' : 'ni-file-text') }}"></em><span>{{ $fmt === 'xlsx' ? __('Excel') : strtoupper($fmt) }}</span></button>
                </form>
            @endforeach
        </div>
        @if (! $isPlatform && $routes['schedule'])
            @can('reports.schedule')<a href="{{ route($routes['schedule'], ['report' => $report->key] + $exportParams) }}" class="btn btn-light"><em class="icon ni ni-clock"></em><span>{{ __('Schedule') }}</span></a>@endcan
        @endif
    @endif
</div>
@endsection
@section('content')
{{-- Filters --}}
<form method="GET" class="card card-bordered mb-3" id="reportFilters"><div class="card-body py-3">
    <div class="row g-2 align-items-end">
        @if (! $isPlatform && isset($businesses) && $businesses->count() > 1)
            <div class="col-md-3"><label class="form-label small" for="f_business">{{ __('Business') }}</label>
                <select id="f_business" name="business" class="form-select form-select-sm">@foreach ($businesses as $b)<option value="{{ $b->businessid }}" @selected($b->businessid === $activeBusiness)>{{ $b->name }}</option>@endforeach</select></div>
        @endif
        @if (in_array('period', $report->filters, true))
            <div class="col-6 col-md-2"><label class="form-label small" for="f_period">{{ __('Period') }}</label>
                <select id="f_period" name="period" class="form-select form-select-sm">@foreach (\App\Reports\ReportContext::PERIODS as $k => $l)<option value="{{ $k }}" @selected($ctx->period === $k)>{{ __($l) }}</option>@endforeach</select></div>
            <div class="col-6 col-md-2 {{ $ctx->period === 'custom' ? '' : 'd-none' }}" data-custom><label class="form-label small" for="f_from">{{ __('From') }}</label><input id="f_from" type="date" name="from" value="{{ $ctx->from->toDateString() }}" class="form-control form-control-sm"></div>
            <div class="col-6 col-md-2 {{ $ctx->period === 'custom' ? '' : 'd-none' }}" data-custom><label class="form-label small" for="f_to">{{ __('To') }}</label><input id="f_to" type="date" name="to" value="{{ $ctx->to->toDateString() }}" class="form-control form-control-sm"></div>
        @endif
        @if (in_array('granularity', $report->filters, true))
            <div class="col-6 col-md-2"><label class="form-label small" for="f_gran">{{ __('Group by') }}</label>
                <select id="f_gran" name="granularity" class="form-select form-select-sm">@foreach (\App\Reports\ReportContext::GRANULARITIES as $k => $l)<option value="{{ $k }}" @selected($ctx->granularity === $k)>{{ __($l) }}</option>@endforeach</select></div>
        @endif
        @foreach ($report->filters as $f)
            @continue(in_array($f, ['period', 'granularity', 'search'], true))
            <div class="col-6 col-md-2"><label class="form-label small" for="f_{{ $f }}">{{ __($filterLabels[$f] ?? ucfirst($f)) }}</label>
                @if (isset($options[$f]))
                    <select id="f_{{ $f }}" name="{{ $f }}" class="form-select form-select-sm"><option value="">{{ $report->requires === $f ? __('Choose…') : __('All') }}</option>
                        @foreach ($options[$f] as $v => $l)<option value="{{ $v }}" @selected((string) $ctx->filter($f) === (string) $v)>{{ __($l) }}</option>@endforeach</select>
                @else
                    <input id="f_{{ $f }}" name="{{ $f }}" value="{{ $ctx->filter($f) }}" class="form-control form-control-sm">
                @endif
            </div>
        @endforeach
        @if (in_array('search', $report->filters, true))
            <div class="col-md-2"><label class="form-label small" for="f_q">{{ __('Search') }}</label><input id="f_q" type="search" name="q" value="{{ $ctx->search }}" class="form-control form-control-sm" placeholder="{{ __('Search…') }}"></div>
        @endif
        @if ($ctx->sort)<input type="hidden" name="sort" value="{{ $ctx->sort }}"><input type="hidden" name="dir" value="{{ $ctx->dir }}">@endif
        <div class="col-auto d-flex gap-1"><button class="btn btn-primary btn-sm">{{ __('Apply') }}</button><a href="{{ route($routes['show'], $report->key) }}" class="btn btn-light btn-sm">{{ __('Reset') }}</a></div>
    </div>
</div></form>

<p class="small text-soft mb-2">@foreach ($description as $k => $v)<span class="me-3"><strong>{{ __($k) }}:</strong> {{ __($v) }}</span>@endforeach</p>
@if ($report->note)<div class="alert alert-light border small py-2"><em class="icon ni ni-info"></em> {{ __($report->note) }}</div>@endif

@if ($missing)
    <div class="alert alert-info">{{ __('Choose a') }} {{ strtolower($filterLabels[$report->requires] ?? $report->requires) }} {{ __('above to run this report.') }}</div>
@else
    @if ($kpis)
    <div class="row g-3 mb-3">
        @foreach ($kpis as $k)
            <div class="col-6 col-lg-3"><div class="card card-bordered h-100"><div class="card-body py-3">
                <div class="small text-soft">{{ __($k['label']) }}</div>
                <div class="fs-5 fw-bold text-break" data-kpi>{!! $kfmt($k) !!}</div>
                @if (! empty($k['hint']))<div class="small text-soft">{{ __($k['hint']) }}</div>@endif
            </div></div></div>
        @endforeach
    </div>
    @endif

    @if ($chart && collect($chart['datasets'])->flatMap(fn ($d) => $d['data'])->filter(fn ($v) => (float) $v != 0)->isNotEmpty())
    <div class="card card-bordered mb-3"><div class="card-body"><div style="position: relative; height: 280px;"><canvas id="reportChart" aria-label="{{ __($report->title) }}" role="img"></canvas></div></div></div>
    @endif

    <div class="card card-bordered">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0 align-middle" id="reportTable">
                <thead class="table-light"><tr>
                    @foreach ($columns as $col)
                        <th class="{{ $col->isNumeric() ? 'text-end' : '' }} text-nowrap" @if ($ctx->sort === $col->key) aria-sort="{{ $ctx->dir === 'asc' ? 'ascending' : 'descending' }}" @endif>
                            @if ($col->sortable)<a href="{{ $sortLink($col) }}" class="text-reset">{{ __($col->label) }}@if ($ctx->sort === $col->key) <em class="icon ni ni-arrow-{{ $ctx->dir === 'asc' ? 'up' : 'down' }}"></em>@endif</a>@else{{ __($col->label) }}@endif
                        </th>
                    @endforeach
                </tr></thead>
                <tbody>
                @forelse ($page as $row)
                    @php $style = $row['_style'] ?? null; @endphp
                    <tr class="{{ $style === 'heading' ? 'table-light fw-bold' : (in_array($style, ['total', 'grand'], true) ? 'fw-bold' : '') }} {{ $style === 'grand' ? 'border-top border-2' : '' }}">
                        @foreach ($columns as $col)<td class="{{ $col->isNumeric() ? 'text-end text-nowrap' : '' }}">{{ $col->format($row[$col->key] ?? null) }}</td>@endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columns) }}" class="text-center text-soft py-5">{{ __('No data for these filters.') }}</td></tr>
                @endforelse
                </tbody>
                @if ($totals && $page->total() > 0)
                <tfoot><tr class="fw-bold table-light">
                    @foreach ($columns as $i => $col)<td class="{{ $col->isNumeric() ? 'text-end text-nowrap' : '' }}">{{ $i === 0 ? __('Total') : (array_key_exists($col->key, $totals) ? $col->format($totals[$col->key]) : '') }}</td>@endforeach
                </tr></tfoot>
                @endif
            </table>
        </div>
        @if ($page->total() > 0)
        <div class="card-inner d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 px-3">
            <span class="small text-soft">{{ \App\Support\Prefs::number($page->firstItem() ?? 0) }}–{{ \App\Support\Prefs::number($page->lastItem() ?? 0) }} {{ __('of') }} {{ \App\Support\Prefs::number($page->total()) }} {{ __('rows · totals cover all rows') }}</span>
            <div class="d-flex align-items-center gap-2">
                <form method="GET" class="d-flex align-items-center gap-1">@foreach ($ctx->query() + (request('business') ? ['business' => request('business')] : []) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                    <label for="perPage" class="small text-soft">{{ __('Rows') }}</label><select id="perPage" name="per_page" class="form-select form-select-sm w-auto" onchange="this.form.submit()">@foreach ([25, 50, 100] as $n)<option @selected((int) request('per_page', 25) === $n)>{{ $n }}</option>@endforeach</select></form>
                {{ $page->onEachSide(1)->links() }}
            </div>
        </div>
        @endif
    </div>
@endif
@endsection
@push('scripts')
<script>
(function () {
    var p = document.getElementById('f_period');
    p && p.addEventListener('change', function () { document.querySelectorAll('[data-custom]').forEach(function (el) { el.classList.toggle('d-none', p.value !== 'custom'); }); });
    document.querySelectorAll('[data-export]').forEach(function (b) { b.closest('form').addEventListener('submit', function () { b.disabled = true; b.querySelector('span').textContent = 'Preparing…'; }); });
    var spec = @json($chart ? array_merge($chart, ['datasets' => array_map(fn ($d) => ['label' => __($d['label'])] + $d, $chart['datasets'])]) : null), el = document.getElementById('reportChart');
    if (!spec || !el) return;
    function draw() {
        var dark = document.documentElement.getAttribute('data-m24-theme') === 'dark';
        var palette = ['#6576ff', '#1ee0ac', '#f4bd0e', '#e85347', '#09c2de', '#816bff', '#ff63a5', '#364a63', '#8094ae', '#2bc580'];
        var grid = dark ? 'rgba(255,255,255,.08)' : 'rgba(0,0,0,.06)', text = dark ? '#b6c6e3' : '#526484';
        var donut = spec.type === 'doughnut';
        var datasets = spec.datasets.map(function (d, i) {
            var c = palette[i % palette.length];
            return Object.assign({ label: d.label, data: d.data, type: d.type || undefined,
                backgroundColor: donut ? palette : (d.type === 'line' || spec.type === 'line' ? c + '33' : c), borderColor: donut ? (dark ? '#1c2b46' : '#fff') : c,
                borderWidth: donut ? 2 : (d.type === 'line' || spec.type === 'line' ? 2 : 0), tension: .3, fill: false, pointRadius: 2 }, {});
        });
        new Chart(el, { type: spec.type, data: { labels: spec.labels, datasets: datasets }, options: {
            responsive: true, maintainAspectRatio: false, indexAxis: spec.horizontal ? 'y' : 'x',
            plugins: { legend: { display: donut || datasets.length > 1, labels: { color: text } } },
            scales: donut ? {} : { x: { stacked: !!spec.stacked, grid: { color: grid }, ticks: { color: text } }, y: { stacked: !!spec.stacked, grid: { color: grid }, ticks: { color: text } } } } });
    }
    if (window.Chart) { draw(); } else { var s = document.createElement('script'); s.src = 'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js'; s.onload = draw; document.head.appendChild(s); }
})();
</script>
@endpush
