@php
    $m = \App\Support\Marketing\Contact::details();
    $pageTitle = trim($__env->yieldContent('title'));
    $fullTitle = $pageTitle !== '' ? $pageTitle.' · Mauzo24' : 'Mauzo24 — '.__('Sales, stock and money for Tanzanian businesses');
    $description = trim($__env->yieldContent('description')) ?: __('Mauzo24 runs your shop from your phone or computer: point of sale, stock, purchases, expenses, banking, Wakala, invoices and reports — in Kiswahili and English.');
    $waText = __('Hello Mauzo24, I would like to know more about the system.');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Mauzo24">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="theme-color" content="#5f38f9">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('frontend/css/site.css') }}?v={{ @filemtime(public_path('frontend/css/site.css')) }}">
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => $m['company'], 'url' => url('/'), 'email' => $m['email'], 'telephone' => $m['phone'], 'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Dar es Salaam', 'addressCountry' => 'TZ']], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @stack('head')
</head>
<body>
    <a class="skip" href="#main">{{ __('Skip to content') }}</a>
    @include('frontend.header')

    <main id="main">
        @yield('content')
    </main>

    @include('frontend.footer')

    <div class="wa-float">
        <span class="wa-label">{{ __('Chat with us on WhatsApp') }}</span>
        <a class="wa-btn" href="https://wa.me/{{ $m['whatsapp'] }}?text={{ rawurlencode($waText) }}" target="_blank" rel="noopener" aria-label="{{ __('Chat with us on WhatsApp') }}" data-wa>{{ \App\Support\Marketing\Icons::whatsapp() }}</a>
    </div>

    <script src="{{ asset('frontend/js/site.js') }}?v={{ @filemtime(public_path('frontend/js/site.js')) }}" defer></script>
</body>
</html>
