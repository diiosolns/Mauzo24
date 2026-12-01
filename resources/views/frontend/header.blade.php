<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <base href="../">
    <meta charset="utf-8">
    <meta name="author" content="Softnio">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="Mauzo24">
    <title>{{ __('Mauzo24') }}</title>
    <link rel="shortcut icon" href="backend/images/favicon.png">
    <link rel="stylesheet" href="backend/assets/css/style.css?v1.1.1">
    @include('partials.theme-head')
</head>

<body class="nk-body" data-sidebar-collapse="lg" data-navbar-collapse="lg">
    <!-- Root -->
    <div class="nk-app-root">
        <!-- main  -->
        <div class="nk-main">
            





            <!-- wrap -->
            <div class="nk-wrap">
                <!-- include Header  -->
                <div class="nk-header nk-header-fixed">
                    <div class="container-fluid">
                        <div class="nk-header-wrap">
                            <div class="nk-header-logo ms-n1">
                                <div class="nk-sidebar-toggle">
                                    <button class="btn btn-sm btn-icon btn-zoom sidebar-toggle d-sm-none"><em class="icon ni ni-menu"></em></button>
                                    <button class="btn btn-md btn-icon btn-zoom sidebar-toggle d-none d-sm-inline-flex"><em class="icon ni ni-menu"></em></button>
                                </div>
                                <div class="nk-navbar-toggle me-2">
                                    <button class="btn btn-sm btn-icon btn-zoom navbar-toggle d-sm-none"><em class="icon ni ni-menu-right"></em></button>
                                    <button class="btn btn-md btn-icon btn-zoom navbar-toggle d-none d-sm-inline-flex"><em class="icon ni ni-menu-right"></em></button>
                                </div>
                                <a href="./html/index.html" class="logo-link">
                                    <div class="logo-wrap">
                                        <img class="logo-img logo-light" src="backend/images/logo.png" srcset="backend/images/logo2x.png 2x" alt="">
                                        <img class="logo-img logo-dark" src="backend/images/logo-dark.png" srcset="backend/images/logo-dark2x.png 2x" alt="">
                                        <img class="logo-img logo-icon" src="backend/images/logo-icon.png" srcset="backend/images/logo-icon2x.png 2x" alt="">
                                    </div>
                                </a>
                            </div>
                            <nav class="nk-header-menu nk-navbar">
                                <ul class="nk-nav">
                                    <li class="nk-nav-item has-sub">
                                        <a href="{{ url('/') }}" class1="nk-nav-link nk-nav-toggle">
                                            <span class="nk-nav-text">{{ __('Home') }}</span>
                                        </a>
                                    </li>
                                    <li class="nk-nav-item has-sub">
                                        <a href="#" class="nk-nav-link nk-nav-toggle">
                                            <span class="nk-nav-text">{{ __('Features') }}</span>
                                        </a>
                                        <ul class="nk-nav-sub nk-nav-sub-lg">
                                            <li class="nk-nav-item">
                                                <a href="{{ url('/dashboard') }}" class="nk-nav-link bg-primary-soft-hover">
                                                    <div class="media-group flex-grow-1">
                                                        <div class="media media-md media-middle media-border text-bg-primary-soft-outline">
                                                            <em class="icon ni ni-dashboard-fill"></em>
                                                        </div>
                                                        <div class="media-text flex-grow-1">
                                                            <span class="title">{{ __('Wakala') }}</span>
                                                            <span class="sub-text d-block">{{ __('Mobile money') }}</span>
                                                        </div>
                                                    </div><!-- .media-group -->
                                                </a>
                                            </li>
                                            <li class="nk-nav-item">
                                                <a href="{{ url('/dashboard') }}" class="nk-nav-link bg-secondary-soft-hover">
                                                    <div class="media-group flex-grow-1">
                                                        <div class="media media-md media-middle media-border text-bg-secondary-soft-outline">
                                                            <em class="icon ni ni-cart-fill"></em>
                                                        </div>
                                                        <div class="media-text flex-grow-1">
                                                            <span class="title">{{ __('Sales & Income') }}</span>
                                                            <span class="sub-text d-block">{{ __('Record sales & income') }}</span>
                                                        </div>
                                                    </div><!-- .media-group -->
                                                </a>
                                            </li>
                                            <li class="nk-nav-item">
                                                <a href="{{ url('/dashboard') }}" class="nk-nav-link bg-success-soft-hover">
                                                    <div class="media-group flex-grow-1">
                                                        <div class="media media-md media-middle media-border text-bg-success-soft-outline">
                                                            <em class="icon ni ni-link-group"></em>
                                                        </div>
                                                        <div class="media-text flex-grow-1">
                                                            <span class="title">{{ __('Purchases') }}</span>
                                                            <span class="sub-text d-block">{{ __('Record purchases') }}</span>
                                                        </div>
                                                    </div><!-- .media-group -->
                                                </a>
                                            </li>
                                            <li class="nk-nav-item">
                                                <a href="{{ url('/dashboard') }}" class="nk-nav-link bg-info-soft-hover">
                                                    <div class="media-group flex-grow-1">
                                                        <div class="media media-md media-middle media-border text-bg-info-soft-outline">
                                                            <em class="icon ni ni-growth-fill"></em>
                                                        </div>
                                                        <div class="media-text flex-grow-1">
                                                            <span class="title">{{ __('Expenses') }}</span>
                                                            <span class="sub-text d-block">{{ __('Record expenses') }}</span>
                                                        </div>
                                                    </div><!-- .media-group -->
                                                </a>
                                            </li>
                                            <li class="nk-nav-item">
                                                <a href="{{ url('/dashboard') }}" class="nk-nav-link bg-danger-soft-hover">
                                                    <div class="media-group flex-grow-1">
                                                        <div class="media media-md media-middle media-border text-bg-danger-soft-outline">
                                                            <em class="icon ni ni-img-fill"></em>
                                                        </div>
                                                        <div class="media-text flex-grow-1">
                                                            <span class="title">{{ __('Products') }}</span>
                                                            <span class="sub-text d-block">{{ __('Inventory') }} &amp; {{ __('non-inventory') }}</span>
                                                        </div>
                                                    </div><!-- .media-group -->
                                                </a>
                                            </li>
                                            <li class="nk-nav-item">
                                                <a href="{{ url('/dashboard') }}" class="nk-nav-link bg-primary-soft-hover">
                                                    <div class="media-group flex-grow-1">
                                                        <div class="media media-md media-middle media-border text-bg-primary-soft-outline">
                                                            <em class="icon ni ni-home-fill"></em>
                                                        </div>
                                                        <div class="media-text flex-grow-1">
                                                            <span class="title">{{ __('Businesses') }}</span>
                                                            <span class="sub-text d-block">{{ __('Manage business details') }}</span>
                                                        </div>
                                                    </div><!-- .media-group -->
                                                </a>
                                            </li>
                                            <li class="nk-nav-item">
                                                <a href="{{ url('/dashboard') }}" class="nk-nav-link bg-success-soft-hover">
                                                    <div class="media-group flex-grow-1">
                                                        <div class="media media-md media-middle media-border text-bg-success-soft-outline">
                                                            <em class="icon ni ni-users-fill"></em>
                                                        </div>
                                                        <div class="media-text flex-grow-1">
                                                            <span class="title">{{ __('Customers & Suppliers') }}</span>
                                                            <span class="sub-text d-block">{{ __('Manage customers & suppliers') }}</span>
                                                        </div>
                                                    </div><!-- .media-group -->
                                                </a>
                                            </li>
                                        </ul>
                                    </li>
                                    <li class="nk-nav-item has-sub">
                                        <a href="#" class="nk-nav-link nk-nav-toggle">
                                            <span class="nk-nav-text">{{ __('Services') }}</span>
                                        </a>
                                        <div class="nk-nav-sub">
                                            <div class="nk-nav-mega nk-nav-mega-lg">
                                                <div class="nk-nav-col">
                                                    <h6 class="nk-nav-heading">{{ __('Sales') }}</h6>
                                                    <ul class="link-list link-list-md link-list-hover-bg-primary">
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Inventory') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Non-inventory') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Wakala') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Invoice') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Payerbles') }}</a>
                                                        </li>
                                                        
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Customers') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Sales man') }}</a>
                                                        </li>
                                                    </ul>
                                                    <h6 class="nk-nav-heading">{{ __('Reports') }}</h6>
                                                    <ul class="link-list link-list-md link-list-hover-bg-primary">
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Dashboards') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Trends (Charts)') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Excel & PDF') }}</a>
                                                        </li>
                                                    </ul>
                                                </div><!-- .nk-nav-col -->
                                                <div class="nk-nav-col">
                                                    <h6 class="nk-nav-heading">{{ __('Purchases') }}</h6>
                                                    <ul class="link-list link-list-md link-list-hover-bg-primary">
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Inventory') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Suppliers') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Search') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Bills') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Record') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Track') }}</a>
                                                        </li>
                                                    </ul>
                                                    <h6 class="nk-nav-heading">{{ __('Others') }}</h6>
                                                    <ul class="link-list link-list-md link-list-hover-bg-primary">
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Search') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Filter') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Sorting') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Transactions') }}</a>
                                                        </li>
                                                    </ul>
                                                </div><!-- .nk-nav-col -->
                                                <div class="nk-nav-col">
                                                    <h6 class="nk-nav-heading">{{ __('Expenses') }}</h6>
                                                    <ul class="link-list link-list-md link-list-hover-bg-primary">
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Record') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Track') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Profit') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Loss') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Products') }}</a>
                                                        </li>
                                                    </ul>
                                                    <h6 class="nk-nav-heading">{{ __('My account') }}</h6>
                                                    <ul class="link-list link-list-md link-list-hover-bg-primary">
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Add business') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Switch business') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Add users') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('User role') }}</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('dashboard') }}">{{ __('Profile') }}</a>
                                                        </li>
                                                    </ul>
                                                </div><!-- .nk-nav-col -->
                                                <div class="nk-nav-col nk-nav-media">
                                                    <img src="backend/images/thumb/a.jpg" alt="" class="rounded-3">
                                                </div><!-- .nk-nav-col -->
                                            </div><!-- .nk-nav-mega -->
                                        </div>
                                    </li>
                                    <li class="nk-nav-item has-sub">
                                        <a href="#" class="nk-nav-link nk-nav-toggle">
                                            <span class="nk-nav-text">{{ __('About Us') }}</span>
                                        </a>
                                        <ul class="nk-nav-sub">
                                            <li class="nk-nav-item">
                                                <a href="{{ url('/contactus') }}" class="nk-nav-link"> {{ __('Contact us') }} </a>
                                            </li>
                                            <li class="nk-nav-item">
                                                <a href="{{ url('/aboutus') }}" class="nk-nav-link"> {{ __('About us') }} </a>
                                            </li>
                                            <li class="nk-nav-item">
                                                <a href="{{ url('/support') }}" class="nk-nav-link"> {{ __('Support') }} </a>
                                            </li>
                                            <li class="nk-nav-item">
                                                <a href="{{ url('/pricing') }}" class="nk-nav-link" target="_blank"> {{ __('Pricing') }} </a>
                                            </li>
                                            <li class="nk-nav-item">
                                                <a href="{{ url('/blog') }}" class="nk-nav-link" target="_blank"> {{ __('Blog') }} </a>
                                            </li>
                                        </ul>
                                    </li>
                                </ul>
                            </nav>
                            <div class="nk-header-tools">
                                @if (Route::has('login'))
                                <ul class="nk-quick-nav ms-2">
                                    <li>@include('partials.language-switcher', ['m24LangClass' => 'btn btn-icon btn-md btn-zoom'])</li>
                                    <li>@include('partials.theme-toggle', ['m24ToggleClass' => 'btn btn-icon btn-md btn-zoom', 'm24ToggleLabel' => false])</li>
                                    
                                     @auth
                                    <li class="dropdown">
                                        <a href="#" data-bs-toggle="dropdown">
                                            <div class="d-sm-none">
                                                <div class="media media-md media-circle">
                                                    <img src="{{ asset('backend/images/users/' . Auth::user()->userimg) }}" alt="" class="img-thumbnail">
                                                </div>
                                            </div>
                                            <div class="d-none d-sm-block">
                                                <div class="media media-circle">
                                                    <img src="{{ asset('backend/images/users/' . Auth::user()->userimg) }}" alt="" class="img-thumbnail">
                                                </div>
                                            </div>
                                        </a>
                                        <div class="dropdown-menu dropdown-menu-md">
                                            <div class="dropdown-content dropdown-content-x-lg py-3 border-bottom border-light">
                                                <div class="media-group">
                                                    <div class="media media-xl media-middle media-circle"><img src="{{ asset('backend/images/users/' . Auth::user()->userimg) }}" alt="" class="img-thumbnail"></div>
                                                    <div class="media-text">
                                                        <div class="lead-text">{{ Auth::user()->name }}</div>
                                                        <span class="sub-text">{{ ucfirst(Auth::user()->role) }}</span>
                                                        @if (Auth::check() && Auth::user()->business)
                                                        <span class="sub-text">{{ Auth::user()->business->name }}</span>
                                                        <span class="sub-text">{{ Auth::user()->business->businessid }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="dropdown-content dropdown-content-x-lg py-3 border-bottom border-light">
                                                <ul class="link-list">
                                                    <li><a href="{{ url('/dashboard') }}"><em class="icon ni ni-dashboard"></em> <span>{{ __('Dashboard') }}</span></a></li>
                                                    <li><a href="{{ route('business.index', Auth::user()->id) }}"><em class="icon ni ni-user"></em> <span>{{ __('My Profile') }}</span></a></li>
                                                    @if (Auth::user()->role == "Owner")
                                                    <li><a href="{{ route('employee.index', Auth::user()->id) }}"><em class="icon ni ni-setting-alt"></em> <span>{{ __('My Employees') }}</span></a></li>
                                                    <li><a href="{{ route('business.index', Auth::user()->id) }}"><em class="icon ni ni-setting-alt"></em> <span>{{ __('My Businesses') }}</span></a></li>
                                                    @endif
                                                    <li><a href="{{ route('business.index', Auth::user()->id) }}"><em class="icon ni ni-setting-alt"></em> <span>{{ __('Account Settings') }}</span></a></li>
                                                </ul>
                                            </div>
                                            <div class="dropdown-content dropdown-content-x-lg py-3">
                                                <form method="POST" action="{{ route('logout') }}">
                                                    @csrf
                                                <ul class="link-list">
                                                    <li><a href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();"><em class="icon ni ni-signout"></em> <span>{{ __('Log Out') }}</span></a></li>
                                                </ul>
                                                </form>
                                            </div>
                                        </div>
                                    </li>
                                    @else
                                    <li class="nav-item">
                                        <a href="{{ route('login') }}" class="nav-link">{{ __('Login') }} </a>
                                    </li>
                                    @if (Route::has('register'))
                                    <li class="nav-item">
                                        <a href="{{ route('register') }}" class="nav-link">{{ __('Register') }} </a>
                                    </li>
                                    @endif
                                    @endauth
                                </ul>
                                @endif
                            </div><!-- .nk-header-tools -->
                        </div><!-- .nk-header-wrap -->
                    </div><!-- .container-fliud -->
                </div>
                <!-- header -->










                
