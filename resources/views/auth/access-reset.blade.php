@php $brand = app(\App\Services\Platform\PlatformSettings::class); @endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('Reset access ·') }} {{ $brand->get('branding.platform_name') }}</title>
    <link rel="stylesheet" href="{{ asset('backend/assets/css/style.css?v1.1.1') }}">
    @include('partials.theme-head')
</head>
<body class="nk-body">
<div class="nk-app-root"><div class="nk-main"><div class="nk-wrap align-items-center justify-content-center" style="min-height:100vh">
    <div class="container p-3" style="max-width:440px">
        <div class="card"><div class="card-body p-4">
            <h4 class="mb-1">{{ $brand->get('branding.platform_name') }}</h4>
            <p class="text-soft">{{ __('Set a new password') }}</p>
            @if (! $valid)
                <div class="alert alert-danger">{{ __('This link is invalid, has already been used, or has expired. Ask support for a new one') }}{{ $brand->get('support.phone') ? ' ('.$brand->get('support.phone').')' : '' }}.</div>
                <a href="{{ route('login') }}" class="btn btn-light w-100">{{ __('Back to sign in') }}</a>
            @else
                @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0 ps-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
                <p class="small">{{ __('Account:') }} <strong>{{ $user->name }}</strong></p>
                <form method="POST" action="{{ route('access-reset.store', $token) }}">
                    @csrf
                    <div class="mb-3"><label class="form-label" for="phone">{{ __('Confirm your phone number') }}</label><input id="phone" name="phone" class="form-control" required autocomplete="username" value="{{ old('phone') }}"></div>
                    <div class="mb-3"><label class="form-label" for="password">{{ __('New password') }}</label><input id="password" name="password" type="password" class="form-control" required autocomplete="new-password" minlength="8"></div>
                    <div class="mb-3"><label class="form-label" for="password_confirmation">{{ __('Repeat new password') }}</label><input id="password_confirmation" name="password_confirmation" type="password" class="form-control" required autocomplete="new-password"></div>
                    <button class="btn btn-primary w-100" type="submit">{{ __('Set password') }}</button>
                </form>
            @endif
        </div></div>
    </div>
</div></div></div>
@include('partials.theme-toggle', ['m24ToggleClass' => 'btn btn-light btn-sm m24-theme-floating', 'm24ToggleLabel' => true])
@include('partials.language-switcher', ['m24LangFloating' => true])
@include('partials.theme-script')
@include('partials.ui-kit')
</body>
</html>
