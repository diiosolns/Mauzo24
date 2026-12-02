@php
    use App\Support\Marketing\Icons;
    $links = [
        ['home', __('Home'), route('home')],
        ['features', __('Features'), route('home').'#features'],
        ['pricing', __('Pricing'), route('pricing')],
        ['aboutus', __('About'), route('aboutus')],
        ['blog', __('Resources'), route('blog')],
        ['support', __('Support'), route('support')],
        ['contactus', __('Contact'), route('contactus')],
    ];
    $current = request()->route()?->getName();
    if ($current === 'blog.show') { $current = 'blog'; }
    $locales = config('preferences.locales', ['sw' => 'Kiswahili', 'en' => 'English']);
@endphp
<header class="site-header">
    <div class="container">
        <nav class="nav" aria-label="{{ __('Main navigation') }}">
            <a class="brand" href="{{ route('home') }}" aria-label="Mauzo24 — {{ __('Home') }}"><span class="brand-mark">M</span><span>Mauzo<b>24</b></span></a>
            <ul class="nav-links">
                @foreach ($links as [$key, $label, $href])
                    @continue($key === 'home')
                    <li><a href="{{ $href }}" @if ($current === $key) aria-current="page" @endif>{{ $label }}</a></li>
                @endforeach
            </ul>
            <div class="nav-actions">
                <div class="lang" role="group" aria-label="{{ __('Language') }}">
                    @foreach ($locales as $code => $name)
                        <form method="POST" action="{{ route('language.switch', $code) }}">@csrf
                            <button type="submit" aria-pressed="{{ app()->getLocale() === $code ? 'true' : 'false' }}" title="{{ $name }}">{{ strtoupper($code) }}</button>
                        </form>
                    @endforeach
                </div>
                @auth
                    <a class="btn btn-primary btn-sm hide-sm" href="{{ route('dashboard') }}">{{ __('Open dashboard') }}</a>
                @else
                    <a class="btn btn-ghost btn-sm hide-sm" href="{{ route('login') }}">{{ __('Sign in') }}</a>
                    <a class="btn btn-primary btn-sm hide-sm" href="{{ route('register') }}">{{ __('Start free trial') }}</a>
                @endauth
            </div>
            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="navPanel" aria-label="{{ __('Menu') }}">{{ Icons::svg('menu') }}</button>
        </nav>
    </div>
    <div class="nav-panel" id="navPanel">
        <div class="container">
            @foreach ($links as [$key, $label, $href])
                <a href="{{ $href }}" @if ($current === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
            @auth
                <a class="btn btn-primary btn-block" href="{{ route('dashboard') }}">{{ __('Open dashboard') }}</a>
            @else
                <a class="btn btn-primary btn-block" href="{{ route('register') }}">{{ __('Start free trial') }}</a>
                <a class="btn btn-ghost btn-block" href="{{ route('login') }}">{{ __('Sign in') }}</a>
            @endauth
        </div>
    </div>
</header>
