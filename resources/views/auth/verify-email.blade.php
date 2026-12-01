<x-guest-layout>
    <h4 class="mb-1">{{ __('Verify your e-mail address') }}</h4>
    <p class="small text-soft">{{ __('Thanks for signing up! Please confirm your e-mail address by clicking the link we just sent you. If it did not arrive, we can send another.') }}</p>

    @if (session('status') == 'verification-link-sent')
        <div class="alert alert-success small">{{ __('A new verification link has been sent to the e-mail address on your account.') }}</div>
    @endif

    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn btn-primary">{{ __('Resend verification e-mail') }}</button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-link">{{ __('Log out') }}</button>
        </form>
    </div>
</x-guest-layout>
