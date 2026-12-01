{{-- Wrapper for new business-side pages: reuses the existing backend header/footer (design system). --}}
@include('backend.layout.header')
<div class="nk-content">
@include('platform.partials.styles')
    <div class="container">
        <div class="nk-content-inner">
            <div class="nk-content-body">
                <div class="nk-block-head">
                    <div class="nk-block-head-between flex-wrap gap g-2">
                        <div class="nk-block-head-content">
                            <nav aria-label="{{ __('Breadcrumb') }}" class="m24-breadcrumb">
                                <ol class="breadcrumb breadcrumb-arrow">
                                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                                    @yield('breadcrumbs')
                                    <li class="breadcrumb-item active" aria-current="page">@yield('title')</li>
                                </ol>
                            </nav>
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
@include('platform.partials.confirm-modal')
@include('backend.layout.footer')
@stack('scripts')
