@extends('layouts.business')
@section('title', __('Stock counts'))
@section('subtitle', __('Count what is physically on the shelf; differences are posted as adjustments.'))
@section('content')
@include('operations.stock._nav')
<div class="row g-gs">
    <div class="col-lg-8"><div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>{{ __('Count') }}</th><th>{{ __('Location') }}</th><th>{{ __('Started') }}</th><th>{{ __('By') }}</th><th class="text-end">{{ __('Products') }}</th><th>{{ __('Status') }}</th></tr></thead>
        <tbody>@forelse ($counts as $c)
            <tr><td><a href="{{ route('ops.counts.show', $c->id) }}">{{ $c->reference }}</a></td><td>{{ $c->location?->name }}</td><td>{{ \App\Support\Prefs::datetime($c->created_at) }}</td><td>{{ $c->user?->name }}</td>
                <td class="text-end">{{ $c->lines_count }}</td><td>@include('operations.partials.status', ['status' => $c->status])</td></tr>
        @empty <tr><td colspan="6">@include('platform.partials.empty', ['icon' => 'ni-check-square', 'title' => __('No stock counts yet')])</td></tr> @endforelse</tbody>
    </table></div><div class="mt-3">{{ $counts->links() }}</div></div></div></div>
    <div class="col-lg-4"><div class="card"><div class="card-body"><h6 class="card-title">{{ __('Start a count') }}</h6>
        <form method="POST" action="{{ route('ops.counts.store') }}">@csrf
            <div class="mb-2"><label class="form-label small" for="location_id">{{ __('Location') }}</label><select id="location_id" name="location_id" class="form-select">@foreach ($locations as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select></div>
            <div class="mb-2"><label class="form-label small" for="category">{{ __('Category') }}</label><select id="category" name="category" class="form-select"><option value="">{{ __('All products') }}</option>@foreach ($categories as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach</select></div>
            <div class="mb-3"><input name="notes" class="form-control" placeholder="{{ __('Notes') }}" maxlength="500" aria-label="{{ __('Notes') }}"></div>
            <button class="btn btn-primary w-100">{{ __('Start count') }}</button>
        </form></div></div></div>
</div>
@endsection
