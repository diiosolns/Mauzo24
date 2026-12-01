@extends('platform.layouts.app')
@section('title', __('Businesses'))
@section('subtitle', __('Directory of every business registered on the platform'))
@section('actions')
    @can('platform.businesses.manage')
        <a href="{{ route('platform.businesses.create') }}" class="btn btn-primary"><em class="icon ni ni-plus"></em><span>{{ __('Register business') }}</span></a>
    @endcan
@endsection

@section('content')
<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small" for="q">{{ __('Search') }}</label>
                <input type="search" name="q" id="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Name, ID, phone, e-mail, city or owner') }}">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small" for="status">{{ __('Business status') }}</label>
                <select name="status" id="status" class="form-select">
                    <option value="">{{ __('Any') }}</option>
                    @foreach (['Active', 'Suspended', 'Archived'] as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small" for="subscription">{{ __('Subscription') }}</label>
                <select name="subscription" id="subscription" class="form-select">
                    <option value="">{{ __('Any') }}</option>
                    @foreach (['trial', 'active', 'grace', 'expired', 'suspended'] as $s)<option value="{{ $s }}" @selected(request('subscription') === $s)>{{ ucfirst($s) }}</option>@endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small" for="plan">{{ __('Plan') }}</label>
                <select name="plan" id="plan" class="form-select">
                    <option value="">{{ __('Any') }}</option>
                    @foreach ($plans as $p)<option value="{{ $p->id }}" @selected((string) request('plan') === (string) $p->id)>{{ $p->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-6 col-md-2 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1" type="submit">{{ __('Filter') }}</button>
                <a href="{{ route('platform.businesses.index') }}" class="btn btn-light" title="{{ __('Reset') }}">{{ __('Reset') }}</a>
            </div>
        </form>
    </div>
    @if ($businesses->isEmpty())
        @include('platform.partials.empty', ['icon' => 'ni-building', 'title' => __('No businesses match these filters'), 'text' => __('Try clearing the search or filters.')])
    @else
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr>
                <th><a href="{{ request()->fullUrlWithQuery(['sort' => 'name']) }}" class="text-reset">{{ __('Business') }}</a></th>
                <th>{{ __('Owner') }}</th><th>{{ __('Location') }}</th><th>{{ __('Status') }}</th><th>{{ __('Plan / subscription') }}</th>
                <th><a href="{{ request()->fullUrlWithQuery(['sort' => 'created_at']) }}" class="text-reset">{{ __('Registered') }}</a></th><th></th>
            </tr></thead>
            <tbody>
            @foreach ($businesses as $b)
                @php $sub = $subscriptions[$b->businessid] ?? null; @endphp
                <tr>
                    <td><div class="fw-medium">{{ $b->name }}</div><div class="small text-soft">{{ $b->businessid }}</div></td>
                    <td>{{ $b->owner?->name ?? '—' }}<div class="small text-soft">{{ $b->owner?->phone }}</div></td>
                    <td>{{ $b->city }}<div class="small text-soft">{{ $b->country }}</div></td>
                    <td>@include('platform.partials.status', ['status' => $b->status])</td>
                    <td>@if ($sub){{ $sub->plan?->name }} @include('platform.partials.status', ['status' => $sub->status])@if($sub->ends_at)<div class="small text-soft">{{ __('until') }} {{ \App\Support\Prefs::date($sub->ends_at) }}</div>@endif @else<span class="text-soft small">{{ __('No subscription') }}</span>@endif</td>
                    <td class="small">{{ \App\Support\Prefs::date($b->created_at) ?? '—' }}</td>
                    <td class="text-end"><a href="{{ route('platform.businesses.show', $b) }}" class="btn btn-sm btn-outline-primary">{{ __('Open') }}</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-body">{{ $businesses->links() }}</div>
    @endif
</div>
@endsection
