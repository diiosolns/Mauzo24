{{-- Phase 4: how the amount paid was received/paid (feeds the payment-method analytics). --}}
@php $pmSelected = old('payment_method', $selected ?? null); @endphp
<div class="{{ $wrapperClass ?? 'col-lg-6' }}">
    <div class="form-group">
        <label class="form-label" for="payment_method">{{ __('Payment method') }}</label>
        <div class="form-control-wrap">
            <select name="payment_method" id="payment_method" class="form-select">
                <option value="">{{ __('Not specified') }}</option>
                @foreach (config('analytics.payment_methods') as $value => $label)
                    <option value="{{ $value }}" @selected($pmSelected === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>
