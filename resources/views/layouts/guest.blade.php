{{-- Auth pages (forgot / reset / confirm password, verify e-mail). Uses the app's own theme CSS:
     the previous Breeze layout needed Vite-built assets that do not exist on the server (HTTP 500). --}}
@php $brandName = rescue(fn () => app(\App\Services\Platform\PlatformSettings::class)->get('branding.platform_name'), 'Mauzo24', false) ?: 'Mauzo24'; @endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ $brandName }}</title>
    <link rel="shortcut icon" href="{{ asset('backend/images/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('backend/assets/css/style.css?v1.1.1') }}">
    @include('partials.theme-head')
</head>
<body class="nk-body">
<div class="nk-app-root"><div class="nk-main"><div class="nk-wrap align-items-center justify-content-center" style="min-height:100vh">
    <div class="container p-3" style="max-width:460px">
        <div class="text-center mb-3"><a href="{{ url('/') }}" class="h4 text-reset text-decoration-none">{{ $brandName }}</a></div>
        <div class="card card-auth"><div class="card-body p-4">
            {{ $slot }}
        </div></div>
        <p class="text-center small text-soft mt-3"><a href="{{ route('login') }}">{{ __('Back to sign in') }}</a></p>
    </div>
</div></div></div>
@include('partials.theme-toggle', ['m24ToggleClass' => 'btn btn-light btn-sm m24-theme-floating', 'm24ToggleLabel' => true])
@include('partials.language-switcher', ['m24LangFloating' => true])
<script src="{{ asset('backend/assets/js/bundle.js') }}"></script>
@include('partials.theme-script')
@include('partials.ui-kit')
</body>
</html>
