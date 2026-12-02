@extends('frontend.layout')
@php use App\Support\Marketing\Icons; $m = \App\Support\Marketing\Contact::details(); @endphp
@section('title', __('About us'))
@section('description', __('Mauzo24 is a Tanzanian business management system built in Dar es Salaam for shops, wholesalers, pharmacies, Wakala agents and service businesses.'))

@section('content')
<section class="page-hero">
    <div class="container">
        <span class="eyebrow">{{ __('About Mauzo24') }}</span>
        <h1>{{ __('Business software that speaks your language') }}</h1>
        <p class="lead">{{ __('We build Mauzo24 in Dar es Salaam for the shop owners, wholesalers, pharmacists, agents and service businesses who keep the country running.') }}</p>
    </div>
</section>

<section class="section">
    <div class="container spot">
        <div class="spot-text">
            <span class="eyebrow">{{ __('Our story') }}</span>
            <h2>{{ __('Why we built Mauzo24') }}</h2>
            <p>{{ __('Most small businesses in Tanzania still run on exercise books, calculators and memory. Owners work long hours and still cannot say how much they really earned last month, which products are running out, or who owes them money.') }}</p>
            <p>{{ __('Big accounting systems are expensive, complicated and written for accountants in other countries. We wanted something different: a system a shopkeeper can learn in an afternoon, that works on the phone they already have, in Kiswahili, and that is priced in shillings.') }}</p>
            <p class="mb-0">{{ __('Mauzo24 brings selling, stock, purchases, expenses, banking, Wakala, documents and reports together, so every number comes from the same records and always agrees.') }}</p>
        </div>
        <div class="visual">
            <div class="grid grid-2">
                <div class="card"><div class="icon-badge">{{ Icons::svg('globe') }}</div><h3>{{ __('Kiswahili first') }}</h3><p class="muted mb-0">{{ __('Every screen, receipt and report in Kiswahili and English.') }}</p></div>
                <div class="card"><div class="icon-badge g">{{ Icons::svg('phone') }}</div><h3>{{ __('Phone friendly') }}</h3><p class="muted mb-0">{{ __('Works in the browser of any phone, tablet or computer.') }}</p></div>
                <div class="card"><div class="icon-badge o">{{ Icons::svg('wallet') }}</div><h3>{{ __('Priced in TZS') }}</h3><p class="muted mb-0">{{ __('Pay by mobile money or bank, monthly or yearly.') }}</p></div>
                <div class="card"><div class="icon-badge b">{{ Icons::svg('heart') }}</div><h3>{{ __('Local support') }}</h3><p class="muted mb-0">{{ __('Real people in Dar es Salaam, on WhatsApp and phone.') }}</p></div>
            </div>
        </div>
    </div>
</section>

<section class="section section-soft">
    <div class="container">
        <div class="section-head"><span class="eyebrow">{{ __('What we believe') }}</span><h2>{{ __('Our principles') }}</h2></div>
        <div class="grid grid-3">
            @foreach ([
                ['shield', '', __('Your data is yours'), __('Each business sees only its own records. Nothing is deleted: mistakes are reversed and every change is recorded. Backups run every night.')],
                ['check', 'g', __('Numbers you can trust'), __('Profit, stock and debts are calculated from your real transactions — the dashboard, the reports and the receipts always agree.')],
                ['users', 'o', __('Simple for everyone'), __('Cashiers, storekeepers and owners each see the screens they need, in the language they prefer, with nothing extra to learn.')],
            ] as [$icon, $tone, $title, $text])
                <article class="card feature"><div class="icon-badge {{ $tone }}">{{ Icons::svg($icon) }}</div><h3>{{ $title }}</h3><p>{{ $text }}</p></article>
            @endforeach
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head"><span class="eyebrow">{{ __('Who uses Mauzo24') }}</span><h2>{{ __('Built for many kinds of business') }}</h2></div>
        <div class="grid grid-4">
            @foreach ([
                ['store', __('Retail shops'), __('Fast sales, stock that matches the shelves, and daily profit.')],
                ['truck', __('Wholesalers'), __('Credit customers, supplier bills and large purchase orders.')],
                ['heart', __('Pharmacies'), __('Batches and expiry dates, with alerts before products expire.')],
                ['phone', __('Wakala agents'), __('Float and commission for each mobile-money network, every day.')],
            ] as [$icon, $title, $text])
                <article class="card"><div class="icon-badge">{{ Icons::svg($icon) }}</div><h3>{{ $title }}</h3><p class="muted mb-0">{{ $text }}</p></article>
            @endforeach
        </div>
    </div>
</section>

<section class="section-sm section-soft">
    <div class="container center">
        <h2>{{ __('Come and see us') }}</h2>
        <p class="lead">{{ $m['location'] }} · <a href="tel:{{ preg_replace('/[^+0-9]/', '', $m['phone']) }}">{{ $m['phone'] }}</a> · <a href="mailto:{{ $m['email'] }}">{{ $m['email'] }}</a></p>
        <a class="btn btn-primary" href="{{ route('contactus') }}">{{ __('Contact us') }}</a>
    </div>
</section>

@include('frontend.partials.cta')
@endsection
