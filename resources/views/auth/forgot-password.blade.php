<x-guest-layout>
    <h4 class="mb-1">{{ __('Forgot your password?') }}</h4>
    <p class="small text-soft">{{ __('Enter the e-mail address on your account and we will send you a link to choose a new password. If your account has no e-mail address, ask your business owner or Mauzo24 support for a reset link.') }}</p>

    @if (session('status'))<div class="alert alert-success small">{{ session('status') }}</div>@endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label" for="email">{{ __('E-mail address') }}</label>
            <input id="email" class="form-control @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary w-100">{{ __('Email password reset link') }}</button>
    </form>
</x-guest-layout>
