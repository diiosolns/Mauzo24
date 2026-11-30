{{-- Breeze "app" layout (<x-app-layout>) rendered inside the Mauzo24 backend chrome.
     The previous version needed Vite-built assets that do not exist on the server (HTTP 500). --}}
@include('backend.layout.header')
<div class="nk-content">
@include('platform.partials.styles')
    <div class="container">
        <div class="nk-content-inner"><div class="nk-content-body">
            @isset($header)<div class="nk-block-head"><div class="nk-block-head-content">{{ $header }}</div></div>@endisset
            @include('platform.partials.flash')
            {{ $slot }}
        </div></div>
    </div>
</div>
@include('platform.partials.confirm-modal')
@include('backend.layout.footer')
@stack('scripts')
