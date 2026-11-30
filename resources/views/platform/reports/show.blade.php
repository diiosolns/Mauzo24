@extends('platform.layouts.app')
@section('title', $result['title'])
@section('subtitle', $report === 'subscriptions' ? 'Current subscription per business' : $period->label())
@section('actions')
    <div class="d-flex gap-2 align-items-end flex-wrap">
        @if ($report !== 'subscriptions') @include('platform.partials.period-filter', ['keep' => request()->only(['status', 'method', 'event', 'businessid', 'user_id'])]) @endif
        <a href="{{ route('platform.reports.export', [$report] + request()->query()) }}" class="btn btn-outline-primary"><em class="icon ni ni-download"></em><span>Export CSV</span></a>
    </div>
@endsection

@section('content')
@if (in_array($report, ['registrations', 'collections', 'subscriptions', 'audit']))
<form method="GET" class="card mb-3"><div class="card-body row g-2 align-items-end">
    @foreach ($period->query() as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
    @if ($report === 'registrations')
        <div class="col-md-3"><label class="form-label small" for="status">Business status</label><select id="status" name="status" class="form-select"><option value="">Any</option>@foreach (['Active', 'Suspended', 'Archived'] as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select></div>
    @elseif ($report === 'collections')
        <div class="col-md-3"><label class="form-label small" for="status">Status</label><select id="status" name="status" class="form-select"><option value="">Any</option>@foreach (['pending', 'verified', 'rejected', 'failed', 'partially_refunded', 'refunded'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label small" for="method">Method</label><select id="method" name="method" class="form-select"><option value="">Any</option>@foreach (config('platform.payment_methods') as $k => $l)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $l }}</option>@endforeach</select></div>
    @elseif ($report === 'subscriptions')
        <div class="col-md-3"><label class="form-label small" for="status">Status</label><select id="status" name="status" class="form-select"><option value="">Any</option>@foreach (['trial', 'active', 'grace', 'expired', 'suspended'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
    @elseif ($report === 'audit')
        <div class="col-md-3"><label class="form-label small" for="event">Event starts with</label><input id="event" name="event" class="form-control" value="{{ request('event') }}" placeholder="e.g. platform. or auth.login"></div>
        <div class="col-md-3"><label class="form-label small" for="businessid">Business ID</label><input id="businessid" name="businessid" class="form-control" value="{{ request('businessid') }}"></div>
        <div class="col-md-2"><label class="form-label small" for="user_id">User ID</label><input id="user_id" name="user_id" type="number" class="form-control" value="{{ request('user_id') }}"></div>
    @endif
    <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Apply</button></div>
</div></form>
@endif

@if (!empty($result['summary']))
<div class="row g-gs mb-3">
    @foreach ($result['summary'] as $label => $value)
        <div class="col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body py-3"><div class="small text-soft text-uppercase">{{ $label }}</div><div class="fs-5 fw-bold">{{ is_numeric($value) ? number_format($value) : $value }}</div></div></div></div>
    @endforeach
</div>
@endif

<div class="card">
    @if (collect($rows)->isEmpty())
        @include('platform.partials.empty', ['icon' => 'ni-bar-chart', 'title' => 'No data for this selection', 'text' => 'Try a wider period or different filters.'])
    @else
    <div class="table-responsive"><table class="table table-sm table-hover mb-0 small">
        <thead class="table-light"><tr>@foreach ($result['columns'] as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
        <tbody>
        @foreach ($rows as $row)
            @php $m = ($result['map'])($row); @endphp
            <tr>@foreach (array_keys($result['columns']) as $k)<td>{{ $m[$k] ?? '' }}</td>@endforeach</tr>
        @endforeach
        </tbody>
    </table></div>
    @if ($rows instanceof \Illuminate\Contracts\Pagination\Paginator)<div class="card-body">{{ $rows->links() }}</div>@endif
    @endif
</div>
@endsection
