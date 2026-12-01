@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', __('Recurring expenses'))
@section('subtitle', __('Rent, salaries and other regular costs are posted automatically on their due date.'))
@section('actions')@can('expenses.create')<form method="POST" action="{{ route('ops.recurring.run') }}">@csrf<button class="btn btn-sm btn-light"><em class="icon ni ni-play"></em><span>{{ __('Post due now') }}</span></button></form>@endcan @endsection
@section('content')
<div class="row g-gs">
    <div class="col-lg-8">
        <div class="card mb-4"><div class="card-body"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th>{{ __('Expense') }}</th><th>{{ __('Category') }}</th><th>{{ __('Every') }}</th><th class="text-end">{{ __('Amount') }}</th><th>{{ __('Next') }}</th><th>{{ __('Account') }}</th><th></th></tr></thead>
            <tbody>@forelse ($templates as $t)
                <tr class="{{ $t->is_active ? '' : 'text-soft' }}"><td>{{ $t->expensename }}</td><td>{{ $t->categoryRow?->keyword }}</td><td>{{ $frequencies[$t->frequency] ?? $t->frequency }}</td>
                    <td class="text-end">{{ Money::biz($t->amount) }}</td><td>{{ $t->is_active ? \App\Support\Prefs::date($t->next_run_date) : __('Paused') }}{{ $t->end_date ? ' (until '.\App\Support\Prefs::date($t->end_date).')' : '' }}</td>
                    <td class="small">{{ $t->account?->accname ?? '—' }}</td>
                    <td>@can('expenses.create')<form method="POST" action="{{ route('ops.recurring.toggle', $t->id) }}">@csrf<button class="btn btn-sm btn-light">{{ $t->is_active ? __('Pause') : __('Resume') }}</button></form>@endcan</td></tr>
            @empty <tr><td colspan="7">@include('platform.partials.empty', ['icon' => 'ni-repeat', 'title' => __('No recurring expenses')])</td></tr> @endforelse</tbody>
        </table></div></div></div>
        <div class="card"><div class="card-body"><h6 class="card-title">{{ __('Recently posted') }}</h6>
            @forelse ($posted as $e)<div class="d-flex justify-content-between border-bottom py-1 small"><span>{{ $e->orderno }} · {{ $e->expensename }} · {{ \App\Support\Prefs::date($e->expdate) }}</span><span>{{ Money::biz($e->amount) }}</span></div>
            @empty<p class="small text-soft mb-0">{{ __('Nothing posted yet.') }}</p>@endforelse
        </div></div>
    </div>
    @can('expenses.create')
    <div class="col-lg-4"><div class="card"><div class="card-body"><h6 class="card-title">{{ __('Schedule an expense') }}</h6>
        <form method="POST" action="{{ route('ops.recurring.store') }}">@csrf
            <div class="mb-2"><label class="form-label small" for="expensename">{{ __('Description') }}</label><input id="expensename" name="expensename" class="form-control" required maxlength="100" placeholder="{{ __('e.g. Shop rent') }}"></div>
            <div class="mb-2"><label class="form-label small" for="category">{{ __('Category') }}</label><select id="category" name="category" class="form-select" required>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->keyword }}</option>@endforeach</select>
                @if ($categories->isEmpty())<div class="form-note">{{ __('Add expense categories under Settings → Reasons.') }}</div>@endif</div>
            <div class="row g-2 mb-2"><div class="col-6"><label class="form-label small" for="amount">{{ __('Amount') }}</label><input id="amount" name="amount" type="number" step="any" min="0" class="form-control" required></div>
                <div class="col-6"><label class="form-label small" for="frequency">{{ __('Every') }}</label><select id="frequency" name="frequency" class="form-select">@foreach ($frequencies as $k => $v)<option value="{{ $k }}" @selected($k === 'monthly')>{{ $v }}</option>@endforeach</select></div></div>
            <div class="row g-2 mb-2"><div class="col-6"><label class="form-label small" for="next_run_date">{{ __('First date') }}</label><input id="next_run_date" name="next_run_date" type="date" class="form-control" required value="{{ now()->toDateString() }}"></div>
                <div class="col-6"><label class="form-label small" for="end_date">{{ __('End (optional)') }}</label><input id="end_date" name="end_date" type="date" class="form-control"></div></div>
            <div class="row g-0 mb-3">@include('operations.partials.account-select', ['wrapperClass' => 'col-12', 'accounts' => $accounts])</div>
            <button class="btn btn-primary w-100">{{ __('Schedule') }}</button>
        </form></div></div></div>
    @endcan
</div>
@endsection
