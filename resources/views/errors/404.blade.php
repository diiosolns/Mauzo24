<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <base href="../../">
    <meta charset="utf-8">
    <meta name="author" content="Softnio">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="Mauzo24">
    <title>{{ __('Page not found! - Mauzo24') }}</title>
    <link rel="shortcut icon" href="{{ asset('backend/images/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('backend/assets/css/style.css?v1.1.1') }}">
    @include('partials.theme-head')
</head>

<body class="nk-body" data-sidebar-collapse="lg" data-navbar-collapse="lg">
    <!-- Root  -->
    <div class="nk-app-root">
        <!-- main  -->
        <div class="nk-main">
            <div class="nk-wrap align-items-center justify-content-center">
                <div class="container">
                    <div class="nk-block">
                        <div class="nk-block-content wide-sm text-center mx-auto">
                            <img src="{{ asset('backend/images/error/b.png') }}" alt="" class="mb-5">
                            <h2 class="nk-error-title mb-2">{{ __('OOPS! Page not found!') }}</h2>
                            <p class="nk-error-text">{{ __('We are very sorry for inconvenience. It looks like you’re try to access a page that either has been deleted or never existed.') }}</p>
                            <a href="{{ url('/') }}" class="btn btn-primary mt-1"><em class="icon ni ni-arrow-left"></em><span>{{ __('Back To Home') }}</span></a>
                        </div>
                    </div>
                </div>
            </div><!-- .nk-wrap -->
        </div> <!-- .nk-main -->
    </div> <!-- .nk-app-root -->
</body>
<!-- JavaScript -->
<script src="{{ asset('backend/assets/js/bundle.js') }}"></script>
<script src="{{ asset('backend/assets/js/scripts.js') }}"></script>

</html>