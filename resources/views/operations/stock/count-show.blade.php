@extends('layouts.business')
@php use App\Support\Money; $draft = $count->status === 'draft'; @endphp
@section('title', __('Stock count :v1', ['v1' => $count->reference]))
@section('subtitle')
    {{ $count->location?->name }} {{ __('· started') }} {{ \App\Support\Prefs::datetime($count->created_at) }} {{ __('by') }} {{ $count->user?->name }} · @include('operations.partials.status', ['status' => $count->status])
@endsection
@section('actions')
@if ($draft)<form method="POST" action="{{ route('ops.counts.cancel', $count->id) }}" data-confirm="{{ __('Cancel this stock count?') }}">@csrf<button class="btn btn-sm btn-outline-danger">{{ __('Cancel count') }}</button></form>@endif
@endsection
@section('content')
<form method="POST" action="{{ route('ops.counts.update', $count->id) }}" id="countForm" class="card"><div class="card-body">
    @csrf @method('PUT')
    <p class="small text-soft">{{ __('System quantities were taken when the count started. Leave a field blank to skip a product.') }}</p>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>{{ __('Product') }}</th><th class="text-end">{{ __('System') }}</th><th style="width:140px">{{ __('Counted') }}</th><th class="text-end">{{ __('Difference') }}</th><th class="text-end">{{ __('Value') }}</th></tr></thead>
        <tbody>@foreach ($count->lines as $l)
            @php $d = $l->difference(); @endphp
            <tr><td>{{ $l->product?->name }}</td><td class="text-end">{{ Money::qty($l->system_qty) }}</td>
                <td>@if ($draft)<input type="number" name="counted[{{ $l->id }}]" class="form-control form-control-sm" min="0" step="any" value="{{ $l->counted_qty !== null ? (float) $l->counted_qty : '' }}" aria-label="{{ __('Counted quantity') }}">@else{{ $l->counted_qty !== null ? Money::qty($l->counted_qty) : '—' }}@endif</td>
                <td class="text-end {{ $d === null ? 'text-soft' : ($d < 0 ? 'text-danger' : ($d > 0 ? 'text-success' : '')) }}">{{ $d === null ? '—' : ($d > 0 ? '+' : '').Money::qty($d) }}</td>
                <td class="text-end">{{ $d ? Money::biz($d * $l->unit_cost) : '—' }}</td></tr>
        @endforeach</tbody></table></div>
    @if ($draft)
        <div class="d-flex gap-2 justify-content-end mt-3">
            <button class="btn btn-light">{{ __('Save progress') }}</button>
            <button class="btn btn-primary" formaction="{{ route('ops.counts.post', $count->id) }}" formmethod="POST" onclick="this.form.querySelector('input[name=_method]').disabled = true; return confirm('Post this count? Differences become stock adjustments and cannot be edited.');">{{ __('Post count') }}</button>
        </div>
    @endif
</div></form>
@endsection
