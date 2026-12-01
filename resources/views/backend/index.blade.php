<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <base href="../">
    <meta charset="utf-8">
    <meta name="author" content="Softnio">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="FlexKlinas">
    <title>{{ __('FlexKlinas') }}</title>
    <link rel="shortcut icon" href="backend/images/favicon.png">
    <link rel="stylesheet" href="backend/assets/css/style.css?v1.1.1">
</head>

<body class="nk-body" data-sidebar-collapse="lg" data-navbar-collapse="lg">
    <!-- Root -->
    <div class="nk-app-root">
        <!-- main  -->
        <div class="nk-main">
            <div class="nk-sidebar nk-sidebar-fixed is-theme" id="sidebar">
                <div class="nk-sidebar-element nk-sidebar-head">
                    <div class="nk-sidebar-brand">
                        <a href="{{ url('/') }}" class="logo-link">
                            <div class="logo-wrap">
                                <img class="logo-img logo-light" src="backend/images/logo.png" srcset="backend/images/logo2x.png 2x" alt="">
                                <img class="logo-img logo-dark" src="backend/images/logo-dark.png" srcset="backend/images/logo-dark2x.png 2x" alt="">
                                <img class="logo-img logo-icon" src="backend/images/logo-icon.png" srcset="backend/images/logo-icon2x.png 2x" alt="">
                            </div>
                        </a>
                        <div class="nk-compact-toggle me-n1">
                            <button class="btn btn-md btn-icon text-light btn-no-hover compact-toggle">
                                <em class="icon off ni ni-chevrons-left"></em>
                                <em class="icon on ni ni-chevrons-right"></em>
                            </button>
                        </div>
                        <div class="nk-sidebar-toggle me-n1">
                            <button class="btn btn-md btn-icon text-light btn-no-hover sidebar-toggle">
                                <em class="icon ni ni-arrow-left"></em>
                            </button>
                        </div>
                    </div><!-- end nk-sidebar-brand -->
                </div><!-- end nk-sidebar-element -->






                <div class="nk-sidebar-element nk-sidebar-body">
                    <div class="nk-sidebar-content">
                        <div class="nk-sidebar-menu" data-simplebar>
                            <ul class="nk-menu">
                                <li class="nk-menu-item has-sub">
                                    <a href="#" class="nk-menu-link nk-menu-toggle">
                                        <span class="nk-menu-icon"><em class="icon ni ni-dashboard"></em></span>
                                        <span class="nk-menu-text">{{ __('Dashboard') }}</span>
                                    </a>
                                    <ul class="nk-menu-sub">
                                        <li class="nk-menu-item">
                                            <a href="{{ route('dashboard') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Overview') }}</span>
                                            </a>
                                        </li>
                                        <li class="nk-menu-item">
                                            <a href="{{ route('analytics') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Analytics') }}</span>
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                                <li class="nk-menu-heading">
                                    <h6 class="overline-title">{{ __('Requester Pannel') }}</h6>
                                </li>
                                <li class="nk-menu-item has-sub">
                                    <a href="#" class="nk-menu-link nk-menu-toggle">
                                        <span class="nk-menu-icon"><em class="icon ni ni-grid-alt"></em></span>
                                        <span class="nk-menu-text">{{ __('My Requests') }}</span>
                                    </a>
                                    <ul class="nk-menu-sub">
                                        <li class="nk-menu-item">
                                            <a href="./html/apps/kanban/kanban-basic.html" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Request Now') }}</span>
                                            </a>
                                        </li>
                                        <li class="nk-menu-item">
                                            <a href="./html/apps/kanban/kanban-custom-board.html" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('View Requests') }}</span>
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                                <li class="nk-menu-item">
                                    <a href="./html/apps/chat/chats.html" class="nk-menu-link">
                                        <span class="nk-menu-icon"><em class="icon ni ni-chat-circle"></em></span>
                                        <span class="nk-menu-text">{{ __('My Profile') }}</span>
                                    </a>
                                </li>

                                <li class="nk-menu-heading">
                                    <h6 class="overline-title">{{ __('Service Povider') }}</h6>
                                </li>
                                <li class="nk-menu-item has-sub">
                                    <a href="#" class="nk-menu-link nk-menu-toggle">
                                        <span class="nk-menu-icon"><em class="icon ni ni-grid-alt"></em></span>
                                        <span class="nk-menu-text">{{ __('Manage Requests') }}</span>
                                    </a>
                                    <ul class="nk-menu-sub">
                                        <li class="nk-menu-item">
                                            <a href="./html/apps/kanban/kanban-basic.html" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Active Requests') }}</span>
                                            </a>
                                        </li>
                                        <li class="nk-menu-item">
                                            <a href="./html/apps/kanban/kanban-custom-board.html" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('My Requests') }}</span>
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                                <li class="nk-menu-item has-sub">
                                    <a href="#" class="nk-menu-link nk-menu-toggle">
                                        <span class="nk-menu-icon"><em class="icon ni ni-grid-alt"></em></span>
                                        <span class="nk-menu-text">{{ __('Manage Business') }}</span>
                                    </a>
                                    <ul class="nk-menu-sub">
                                        <li class="nk-menu-item">
                                            <a href="./html/apps/kanban/kanban-basic.html" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Add New') }}</span>
                                            </a>
                                        </li>
                                        <li class="nk-menu-item">
                                            <a href="./html/apps/kanban/kanban-custom-board.html" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('View Businesses') }}</span>
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                                <li class="nk-menu-item">
                                    <a href="./html/apps/chat/chats.html" class="nk-menu-link">
                                        <span class="nk-menu-icon"><em class="icon ni ni-chat-circle"></em></span>
                                        <span class="nk-menu-text">{{ __('My Profile') }}</span>
                                    </a>
                                </li>
                                <li class="nk-menu-item">
                                    <a href="./html/apps/chat/chats.html" class="nk-menu-link">
                                        <span class="nk-menu-icon"><em class="icon ni ni-chat-circle"></em></span>
                                        <span class="nk-menu-text">{{ __('Manage Emplayees') }}</span>
                                    </a>
                                </li>


                                <li class="nk-menu-heading">
                                    <h6 class="overline-title">{{ __('Admin Pannel') }}</h6>
                                </li>
                                <li class="nk-menu-item has-sub">
                                    <a href="#" class="nk-menu-link nk-menu-toggle">
                                        <span class="nk-menu-icon"><em class="icon ni ni-grid-alt"></em></span>
                                        <span class="nk-menu-text">{{ __('Request Management') }}</span>
                                    </a>
                                    <ul class="nk-menu-sub">
                                        <li class="nk-menu-item">
                                            <a href="./html/apps/kanban/kanban-basic.html" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Active Requests') }}</span>
                                            </a>
                                        </li>
                                        <li class="nk-menu-item">
                                            <a href="./html/apps/kanban/kanban-custom-board.html" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Requests History') }}</span>
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                                <li class="nk-menu-item has-sub">
                                    <a href="#" class="nk-menu-link nk-menu-toggle">
                                        <span class="nk-menu-icon"><em class="icon ni ni-grid-alt"></em></span>
                                        <span class="nk-menu-text">{{ __('Business Management') }}</span>
                                    </a>
                                    <ul class="nk-menu-sub">
                                        <li class="nk-menu-item">
                                            <a href="./html/apps/kanban/kanban-basic.html" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Add New') }}</span>
                                            </a>
                                        </li>
                                        <li class="nk-menu-item">
                                            <a href="./html/apps/kanban/kanban-custom-board.html" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Manage Businesses') }}</span>
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                                <li class="nk-menu-item has-sub">
                                    <a href="#" class="nk-menu-link nk-menu-toggle">
                                        <span class="nk-menu-icon"><em class="icon ni ni-grid-alt"></em></span>
                                        <span class="nk-menu-text">{{ __('User Management') }}</span>
                                    </a>
                                    <ul class="nk-menu-sub">
                                        <li class="nk-menu-item">
                                            <a href="./html/apps/kanban/kanban-basic.html" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Create User') }}</span>
                                            </a>
                                        </li>
                                        <li class="nk-menu-item">
                                            <a href="./html/apps/kanban/kanban-custom-board.html" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Manage Users') }}</span>
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                                <li class="nk-menu-item has-sub">
                                    <a href="#" class="nk-menu-link nk-menu-toggle">
                                        <span class="nk-menu-icon"><em class="icon ni ni-grid-alt"></em></span>
                                        <span class="nk-menu-text">{{ __('Settings') }}</span>
                                    </a>
                                    <ul class="nk-menu-sub">
                                        <li class="nk-menu-item">
                                            <a href="./html/apps/kanban/kanban-basic.html" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Manage Locations') }}</span>
                                            </a>
                                        </li>
                                        <li class="nk-menu-item">
                                            <a href="./html/apps/kanban/kanban-custom-board.html" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Manage Services') }}</span>
                                            </a>
                                        </li>
                                        <li class="nk-menu-item">
                                            <a href="./html/apps/kanban/kanban-custom-board.html" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Service Categories') }}</span>
                                            </a>
                                        </li>
                                        <li class="nk-menu-item">
                                            <a href="./html/apps/kanban/kanban-custom-board.html" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Payment Details') }}</span>
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                                <li class="nk-menu-item">
                                    <a href="./html/apps/chat/chats.html" class="nk-menu-link">
                                        <span class="nk-menu-icon"><em class="icon ni ni-chat-circle"></em></span>
                                        <span class="nk-menu-text">{{ __('My Profile') }}</span>
                                    </a>
                                </li>
                                
                                <li class="nk-menu-heading">
                                    <h6 class="overline-title">{{ __('Reporting') }}</h6>
                                </li>
                                <li class="nk-menu-item has-sub">
                                    <a href="#" class="nk-menu-link nk-menu-toggle">
                                        <span class="nk-menu-icon"><em class="icon ni ni-grid-alt"></em></span>
                                        <span class="nk-menu-text">{{ __('Reports') }}</span>
                                    </a>
                                    <ul class="nk-menu-sub">
                                        <li class="nk-menu-item">
                                            <a href="./html/apps/kanban/kanban-basic.html" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Requests Report') }}</span>
                                            </a>
                                        </li>
                                        <li class="nk-menu-item">
                                            <a href="./html/apps/kanban/kanban-custom-board.html" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Business Reports') }}</span>
                                            </a>
                                        </li>
                                        <li class="nk-menu-item">
                                            <a href="./html/apps/kanban/kanban-custom-board.html" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Users Reports') }}</span>
                                            </a>
                                        </li>
                                    </ul>
                                </li>


                                <li class="nk-menu-item">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <a href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();" class="nk-menu-link">
                                            <span class="nk-menu-icon"><em class="icon ni ni-signout"></em></span>
                                            <span class="nk-menu-text">{{ __('Log Out') }}</span>
                                        </a>
                                    </form>
                                </li>
                            </ul><!-- .nk-menu -->
                        </div><!-- .nk-sidebar-menu -->
                    </div><!-- .nk-sidebar-content -->
                </div><!-- .nk-sidebar-element -->






            </div><!-- .nki-sidebar -->
            <!-- sidebar @e -->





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
                                        <a href="#" class="nk-nav-link nk-nav-toggle">
                                            <span class="nk-nav-text">{{ __('Dashboards') }}</span>
                                        </a>
                                        <ul class="nk-nav-sub nk-nav-sub-lg">
                                            <li class="nk-nav-item">
                                                <a href="./html/index.html" class="nk-nav-link bg-primary-soft-hover">
                                                    <div class="media-group flex-grow-1">
                                                        <div class="media media-md media-middle media-border text-bg-primary-soft-outline">
                                                            <em class="icon ni ni-dashboard-fill"></em>
                                                        </div>
                                                        <div class="media-text flex-grow-1">
                                                            <span class="title">{{ __('Default') }}</span>
                                                            <span class="sub-text d-block">{{ __('Website Analytics') }}</span>
                                                        </div>
                                                    </div><!-- .media-group -->
                                                </a>
                                            </li>
                                            <li class="nk-nav-item">
                                                <a href="./html/index-ecommerce.html" class="nk-nav-link bg-secondary-soft-hover">
                                                    <div class="media-group flex-grow-1">
                                                        <div class="media media-md media-middle media-border text-bg-secondary-soft-outline">
                                                            <em class="icon ni ni-cart-fill"></em>
                                                        </div>
                                                        <div class="media-text flex-grow-1">
                                                            <span class="title">{{ __('eCommerce') }}</span>
                                                            <span class="sub-text d-block">{{ __('Sales reports') }}</span>
                                                        </div>
                                                    </div><!-- .media-group -->
                                                </a>
                                            </li>
                                            <li class="nk-nav-item">
                                                <a href="./html/index-project.html" class="nk-nav-link bg-success-soft-hover">
                                                    <div class="media-group flex-grow-1">
                                                        <div class="media media-md media-middle media-border text-bg-success-soft-outline">
                                                            <em class="icon ni ni-link-group"></em>
                                                        </div>
                                                        <div class="media-text flex-grow-1">
                                                            <span class="title">{{ __('Project') }}</span>
                                                            <span class="sub-text d-block">{{ __('Tasts, graphs & charts') }}</span>
                                                        </div>
                                                    </div><!-- .media-group -->
                                                </a>
                                            </li>
                                            <li class="nk-nav-item">
                                                <a href="./html/index-marketing.html" class="nk-nav-link bg-info-soft-hover">
                                                    <div class="media-group flex-grow-1">
                                                        <div class="media media-md media-middle media-border text-bg-info-soft-outline">
                                                            <em class="icon ni ni-growth-fill"></em>
                                                        </div>
                                                        <div class="media-text flex-grow-1">
                                                            <span class="title">{{ __('Marketing') }}</span>
                                                            <span class="sub-text d-block">{{ __('Campaings & conversions') }}</span>
                                                        </div>
                                                    </div><!-- .media-group -->
                                                </a>
                                            </li>
                                            <li class="nk-nav-item">
                                                <a href="./html/index-nft.html" class="nk-nav-link bg-danger-soft-hover">
                                                    <div class="media-group flex-grow-1">
                                                        <div class="media media-md media-middle media-border text-bg-danger-soft-outline">
                                                            <em class="icon ni ni-img-fill"></em>
                                                        </div>
                                                        <div class="media-text flex-grow-1">
                                                            <span class="title">{{ __('NFT') }}</span>
                                                            <span class="sub-text d-block">{{ __('Sell') }} &amp; {{ __('Create your own NFTs') }}</span>
                                                        </div>
                                                    </div><!-- .media-group -->
                                                </a>
                                            </li>
                                        </ul>
                                    </li>
                                </ul>
                            </nav>
                            <div class="nk-header-tools">
                                <ul class="nk-quick-nav ms-2">
                                    <li class="dropdown">
                                        <button class="btn btn-icon btn-sm btn-zoom d-sm-none" data-bs-toggle="dropdown" data-bs-auto-close="outside"><em class="icon ni ni-search"></em></button>
                                        <button class="btn btn-icon btn-md btn-zoom d-none d-sm-inline-flex" data-bs-toggle="dropdown" data-bs-auto-close="outside"><em class="icon ni ni-search"></em></button>
                                        <div class="dropdown-menu dropdown-menu-lg">
                                            <div class="dropdown-content dropdown-content-x-lg py-1">
                                                <div class="search-inline">
                                                    <div class="form-control-wrap flex-grow-1">
                                                        <input placeholder="{{ __('Type Query') }}" type="text" class="form-control-plaintext">
                                                    </div>
                                                    <em class="icon icon-sm ni ni-search"></em>
                                                </div>
                                            </div>
                                            <div class="dropdown-divider m-0"></div>
                                            <div class="dropdown-content dropdown-content-x-lg py-3">
                                                <div class="dropdown-title pb-2">
                                                    <h5 class="title">{{ __('Recent searches') }}</h5>
                                                </div>
                                                <ul class="dropdown-list gap gy-2">
                                                    <li>
                                                        <div class="media-group">
                                                            <div class="media media-md media-middle media-circle text-bg-light"><em class="icon ni ni-clock"></em></div>
                                                            <div class="media-text">
                                                                <div class="lead-text">{{ __('Styled Doughnut Chart') }}</div>
                                                                <span class="sub-text">{{ __('1 days ago') }}</span>
                                                            </div>
                                                            <div class="media-action media-action-end">
                                                                <button class="btn btn-md btn-zoom btn-icon me-n1"><em class="icon ni ni-trash"></em></button>
                                                            </div>
                                                        </div>
                                                    </li>
                                                    <li>
                                                        <div class="media-group">
                                                            <div class="media media-md media-middle media-circle text-bg-light"><em class="icon ni ni-clock"></em></div>
                                                            <div class="media-text">
                                                                <div class="lead-text">{{ __('Custom Select Input') }}</div>
                                                                <span class="sub-text">{{ __('07 Aug') }}</span>
                                                            </div>
                                                            <div class="media-action media-action-end">
                                                                <button class="btn btn-md btn-zoom btn-icon me-n1"><em class="icon ni ni-trash"></em></button>
                                                            </div>
                                                        </div>
                                                    </li>
                                                    <li>
                                                        <div class="media-group">
                                                            <div class="media media-md media-middle media-circle text-bg-light"><img src="backend/images/avatar/a.jpg" alt=""></div>
                                                            <div class="media-text">
                                                                <div class="lead-text">{{ __('Sharon Walker') }}</div>
                                                                <span class="sub-text">{{ __('Admin') }}</span>
                                                            </div>
                                                            <div class="media-action media-action-end">
                                                                <button class="btn btn-md btn-zoom btn-icon me-n1"><em class="icon ni ni-trash"></em></button>
                                                            </div>
                                                        </div>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </li>
                                    <li>
                                        <button class="btn btn-icon btn-sm btn-zoom d-sm-none" data-bs-toggle="offcanvas" data-bs-target="#notificationOffcanvas"><em class="icon ni ni-bell"></em></button>
                                        <button class="btn btn-icon btn-md btn-zoom d-none d-sm-inline-flex" data-bs-toggle="offcanvas" data-bs-target="#notificationOffcanvas"><em class="icon ni ni-bell"></em></button>
                                    </li>
                                    <li class="dropdown">
                                        <a href="#" data-bs-toggle="dropdown">
                                            <div class="d-sm-none">
                                                <div class="media media-md media-circle">
                                                    <img src="backend/images/avatar/a.jpg" alt="" class="img-thumbnail">
                                                </div>
                                            </div>
                                            <div class="d-none d-sm-block">
                                                <div class="media media-circle">
                                                    <img src="backend/images/avatar/a.jpg" alt="" class="img-thumbnail">
                                                </div>
                                            </div>
                                        </a>
                                        <div class="dropdown-menu dropdown-menu-md">
                                            <div class="dropdown-content dropdown-content-x-lg py-3 border-bottom border-light">
                                                <div class="media-group">
                                                    <div class="media media-xl media-middle media-circle"><img src="backend/images/avatar/a.jpg" alt="" class="img-thumbnail"></div>
                                                    <div class="media-text">
                                                        <div class="lead-text">{{ Auth::user()->username }}</div>
                                                        <span class="sub-text">{{ ucfirst(Auth::user()->role) }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="dropdown-content dropdown-content-x-lg py-3 border-bottom border-light">
                                                <ul class="link-list">
                                                    <li><a href="{{ url('/dashboard') }}"><em class="icon ni ni-dashboard"></em> <span>{{ __('Dashboard') }}</span></a></li>
                                                    <li><a href="./html/user-manage/user-cards.html"><em class="icon ni ni-user"></em> <span>{{ __('My Profile') }}</span></a></li>
                                                    <li><a href="./html/profile-edit.html"><em class="icon ni ni-setting-alt"></em> <span>{{ __('Account Settings') }}</span></a></li>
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
                                </ul>
                            </div><!-- .nk-header-tools -->
                        </div><!-- .nk-header-wrap -->
                    </div><!-- .container-fliud -->
                </div>
                <!-- header -->










                <!-- content -->
                <div class="nk-content">
                    <div class="container-fluid">
                        <div class="nk-content-inner">
                            <div class="nk-content-body">

                                
                                <!-- PUT MIDLE CONTENT HERE  -->


                            </div>
                        </div>
                    </div>
                </div> <!-- .nk-content -->








                <!-- include Footer -->
                <div class="nk-footer">
                    <div class="container-fluid">
                        <div class="nk-footer-wrap">
                            <div class="nk-footer-copyright"> &copy; {{ __('2023 FlexKlinas. All rights reserved') }} <a href="https://FlexKlinas.com" target="_blank" class="text-reset">{{ __('FlexKlinas') }}</a>
                            </div>
                            <div class="nk-footer-links">
                                <ul class="nav nav-sm">
                                    <li class="nav-item">
                                        <a href="#" class="nav-link">{{ __('About') }}</a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="#" class="nav-link">{{ __('Support') }}</a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="#" class="nav-link">{{ __('Blog') }}</a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div><!-- .nk-footer -->
            </div> <!-- .nk-wrap -->
        </div> <!-- .nk-main -->
    </div> <!-- .nk-app-root -->
</body>



<!-- JavaScript -->
<script src="backend/assets/js/bundle.js"></script>
<script src="backend/assets/js/scripts.js"></script>




<div class="offcanvas offcanvas-end offcanvas-size-lg" id="notificationOffcanvas">
    <div class="offcanvas-header border-bottom border-light">
        <h5 class="offcanvas-title" id="offcanvasTopLabel">{{ __('Recent Notification') }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Close') }}"></button>
    </div>
    <div class="offcanvas-body" data-simplebar>
        <ul class="nk-schedule">
            <li class="nk-schedule-item">
                <div class="nk-schedule-item-inner">
                    <div class="nk-schedule-symbol active"></div>
                    <div class="nk-schedule-content">
                        <span class="smaller">{{ __('2:12 PM') }}</span>
                        <div class="h6">{{ __('Added 3 New Images') }}</div>
                        <ul class="d-flex flex-wrap gap g-2 py-2">
                            <li>
                                <div class="media media-xxl">
                                    <img src="backend/images/product/a.jpg" alt="" class="img-thumbnail">
                                </div>
                            </li>
                            <li>
                                <div class="media media-xxl">
                                    <img src="backend/images/product/b.jpg" alt="" class="img-thumbnail">
                                </div>
                            </li>
                            <li>
                                <div class="media media-xxl">
                                    <img src="backend/images/product/c.jpg" alt="" class="img-thumbnail">
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </li>
            <li class="nk-schedule-item">
                <div class="nk-schedule-item-inner">
                    <div class="nk-schedule-symbol active"></div>
                    <div class="nk-schedule-content">
                        <span class="smaller">{{ __('4:23 PM') }}</span>
                        <div class="h6">{{ __('Invitation for creative designs pattern') }}</div>
                    </div>
                </div>
            </li>
            <li class="nk-schedule-item">
                <div class="nk-schedule-item-inner">
                    <div class="nk-schedule-symbol active"></div>
                    <div class="nk-schedule-content nk-schedule-content-no-border">
                        <span class="smaller">{{ __('10:30 PM') }}</span>
                        <div class="h6">{{ __('Task report - uploaded weekly reports') }}</div>
                        <div class="list-group-dotted mt-3">
                            <div class="list-group-wrap">
                                <div class="p-3">
                                    <div class="media-group">
                                        <div class="media rounded-0">
                                            <img src="backend/images/icon/file-type-pdf.svg" alt="">
                                        </div>
                                        <div class="media-text ms-1">
                                            <a href="#" class="title">{{ __('Modern Designs Pattern') }}</a>
                                            <span class="text smaller">{{ __('1.6.mb') }}</span>
                                        </div>
                                    </div><!-- .media-group -->
                                </div>
                                <div class="p-3">
                                    <div class="media-group">
                                        <div class="media rounded-0">
                                            <img src="backend/images/icon/file-type-doc.svg" alt="">
                                        </div>
                                        <div class="media-text ms-1">
                                            <a href="#" class="title">{{ __('Cpanel Upload Guidelines') }}</a>
                                            <span class="text smaller">{{ __('18kb') }}</span>
                                        </div>
                                    </div><!-- .media-group -->
                                </div>
                                <div class="p-3">
                                    <div class="media-group">
                                        <div class="media rounded-0">
                                            <img src="backend/images/icon/file-type-code.svg" alt="">
                                        </div>
                                        <div class="media-text ms-1">
                                            <a href="#" class="title">{{ __('Weekly Finance Reports') }}</a>
                                            <span class="text smaller">{{ __('10mb') }}</span>
                                        </div>
                                    </div><!-- .media-group -->
                                </div>
                            </div>
                        </div><!-- .list-group-dotted -->
                    </div>
                </div>
            </li>
            <li class="nk-schedule-item">
                <div class="nk-schedule-item-inner">
                    <div class="nk-schedule-symbol active"></div>
                    <div class="nk-schedule-content">
                        <span class="smaller">{{ __('3:23 PM') }}</span>
                        <div class="h6">{{ __('Assigned you to new database design project') }}</div>
                    </div>
                </div>
            </li>
            <li class="nk-schedule-item">
                <div class="nk-schedule-item-inner">
                    <div class="nk-schedule-symbol active"></div>
                    <div class="nk-schedule-content nk-schedule-content-no-border flex-grow-1">
                        <span class="smaller">{{ __('5:05 PM') }}</span>
                        <div class="h6">{{ __('You have received a new order') }}</div>
                        <div class="alert alert-info mt-2" role="alert">
                            <div class="d-flex">
                                <em class="icon icon-lg ni ni-file-code opacity-75"></em>
                                <div class="ms-2 d-flex flex-wrap flex-grow-1 justify-content-between">
                                    <div>
                                        <h6 class="alert-heading mb-0">{{ __('Business Template - UI/UX design') }}</h6>
                                        <span class="smaller">{{ __('Shared information with your team to understand and contribute to your project.') }}</span>
                                    </div>
                                    <div class="d-block mt-1">
                                        <a href="#" class="btn btn-md btn-info"><em class="icon ni ni-download"></em><span>{{ __('Download') }}</span></a>
                                    </div>
                                </div>
                            </div>
                        </div><!-- .alert -->
                    </div>
                </div>
            </li>
            <li class="nk-schedule-item">
                <div class="nk-schedule-item-inner">
                    <div class="nk-schedule-symbol active"></div>
                    <div class="nk-schedule-content">
                        <span class="smaller">{{ __('2:45 PM') }}</span>
                        <div class="h6">{{ __('Project status updated successfully') }}</div>
                    </div>
                </div>
            </li>
        </ul>
    </div>
</div>
<script src="backend/assets/js/charts/analytics-chart.js"></script>

</html>