@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', $asset->name)
@section('subtitle')
    {{ $asset->category ?? 'Asset' }}{{ $asset->serial_no ? ' · S/N '.$asset->serial_no : '' }} · acquired {{ $asset->acquired_date }} · @include('operations.partials.status', ['status' => $asset->status])
@endsection
@section('content')
<div class="row g-3 mb-3">
    <div class="col-sm-4"><div class="card"><div class="card-body"><div class="small text-soft text-uppercase">Cost</div><div class="h5 mb-0">{{ Money::biz($cost) }}</div></div></div></div>
    <div class="col-sm-4"><div class="card"><div class="card-body"><div class="small text-soft text-uppercase">Book value</div><div class="h5 mb-0">{{ Money::biz($book) }}</div></div></div></div>
    <div class="col-sm-4"><div class="card"><div class="card-body"><div class="small text-soft text-uppercase">Straight-line value today</div><div class="h5 mb-0">{{ $straightLine !== null ? Money::biz($straightLine) : 'Set useful life' }}</div></div></div></div>
</div>
<div class="row g-gs">
    <div class="col-xl-8">
        @can('assets.update')
        <form method="POST" action="{{ route('ops.assets.update', $asset->id) }}" class="card mb-4"><div class="card-body">@csrf @method('PUT')
            <h6 class="card-title">Details</h6>
            <div class="row g-2">
                <div class="col-md-6"><label class="form-label small" for="name">Name</label><input id="name" name="name" class="form-control" value="{{ old('name', $asset->name) }}" required></div>
                <div class="col-md-3"><label class="form-label small" for="category">Category</label><input id="category" name="category" class="form-control" value="{{ old('category', $asset->category) }}"></div>
                <div class="col-md-3"><label class="form-label small" for="serial_no">Serial no.</label><input id="serial_no" name="serial_no" class="form-control" value="{{ old('serial_no', $asset->serial_no) }}"></div>
                <div class="col-md-3"><label class="form-label small" for="buying_price">Buying price (each)</label><input id="buying_price" name="buying_price" type="number" step="any" min="0" class="form-control" value="{{ old('buying_price', \App\Support\Legacy\LegacyMoney::parse($asset->buying_price)) }}" required></div>
                <div class="col-md-2"><label class="form-label small" for="qnty">Quantity</label><input id="qnty" name="qnty" type="number" min="1" class="form-control" value="{{ old('qnty', $asset->qnty) }}" required></div>
                <div class="col-md-3"><label class="form-label small" for="acquired_date">Acquired</label><input id="acquired_date" name="acquired_date" type="date" class="form-control" value="{{ old('acquired_date', rescue(fn () => \Carbon\Carbon::parse($asset->acquired_date)->toDateString(), '', false)) }}" required></div>
                <div class="col-md-4"><label class="form-label small" for="location">Location</label><input id="location" name="location" class="form-control" value="{{ old('location', $asset->location) }}"></div>
                <div class="col-md-4"><label class="form-label small" for="condition">Condition</label><select id="condition" name="condition" class="form-select">@foreach (['New', 'Old'] as $o)<option @selected($asset->condition === $o)>{{ $o }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label small" for="working_status">Working</label><select id="working_status" name="working_status" class="form-select">@foreach (['Working', 'Not working'] as $o)<option @selected($asset->working_status === $o)>{{ $o }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label small" for="need_repair">Needs repair</label><select id="need_repair" name="need_repair" class="form-select">@foreach (['No', 'Yes'] as $o)<option @selected($asset->need_repair === $o)>{{ $o }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label small" for="useful_life_years">Useful life (years)</label><input id="useful_life_years" name="useful_life_years" type="number" step="any" min="0" class="form-control" value="{{ old('useful_life_years', $asset->useful_life_years) }}"></div>
                <div class="col-md-6"><label class="form-label small" for="salvage_value">Salvage value</label><input id="salvage_value" name="salvage_value" type="number" step="any" min="0" class="form-control" value="{{ old('salvage_value', $asset->salvage_value) }}"></div>
                <div class="col-12"><label class="form-label small" for="remarks">Remarks</label><textarea id="remarks" name="remarks" rows="2" class="form-control">{{ old('remarks', $asset->remarks) }}</textarea></div>
            </div>
            <div class="text-end mt-3"><button class="btn btn-primary" @disabled($asset->status === 'Disposed')>Save</button></div>
        </div></form>
        @endcan
        <div class="card"><div class="card-body"><h6 class="card-title">History</h6>
            @forelse ($events as $e)<div class="d-flex justify-content-between border-bottom py-1 small"><span>{{ $e->created_at?->format('d M Y') }} · {{ ucfirst($e->event) }} · {{ $e->note }} <span class="text-soft">{{ $e->user?->name }}</span></span>
                <span>{{ Money::biz($e->value_before) }} → {{ Money::biz($e->value_after) }}</span></div>
            @empty<p class="small text-soft mb-0">No changes recorded.</p>@endforelse
        </div></div>
    </div>
    <div class="col-xl-4">
        @if ($asset->status !== 'Disposed') @can('assets.update')
            <div class="card mb-3"><div class="card-body"><h6 class="card-title">Value</h6>
                <form method="POST" action="{{ route('ops.assets.depreciate', $asset->id) }}" data-confirm="Set the book value to the straight-line value?" data-confirm-tone="primary" class="mb-3">@csrf<button class="btn btn-light w-100" @disabled($straightLine === null)>Apply depreciation</button></form>
                <form method="POST" action="{{ route('ops.assets.revalue', $asset->id) }}">@csrf
                    <div class="row g-2 mb-2"><div class="col-6"><input name="value" type="number" step="any" min="0" class="form-control" placeholder="New value" required aria-label="New value"></div><div class="col-6"><input name="note" class="form-control" placeholder="Why" required maxlength="500" aria-label="Reason"></div></div>
                    <button class="btn btn-light w-100">Revalue</button></form>
            </div></div>
            <div class="card mb-3"><div class="card-body"><h6 class="card-title">Dispose (sell / scrap)</h6>
                <form method="POST" action="{{ route('ops.assets.dispose', $asset->id) }}" data-confirm="Dispose of this asset? This cannot be undone.">@csrf
                    <div class="row g-2 mb-2"><div class="col-6"><input name="proceeds" type="number" step="any" min="0" class="form-control" placeholder="Proceeds" required value="0" aria-label="Proceeds"></div><div class="col-6"><input name="date" type="date" class="form-control" value="{{ now()->toDateString() }}" aria-label="Date"></div></div>
                    <div class="row g-0 mb-2">@include('operations.partials.account-select', ['label' => 'Proceeds into', 'wrapperClass' => 'col-12', 'accounts' => $accounts])</div>
                    <div class="mb-2"><input name="reason" class="form-control" placeholder="Reason" required maxlength="500" aria-label="Reason"></div>
                    <button class="btn btn-outline-danger w-100">Dispose</button></form>
            </div></div>
        @endcan @else
            <div class="alert alert-secondary small">Disposed on {{ $asset->disposed_at?->format('d M Y') }} for {{ Money::biz($asset->disposal_value) }}: {{ $asset->disposal_reason }}</div>
        @endif
        @include('operations.partials.attachments', ['type' => 'asset', 'id' => $asset->id, 'canAttach' => auth()->user()->can('assets.update')])
    </div>
</div>
@endsection
