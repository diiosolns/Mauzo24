@extends('platform.layouts.app')
@section('title', __('Subscriptions'))
@section('subtitle', __('Trials, active, grace, expired and pending subscriptions'))

@section('content')
@if ($pendingCount)
    <div class="alert alert-warning d-flex justify-content-between align-items-center">
        <span><strong>{{ $pendingCount }}</strong> {{ __('subscription request(s) are waiting for payment or approval.') }}</span>
        <a href="{{ route('platform.subscriptions.index', ['status' => 'pending']) }}" class="btn btn-sm btn-warning">{{ __('Review') }}</a>
    </div>
@endif
<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4"><label class="form-label small" for="q">{{ __('Business') }}</label><input type="search" id="q" name="q" class="form-control" value="{{ request('q') }}" placeholder="{{ __('Name or business ID') }}"></div>
            <div class="col-6 col-md-2"><label class="form-label small" for="status">{{ __('Status') }}</label>
                <select id="status" name="status" class="form-select"><option value="">{{ __('Any') }}</option>@foreach (['pending', 'trial', 'active', 'grace', 'expired', 'suspended', 'cancelled'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
            <div class="col-6 col-md-2"><label class="form-label small" for="plan">{{ __('Plan') }}</label>
                <select id="plan" name="plan" class="form-select"><option value="">{{ __('Any') }}</option>@foreach ($plans as $p)<option value="{{ $p->id }}" @selected((string) request('plan') === (string) $p->id)>{{ $p->name }}</option>@endforeach</select></div>
            <div class="col-6 col-md-2"><div class="form-check mt-4"><input class="form-check-input" type="checkbox" name="expiring" value="1" id="expiring" @checked(request('expiring'))><label class="form-check-label small" for="expiring">{{ __('Ending within 30 days') }}</label></div></div>
            <div class="col-6 col-md-2 d-flex gap-2"><button class="btn btn-primary flex-grow-1" type="submit">{{ __('Filter') }}</button><a href="{{ route('platform.subscriptions.index') }}" class="btn btn-light">{{ __('Reset') }}</a></div>
        </form>
    </div>
    @if ($subscriptions->isEmpty())
        @include('platform.partials.empty', ['icon' => 'ni-repeat', 'title' => __('No subscriptions match'), 'text' => __('Assign plans from a business page.')])
    @else
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead class="table-light"><tr><th>{{ __('Business') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Status') }}</th><th>{{ __('Started') }}</th><th>{{ __('Ends') }}</th><th>{{ __('Amount') }}</th><th></th></tr></thead>
        <tbody>
        @foreach ($subscriptions as $s)
            <tr>
                <td><div class="fw-medium">{{ $s->business?->name ?? '—' }}</div><div class="small text-soft">{{ $s->businessid }}</div></td>
                <td>{{ $s->plan->name }}<div class="small text-soft">{{ $s->billing_cycle ?? ($s->status === 'trial' ? 'trial' : '') }}</div></td>
                <td>@include('platform.partials.status', ['status' => $s->status])</td>
                <td class="small">{{ \App\Support\Prefs::date($s->starts_at) ?? '—' }}</td>
                <td class="small">{{ \App\Support\Prefs::date($s->ends_at) ?? ($s->status === 'pending' ? '—' : __('No expiry')) }}@if($s->status === 'grace')<div class="text-warning">{{ __('grace to') }} {{ $s->grace_ends_at?->format('d M') }}</div>@endif</td>
                <td>{{ __('TZS') }} {{ \App\Support\Prefs::number((float) $s->amount) }}</td>
                <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('platform.subscriptions.show', $s) }}">{{ __('Open') }}</a></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <div class="card-body">{{ $subscriptions->links() }}</div>
    @endif
</div>
@endsection
