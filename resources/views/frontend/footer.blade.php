@php
    use App\Support\Marketing\Icons;
    $m = \App\Support\Marketing\Contact::details();
@endphp
<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <a class="brand" href="{{ route('home') }}"><span class="brand-mark">M</span><span>Mauzo<b>24</b></span></a>
                <p class="mt-2">{{ __('Sales, stock and money for Tanzanian businesses — on your phone or computer, in Kiswahili and English.') }}</p>
                <a class="btn btn-wa btn-sm" href="https://wa.me/{{ $m['whatsapp'] }}" target="_blank" rel="noopener">{{ Icons::whatsapp('ico') }} {{ __('WhatsApp us') }}</a>
            </div>
            <div>
                <h4>{{ __('Product') }}</h4>
                <ul>
                    <li><a href="{{ route('home') }}#features">{{ __('Features') }}</a></li>
                    <li><a href="{{ route('pricing') }}">{{ __('Pricing') }}</a></li>
                    <li><a href="{{ route('register') }}">{{ __('Start free trial') }}</a></li>
                    <li><a href="{{ route('login') }}">{{ __('Sign in') }}</a></li>
                </ul>
            </div>
            <div>
                <h4>{{ __('Company') }}</h4>
                <ul>
                    <li><a href="{{ route('aboutus') }}">{{ __('About') }}</a></li>
                    <li><a href="{{ route('blog') }}">{{ __('Resources') }}</a></li>
                    <li><a href="{{ route('support') }}">{{ __('Support') }}</a></li>
                    <li><a href="{{ route('contactus') }}">{{ __('Contact') }}</a></li>
                </ul>
            </div>
            <div>
                <h4>{{ __('Talk to us') }}</h4>
                <ul class="footer-contact">
                    <li>{{ Icons::svg('call') }}<a href="tel:{{ preg_replace('/[^+0-9]/', '', $m['phone']) }}">{{ $m['phone'] }}</a></li>
                    <li>{{ Icons::svg('mail') }}<a href="mailto:{{ $m['email'] }}">{{ $m['email'] }}</a></li>
                    <li>{{ Icons::svg('pin') }}<span>{{ $m['location'] }}</span></li>
                    <li>{{ Icons::svg('clock') }}<span>{{ __($m['hours']) }}</span></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; {{ date('Y') }} {{ $m['company'] }}. {{ __('All rights reserved.') }}</span>
            <span>{{ __('Made in Tanzania for Tanzanian businesses.') }}</span>
        </div>
    </div>
</footer>
