@extends('platform.layouts.app')
@php $creating = ! $business->exists; @endphp
@section('title', $creating ? __('Register a business') : __('Edit :v1', ['v1' => $business->name]))
@section('actions')
    <a href="{{ $creating ? route('platform.businesses.index') : route('platform.businesses.show', $business) }}" class="btn btn-light">{{ __('Cancel') }}</a>
@endsection

@section('content')
<form method="POST" action="{{ $creating ? route('platform.businesses.store') : route('platform.businesses.update', $business) }}" class="card">
    @csrf
    @unless ($creating) @method('PUT') @endunless
    <div class="card-body">
        <h5 class="mb-3">{{ __('Business profile') }}</h5>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="name">{{ __('Business name *') }}</label>
                <input id="name" name="name" class="form-control" required maxlength="200" value="{{ old('name', $business->name) }}"></div>
            <div class="col-md-6"><label class="form-label" for="type">{{ __('Business type *') }}</label>
                <select id="type" name="type" class="form-select" required>
                    @foreach ($types as $t)<option value="{{ $t->id }}" @selected((int) old('type', $business->type) === $t->id)>{{ __((string) $t->type) }}</option>@endforeach
                </select>
                @if ($types->isEmpty())<div class="small text-danger mt-1">{{ __('Add a business type under Categories') }} &amp; {{ __('types first.') }}</div>@endif
            </div>
            <div class="col-md-4"><label class="form-label" for="country">{{ __('Country *') }}</label>
                <input id="country" name="country" class="form-control" list="countries" required value="{{ old('country', $business->country) }}">
                <datalist id="countries">@foreach ($countries as $c)<option value="{{ $c->name }}">@endforeach</datalist></div>
            <div class="col-md-4"><label class="form-label" for="city">{{ __('City *') }}</label>
                <input id="city" name="city" class="form-control" required value="{{ old('city', $business->city) }}"></div>
            <div class="col-md-4"><label class="form-label" for="street">{{ __('Street') }}</label>
                <input id="street" name="street" class="form-control" value="{{ old('street', $business->street) }}"></div>
            <div class="col-md-3"><label class="form-label" for="currency">{{ __('Currency *') }}</label>
                <input id="currency" name="currency" class="form-control" maxlength="5" required value="{{ old('currency', $business->currency) }}"></div>
            <div class="col-md-3"><label class="form-label" for="phone">{{ __('Business phone') }}</label>
                <input id="phone" name="phone" class="form-control" value="{{ old('phone', $business->phone) }}"></div>
            <div class="col-md-3"><label class="form-label" for="email">{{ __('Business e-mail') }}</label>
                <input id="email" name="email" type="email" class="form-control" value="{{ old('email', $business->email) }}"></div>
            <div class="col-md-3"><label class="form-label" for="website">{{ __('Website') }}</label>
                <input id="website" name="website" class="form-control" value="{{ old('website', $business->website) }}"></div>
        </div>

        @if ($creating)
        <hr class="my-4">
        <h5 class="mb-3">{{ __('Owner') }}</h5>
        <div class="d-flex gap-4 mb-3">
            <div class="form-check"><input class="form-check-input" type="radio" name="owner_mode" id="ownerExisting" value="existing" @checked(old('owner_mode', 'new') === 'existing') onchange="m24Owner()"><label class="form-check-label" for="ownerExisting">{{ __('Existing user') }}</label></div>
            <div class="form-check"><input class="form-check-input" type="radio" name="owner_mode" id="ownerNew" value="new" @checked(old('owner_mode', 'new') === 'new') onchange="m24Owner()"><label class="form-check-label" for="ownerNew">{{ __('Create new owner account') }}</label></div>
        </div>
        <div class="row g-3" id="ownerExistingFields">
            <div class="col-md-6"><label class="form-label" for="owner_phone">{{ __('Owner phone (registered user)') }}</label>
                <input id="owner_phone" name="owner_phone" class="form-control" value="{{ old('owner_phone') }}"></div>
        </div>
        <div class="row g-3" id="ownerNewFields">
            <div class="col-md-3"><label class="form-label" for="owner_name">{{ __('Full name') }}</label><input id="owner_name" name="owner_name" class="form-control" value="{{ old('owner_name') }}"></div>
            <div class="col-md-3"><label class="form-label" for="new_owner_phone">{{ __('Phone (login)') }}</label><input id="new_owner_phone" name="new_owner_phone" class="form-control" value="{{ old('new_owner_phone') }}"></div>
            <div class="col-md-3"><label class="form-label" for="owner_email">{{ __('E-mail') }}</label><input id="owner_email" name="owner_email" type="email" class="form-control" value="{{ old('owner_email') }}"></div>
            <div class="col-md-3"><label class="form-label" for="owner_password">{{ __('Initial password') }}</label><input id="owner_password" name="owner_password" type="password" class="form-control" autocomplete="new-password" minlength="8"></div>
        </div>
        <div class="form-check mt-3">
            <input type="hidden" name="start_trial" value="0">
            <input class="form-check-input" type="checkbox" name="start_trial" id="start_trial" value="1" @checked(old('start_trial', '1') === '1')>
            <label class="form-check-label" for="start_trial">{{ __('Start the free trial (') }}{{ app(\App\Services\Platform\PlatformSettings::class)->int('subscriptions.trial_days') }} {{ __('days)') }}</label>
        </div>
        @endif
    </div>
    <div class="card-footer text-end"><button class="btn btn-primary" type="submit">{{ $creating ? __('Register business') : __('Save changes') }}</button></div>
</form>
@endsection

@if ($creating)
@push('scripts')
<script>
function m24Owner() {
    var existing = document.getElementById('ownerExisting').checked;
    document.getElementById('ownerExistingFields').classList.toggle('d-none', !existing);
    document.getElementById('ownerNewFields').classList.toggle('d-none', existing);
}
m24Owner();
</script>
@endpush
@endif
