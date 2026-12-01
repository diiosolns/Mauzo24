<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <base href="../">
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="author" content="Softnio">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="Cleaning services at your door step.">
    <title>{{ __('Mauzo24') }}</title>
    <link rel="shortcut icon" href="{{ asset('backend/images/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('backend/assets/css/style.css?v1.1.1') }}">
    @include('partials.theme-head')
    <!-- Select2 CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <style>
        .full-width-table {
            width: 100% !important;
            border-collapse: collapse !important;
        }
        .full-width-table td, .full-width-table th {
            padding: 1px !important;
            margin: 1px !important; 
        }
       /* Targeting the select2 container */
        .select2-container .select2-selection--single {
            padding-top: 5px !important;
            padding-bottom: 5px !important;
            height: 42px !important;
            display: flex; /* Ensure vertical alignment */
            align-items: center;
            border-radius: 5px;
            word-wrap: true;
        }

        /* Targeting the select2 dropdown input */
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 30px !important; /* Adjust line-height to align text */
            /*background-color: #5f38f9;*/
        }

       /* Change the hover border color of the search box to appear at the bottom only */
        .select2-container .select2-search--dropdown .select2-search__field {
            border: none; /* Remove all borders */
            border-bottom: 1px solid #5f38f9 !important; /* Add bottom border with custom color */
        }
        .select2-container .select2-search--dropdown .select2-search__field:hover {
            border: none; /* Remove all borders */
            border-bottom: 2px solid #5f38f9 !important; /* Add bottom border with custom color */
            transition: border-color 0.3s ease; /* Smooth transition */
        }

        /* Change the hover background color of dropdown options */
        .select2-container .select2-results__option--highlighted {
            background-color: #f6f3ff !important;
            color: #5f38f9 !important; /* Optional: Make text readable against the background */
        }

        /* Remove the extra border (outline) when the search field is focused */
        .select2-container .select2-search--dropdown .select2-search__field:focus {
            outline: none !important; /* Removes the default focus outline */
            border-color: #5f38f9 !important; /* Optional: Keep a custom border color for focus */
        }

        /* When the dropdown is visible, add a border color and shadow to the select field */
        .select2-container.select2-container--open .select2-selection {
            border-color: #5f38f9 !important; /* Custom border color */
            box-shadow: 0 0 5px rgba(95, 56, 249, 0.5); /* Add a subtle shadow */
            transition: box-shadow 0.3s ease, border-color 0.3s ease; /* Smooth transition */
        }

        /* Optional: Add a hover effect for better user experience */
        .select2-container .select2-selection:hover {
            border-color: #5f38f9; /* Change border color on hover */
        }


    </style>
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
                                <img class="logo-img logo-light" src="{{ asset('backend/images/logo.png') }}" srcset="{{ asset('backend/images/logo2x.png') }} 2x" alt="">
                                <img class="logo-img logo-dark" src="{{ asset('backend/images/logo-dark.png') }}" srcset="{{ asset('backend/images/logo-dark2x.png') }} 2x" alt="">
                                <img class="logo-img logo-icon" src="{{ asset('backend/images/logo-icon.png') }}" srcset="{{ asset('backend/images/logo-icon2x.png') }} 2x" alt="">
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
                                @canany(['dashboard.view', 'analytics.view', 'reports.view'])
                                <li class="nk-menu-item has-sub">
                                    <a href="#" class="nk-menu-link nk-menu-toggle">
                                        <span class="nk-menu-icon"><em class="icon ni ni-dashboard"></em></span>
                                        <span class="nk-menu-text">{{ __('Dashboard') }}</span>
                                    </a>
                                    <ul class="nk-menu-sub">
                                        @canany(['dashboard.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('dashboard') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Overview') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['analytics.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('dashboard.analytics') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Analytics') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['reports.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('dashboard.dash2') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Dash 2') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                    </ul>
                                </li>
                                @endcanany







                                <li class="nk-menu-heading">
                                    <h6 class="overline-title">{{ __('TRANSACTIONS') }}</h6>
                                </li>
                                @canany(['sales.create', 'sales.view', 'sales.approve', 'receivables.manage'])
                                <li class="nk-menu-item has-sub">
                                    <a href="#" class="nk-menu-link nk-menu-toggle">
                                        <span class="nk-menu-icon"><em class="icon ni ni-grid-alt"></em></span>
                                        <span class="nk-menu-text">{{ __('Sales/ Income') }}</span>
                                    </a>
                                    <ul class="nk-menu-sub">
                                        @canany(['sales.create'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('ops.pos') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Point of sale') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['sales.create'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('sales.add') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Add New') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['sales.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('sales.index') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Manage Income') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['sales.approve'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('ops.sales.approvals') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Approvals') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['receivables.manage', 'sales.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('ops.receivables.index') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Customer balances') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                    </ul>
                                </li>
                                @endcanany
                                @canany(['documents.view'])
                                <li class="nk-menu-item has-sub">
                                    <a href="#" class="nk-menu-link nk-menu-toggle">
                                        <span class="nk-menu-icon"><em class="icon ni ni-file-docs"></em></span>
                                        <span class="nk-menu-text">{{ __('Documents') }}</span>
                                    </a>
                                    <ul class="nk-menu-sub">
                                        <li class="nk-menu-item"><a href="{{ route('documents.index') }}" class="nk-menu-link"><span class="nk-menu-text">{{ __('All documents') }}</span></a></li>
                                        @canany(['documents.create'])
                                        <li class="nk-menu-item"><a href="{{ route('documents.create', 'quotation') }}" class="nk-menu-link"><span class="nk-menu-text">{{ __('New quotation') }}</span></a></li>
                                        <li class="nk-menu-item"><a href="{{ route('documents.create', 'invoice') }}" class="nk-menu-link"><span class="nk-menu-text">{{ __('New invoice') }}</span></a></li>
                                        @endcanany
                                        @canany(['documents.settings'])
                                        <li class="nk-menu-item"><a href="{{ route('documents.settings.edit') }}" class="nk-menu-link"><span class="nk-menu-text">{{ __('Document settings') }}</span></a></li>
                                        @endcanany
                                    </ul>
                                </li>
                                @endcanany
                                @canany(['purchases.create', 'purchases.view'])
                                <li class="nk-menu-item has-sub">
                                    <a href="#" class="nk-menu-link nk-menu-toggle">
                                        <span class="nk-menu-icon"><em class="icon ni ni-grid-alt"></em></span>
                                        <span class="nk-menu-text">{{ __('Purchases') }}</span>
                                    </a>
                                    <ul class="nk-menu-sub">
                                        @canany(['purchases.create'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('purchases.add', Auth::user()->id) }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Add Purchase') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['purchases.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('purchases.index', Auth::user()->id) }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Manage Purchases') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['purchases.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('ops.po.index') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Purchase orders') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['purchases.receive'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('ops.grn.create') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Receive goods') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['suppliers.manage', 'purchases.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('ops.suppliers.index') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Suppliers') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['purchases.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('ops.payables.index') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Payables') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                    </ul>
                                </li>
                                @endcanany
                                @canany(['expenses.create', 'expenses.view', 'income.view'])
                                <li class="nk-menu-item has-sub">
                                    <a href="#" class="nk-menu-link nk-menu-toggle">
                                        <span class="nk-menu-icon"><em class="icon ni ni-grid-alt"></em></span>
                                        <span class="nk-menu-text">{{ __('Expenses') }}</span>
                                    </a>
                                    <ul class="nk-menu-sub">
                                        @canany(['expenses.create'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('expense.add', Auth::user()->id) }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Add Expense') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['expenses.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('expense.index', Auth::user()->id) }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Manage Expenses') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['expenses.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('ops.recurring.index') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Recurring expenses') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['expenses.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('ops.electricity.index') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Electricity') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['income.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('ops.income.index') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Other income') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                    </ul>
                                </li>
                                @endcanany
                                @canany(['sales.view', 'purchases.view'])
                                <li class="nk-menu-item">
                                    <a href="{{ route('transaction.index') }}" class="nk-menu-link">
                                        <span class="nk-menu-icon"><em class="icon ni ni-grid-alt"></em></span>
                                        <span class="nk-menu-text">{{ __('All Transactions') }}</span>
                                    </a>
                                </li>
                                @endcanany


                                <li class="nk-menu-heading">
                                    <h6 class="overline-title">{{ __('Services') }}</h6>
                                </li>
                                @canany(['wakala.view'])
                                <li class="nk-menu-item has-sub">
                                    <a href="#" class="nk-menu-link nk-menu-toggle">
                                        <span class="nk-menu-icon"><em class="icon ni ni-grid-alt"></em></span>
                                        <span class="nk-menu-text">{{ __('Wakala') }}</span>
                                    </a>
                                    <ul class="nk-menu-sub">
                                        @canany(['wakala.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('wakala.transactions', Auth::user()->id) }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Transactions') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['wakala.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('wakala.info', Auth::user()->id) }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Wakala Info.') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['wakala.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('ops.wakala.summary') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Summary') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                    </ul>
                                </li>
                                @endcanany
                                @canany(['banking.view'])
                                <li class="nk-menu-item has-sub">
                                    <a href="#" class="nk-menu-link nk-menu-toggle">
                                        <span class="nk-menu-icon"><em class="icon ni ni-grid-alt"></em></span>
                                        <span class="nk-menu-text">{{ __('Banking') }}</span>
                                    </a>
                                    <ul class="nk-menu-sub">
                                        @canany(['banking.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('banking.index', Auth::user()->id) }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Transactions') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['banking.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('banking.info') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Bank Info.') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['banking.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('ops.accounts.index') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Cash') }} &amp; {{ __('bank accounts') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['banking.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('ops.accounts.cashflow') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Cash flow') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                    </ul>
                                </li>
                                @endcanany


                                <li class="nk-menu-heading">
                                    <h6 class="overline-title">{{ __('My Data') }}</h6>
                                </li>
                                @canany(['inventory.view', 'settings.view', 'settings.manage', 'production.view', 'inventory.count'])
                                <li class="nk-menu-item has-sub">
                                    <a href="#" class="nk-menu-link nk-menu-toggle">
                                        <span class="nk-menu-icon"><em class="icon ni ni-grid-alt"></em></span>
                                        <span class="nk-menu-text">{{ __('Products & Services') }}</span>
                                    </a>
                                    <ul class="nk-menu-sub">
                                        @canany(['inventory.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('product.index', Auth::user()->id) }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Products') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['inventory.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('ops.stock.index') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Inventory') }} &amp; {{ __('stock') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['inventory.count'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('ops.counts.index') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Stock counts') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['production.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('ops.production.index') }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Production') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['settings.view', 'settings.manage'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('service.index', Auth::user()->id) }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Services') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                        @canany(['settings.view', 'settings.manage'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('service.index', Auth::user()->id) }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Expense Reasons') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                    </ul>
                                </li>
                                @endcanany
                                @canany(['assets.view'])
                                <li class="nk-menu-item has-sub">
                                    <a href="#" class="nk-menu-link nk-menu-toggle">
                                        <span class="nk-menu-icon"><em class="icon ni ni-grid-alt"></em></span>
                                        <span class="nk-menu-text">{{ __('Assets') }}</span>
                                    </a>
                                    <ul class="nk-menu-sub">
                                        @canany(['assets.view'])
                                        <li class="nk-menu-item">
                                            <a href="{{ route('asset.index', Auth::user()->id) }}" class="nk-menu-link">
                                                <span class="nk-menu-text">{{ __('Manage Assets') }}</span>
                                            </a>
                                        </li>
                                        @endcanany
                                    </ul>
                                </li>
                                @endcanany


                                <li class="nk-menu-heading">
                                    <h6 class="overline-title">{{ __('Account Settings') }}</h6>
                                </li>
                                <li class="nk-menu-item">
                                    <a href="{{ route('business.index', Auth::user()->id) }}" class="nk-menu-link">
                                        <span class="nk-menu-icon"><em class="icon ni ni-chat-circle"></em></span>
                                        <span class="nk-menu-text">{{ __('My Profile') }}</span>
                                    </a>
                                </li>
                                <li class="nk-menu-item">
                                    <a href="{{ route('business.index', Auth::user()->id) }}" class="nk-menu-link">
                                        <span class="nk-menu-icon"><em class="icon ni ni-chat-circle"></em></span>
                                        <span class="nk-menu-text">{{ __('Manage Businesses') }}</span>
                                    </a>
                                </li>
                                @canany(['customers.manage', 'suppliers.manage', 'sales.view', 'purchases.view'])
                                <li class="nk-menu-item">
                                    <a href="{{ route('customer.index', Auth::user()->id) }}" class="nk-menu-link">
                                        <span class="nk-menu-icon"><em class="icon ni ni-chat-circle"></em></span>
                                        <span class="nk-menu-text">{{ __('Manage Customers') }}</span>
                                    </a>
                                </li>
                                @endcanany
                                @canany(['users.manage'])
                                <li class="nk-menu-item">
                                    <a href="{{ route('employee.index', Auth::user()->id) }}" class="nk-menu-link">
                                        <span class="nk-menu-icon"><em class="icon ni ni-chat-circle"></em></span>
                                        <span class="nk-menu-text">{{ __('Manage Emplayees') }}</span>
                                    </a>
                                </li>
                                @endcanany
                                @can('settings.manage')
                                <li class="nk-menu-item">
                                    <a href="{{ route('ops.settings.edit') }}" class="nk-menu-link">
                                        <span class="nk-menu-icon"><em class="icon ni ni-setting"></em></span>
                                        <span class="nk-menu-text">{{ __('Operations settings') }}</span>
                                    </a>
                                </li>
                                @endcan
                                @can('roles.manage')
                                <li class="nk-menu-item">
                                    <a href="{{ route('roles.index') }}" class="nk-menu-link">
                                        <span class="nk-menu-icon"><em class="icon ni ni-shield-check"></em></span>
                                        <span class="nk-menu-text">{{ __('Roles') }} &amp; {{ __('permissions') }}</span>
                                    </a>
                                </li>
                                @endcan
                                @can('subscriptions.view')
                                <li class="nk-menu-item">
                                    <a href="{{ route('billing.index') }}" class="nk-menu-link">
                                        <span class="nk-menu-icon"><em class="icon ni ni-wallet-alt"></em></span>
                                        <span class="nk-menu-text">{{ __('Billing') }} &amp; {{ __('subscription') }}</span>
                                    </a>
                                </li>
                                @endcan










                                @if (Auth::user()->isPlatformAdmin())
                                <li class="nk-menu-heading"><h6 class="overline-title">{{ __('Platform') }}</h6></li>
                                <li class="nk-menu-item">
                                    <a href="{{ route('platform.dashboard') }}" class="nk-menu-link">
                                        <span class="nk-menu-icon"><em class="icon ni ni-shield-star"></em></span>
                                        <span class="nk-menu-text">{{ __('Platform admin') }}</span>
                                    </a>
                                </li>
                                @endif




                                
                                @canany(['analytics.view', 'reports.view', 'reports.export'])
                                <li class="nk-menu-heading">
                                    <h6 class="overline-title">{{ __('Reporting') }}</h6>
                                </li>
                                <li class="nk-menu-item has-sub">
                                    <a href="#" class="nk-menu-link nk-menu-toggle">
                                        <span class="nk-menu-icon"><em class="icon ni ni-grid-alt"></em></span>
                                        <span class="nk-menu-text">{{ __('Reports') }}</span>
                                    </a>
                                    <ul class="nk-menu-sub">
                                        @can('reports.view')<li class="nk-menu-item"><a href="{{ route('reports.index') }}" class="nk-menu-link"><span class="nk-menu-text">{{ __('All reports') }}</span></a></li>@endcan
                                        @can('reports.export')<li class="nk-menu-item"><a href="{{ route('reports.history') }}" class="nk-menu-link"><span class="nk-menu-text">{{ __('Export history') }}</span></a></li>@endcan
                                        @can('reports.schedule')<li class="nk-menu-item"><a href="{{ route('reports.schedules.index') }}" class="nk-menu-link"><span class="nk-menu-text">{{ __('Scheduled reports') }}</span></a></li>@endcan
                                        @can('analytics.view')<li class="nk-menu-item"><a href="{{ route('dashboard.analytics') }}" class="nk-menu-link"><span class="nk-menu-text">{{ __('Yearly analytics') }}</span></a></li>@endcan
                                        @can('reports.view')<li class="nk-menu-item"><a href="{{ route('dashboard.dash2') }}" class="nk-menu-link"><span class="nk-menu-text">{{ __('Monthly summary') }}</span></a></li>@endcan
                                        @can('reports.export')<li class="nk-menu-item"><a href="{{ route('exports.index') }}" class="nk-menu-link"><span class="nk-menu-text">{{ __('Quick CSV exports') }}</span></a></li>@endcan
                                    </ul>
                                </li>
                                @endcanany


                                <li class="nk-menu-item">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <a href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();" class="nk-menu-link">
                                            <span class="nk-menu-icon"><em class="icon ni ni-signout"></em></span>
                                            <span class="nk-menu-text">{{ __('Log Out') }}</span>
                                        </a>
                                    </form>
                                </li>
                                <li class="nk-menu-heading">
                                    <h6 class="overline-title">{{ __('Mauzo24') }}</h6>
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
                                <a href="/" class="logo-link">
                                    <div class="logo-wrap">
                                        <img class="logo-img logo-light" src="{{ asset('backend/images/logo.png') }}" srcset="{{ asset('backend/images/logo2x.png') }} 2x" alt="">
                                        <img class="logo-img logo-dark" src="{{ asset('backend/images/logo-dark.png') }}" srcset="{{ asset('backend/images/logo-dark2x.png') }} 2x" alt="">
                                        <img class="logo-img logo-icon" src="{{ asset('backend/images/logo-icon.png') }}" srcset="{{ asset('backend/images/logo-icon2x.png') }} 2x" alt="">
                                    </div>
                                </a>
                            </div>


                            <nav class="nk-header-menu nk-navbar">
                                <ul class="nk-nav">
                                    <li class="nk-nav-item has-sub">
                                        <a href="{{ route('admin.dashboard') }}" class="nk-nav-link nk-nav-toggle">
                                            <span class="nk-nav-text">{{ __('Quick Links') }}</span>
                                        </a>
                                        <ul class="nk-nav-sub nk-nav-sub-lg">
                                            @canany(['wakala.view'])
                                            <li class="nk-nav-item">
                                                <a href="{{ route('wakala.transactions', Auth::user()->id) }}" class="nk-nav-link bg-primary-soft-hover">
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
                                            @endcanany
                                            @canany(['sales.view'])
                                            <li class="nk-nav-item">
                                                <a href="{{ route('sales.index', Auth::user()->id) }}" class="nk-nav-link bg-secondary-soft-hover">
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
                                            @endcanany
                                            @canany(['purchases.view'])
                                            <li class="nk-nav-item">
                                                <a href="{{ route('purchases.index', Auth::user()->id) }}" class="nk-nav-link bg-success-soft-hover">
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
                                            @endcanany
                                            @canany(['expenses.view'])
                                            <li class="nk-nav-item">
                                                <a href="{{ route('expense.index', Auth::user()->id) }}" class="nk-nav-link bg-info-soft-hover">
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
                                            @endcanany
                                            @canany(['inventory.view'])
                                            <li class="nk-nav-item">
                                                <a href="{{ route('product.index', Auth::user()->id) }}" class="nk-nav-link bg-danger-soft-hover">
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
                                            @endcanany
                                            <li class="nk-nav-item">
                                                <a href="{{ route('business.index', Auth::user()->id) }}" class="nk-nav-link bg-primary-soft-hover">
                                                    <div class="media-group flex-grow-1">
                                                        <div class="media media-md media-middle media-border text-bg-primary-soft-outline">
                                                            <em class="icon ni ni-home-fill"></em>
                                                        </div>
                                                        <div class="media-text flex-grow-1">
                                                            <span class="title">{{ __('My businesses') }}</span>
                                                            <span class="sub-text d-block">{{ __('Manage business details') }}</span>
                                                        </div>
                                                    </div><!-- .media-group -->
                                                </a>
                                            </li>
                                            @canany(['customers.manage', 'suppliers.manage', 'sales.view', 'purchases.view'])
                                            <li class="nk-nav-item">
                                                <a href="{{ route('customer.index', Auth::user()->id) }}" class="nk-nav-link bg-success-soft-hover">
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
                                            @endcanany
                                            @canany(['users.manage'])
                                            <li class="nk-nav-item">
                                                <a href="{{ route('employee.index', Auth::user()->id) }}" class="nk-nav-link bg-primary-soft-hover">
                                                    <div class="media-group flex-grow-1">
                                                        <div class="media media-md media-middle media-border text-bg-primary-soft-outline">
                                                            <em class="icon ni ni-users-fill"></em>
                                                        </div>
                                                        <div class="media-text flex-grow-1">
                                                            <span class="title">{{ __('Employees') }}</span>
                                                            <span class="sub-text d-block">{{ __('Manage users') }}</span>
                                                        </div>
                                                    </div><!-- .media-group -->
                                                </a>
                                            </li>
                                            @endcanany

                                            
                                        </ul>
                                    </li>
                                </ul>
                            </nav>

                            @if (Auth::user()->role == "Owner")
                            <nav class="nk-header-menu nk-navbar">
                                <ul class="nk-nav">
                                    <li class="nk-nav-item has-sub">
                                        @if (Auth::check() && Auth::user()->business)
                                            <a href="{{ route('dashboard.switch', Auth::user()->businessid) }}" class="nk-nav-link nk-nav-toggle">
                                                <span class="nk-nav-text">{{ Auth::user()->business->name }}</span>
                                            </a>
                                        @else
                                            <!-- Show a default message or link -->
                                            <a href="{{ route('business.index') }}" class="nk-nav-link nk-nav-toggle">
                                                <span class="nk-nav-text">{{ __('Add Business') }}</span>
                                            </a>
                                        @endif
                                        <ul class="nk-nav-sub nk-nav-sub-lg">
                                            @foreach (Auth::user()->businesses as $business)
                                            <li class="nk-nav-item">
                                                <a href="{{ route('dashboard.switch', $business->businessid) }}" class="nk-nav-link bg-primary-soft-hover">
                                                    <div class="media-group flex-grow-1">
                                                        <div class="media media-md media-middle media-border text-bg-primary-soft-outline">
                                                            <em class="icon ni ni-dashboard-fill"></em>
                                                        </div>
                                                        <div class="media-text flex-grow-1">
                                                            <span class="title">{{ $business->name }}</span>
                                                            <span class="sub-text d-block">{{ $business->businessid }}</span>
                                                        </div>
                                                    </div><!-- .media-group -->
                                                </a>
                                            </li>
                                            @endforeach 
                                            <li class="nk-nav-item">
                                                <a href="{{ route('business.index', Auth::user()->id) }}" class="nk-nav-link bg-primary-soft-hover">
                                                    <div class="media-group flex-grow-1">
                                                        <div class="media media-md media-middle media-border text-bg-primary-soft-outline">
                                                            <em class="icon ni ni-plus"></em>
                                                        </div>
                                                        <div class="media-text flex-grow-1">
                                                            <span class="title">{{ __('Add business') }}</span>
                                                            <span class="sub-text d-block">{{ __('Manage & register new business') }}</span>
                                                        </div>
                                                    </div><!-- .media-group -->
                                                </a>
                                            </li>
                                        </ul>
                                    </li>
                                </ul>
                            </nav>
                            @endif





                            <div class="nk-header-tools">
                                <ul class="nk-quick-nav ms-2">
                                    <li>@include('partials.theme-toggle', ['m24ToggleClass' => 'btn btn-icon btn-md btn-zoom', 'm24ToggleLabel' => false])</li>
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
                                            @if (Auth::user()->role == "Owner")
                                            <div class="dropdown-content dropdown-content-x-lg py-3">
                                                <div class="dropdown-title pb-2">
                                                    <h5 class="title">{{ __('My Businesses') }}</h5>
                                                </div>
                                                <ul class="dropdown-list gap gy-2">
                                                    @foreach (Auth::user()->businesses as $biz)
                                                    <li>
                                                        <a href="{{ route('dashboard.switch', $biz->businessid) }}" class="nk-nav-link bg-primary-soft-hover">
                                                            <div class="media-group">
                                                                <div class="media media-md media-middle media-circle text-bg-light"><em class="icon ni ni-clock"></em></div>
                                                                <div class="media-text">
                                                                    <div class="lead-text">{{ $biz->name }}</div>
                                                                    <span class="sub-text">{{ $biz->businessid }}</span>
                                                                </div>
                                                                <div class="media-action media-action-end">
                                                                    <button class="btn btn-md btn-zoom btn-icon me-n1"><em class="icon ni ni-eye"></em></button>
                                                                </div>
                                                            </div>
                                                        </a>
                                                    </li>
                                                    @endforeach 
                                                    <li>
                                                        <a href="{{ route('business.index', Auth::user()->id) }}" class="nk-nav-link bg-primary-soft-hover">
                                                            <div class="media-group">
                                                                <div class="media media-md media-middle media-circle text-bg-light"><em class="icon ni ni-home"></em></div>
                                                                <div class="media-text">
                                                                    <div class="lead-text">{{ __('Add business') }}</div>
                                                                    <span class="sub-text">{{ __('Manage & register new business') }}</span>
                                                                </div>
                                                                <div class="media-action media-action-end">
                                                                    <button class="btn btn-md btn-zoom btn-icon me-n1"><em class="icon ni ni-plus"></em></button>
                                                                </div>
                                                            </div>
                                                        </a>
                                                    </li>
                                                </ul>
                                            </div>
                                            @endif
                                        </div>
                                    </li>
                                    <li>
                                        @php $m24Unread = auth()->user()->unreadNotifications()->count(); @endphp
                                        <span class="position-relative d-inline-block"><button class="btn btn-icon btn-sm btn-zoom d-sm-none" data-bs-toggle="offcanvas" data-bs-target="#notificationOffcanvas" aria-label="{{ __('Notifications') }}"><em class="icon ni ni-bell"></em></button>
                                        <button class="btn btn-icon btn-md btn-zoom d-none d-sm-inline-flex" data-bs-toggle="offcanvas" data-bs-target="#notificationOffcanvas" aria-label="{{ __('Notifications') }}"><em class="icon ni ni-bell"></em></button>
                                        @if ($m24Unread)<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:.6rem">{{ $m24Unread > 99 ? '99+' : $m24Unread }}</span>@endif
                                        </span>
                                    </li>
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
                                                    @if (Route::has('billing.index') && app(\App\Services\Platform\PlatformSettings::class)->bool('flags.owner_billing_portal'))
                                                    <li><a href="{{ route('billing.index') }}"><em class="icon ni ni-wallet-alt"></em> <span>{{ __('Billing') }} &amp; {{ __('subscription') }}</span></a></li>
                                                    @endif
                                                    @endif
                                                    <li><a href="{{ route('notifications.index') }}"><em class="icon ni ni-bell"></em> <span>{{ __('Notifications') }}</span></a></li>
                                                    @if (Auth::user()->isPlatformAdmin())
                                                    <li><a href="{{ route('platform.dashboard') }}"><em class="icon ni ni-shield-star"></em> <span>{{ __('Platform admin') }}</span></a></li>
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
                                </ul>
                            </div><!-- .nk-header-tools -->
                        </div><!-- .nk-header-wrap -->
                    </div><!-- .container-fliud -->
                </div>
                <!-- header -->
                @include('billing.partials.banner')







