@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', __('New production run'))
@section('content')
<form method="GET" class="card mb-3"><div class="card-body d-flex gap-2 align-items-end flex-wrap">
    <div><label class="form-label" for="product">{{ __('Product to make') }}</label><select id="product" name="product" class="form-select" onchange="this.form.submit()" data-searchable><option value="">{{ __('Choose product') }}</option>@foreach ($products as $p)<option value="{{ $p->id }}" @selected((string) $productId === (string) $p->id)>{{ $p->name }}</option>@endforeach</select></div>
    <noscript><button class="btn btn-light">{{ __('Load recipe') }}</button></noscript>
</div></form>
@if ($productId)
<form method="POST" action="{{ route('ops.production.store') }}" class="card"><div class="card-body">
    @csrf <input type="hidden" name="product_id" value="{{ $productId }}">
    <div class="row g-3 mb-3">
        <div class="col-md-3"><label class="form-label" for="qty">{{ __('Quantity produced') }}</label><input id="qty" name="qty" type="number" step="any" min="0.001" class="form-control" required value="{{ old('qty', 1) }}"></div>
        <div class="col-md-3"><label class="form-label" for="extra_cost">{{ __('Other costs') }} <span class="text-soft small">{{ __('(labour, energy…)') }}</span></label><input id="extra_cost" name="extra_cost" type="number" step="any" min="0" class="form-control" value="{{ old('extra_cost', 0) }}"></div>
        <div class="col-md-3"><label class="form-label" for="location_id">{{ __('Location') }}</label><select id="location_id" name="location_id" class="form-select">@foreach ($locations as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select></div>
    </div>
    @if ($recipe->isNotEmpty())
        <div class="form-check mb-2"><input type="hidden" name="use_recipe" value="0"><input class="form-check-input" type="checkbox" name="use_recipe" value="1" id="use_recipe" checked onchange="document.getElementById('manual').classList.toggle('d-none', this.checked)">
            <label class="form-check-label" for="use_recipe">{{ __('Use the recipe:') }} {{ $recipe->map(fn ($r) => Money::qty($r->perUnit()).' '.($r->material?->name).' per unit')->implode(', ') }}</label></div>
    @else
        <input type="hidden" name="use_recipe" value="0"><div class="alert alert-info small">{{ __('No recipe for this product yet. Enter the materials used below, or') }} <a href="{{ route('ops.production.recipes') }}">{{ __('set up a recipe') }}</a>.</div>
    @endif
    <div id="manual" class="{{ $recipe->isNotEmpty() ? 'd-none' : '' }}">
        <h6>{{ __('Materials used') }}</h6>
        <div class="row g-2">@foreach ($products as $p) @if ((string) $p->id !== (string) $productId)
            <div class="col-md-4"><div class="input-group input-group-sm"><span class="input-group-text text-truncate" style="max-width:65%">{{ $p->name }} ({{ Money::qty($p->qnty) }})</span><input type="number" name="materials[{{ $p->id }}]" step="any" min="0" class="form-control" placeholder="0" aria-label="{{ __(':v1 used', ['v1' => $p->name]) }}"></div></div>
        @endif @endforeach</div>
    </div>
    <div class="mt-3"><input name="remarks" class="form-control" placeholder="{{ __('Notes (optional)') }}" maxlength="500" aria-label="{{ __('Notes') }}"></div>
    <div class="text-end mt-3"><button class="btn btn-primary">{{ __('Post production') }}</button></div>
</div></form>
@endif
@endsection
