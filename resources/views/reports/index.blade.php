@extends(($platform ?? false) ? 'platform.layouts.app' : 'layouts.business')
@section('title', __('Reports'))
@section('subtitle', ($platform ?? false) ? __('Platform reports: businesses, users, subscriptions and payments.') : __('Every report uses the same figures as the dashboard and exports to Excel, PDF or CSV.'))
@section('actions')
    <div class="d-flex flex-wrap gap-2">
        @if ($platform ?? false)
            <a href="{{ route('platform.reports.history') }}" class="btn btn-light"><em class="icon ni ni-download"></em><span>{{ __('Export history') }}</span></a>
        @else
            @can('reports.export')<a href="{{ route('reports.history') }}" class="btn btn-light"><em class="icon ni ni-download"></em><span>{{ __('Export history') }}</span></a>@endcan
            @can('reports.schedule')<a href="{{ route('reports.schedules.index') }}" class="btn btn-light"><em class="icon ni ni-clock"></em><span>{{ __('Scheduled reports') }} @if ($scheduleCount)<span class="badge text-bg-primary ms-1">{{ $scheduleCount }}</span>@endif</span></a>@endcan
        @endif
    </div>
@endsection
@section('content')
<div class="card card-bordered mb-3"><div class="card-body py-3">
    <label class="visually-hidden" for="reportSearch">{{ __('Find a report') }}</label>
    <input id="reportSearch" type="search" class="form-control" placeholder="{{ __('Find a report — e.g. profit, stock, customer, tax') }}" autocomplete="off">
</div></div>

@forelse ($groups as $group => $reports)
    <div class="mb-4" data-report-group>
        <h6 class="overline-title text-soft mb-2"><em class="icon ni {{ config('reports.groups.'.$group.'.icon') }}"></em> {{ config('reports.groups.'.$group.'.label', ucfirst($group)) }}</h6>
        <div class="row g-3">
            @foreach ($reports as $r)
                <div class="col-sm-6 col-xl-4" data-report-card data-text="{{ mb_strtolower(__($r->title).' '.__($r->description).' '.$r->title) }}">
                    <a href="{{ ($platform ?? false) ? route('platform.reports.show', $r->key) : route('reports.show', $r->key) }}" class="card card-bordered h-100 text-reset text-decoration-none m24-report-card">
                        <div class="card-body">
                            <h6 class="mb-1">{{ __($r->title) }}</h6>
                            <p class="small text-soft mb-0">{{ __($r->description) }}</p>
                            @if ($r->note && str_contains($r->note, 'Simplified'))<span class="badge text-bg-warning-soft mt-2">{{ __('Management report') }}</span>@endif
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
@empty
    <div class="alert alert-info">{{ __('No reports are available for your role. Ask the business owner for reporting access.') }}</div>
@endforelse
<p class="text-soft d-none" id="noMatch">{{ __('No report matches your search.') }}</p>

@if ($recent->isNotEmpty())
<div class="card card-bordered mt-2"><div class="card-body">
    <h6 class="card-title">{{ __('Your recent exports') }}</h6>
    @foreach ($recent as $e)
        <div class="d-flex justify-content-between small border-bottom py-1"><span>{{ __($e->report_title) }} · {{ strtoupper($e->format) }} · {{ \App\Support\Prefs::datetime($e->created_at) }}</span>
            @include('reports.partials.export-status', ['e' => $e, 'downloadRoute' => ($platform ?? false) ? 'platform.reports.download' : 'reports.download'])</div>
    @endforeach
</div></div>
@endif
@endsection
@push('scripts')
<style>.m24-report-card:hover { border-color: var(--bs-primary, #6576ff); box-shadow: 0 2px 10px rgba(0,0,0,.06); }</style>
<script>
(function () {
    var input = document.getElementById('reportSearch');
    input && input.addEventListener('input', function () {
        var q = input.value.trim().toLowerCase(), any = false;
        document.querySelectorAll('[data-report-group]').forEach(function (g) {
            var shown = 0;
            g.querySelectorAll('[data-report-card]').forEach(function (c) { var ok = !q || c.getAttribute('data-text').indexOf(q) !== -1; c.classList.toggle('d-none', !ok); if (ok) shown++; });
            g.classList.toggle('d-none', shown === 0); if (shown) any = true;
        });
        document.getElementById('noMatch').classList.toggle('d-none', any);
    });
})();
</script>
@endpush
