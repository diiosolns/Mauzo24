@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', __('Stock locations'))
@section('subtitle', __('Branches, stores or warehouses. Sales and receipts use the default unless another is chosen.'))
@section('content')
@include('operations.stock._nav')
<div class="row g-gs">
    <div class="col-lg-8"><div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>{{ __('Location') }}</th><th>{{ __('Code') }}</th><th class="text-end">{{ __('Units') }}</th><th class="text-end">{{ __('Value') }}</th><th>{{ __('Status') }}</th>@can('settings.manage')<th></th>@endcan</tr></thead>
        <tbody>@foreach ($locations as $l)
            @php $v = $values[$l->id] ?? null; if ($l->id === $defaultId && isset($values[''])) { $v = (object) ['qty' => ($v->qty ?? 0) + $values['']->qty, 'value' => ($v->value ?? 0) + $values['']->value]; } @endphp
            <tr><td>{{ $l->name }}{{ $l->is_default ? ' · default' : '' }}<div class="small text-soft">{{ $l->address }}</div></td><td>{{ $l->code }}</td>
                <td class="text-end">{{ Money::qty($v->qty ?? 0) }}</td><td class="text-end">{{ Money::biz($v->value ?? 0) }}</td><td>@include('operations.partials.status', ['status' => $l->is_active ? 'Active' : 'Inactive'])</td>
                @can('settings.manage')<td class="text-end"><button class="btn btn-sm btn-light" type="button" data-bs-toggle="collapse" data-bs-target="#loc{{ $l->id }}">{{ __('Edit') }}</button></td>@endcan</tr>
            @can('settings.manage')
            <tr class="collapse" id="loc{{ $l->id }}"><td colspan="6"><form method="POST" action="{{ route('ops.locations.update', $l->id) }}" class="row g-2 align-items-end">@csrf @method('PUT')
                <div class="col-md-3"><input name="name" class="form-control form-control-sm" value="{{ $l->name }}" required aria-label="{{ __('Name') }}"></div>
                <div class="col-md-2"><input name="code" class="form-control form-control-sm" value="{{ $l->code }}" aria-label="{{ __('Code') }}"></div>
                <div class="col-md-3"><input name="address" class="form-control form-control-sm" value="{{ $l->address }}" aria-label="{{ __('Address') }}"></div>
                <div class="col-md-2 small"><input type="hidden" name="is_active" value="0"><label><input type="checkbox" name="is_active" value="1" @checked($l->is_active)> {{ __('Active') }}</label><br><label><input type="checkbox" name="is_default" value="1" @checked($l->is_default)> {{ __('Default') }}</label></div>
                <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">{{ __('Save') }}</button></div></form></td></tr>
            @endcan
        @endforeach</tbody></table></div></div></div></div>
    @can('settings.manage')
    <div class="col-lg-4"><div class="card"><div class="card-body"><h6 class="card-title">{{ __('Add location') }}</h6>
        <form method="POST" action="{{ route('ops.locations.store') }}">@csrf
            <div class="mb-2"><input name="name" class="form-control" placeholder="{{ __('Name (e.g. Kariakoo branch)') }}" required maxlength="120" aria-label="{{ __('Name') }}"></div>
            <div class="mb-2"><input name="code" class="form-control" placeholder="{{ __('Short code') }}" maxlength="30" aria-label="{{ __('Code') }}"></div>
            <div class="mb-3"><input name="address" class="form-control" placeholder="{{ __('Address') }}" maxlength="255" aria-label="{{ __('Address') }}"></div>
            <button class="btn btn-primary w-100">{{ __('Add location') }}</button>
        </form></div></div></div>
    @endcan
</div>
@endsection
