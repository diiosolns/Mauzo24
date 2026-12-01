@extends('platform.layouts.app')
@php $creating = ! $plan->exists; @endphp
@section('title', $creating ? __('New plan') : __('Edit plan: :v1', ['v1' => $plan->name]))
@section('actions')<a href="{{ route('platform.plans.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>@endsection

@section('content')
<form method="POST" action="{{ $creating ? route('platform.plans.store') : route('platform.plans.update', $plan) }}">
    @csrf @unless($creating) @method('PUT') @endunless
    <div class="row g-gs">
        <div class="col-lg-6">
            <div class="card h-100"><div class="card-body">
                <h6 class="mb-3">{{ __('Plan details') }}</h6>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label" for="name">{{ __('Name *') }}</label><input id="name" name="name" class="form-control" required value="{{ old('name', $plan->name) }}"></div>
                    <div class="col-md-6"><label class="form-label" for="code">{{ __('Code *') }}</label><input id="code" name="code" class="form-control" required value="{{ old('code', $plan->code) }}" @if(!$creating && $plan->code==='legacy') readonly @endif></div>
                    <div class="col-12"><label class="form-label" for="description">{{ __('Description') }}</label><textarea id="description" name="description" class="form-control" rows="2">{{ old('description', $plan->description) }}</textarea></div>
                    <div class="col-md-6"><label class="form-label" for="trial_days">{{ __('Trial days') }}</label><input id="trial_days" type="number" min="0" name="trial_days" class="form-control" value="{{ old('trial_days', $plan->trial_days) }}"></div>
                    <div class="col-md-6"><label class="form-label" for="sort_order">{{ __('Display order') }}</label><input id="sort_order" type="number" min="0" name="sort_order" class="form-control" value="{{ old('sort_order', $plan->sort_order) }}"></div>
                    <div class="col-md-6"><div class="form-check form-switch"><input type="hidden" name="is_active" value="0"><input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $plan->is_active))><label class="form-check-label" for="is_active">{{ __('Active (can be assigned)') }}</label></div></div>
                    <div class="col-md-6"><div class="form-check form-switch"><input type="hidden" name="is_public" value="0"><input class="form-check-input" type="checkbox" role="switch" id="is_public" name="is_public" value="1" @checked(old('is_public', $plan->is_public))><label class="form-check-label" for="is_public">{{ __('Offered to business owners') }}</label></div></div>
                </div>
                <h6 class="mt-4 mb-2">{{ __('Prices (TZS)') }}</h6>
                <p class="small text-soft">{{ __('Leave empty to stop offering a cycle. Changes affect new invoices only.') }}</p>
                @foreach (config('platform.billing_cycles') as $cycle => $def)
                    @php $p = $plan->exists ? $plan->priceFor($cycle) : null; @endphp
                    <div class="row g-2 align-items-center mb-2">
                        <div class="col-4"><label class="form-label mb-0" for="price_{{ $cycle }}">{{ $def['label'] }} <span class="small text-soft">({{ $def['months'] }} {{ __('mo)') }}</span></label></div>
                        <div class="col-5"><input id="price_{{ $cycle }}" type="number" step="0.01" min="0" name="prices[{{ $cycle }}][price]" class="form-control" value="{{ old("prices.$cycle.price", $p ? (float) $p->price : '') }}"></div>
                        <div class="col-3"><div class="form-check"><input type="hidden" name="prices[{{ $cycle }}][active]" value="0"><input class="form-check-input" type="checkbox" name="prices[{{ $cycle }}][active]" value="1" id="pa_{{ $cycle }}" @checked(old("prices.$cycle.active", $p ? $p->is_active : true))><label class="form-check-label small" for="pa_{{ $cycle }}">{{ __('On sale') }}</label></div></div>
                    </div>
                @endforeach
            </div></div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100"><div class="card-body">
                <h6 class="mb-3">{{ __('Features') }} &amp; {{ __('limits') }}</h6>
                @foreach (config('platform.features') as $key => $def)
                    @php $k = str_replace('.', '__', $key); $f = $plan->exists ? $plan->feature($key) : null; @endphp
                    <div class="row g-2 align-items-center border-bottom py-2">
                        <div class="col-7">
                            <div class="form-check form-switch">
                                <input type="hidden" name="features[{{ $k }}][enabled]" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="f_{{ $k }}" name="features[{{ $k }}][enabled]" value="1" @checked(old("features.$k.enabled", $f ? $f->enabled : true))>
                                <label class="form-check-label" for="f_{{ $k }}">{{ $def['label'] }}</label>
                            </div>
                        </div>
                        <div class="col-5">
                            @if ($def['type'] === 'limit')
                                <input type="number" min="0" name="features[{{ $k }}][limit]" class="form-control form-control-sm" placeholder="{{ __('Unlimited') }}" aria-label="{{ __(':v1 limit', ['v1' => $def['label']]) }}" value="{{ old("features.$k.limit", $f?->limit_value) }}">
                            @else
                                <span class="small text-soft">{{ __('Module') }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach
                <p class="small text-soft mt-2">{{ __('Limits: leave empty for unlimited. Existing data above a new limit is kept; only new additions are blocked.') }}</p>
            </div></div>
        </div>
    </div>
    <div class="text-end mt-3"><button class="btn btn-primary" type="submit">{{ $creating ? __('Create plan') : __('Save plan') }}</button></div>
</form>
@endsection
