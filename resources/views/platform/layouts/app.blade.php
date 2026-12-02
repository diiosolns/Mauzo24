@php
    $access = app(\App\Services\Platform\PlatformAccess::class);
    $me = auth()->user();
    $brand = app(\App\Services\Platform\PlatformSettings::class);
    $can = fn ($a) => $access->can($me, $a);
    $unread = $me->unreadNotifications()->count();
    $nav = [
        ['Overview', null, [
            ['Dashboard', 'platform.dashboard', 'ni-dashboard-fill', 'platform.view', 'platform.dashboard'],
        ]],
        ['Customers', null, [
            ['Businesses', 'platform.businesses.index', 'ni-building-fill', 'businesses.view', 'platform.businesses.*'],
            ['Categories & types', 'platform.catalog.index', 'ni-list-index-fill', 'catalog.manage', 'platform.catalog.*'],
            ['Users', 'platform.users.index', 'ni-users-fill', 'users.view', 'platform.users.*'],
            ['Roles & permissions', 'platform.roles.index', 'ni-shield-check-fill', 'roles.manage', 'platform.roles.*'],
        ]],
        ['Billing', null, [
            ['Subscriptions', 'platform.subscriptions.index', 'ni-repeat', 'subscriptions.view', 'platform.subscriptions.*'],
            ['Plans & pricing', 'platform.plans.index', 'ni-package-fill', 'plans.manage', 'platform.plans.*'],
            ['Invoices', 'platform.invoices.index', 'ni-file-text-fill', 'subscriptions.view', 'platform.invoices.*'],
            ['Payments', 'platform.payments.index', 'ni-wallet-fill', 'payments.view', 'platform.payments.*'],
            ['Payment details', 'platform.payment-details.index', 'ni-wallet-in', 'payment_details.manage', 'platform.payment-details.*'],
        ]],
        ['Platform', null, [
            ['Website messages', 'platform.messages.index', 'ni-chat-fill', 'messages.manage', 'platform.messages.*'],
            ['Announcements', 'platform.announcements.index', 'ni-bell-fill', 'announcements.send', 'platform.announcements.*'],
            ['Reports', 'platform.reports.index', 'ni-bar-chart-fill', 'reports.view', 'platform.reports.*'],
            ['Settings', 'platform.settings.edit', 'ni-setting-fill', 'settings.manage', 'platform.settings.*'],
        ]],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Platform') · {{ $brand->get('branding.platform_name') }} {{ __('Platform') }}</title>
    <link rel="shortcut icon" href="{{ asset('backend/images/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('backend/assets/css/style.css?v1.1.1') }}">
    <link href="{{ asset('backend/vendor/select2/select2.min.css') }}" rel="stylesheet">
    @include('partials.theme-head')
    <style>
        :root { --m24-primary: {{ preg_match('/^#[0-9a-fA-F]{6}$/', $brand->get('branding.primary_color')) ? $brand->get('branding.primary_color') : '#5f38f9' }}; }
        .m24-brand { font-weight: 700; font-size: 1.1rem; color: #fff; letter-spacing: .2px; }
        .m24-brand small { display:block; font-weight: 400; font-size: .7rem; opacity: .7; letter-spacing: 1px; text-transform: uppercase; }
        .table td, .table th { vertical-align: middle; }
        .nk-menu-heading { padding-top: 1rem; }
        .nav-badge { font-size: .7rem; }
        @media (max-width: 575px) { .m24-kpi .value { font-size: 1.2rem; } }
    </style>
    @include('platform.partials.styles')
    @stack('styles')
</head>
<body class="nk-body" data-sidebar-collapse="lg" data-navbar-collapse="lg">
<a class="m24-skip-link" href="#m24-main">{{ __('Skip to main content') }}</a>
<div class="nk-app-root">
    <div class="nk-main">
        <div class="nk-sidebar nk-sidebar-fixed is-theme" id="sidebar">
            <div class="nk-sidebar-element nk-sidebar-head">
                <div class="nk-sidebar-brand">
                    <a href="{{ route('platform.dashboard') }}" class="logo-link">
                        <span class="m24-brand">{{ $brand->get('branding.platform_name') }}<small>{{ __('Platform admin') }}</small></span>
                    </a>
                    <div class="nk-sidebar-toggle me-n1">
                        <button class="btn btn-md btn-icon text-light btn-no-hover sidebar-toggle" aria-label="{{ __('Close menu') }}"><em class="icon ni ni-arrow-left"></em></button>
                    </div>
                </div>
            </div>
            <div class="nk-sidebar-element nk-sidebar-body">
                <div class="nk-sidebar-content">
                    <div class="nk-sidebar-menu" data-simplebar>
                        <ul class="nk-menu">
                            @foreach ($nav as [$heading, $_, $items])
                                @php $visible = array_filter($items, fn ($i) => $can($i[3])); @endphp
                                @if ($visible)
                                    <li class="nk-menu-heading"><h6 class="overline-title">{{ $heading }}</h6></li>
                                    @foreach ($visible as [$label, $route, $icon, $ability, $pattern])
                                        <li class="nk-menu-item {{ request()->routeIs($pattern) ? 'active current-page' : '' }}">
                                            <a href="{{ route($route) }}" class="nk-menu-link">
                                                <span class="nk-menu-icon"><em class="icon ni {{ $icon }}"></em></span>
                                                <span class="nk-menu-text">{{ $label }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                @endif
                            @endforeach
                            <li class="nk-menu-heading"><h6 class="overline-title">{{ __('Account') }}</h6></li>
                            <li class="nk-menu-item {{ request()->routeIs('notifications.*') ? 'active current-page' : '' }}">
                                <a href="{{ route('notifications.index') }}" class="nk-menu-link">
                                    <span class="nk-menu-icon"><em class="icon ni ni-bell"></em></span>
                                    <span class="nk-menu-text">{{ __('Notifications') }} @if($unread)<span class="badge bg-danger rounded-pill nav-badge ms-1">{{ $unread }}</span>@endif</span>
                                </a>
                            </li>
                            @if (app(\App\Services\Tenancy\BusinessContext::class)->accessibleBusinessIds($me)->isNotEmpty())
                            <li class="nk-menu-item">
                                <a href="{{ route('dashboard') }}" class="nk-menu-link">
                                    <span class="nk-menu-icon"><em class="icon ni ni-swap"></em></span>
                                    <span class="nk-menu-text">{{ __('My business') }}</span>
                                </a>
                            </li>
                            @endif
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="nk-wrap">
            <div class="nk-header nk-header-fixed">
                <div class="container-fluid">
                    <div class="nk-header-wrap">
                        <div class="nk-header-logo ms-n1">
                            <div class="nk-sidebar-toggle">
                                <button class="btn btn-sm btn-icon btn-zoom sidebar-toggle d-sm-none" aria-label="{{ __('Menu') }}"><em class="icon ni ni-menu"></em></button>
                                <button class="btn btn-md btn-icon btn-zoom sidebar-toggle d-none d-sm-inline-flex" aria-label="{{ __('Menu') }}"><em class="icon ni ni-menu"></em></button>
                            </div>
                        </div>
                        <div class="nk-header-tools ms-auto">
                            <ul class="nk-quick-nav ms-2">
                                <li>@include('partials.language-switcher', ['m24LangClass' => 'btn btn-icon btn-md btn-zoom'])</li>
                                <li>@include('partials.theme-toggle', ['m24ToggleClass' => 'btn btn-icon btn-md btn-zoom', 'm24ToggleLabel' => false])</li>
                                <li>
                                    <a href="{{ route('notifications.index') }}" class="btn btn-icon btn-md btn-zoom position-relative" aria-label="{{ __('Notifications') }}">
                                        <em class="icon ni ni-bell"></em>
                                        @if($unread)<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:.6rem">{{ $unread > 99 ? '99+' : $unread }}</span>@endif
                                    </a>
                                </li>
                                <li class="dropdown">
                                    <a href="#" data-bs-toggle="dropdown" class="d-flex align-items-center gap-2 text-reset">
                                        <div class="media media-md media-circle text-bg-primary"><span class="text-white fw-bold">{{ strtoupper(mb_substr($me->name, 0, 1)) }}</span></div>
                                        <div class="d-none d-md-block small lh-sm"><div class="fw-bold">{{ $me->name }}</div><div class="text-soft">{{ implode(', ', array_map(fn($r) => __($access->roleLabel($r)), $access->roles($me))) }}</div></div>
                                    </a>
                                    <div class="dropdown-menu dropdown-menu-md dropdown-menu-end m24-profile-menu">
                                        <div class="dropdown-content dropdown-content-x-lg py-3">
                                            <ul class="link-list">
                                                <li><a href="{{ route('notifications.preferences') }}"><em class="icon ni ni-setting-alt"></em><span>{{ __('Notification preferences') }}</span></a></li>
                                                <li><a href="{{ route('profile.edit') }}"><em class="icon ni ni-user"></em><span>{{ __('My profile') }}</span></a></li>
                                                <li><a href="{{ route('preferences.edit') }}"><em class="icon ni ni-setting"></em><span>{{ __('Preferences') }}</span></a></li>
                                                <li>
                                                    <form method="POST" action="{{ route('logout') }}">@csrf
                                                        <button type="submit" class="btn btn-link p-0 text-reset"><em class="icon ni ni-signout"></em> <span>{{ __('Log out') }}</span></button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="nk-content" id="m24-main" tabindex="-1">
                <div class="container-fluid">
                    <div class="nk-content-inner">
                        <div class="nk-content-body">
                            <div class="nk-block-head">
                                <div class="nk-block-head-between flex-wrap gap g-2">
                                    <div class="nk-block-head-content">
                                        <h2 class="nk-block-title">@yield('title')</h2>
                                        @hasSection('subtitle')<p class="text-soft mb-0">@yield('subtitle')</p>@endif
                                    </div>
                                    <div class="nk-block-head-content">@yield('actions')</div>
                                </div>
                            </div>
                            @include('platform.partials.flash')
                            @yield('content')
                        </div>
                    </div>
                </div>
            </div>
            <div class="nk-footer">
                <div class="container-fluid">
                    <div class="nk-footer-wrap g-2">
                        <div class="nk-footer-copyright">&copy; {{ date('Y') }} {{ $brand->get('branding.platform_name') }}. {{ $brand->get('branding.tagline') }}</div>
                        @if ($can('platform.view'))
                        <div class="nk-footer-links">
                            <ul class="nav nav-sm">
                                <li class="nav-item"><a href="{{ route('platform.docs.index') }}" class="nav-link"><em class="icon ni ni-book-read me-1"></em>{{ __('System documentation') }}</a></li>
                                <li class="nav-item"><a href="{{ route('platform.docs.api') }}" class="nav-link"><em class="icon ni ni-code me-1"></em>{{ __('API documentation') }}</a></li>
                            </ul>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@include('platform.partials.confirm-modal')

<script src="{{ asset('backend/vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('backend/vendor/select2/select2.min.js') }}"></script>
<script src="{{ asset('backend/assets/js/bundle.js') }}"></script>
@include('partials.theme-script')
@include('partials.ui-kit')
<script src="{{ asset('backend/assets/js/scripts.js') }}"></script>
<script>
    // Chart.js ships inside the theme bundle; load the CDN build only if it is missing.
    window.m24Charts = [];
    window.m24Chart = function (id, config) { window.m24Charts.push([id, config]); };
    function m24RenderCharts() {
        window.m24Charts.forEach(function (c) { var el = document.getElementById(c[0]); if (el) { new Chart(el, c[1]); } });
    }
    document.addEventListener('DOMContentLoaded', function () {
        if (!window.m24Charts.length) return;
        if (window.Chart) { m24RenderCharts(); return; }
        var s = document.createElement('script');
        s.src = 'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js';
        s.onload = m24RenderCharts;
        document.head.appendChild(s);
    });
</script>
@stack('scripts')
</body>
</html>
