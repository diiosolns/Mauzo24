@extends('layouts.business')
@php
    use App\Support\Money;
    $k = $d['kpis'];
    $c = $d['charts'];
    $ins = $d['insights'];
    $can = $d['can'];
    $cur = $d['business']['currency'];
    $m = fn ($v) => Money::format($v === null ? null : (float) $v, $cur);
    $applies = $k['applies'];
    $q = $filter->toQuery();
    $periods = config('analytics.periods');
    $chips = [];
    if ($filter->category) { $chips['category'] = 'Category: '.$filter->category; }
    if ($filter->customerid) { $chips['customer'] = 'Customer: '.($selectedCustomer?->name ?? '#'.$filter->customerid); }
    if ($filter->type !== 'all') { $chips['type'] = config('analytics.transaction_types')[$filter->type]; }
    if ($filter->paymentStatus !== 'all') { $chips['payment_status'] = config('analytics.payment_statuses')[$filter->paymentStatus]; }
@endphp

@section('title', __('Business dashboard'))
@section('subtitle')
    {{ $d['business']['name'] }} · {{ $filter->label() }}@if ($filter->period !== 'custom') <span class="text-soft">({{ \App\Support\Prefs::date($filter->from) }} – {{ \App\Support\Prefs::date($filter->to) }})</span>@endif
@endsection

@section('actions')
<div class="d-flex flex-wrap gap-2 align-items-center">
    <form method="GET" action="{{ route('dashboard') }}" class="m24d-period-form" data-loading>
        @foreach (\Illuminate\Support\Arr::except($q, ['period', 'from', 'to', 'granularity']) as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
        <select name="period" class="form-select form-select-sm" aria-label="{{ __('Date period') }}" onchange="if (this.value === 'custom') { document.getElementById('m24dFiltersBtn').click(); this.value = '{{ $filter->period }}'; } else { this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit(); }">
            @foreach ($periods as $value => $label)
                <option value="{{ $value }}" @selected($filter->period === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </form>
    <button type="button" class="btn btn-sm btn-outline-primary" id="m24dFiltersBtn" data-bs-toggle="modal" data-bs-target="#m24dFilters">
        <em class="icon ni ni-filter-alt"></em><span>{{ __('Filters') }} @if ($filter->hasAdvancedFilters())<span class="badge bg-primary ms-1">{{ count($chips) }}</span>@endif</span>
    </button>
    @if ($can['export'] && $isActiveBusiness)
        <a href="{{ route('exports.index') }}" class="btn btn-sm btn-light"><em class="icon ni ni-download"></em><span>{{ __('Export') }}</span></a>
    @endif
</div>
@endsection

@section('content')
<div class="m24d" id="m24d">
@include('backend.analytics.partials.styles')

{{-- Active filters & context --}}
@if ($chips || ! $isActiveBusiness)
<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
    @if (! $isActiveBusiness)
        <span class="m24d-chip m24d-chip-info"><em class="icon ni ni-info"></em>{{ __('Viewing') }} {{ $d['business']['name'] }} {{ __('— your active business is different.') }}
            <a href="{{ route('dashboard.switch', $filter->businessid) }}" class="ms-1">{{ __('Switch to it') }}</a></span>
    @endif
    @foreach ($chips as $name => $label)
        <a class="m24d-chip" href="{{ route('dashboard', \Illuminate\Support\Arr::except($q, [$name])) }}" title="{{ __('Remove this filter') }}">{{ $label }} <em class="icon ni ni-cross"></em></a>
    @endforeach
    @if ($chips)
        <a class="small" href="{{ route('dashboard', \Illuminate\Support\Arr::only($q, ['business', 'period', 'from', 'to'])) }}">{{ __('Clear filters') }}</a>
    @endif
</div>
@endif

@if (! empty($guide))
    @include('backend.analytics.partials.getting-started', ['guide' => $guide])
@endif

{{-- Quick actions --}}
@if ($isActiveBusiness)
<div class="m24d-actions mb-3">
    @if ($can['create_sale'])<a href="{{ route('sales.add') }}" class="btn btn-primary btn-sm"><em class="icon ni ni-plus"></em><span>{{ __('New sale') }}</span></a>@endif
    @if ($can['create_sale'] && \Illuminate\Support\Facades\Route::has('transaction.scan'))<a href="{{ route('transaction.scan') }}" class="btn btn-light btn-sm"><em class="icon ni ni-scan"></em><span>{{ __('Scan to sell') }}</span></a>@endif
    @if ($can['create_purchase'])<a href="{{ route('purchases.add') }}" class="btn btn-light btn-sm"><em class="icon ni ni-cart"></em><span>{{ __('New purchase') }}</span></a>@endif
    @if ($can['create_expense'])<a href="{{ route('expense.add') }}" class="btn btn-light btn-sm"><em class="icon ni ni-wallet-out"></em><span>{{ __('Record expense') }}</span></a>@endif
    @if ($can['adjust_inventory'])<a href="{{ route('product.add') }}" class="btn btn-light btn-sm"><em class="icon ni ni-package"></em><span>{{ __('Add product') }}</span></a>@endif
    @if ($can['manage_customers'])<a href="{{ route('customer.add') }}" class="btn btn-light btn-sm"><em class="icon ni ni-user-add"></em><span>{{ __('Add customer') }}</span></a>@endif
</div>
@endif

{{-- KPI cards --}}
@if ($can['sales'])
<h6 class="m24d-section-title">{{ __('Revenue') }} &amp; {{ __('cash') }}</h6>
<div class="row g-3 mb-3">
    @include('backend.analytics.partials.kpi', ['key' => 'sales_revenue', 'label' => __('Total sales'), 'icon' => 'ni-coins', 'tone' => 'primary',
        'value' => $m($k['sales_revenue']), 'growth' => $k['sales_growth'], 'na' => ! $applies['sales'],
        'sub' => trans_choice(':n sale · vs previous period|:n sales · vs previous period', $k['sales_count'], ['n' => $k['sales_count']]),
        'hint' => __('Product sales recorded in the period (invoice lines), excluding cancelled sales. Growth compares total revenue with the previous period of the same length.')])
    @include('backend.analytics.partials.kpi', ['key' => 'other_income', 'label' => __('Other income'), 'icon' => 'ni-briefcase', 'tone' => 'info',
        'value' => $m($k['other_income']), 'na' => ! $applies['sales'], 'sub' => __('Services · total revenue :v1', ['v1' => $m($k['total_revenue'])]),
        'hint' => __('Income from services sold (not product sales). Total revenue = sales + other income.')])
    @include('backend.analytics.partials.kpi', ['key' => 'cash_received', 'label' => __('Cash received'), 'icon' => 'ni-wallet-in', 'tone' => 'success',
        'value' => $m($k['cash_received']), 'na' => ! $applies['sales'],
        'sub' => $k['invoiced'] > 0 ? __(':v1% of invoiced collected', ['v1' => round($k['cash_received'] / $k['invoiced'] * 100)]) : __('Collected on sales'),
        'hint' => __('Money actually collected on the sales of this period (amount paid, capped at the invoice total). Differs from sales when customers buy on credit.')])
    @include('backend.analytics.partials.kpi', ['key' => 'average_transaction_value', 'label' => __('Avg. transaction value'), 'icon' => 'ni-tranx', 'tone' => 'purple',
        'value' => $m($k['average_transaction_value']), 'na' => ! $applies['sales'], 'sub' => __('Revenue ÷ number of sales'),
        'hint' => __('Total revenue divided by the number of sales invoices in the period.')])
</div>
@endif

<h6 class="m24d-section-title">{{ __('Costs') }} &amp; {{ __('profit') }}</h6>
<div class="row g-3 mb-3">
    @if ($can['purchases'])
        @include('backend.analytics.partials.kpi', ['key' => 'purchases', 'label' => __('Purchases'), 'icon' => 'ni-cart', 'tone' => 'warning',
            'value' => $m($k['purchases']), 'na' => ! $applies['purchases'], 'sub' => trans_choice(':n bill · added to stock|:n bills · added to stock', $k['purchases_count'], ['n' => $k['purchases_count']]),
            'hint' => __('Stock and goods bought in the period. Purchases become inventory; they reduce profit only through the cost of goods sold.')])
    @endif
    @if ($can['expenses'])
        @include('backend.analytics.partials.kpi', ['key' => 'operating_expenses', 'label' => __('Operating expenses'), 'icon' => 'ni-wallet-out', 'tone' => 'danger',
            'value' => $m($k['operating_expenses']), 'na' => ! $applies['expenses'],
            'sub' => $k['expenses_pending_approval'] > 0 ? __(':v1 awaiting approval', ['v1' => $m($k['expenses_pending_approval'])]) : trans_choice(':n expense|:n expenses', $k['expenses_count'], ['n' => $k['expenses_count']]),
            'hint' => __('Running costs (rent, salaries, utilities…) recorded in the period. Rejected expenses are excluded.')])
    @endif
    @if ($can['sales'])
        @include('backend.analytics.partials.kpi', ['key' => 'gross_profit', 'label' => __('Gross profit'), 'icon' => 'ni-growth', 'tone' => 'success',
            'value' => $m($k['gross_profit']), 'growth' => $k['gross_profit_growth'], 'na' => ! $applies['sales'],
            'sub' => ($k['gross_margin'] !== null ? __(':v1% margin', ['v1' => $k['gross_margin']]).' · ' : '').__('COGS :v1', ['v1' => $m($k['cogs'])]),
            'hint' => __('Revenue minus the cost of the goods actually sold (at average stock cost when sold) and direct service costs. Not "sales minus purchases".')])
    @endif
    @if ($k['operating_profit'] !== null)
        @include('backend.analytics.partials.kpi', ['key' => 'operating_profit', 'label' => __('Est. operating profit'), 'icon' => 'ni-trend-up', 'tone' => $k['operating_profit'] >= 0 ? 'success' : 'danger',
            'value' => $m($k['operating_profit']), 'na' => ! $applies['operating_profit'], 'sub' => __('Gross profit − operating expenses'),
            'hint' => __('Estimated profit from operations: gross profit minus operating expenses. Excludes tax, depreciation and owner drawings.')])
    @endif
</div>

<h6 class="m24d-section-title">{{ __('Balances, stock') }} &amp; {{ __('customers') }}</h6>
<div class="row g-3 mb-4">
    @if ($can['sales'])
        @include('backend.analytics.partials.kpi', ['key' => 'receivables', 'label' => __('Owed by customers'), 'icon' => 'ni-user-list', 'tone' => 'info',
            'value' => $m($k['receivables']), 'na' => ! $applies['sales'], 'sub' => __('Outstanding as of :v1', ['v1' => \App\Support\Prefs::date($filter->to)]),
            'hint' => __('Unpaid balances on all sales invoices up to the end of the period (receivables).')])
    @endif
    @if ($can['purchases'])
        @include('backend.analytics.partials.kpi', ['key' => 'payables', 'label' => __('Owed to suppliers'), 'icon' => 'ni-truck', 'tone' => 'warning',
            'value' => $m($k['payables']), 'na' => ! $applies['purchases'], 'sub' => __('Outstanding as of :v1', ['v1' => \App\Support\Prefs::date($filter->to)]),
            'hint' => __('Unpaid balances on all purchase bills up to the end of the period (payables).')])
    @endif
    @if ($can['inventory'])
        @include('backend.analytics.partials.kpi', ['key' => 'inventory_value', 'label' => __('Inventory value'), 'icon' => 'ni-package', 'tone' => 'purple',
            'value' => $m($k['inventory_value']), 'sub' => __(':v1 products in stock · now', ['v1' => $k['products_in_stock']]),
            'hint' => __('Current stock on hand valued at average cost (not selling price). Inventory is a current snapshot, not historical.')])
        @include('backend.analytics.partials.kpi', ['key' => 'low_stock_count', 'label' => __('Low-stock products'), 'icon' => 'ni-alert-circle', 'tone' => $k['low_stock_count'] > 0 ? 'danger' : 'success',
            'value' => \App\Support\Prefs::number($k['low_stock_count']), 'sub' => __('At or below reorder level'),
            'hint' => __('Products whose quantity is at or below their reorder level (default :v1).', ['v1' => config('analytics.low_stock_threshold')])])
    @endif
    @if ($can['sales'])
        @include('backend.analytics.partials.kpi', ['key' => 'total_customers', 'label' => __('Customers'), 'icon' => 'ni-users', 'tone' => 'primary',
            'value' => \App\Support\Prefs::number($k['total_customers']), 'sub' => __(':v1 new · :v2 bought in period', ['v1' => $k['new_customers'], 'v2' => $k['active_customers']]),
            'hint' => __('Active customers on record; new = added in the period; bought = customers with at least one sale in the period.')])
    @endif
</div>

{{-- Charts --}}
@if (! empty($c['locked']))
    <div class="m24d-card mb-4 text-center p-4">
        <em class="icon ni ni-lock-alt fs-2 text-soft"></em>
        <h6 class="mt-2">{{ __('Charts and analytics are not included in your current plan') }}</h6>
        <p class="text-soft small mb-2">{{ __('Your KPIs and alerts are still shown. Upgrade to see trends, top products and customers, and more.') }}</p>
        @if ($can['subscriptions'])<a href="{{ route('billing.index') }}" class="btn btn-sm btn-primary">{{ __('View plans') }}</a>@endif
    </div>
@else
<div class="row g-3 mb-4">
    @if (! empty($c['trend']) && $can['sales'])
    <div class="col-12">
        <div class="m24d-card">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div class="m24d-tabs" role="tablist" aria-label="{{ __('Trend view') }}">
                    <button type="button" class="active" data-trend-view="sales">{{ __('Sales trend') }}</button>
                    @if (isset($c['trend']['expenses']))<button type="button" data-trend-view="sales_expenses">{{ __('Sales vs expenses') }}</button>@endif
                    <button type="button" data-trend-view="revenue_profit">{{ __('Revenue vs gross profit') }}</button>
                    @if (isset($c['trend']['expenditure']))<button type="button" data-trend-view="income_expenditure">{{ __('Income') }} &amp; {{ __('expenditure') }}</button>@endif
                </div>
                <div class="m24d-tabs m24d-tabs-sm" role="tablist" aria-label="{{ __('Granularity') }}">
                    @foreach (['day' => 'Daily', 'week' => 'Weekly', 'month' => 'Monthly'] as $g => $label)
                        <button type="button" data-granularity="{{ $g }}" class="{{ $c['trend']['granularity'] === $g ? 'active' : '' }}">{{ __($label) }}</button>
                    @endforeach
                </div>
            </div>
            <div class="m24d-chart m24d-chart-lg" data-chart="trend"><div class="m24d-skeleton"></div><canvas id="chTrend" aria-label="{{ __('Trend chart') }}" role="img"></canvas></div>
            <p class="small text-soft mb-0 mt-2" data-trend-note></p>
        </div>
    </div>
    @endif

    @if ($c['sales_by_category'] !== null)
    <div class="col-md-6 col-xl-4">
        <div class="m24d-card h-100"><h6 class="m24d-card-title">{{ __('Sales by product category') }}</h6>
            <div class="m24d-chart" data-chart="category"><div class="m24d-skeleton"></div><canvas id="chCategory" role="img" aria-label="{{ __('Sales by category') }}"></canvas></div></div>
    </div>
    @endif
    @if ($c['payment_methods'] !== null)
    <div class="col-md-6 col-xl-4">
        <div class="m24d-card h-100"><h6 class="m24d-card-title">{{ __('Payment methods') }} <span class="text-soft small fw-normal">{{ __('(cash collected)') }}</span></h6>
            <div class="m24d-chart" data-chart="payments"><div class="m24d-skeleton"></div><canvas id="chPayments" role="img" aria-label="{{ __('Payment methods') }}"></canvas></div></div>
    </div>
    @endif
    @if ($c['receivables_aging'] !== null)
    <div class="col-md-12 col-xl-4">
        <div class="m24d-card h-100"><h6 class="m24d-card-title">{{ __('Outstanding receivables by age') }}</h6>
            <div class="m24d-chart" data-chart="aging"><div class="m24d-skeleton"></div><canvas id="chAging" role="img" aria-label="{{ __('Receivables aging') }}"></canvas></div></div>
    </div>
    @endif

    @if ($c['top_products'] !== null)
    <div class="col-xl-6">
        <div class="m24d-card h-100"><h6 class="m24d-card-title">{{ __('Top-selling products') }}</h6>
            <div class="m24d-chart" data-chart="products"><div class="m24d-skeleton"></div><canvas id="chProducts" role="img" aria-label="{{ __('Top products') }}"></canvas></div></div>
    </div>
    @endif
    @if ($c['top_customers'] !== null)
    <div class="col-xl-6">
        <div class="m24d-card h-100"><h6 class="m24d-card-title">{{ __('Top customers') }}</h6>
            @if (count($c['top_customers']))
                <div class="table-responsive"><table class="table table-sm m24d-table mb-0">
                    <thead><tr><th>{{ __('Customer') }}</th><th class="text-end">{{ __('Invoices') }}</th><th class="text-end">{{ __('Invoiced') }}</th><th class="text-end">{{ __('Outstanding') }}</th></tr></thead>
                    <tbody>
                    @foreach ($c['top_customers'] as $row)
                        <tr><td class="text-truncate" style="max-width:220px">
                                @if ($row['id'] && $isActiveBusiness && $can['manage_customers'])<a href="{{ route('customer.show', $row['id']) }}">{{ $row['name'] }}</a>@else{{ $row['name'] }}@endif</td>
                            <td class="text-end">{{ $row['invoices'] }}</td><td class="text-end">{{ $m($row['invoiced']) }}</td>
                            <td class="text-end {{ $row['outstanding'] > 0 ? 'text-danger' : 'text-soft' }}">{{ $m($row['outstanding']) }}</td></tr>
                    @endforeach
                    </tbody></table></div>
            @else
                @include('backend.analytics.partials.empty', ['icon' => 'ni-users', 'title' => __('No customer sales in this period')])
            @endif
        </div>
    </div>
    @endif

    @if ($c['inventory_movement'] !== null)
    <div class="col-xl-6">
        <div class="m24d-card h-100"><h6 class="m24d-card-title">{{ __('Inventory movement') }} <span class="text-soft small fw-normal">{{ __('(units in vs out)') }}</span></h6>
            <div class="m24d-chart" data-chart="movement"><div class="m24d-skeleton"></div><canvas id="chMovement" role="img" aria-label="{{ __('Inventory movement') }}"></canvas></div></div>
    </div>
    @endif
    @if (! empty($c['comparison']))
    <div class="col-xl-6">
        <div class="m24d-card h-100"><h6 class="m24d-card-title">{{ __('Business performance comparison') }}</h6>
            <div class="m24d-chart" data-chart="comparison"><div class="m24d-skeleton"></div><canvas id="chComparison" role="img" aria-label="{{ __('Business comparison') }}"></canvas></div></div>
    </div>
    @endif
</div>
@endif

{{-- Insights --}}
<h6 class="m24d-section-title">{{ __('Insights') }}</h6>
<div class="row g-3 mb-4">
    @if ($ins['sales_decline'] !== null)
    <div class="col-md-6 col-xl-4">
        <div class="m24d-card h-100 m24d-insight {{ $ins['sales_decline']['declining'] ? 'm24d-insight-danger' : 'm24d-insight-ok' }}">
            <h6 class="m24d-card-title"><em class="icon ni {{ $ins['sales_decline']['declining'] ? 'ni-trend-down' : 'ni-trend-up' }}"></em> {{ __('Sales direction') }}</h6>
            @if ($ins['sales_decline']['declining'])
                <p class="mb-1 fw-medium">{{ __('Sales are declining.') }}</p>
            @else
                <p class="mb-1 fw-medium">{{ __('No decline detected.') }}</p>
            @endif
            <ul class="small mb-0 ps-3">
                <li>@if ($ins['sales_decline']['change'] === null) {{ __('No sales in the previous period to compare with.') }}
                    @else {{ __('Revenue') }} {{ $ins['sales_decline']['change'] >= 0 ? 'up' : 'down' }} {{ \App\Support\Prefs::number(abs($ins['sales_decline']['change']), 1) }}{{ __('% vs previous period (') }}{{ $m($ins['sales_decline']['previous_revenue']) }} → {{ $m($ins['sales_decline']['revenue']) }}). @endif</li>
                <li>{{ $ins['sales_decline']['weekly_decline_streak'] > 0 ? __('Weekly sales fell ').$ins['sales_decline']['weekly_decline_streak'].' week(s) in a row.' : __('No consecutive weekly declines in the last 4 weeks.') }}</li>
            </ul>
        </div>
    </div>
    @endif

    @if ($ins['low_stock'] !== null)
    <div class="col-md-6 col-xl-4">
        <div class="m24d-card h-100 m24d-insight {{ $ins['low_stock']['count'] ? 'm24d-insight-warning' : 'm24d-insight-ok' }}">
            <h6 class="m24d-card-title"><em class="icon ni ni-alert-circle"></em> {{ __('Low-stock alerts') }} <span class="badge bg-light text-dark">{{ $ins['low_stock']['count'] }}</span></h6>
            @forelse ($ins['low_stock']['items'] as $p)
                <div class="m24d-row"><span class="text-truncate">{{ $p['name'] }}</span>
                    <span class="{{ $p['out_of_stock'] ? 'text-danger fw-bold' : 'text-warning' }}">{{ $p['out_of_stock'] ? __('Out of stock') : \App\Support\Money::qty($p['qty']).' left' }} <span class="text-soft">/ {{ \App\Support\Money::qty($p['reorder_level']) }}</span></span></div>
            @empty
                <p class="small text-soft mb-0">{{ __('All products are above their reorder level.') }}</p>
            @endforelse
            @if ($ins['low_stock']['count'] && $isActiveBusiness)<a class="small d-inline-block mt-2" href="{{ route('product.index') }}">{{ __('Manage stock →') }}</a>@endif
        </div>
    </div>
    @endif

    @if ($ins['overdue_invoices'] !== null)
    <div class="col-md-6 col-xl-4">
        <div class="m24d-card h-100 m24d-insight {{ $ins['overdue_invoices']['count'] ? 'm24d-insight-danger' : 'm24d-insight-ok' }}">
            <h6 class="m24d-card-title"><em class="icon ni ni-clock"></em> {{ __('Overdue invoices') }} <span class="badge bg-light text-dark">{{ $ins['overdue_invoices']['count'] }}</span></h6>
            @if ($ins['overdue_invoices']['count'])<p class="small mb-2">{{ $m($ins['overdue_invoices']['total']) }} {{ __('past due.') }}</p>@endif
            @forelse ($ins['overdue_invoices']['items'] as $inv)
                <div class="m24d-row"><span class="text-truncate">
                    @if ($isActiveBusiness)<a href="{{ route('sales.show', $inv['transid']) }}">#{{ $inv['transid'] }}</a>@else #{{ $inv['transid'] }} @endif · {{ $inv['customer'] }}</span>
                    <span><span class="text-danger">{{ $m($inv['balance']) }}</span> <span class="text-soft small">{{ $inv['days_overdue'] }}d</span></span></div>
            @empty
                <p class="small text-soft mb-0">{{ __('No overdue customer invoices.') }}</p>
            @endforelse
        </div>
    </div>
    @endif

    @if ($ins['expense_spikes'] !== null)
    <div class="col-md-6 col-xl-4">
        <div class="m24d-card h-100 m24d-insight {{ count($ins['expense_spikes']) ? 'm24d-insight-warning' : 'm24d-insight-ok' }}">
            <h6 class="m24d-card-title"><em class="icon ni ni-wallet-out"></em> {{ __('Unusual expense increases') }}</h6>
            @forelse ($ins['expense_spikes'] as $s)
                <div class="m24d-row"><span class="text-truncate">{{ $s['category'] }}</span>
                    <span>{{ $m($s['current']) }} <span class="text-danger small">{{ $s['change'] === null ? 'new' : '+'.\App\Support\Prefs::number($s['change'], 0).'%' }}</span></span></div>
            @empty
                <p class="small text-soft mb-0">{{ __('No expense category grew unusually compared with the previous period.') }}</p>
            @endforelse
        </div>
    </div>
    @endif

    @if ($ins['best_products'] !== null)
    <div class="col-md-6 col-xl-4">
        <div class="m24d-card h-100 m24d-insight m24d-insight-ok">
            <h6 class="m24d-card-title"><em class="icon ni ni-star"></em> {{ __('Best-performing products') }} <span class="text-soft small fw-normal">{{ __('(gross profit)') }}</span></h6>
            @forelse ($ins['best_products'] as $p)
                <div class="m24d-row"><span class="text-truncate">{{ $p['name'] }}</span><span>{{ $m($p['gross_profit']) }} <span class="text-soft small">{{ $p['margin'] !== null ? $p['margin'].'%' : '' }}</span></span></div>
            @empty
                <p class="small text-soft mb-0">{{ __('No product sales in this period.') }}</p>
            @endforelse
        </div>
    </div>
    @endif

    @if ($ins['slow_moving'] !== null)
    <div class="col-md-6 col-xl-4">
        <div class="m24d-card h-100 m24d-insight {{ $ins['slow_moving']['count'] ? 'm24d-insight-warning' : 'm24d-insight-ok' }}">
            <h6 class="m24d-card-title"><em class="icon ni ni-histroy"></em> {{ __('Slow-moving inventory') }} <span class="badge bg-light text-dark">{{ $ins['slow_moving']['count'] }}</span></h6>
            @if ($ins['slow_moving']['count'])<p class="small mb-2">{{ __('No sales in') }} {{ $ins['slow_moving']['days'] }} {{ __('days ·') }} {{ $m($ins['slow_moving']['value']) }} {{ __('tied up in stock.') }}</p>@endif
            @forelse ($ins['slow_moving']['items'] as $p)
                <div class="m24d-row"><span class="text-truncate">{{ $p['name'] }}</span><span>{{ \App\Support\Money::qty($p['qty']) }} {{ __('units ·') }} {{ $m($p['value']) }}</span></div>
            @empty
                <p class="small text-soft mb-0">{{ __('Every product in stock sold in the last') }} {{ $ins['slow_moving']['days'] }} {{ __('days.') }}</p>
            @endforelse
        </div>
    </div>
    @endif

    @if ($ins['obligations'] !== null)
    <div class="col-md-6 col-xl-4">
        <div class="m24d-card h-100 m24d-insight {{ $ins['obligations']['count'] ? 'm24d-insight-warning' : 'm24d-insight-ok' }}">
            <h6 class="m24d-card-title"><em class="icon ni ni-calendar-alt"></em> {{ __('Upcoming financial obligations') }}</h6>
            @if ($ins['obligations']['count'])<p class="small mb-2">{{ $m($ins['obligations']['total']) }} {{ __('due within') }} {{ config('analytics.obligation_window_days') }} {{ __('days or overdue.') }}</p>@endif
            @forelse ($ins['obligations']['items'] as $o)
                <div class="m24d-row"><span class="text-truncate">{{ $o['label'] }}</span>
                    <span><span class="{{ $o['overdue'] ? 'text-danger' : '' }}">{{ $m($o['amount']) }}</span> <span class="text-soft small">{{ $o['overdue'] ? 'overdue' : \Carbon\Carbon::parse($o['due'])->format('d M') }}</span></span></div>
            @empty
                <p class="small text-soft mb-0">{{ __('Nothing due in the next') }} {{ config('analytics.obligation_window_days') }} {{ __('days.') }}</p>
            @endforelse
        </div>
    </div>
    @endif

    <div class="col-md-6 col-xl-4">
        <div class="m24d-card h-100 m24d-insight">
            <h6 class="m24d-card-title"><em class="icon ni ni-activity-round"></em> {{ __('Recent business activity') }}</h6>
            @forelse ($ins['recent_activity'] as $a)
                <div class="m24d-row"><span class="text-truncate"><span class="fw-medium">{{ $a['user'] }}</span> {{ $a['text'] }}</span><span class="text-soft small text-nowrap">{{ $a['ago'] }}</span></div>
            @empty
                <p class="small text-soft mb-0">{{ __('No recorded activity yet.') }}</p>
            @endforelse
        </div>
    </div>
</div>

{{-- Recent transactions --}}
@if ($can['sales'] || $can['purchases'])
<div class="m24d-card mb-4">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="m24d-card-title mb-0">{{ __('Recent transactions') }}</h6>
        @if ($isActiveBusiness)<a href="{{ route('transaction.index') }}" class="small">{{ __('View all →') }}</a>@endif
    </div>
    @if (count($d['recent']))
    <div class="table-responsive"><table class="table table-sm m24d-table mb-0">
        <thead><tr><th>{{ __('Date') }}</th><th>{{ __('No.') }}</th><th>{{ __('Type') }}</th><th>{{ __('Customer / supplier') }}</th><th class="text-end">{{ __('Total') }}</th><th class="text-end">{{ __('Balance') }}</th><th>{{ __('Status') }}</th><th class="d-none d-md-table-cell">{{ __('Method') }}</th></tr></thead>
        <tbody>
        @foreach ($d['recent'] as $t)
            <tr>
                <td class="text-nowrap">{{ $t['date'] ? \App\Support\Prefs::date($t['date']) : '—' }}</td>
                <td>@if ($isActiveBusiness)<a href="{{ route($t['kind'] === 'sale' ? 'sales.show' : 'purchases.show', $t['transid']) }}">#{{ $t['transid'] }}</a>@else #{{ $t['transid'] }} @endif</td>
                <td><span class="m24d-badge {{ $t['kind'] === 'sale' ? 'm24d-up' : 'm24d-flat' }}">{{ $t['kind'] === 'sale' ? __('Sale') : __('Purchase') }}</span></td>
                <td class="text-truncate" style="max-width:200px">{{ $t['party'] }}</td>
                <td class="text-end text-nowrap">{{ $m($t['total']) }}</td>
                <td class="text-end text-nowrap {{ $t['balance'] > 0 ? 'text-danger' : 'text-soft' }}">{{ $m($t['balance']) }}</td>
                <td><span class="m24d-status m24d-status-{{ $t['status'] }}">{{ ['paid' => 'Paid', 'partial' => 'Partly paid', 'unpaid' => 'Unpaid'][$t['status']] }}</span></td>
                <td class="d-none d-md-table-cell text-soft">{{ $t['method'] ?? '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    @else
        @include('backend.analytics.partials.empty', ['icon' => 'ni-tranx', 'title' => __('No transactions match these filters'), 'text' => __('Try a longer period or clear some filters.')])
    @endif
</div>
@endif

<p class="small text-soft">{{ __('Figures are calculated from your recorded transactions. Profit uses the stock cost captured at the moment of sale; purchases add to inventory and are not deducted directly. Cancelled and reversed transactions are excluded.') }}</p>

@include('backend.analytics.partials.filters-modal')
<div class="m24d-loading" id="m24dLoading" aria-hidden="true"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">{{ __('Loading…') }}</span></div></div>
</div>
@endsection

@push('scripts')
@include('backend.analytics.partials.scripts')
@endpush
