{{-- My profile. Previously a Breeze page whose layout needed a Vite build that does not exist on the server (HTTP 500). --}}
@extends($layout)
@section('title', __('My profile'))
@section('subtitle', __('Your account details, password and appearance'))

@section('content')
<div class="row g-gs">
    <div class="col-lg-7">
        {{-- Profile details --}}
        <div class="card mb-4" id="profile-details"><div class="card-body">
            <h5 class="card-title mb-1">{{ __('Profile information') }}</h5>
            <p class="small text-soft">{{ __('Update your name and e-mail address. You sign in with your phone number, which only an administrator can change.') }}</p>
            @if (session('status') === 'profile-updated')<div class="alert alert-success small py-2">{{ __('Profile saved.') }}</div>@endif
            <form method="post" action="{{ route('profile.update') }}">
                @csrf @method('patch')
                <div class="mb-3">
                    <label class="form-label" for="name">{{ __('Name') }}</label>
                    <input id="name" name="name" type="text" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required autocomplete="name" maxlength="100">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">{{ __('E-mail address') }}</label>
                    <input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required autocomplete="email" maxlength="200">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="phone">{{ __('Phone number (sign-in)') }}</label>
                    <input id="phone" type="text" class="form-control" value="{{ $user->phone }}" disabled>
                </div>
                <button type="submit" class="btn btn-primary">{{ __('Save profile') }}</button>
            </form>
        </div></div>

        {{-- Password --}}
        <div class="card mb-4" id="password"><div class="card-body">
            <h5 class="card-title mb-1">{{ __('Change password') }}</h5>
            <p class="small text-soft">{{ __('Use a long password that you do not use anywhere else (at least 8 characters).') }}</p>
            @if (session('status') === 'password-updated')<div class="alert alert-success small py-2">{{ __('Password changed.') }}</div>@endif
            <form method="post" action="{{ route('password.update') }}">
                @csrf @method('put')
                <div class="mb-3">
                    <label class="form-label" for="current_password">{{ __('Current password') }}</label>
                    <input id="current_password" name="current_password" type="password" class="form-control @error('current_password', 'updatePassword') is-invalid @enderror" autocomplete="current-password" required>
                    @error('current_password', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="new_password">{{ __('New password') }}</label>
                    <input id="new_password" name="password" type="password" class="form-control @error('password', 'updatePassword') is-invalid @enderror" autocomplete="new-password" required>
                    @error('password', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password_confirmation">{{ __('Confirm new password') }}</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="form-control @error('password_confirmation', 'updatePassword') is-invalid @enderror" autocomplete="new-password" required>
                    @error('password_confirmation', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button type="submit" class="btn btn-primary">{{ __('Change password') }}</button>
            </form>
        </div></div>
    </div>

    <div class="col-lg-5">
        {{-- Appearance (system-wide theme, remembered on this device) --}}
        <div class="card mb-4" id="appearance"><div class="card-body">
            <h5 class="card-title mb-1">{{ __('Appearance') }}</h5>
            <p class="small text-soft">{{ __('Choose how Mauzo24 looks on this device. "Automatic" follows your phone or computer setting.') }}</p>
            <div class="d-flex flex-column gap-2" role="radiogroup" aria-label="{{ __('Colour theme') }}">
                @foreach (['auto' => ['Automatic', 'ni-monitor', 'Follows your device'], 'light' => ['Light', 'ni-sun', 'Bright background'], 'dark' => ['Dark', 'ni-moon', 'Easier on the eyes at night']] as $value => [$label, $icon, $hint])
                    <label class="form-check d-flex align-items-center gap-2 border rounded p-2 ps-5 mb-0" style="cursor:pointer">
                        <input class="form-check-input" type="radio" name="m24_theme" value="{{ $value }}" data-m24-theme-choice>
                        <em class="icon ni {{ $icon }} fs-5"></em>
                        <span><span class="fw-medium d-block">{{ __($label) }}</span><span class="small text-soft">{{ __($hint) }}</span></span>
                    </label>
                @endforeach
            </div>
        </div></div>

        {{-- Delete account --}}
        <div class="card mb-4 border-danger" id="delete-account"><div class="card-body">
            <h5 class="card-title mb-1 text-danger">{{ __('Delete account') }}</h5>
            @if ($ownsBusiness)
                <p class="small text-soft mb-0">{{ __('You own one or more businesses, so this account cannot be deleted here (it would orphan their records). Transfer the businesses or contact support first.') }}</p>
            @else
                <p class="small text-soft">{{ __('Permanently removes your sign-in and your access to every business. Records you created stay with the business.') }}</p>
                <form method="post" action="{{ route('profile.destroy', $user->id) }}" data-confirm="{{ __('Delete your account permanently? This cannot be undone.') }}" data-confirm-tone="danger" data-confirm-button="{{ __('Delete account') }}">
                    @csrf @method('delete')
                    <div class="mb-3">
                        <label class="form-label" for="delete_password">{{ __('Confirm with your password') }}</label>
                        <input id="delete_password" name="password" type="password" class="form-control @error('password', 'userDeletion') is-invalid @enderror" autocomplete="current-password" required>
                        @error('password', 'userDeletion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-outline-danger">{{ __('Delete my account') }}</button>
                </form>
            @endif
        </div></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    function sync() {
        var p = window.m24Theme ? window.m24Theme.get() : 'auto';
        document.querySelectorAll('[data-m24-theme-choice]').forEach(function (r) { r.checked = r.value === p; });
    }
    document.querySelectorAll('[data-m24-theme-choice]').forEach(function (r) {
        r.addEventListener('change', function () { if (window.m24Theme) { window.m24Theme.set(r.value); } });
    });
    window.addEventListener('m24:themechange', sync);
    document.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('[data-m24-theme-toggle]')) { setTimeout(sync, 0); } });
    sync();
})();
</script>
@endpush
