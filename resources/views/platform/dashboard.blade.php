@extends('platform.layouts.app')
@section('title', __('Platform dashboard'))
@section('subtitle', __('Businesses, subscriptions and revenue across :v1', ['v1' => app(\App\Services\Platform\PlatformSettings::class)->get('branding.platform_name')]))
@section('actions')
    @include('platform.partials.period-filter')
@endsection

@php $tzs = fn ($v) => 'TZS '.number_format((float) $v); @endphp

@section('content')
@if ($enforcement['open'] > 0)
    <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center" role="alert">
        <em class="icon ni ni-alert-circle fs-4"></em>
        <div class="flex-grow-1">{{ __(':v1 business(es) have an expired or suspended subscription but can still record sales, because subscription enforcement is set to ":v2".', ['v1' => $enforcement['open'], 'v2' => __($enforcement['mode'])]) }}</div>
        @can('platform.settings.manage')<a href="{{ route('platform.settings.edit') }}#subscriptions_enforcement" class="btn btn-sm btn-warning">{{ __('Review setting') }}</a>@endcan
    </div>
@endif
<div class="row g-gs mb-4">
    <div class="col-sm-6 col-xl-3">@include('platform.partials.kpi', ['label' => __('Registered businesses'), 'value' => \App\Support\Prefs::number($k['businesses_total']), 'icon' => 'ni-building', 'tone' => 'primary',
        'sub' => "<span class='text-success'>".e(__(':v1 active', ['v1' => $k['businesses_active']]))."</span> · <span class='text-danger'>".e(__(':v1 suspended', ['v1' => $k['businesses_suspended']]))."</span> · ".e(__(':v1 expired', ['v1' => $k['businesses_expired']])), 'href' => route('platform.businesses.index')])</div>
    <div class="col-sm-6 col-xl-3">@include('platform.partials.kpi', ['label' => __('Registered users'), 'value' => \App\Support\Prefs::number($k['users_total']), 'icon' => 'ni-users', 'tone' => 'info',
        'sub' => e(__(':v1 suspended', ['v1' => $k['users_suspended']])), 'href' => route('platform.users.index')])</div>
    <div class="col-sm-6 col-xl-3">@include('platform.partials.kpi', ['label' => __('Active subscriptions'), 'value' => \App\Support\Prefs::number($k['subscriptions_active']), 'icon' => 'ni-repeat', 'tone' => 'success',
        'sub' => e(__(':v1 on trial · :v2 inactive · :v3 pending', ['v1' => $k['subscriptions_trial'], 'v2' => $k['subscriptions_inactive'], 'v3' => $k['subscriptions_pending']])), 'href' => route('platform.subscriptions.index')])</div>
    <div class="col-sm-6 col-xl-3">@include('platform.partials.kpi', ['label' => __('Revenue (:v1)', ['v1' => __($period->label())]), 'value' => $tzs($k['revenue_period']), 'icon' => 'ni-coins', 'tone' => 'success',
        'sub' => e(__('This year: :v1', ['v1' => $tzs($k['revenue_year'])])), 'href' => route('platform.reports.show', ['revenue'] + $period->query())])</div>

    <div class="col-sm-6 col-xl-3">@include('platform.partials.kpi', ['label' => __('New registrations'), 'value' => \App\Support\Prefs::number($k['registrations_period']), 'icon' => 'ni-user-add', 'tone' => 'primary',
        'sub' => e(__('Today :v1 · Month :v2 · Year :v3', ['v1' => $k['registrations_today'], 'v2' => $k['registrations_month'], 'v3' => $k['registrations_year']]))])</div>
    <div class="col-sm-6 col-xl-3">@include('platform.partials.kpi', ['label' => __('Outstanding payments'), 'value' => $tzs($k['outstanding_amount']), 'icon' => 'ni-alert-circle', 'tone' => 'warning',
        'sub' => e(__(':v1 unpaid invoice(s) · :v2 payment(s) to verify', ['v1' => $k['outstanding_invoices'], 'v2' => $k['payments_pending']])), 'href' => route('platform.invoices.index', ['status' => 'outstanding'])])</div>
    <div class="col-sm-6 col-xl-3">@include('platform.partials.kpi', ['label' => __('Expiring in :v1 days', ['v1' => $k['expiring_days']]), 'value' => \App\Support\Prefs::number($k['expiring_count']), 'icon' => 'ni-clock', 'tone' => 'danger',
        'href' => route('platform.subscriptions.index', ['expiring' => 1])])</div>
    <div class="col-sm-6 col-xl-3">@include('platform.partials.kpi', ['label' => __('Renewals / cancellations'), 'value' => $k['renewals_period'].' / '.$k['cancellations_period'], 'icon' => 'ni-swap', 'tone' => 'info',
        'sub' => e(__(':v1 activations · :v2 expirations', ['v1' => $k['activations_period'], 'v2' => $k['expirations_period']]))])</div>
</div>

<div class="row g-gs mb-4">
    <div class="col-xl-8">
        <div class="card h-100"><div class="card-body">
            <h5 class="title mb-3">{{ __('Monthly subscription revenue (TZS, net of refunds)') }}</h5>
            <div class="m24-chart"><canvas id="chartRevenue" aria-label="{{ __('Monthly revenue chart') }}" role="img"></canvas></div>
        </div></div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100"><div class="card-body">
            <h5 class="title mb-3">{{ __('Active vs expired subscriptions') }}</h5>
            @if (array_sum($charts['subscription_status']['data']))
                <div class="m24-chart"><canvas id="chartStatus" role="img" aria-label="{{ __('Subscription status chart') }}"></canvas></div>
            @else
                @include('platform.partials.empty', ['icon' => 'ni-pie', 'title' => __('No subscriptions yet'), 'text' => __('Run php artisan mauzo:platform-setup to grandfather existing businesses.')])
            @endif
        </div></div>
    </div>
    <div class="col-xl-8">
        <div class="card h-100"><div class="card-body">
            <h5 class="title mb-3">{{ __('Business registrations (') }}{{ $period->label() }})</h5>
            <div class="m24-chart"><canvas id="chartRegistrations" role="img" aria-label="{{ __('Registrations chart') }}"></canvas></div>
        </div></div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100"><div class="card-body">
            <h5 class="title mb-3">{{ __('Plan distribution') }}</h5>
            @if (array_sum($charts['plans']['data']))
                <div class="m24-chart"><canvas id="chartPlans" role="img" aria-label="{{ __('Plan distribution chart') }}"></canvas></div>
            @else
                @include('platform.partials.empty', ['icon' => 'ni-package', 'title' => __('No active plans yet')])
            @endif
        </div></div>
    </div>
    <div class="col-xl-6">
        <div class="card h-100"><div class="card-body">
            <h5 class="title mb-3">{{ __('Payment collection (TZS by status)') }}</h5>
            <div class="m24-chart"><canvas id="chartCollection" role="img" aria-label="{{ __('Payment collection chart') }}"></canvas></div>
        </div></div>
    </div>
    <div class="col-xl-6">
        <div class="card h-100"><div class="card-body">
            <h5 class="title mb-1">{{ __('Business growth') }} &amp; {{ __('retention') }}</h5>
            <p class="small text-soft mb-2">{{ __('Retention = share of each month\'s new businesses that still hold an active/trial/grace subscription.') }}</p>
            <div class="m24-chart"><canvas id="chartGrowth" role="img" aria-label="{{ __('Growth and retention chart') }}"></canvas></div>
        </div></div>
    </div>
</div>

<div class="row g-gs">
    <div class="col-xl-4">
        <div class="card h-100"><div class="card-header"><h6 class="mb-0">{{ __('Payments awaiting verification') }}</h6></div>
            @forelse ($pendingPayments as $p)
                <a href="{{ route('platform.payments.show', $p) }}" class="d-flex justify-content-between px-3 py-2 border-bottom text-reset">
                    <span><span class="fw-medium">{{ $p->business?->name ?? $p->businessid }}</span><br><span class="small text-soft">{{ $p->reference }} · {{ $p->provider_reference }}</span></span>
                    <span class="fw-bold">{{ $tzs($p->amount) }}</span>
                </a>
            @empty
                @include('platform.partials.empty', ['icon' => 'ni-check-circle', 'title' => __('All payments verified')])
            @endforelse
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100"><div class="card-header"><h6 class="mb-0">{{ __('Expiring within 30 days') }}</h6></div>
            @forelse ($expiring as $s)
                <a href="{{ route('platform.subscriptions.show', $s) }}" class="d-flex justify-content-between px-3 py-2 border-bottom text-reset">
                    <span><span class="fw-medium">{{ $s->business?->name ?? $s->businessid }}</span><br><span class="small text-soft">{{ $s->plan?->name }} · @include('platform.partials.status', ['status' => $s->status])</span></span>
                    <span class="small">{{ \App\Support\Prefs::date($s->ends_at) }}</span>
                </a>
            @empty
                @include('platform.partials.empty', ['icon' => 'ni-calendar-check', 'title' => __('Nothing expiring soon')])
            @endforelse
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100"><div class="card-header"><h6 class="mb-0">{{ __('Newest businesses') }}</h6></div>
            @forelse ($recentBusinesses as $b)
                <a href="{{ route('platform.businesses.show', $b) }}" class="d-flex justify-content-between px-3 py-2 border-bottom text-reset">
                    <span><span class="fw-medium">{{ $b->name }}</span><br><span class="small text-soft">{{ $b->businessid }} · {{ $b->owner?->name }}</span></span>
                    <span class="small">{{ $b->created_at?->diffForHumans() ?? '—' }}</span>
                </a>
            @empty
                @include('platform.partials.empty', ['icon' => 'ni-building', 'title' => __('No businesses yet')])
            @endforelse
        </div>
    </div>
</div>
<p class="small text-soft mt-3">{{ __('Legacy subscription payments recorded before billing (marked paid):') }} {{ $tzs($k['legacy_paid_total']) }} {{ __('— see Payments → Legacy records.') }}</p>
@endsection

@push('scripts')
<script>
(function () {
    var c = @json($charts);
    var primary = getComputedStyle(document.documentElement).getPropertyValue('--m24-primary').trim() || '#5f38f9';
    var palette = [primary, '#1ee0ac', '#09c2de', '#f4bd0e', '#e85347', '#816bff', '#8091a7'];
    var money = function (v) { return 'TZS ' + Number(v).toLocaleString(); };
    var base = { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: true, position: 'bottom' } } };

    m24Chart('chartRevenue', { type: 'bar', data: { labels: c.revenue.labels, datasets: [{ label: @json(__('Net revenue')), data: c.revenue.data, backgroundColor: primary, borderRadius: 4 }] },
        options: Object.assign({}, base, { plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (x) { return money(x.raw); } } } }, scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return Number(v).toLocaleString(); } } } } }) });
    m24Chart('chartStatus', { type: 'doughnut', data: { labels: c.subscription_status.labels, datasets: [{ data: c.subscription_status.data, backgroundColor: ['#1ee0ac', '#09c2de', '#f4bd0e', '#e85347', '#8091a7'] }] }, options: base });
    m24Chart('chartRegistrations', { type: 'line', data: { labels: c.registrations.labels, datasets: [{ label: @json(__('New businesses')), data: c.registrations.data, borderColor: primary, backgroundColor: 'rgba(95,56,249,.12)', fill: true, cubicInterpolationMode: 'monotone' }] },
        options: Object.assign({}, base, { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }) });
    m24Chart('chartPlans', { type: 'doughnut', data: { labels: c.plans.labels, datasets: [{ data: c.plans.data, backgroundColor: palette }] }, options: base });
    m24Chart('chartCollection', { type: 'bar', data: { labels: c.collection.labels, datasets: [
        { label: @json(__('Verified')), data: c.collection.verified, backgroundColor: '#1ee0ac' },
        { label: @json(__('Pending')), data: c.collection.pending, backgroundColor: '#f4bd0e' },
        { label: 'Rejected / failed', data: c.collection.rejected, backgroundColor: '#e85347' } ] },
        options: Object.assign({}, base, { scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true } } }) });
    m24Chart('chartGrowth', { type: 'bar', data: { labels: c.growth.labels, datasets: [
        { type: 'bar', label: @json(__('New businesses')), data: c.growth.new, backgroundColor: primary, yAxisID: 'y' },
        { type: 'line', label: @json(__('Total businesses')), data: c.growth.cumulative, borderColor: '#09c2de', yAxisID: 'y', tension: .3 },
        { type: 'line', label: 'Retention %', data: c.growth.retention, borderColor: '#1ee0ac', yAxisID: 'y1', spanGaps: true, tension: .3 } ] },
        options: Object.assign({}, base, { scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, y1: { position: 'right', min: 0, max: 100, grid: { drawOnChartArea: false } } } }) });
})();
</script>
@endpush
