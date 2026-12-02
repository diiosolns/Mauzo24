@extends('frontend.layout')
@php use App\Support\Marketing\Icons; $m = \App\Support\Marketing\Contact::details(); @endphp
@section('title', __('Support'))
@section('description', __('Get help with Mauzo24: WhatsApp, phone and e-mail support in Kiswahili and English, plus answers to common questions.'))

@section('content')
<section class="page-hero">
    <div class="container">
        <span class="eyebrow">{{ __('Support') }}</span>
        <h1>{{ __('We are here to help') }}</h1>
        <p class="lead">{{ __('Real people in Dar es Salaam answer in Kiswahili or English. Choose the way that suits you.') }}</p>
    </div>
</section>

<section class="section" style="padding-top:24px">
    <div class="container">
        <div class="grid grid-3">
            <article class="card feature">
                <div class="icon-badge g">{!! Icons::whatsapp('ico') !!}</div>
                <h3>WhatsApp</h3>
                <p>{{ __('The fastest way to reach us. Send a message or a screenshot of the screen you need help with.') }}</p>
                <a class="btn btn-wa btn-sm mt-2" href="https://wa.me/{{ $m['whatsapp'] }}?text={{ rawurlencode(__('Hello Mauzo24, I need help with my account.')) }}" target="_blank" rel="noopener">{{ __('Open WhatsApp') }}</a>
            </article>
            <article class="card feature">
                <div class="icon-badge">{!! Icons::svg('call') !!}</div>
                <h3>{{ __('Phone') }}</h3>
                <p>{{ __('Call us during working hours: :hours.', ['hours' => __($m['hours'])]) }}</p>
                <a class="btn btn-ghost btn-sm mt-2" href="tel:{{ preg_replace('/[^+0-9]/', '', $m['phone']) }}">{{ $m['phone'] }}</a>
            </article>
            <article class="card feature">
                <div class="icon-badge b">{!! Icons::svg('mail') !!}</div>
                <h3>{{ __('E-mail') }}</h3>
                <p>{{ __('For longer questions, invoices or anything you want in writing.') }}</p>
                <a class="btn btn-ghost btn-sm mt-2" href="mailto:{{ $m['email'] }}">{{ $m['email'] }}</a>
            </article>
        </div>
    </div>
</section>

<section class="section section-soft">
    <div class="container">
        <div class="section-head"><span class="eyebrow">{{ __('Help centre') }}</span><h2>{{ __('Common questions') }}</h2></div>
        @include('frontend.partials.faq', ['items' => [
            [__('I forgot my password. What do I do?'), __('On the sign-in page choose “Forgot password”. If your account has an e-mail address you will receive a reset link; otherwise ask the business owner, or contact us on WhatsApp from the phone number registered on the account.')],
            [__('How do I add an employee?'), __('Owners open “My Employees”, add the employee’s name, phone number and password, and then give them a role such as cashier or manager on their Access page.')],
            [__('A sale was recorded by mistake. Can I delete it?'), __('Sales are cancelled or returned, not deleted, so your stock and money stay correct. Open the sale, choose Cancel or Return, and give the reason.')],
            [__('Why does my stock not match the shelves?'), __('Run a stock count: enter what you counted and post it. The differences are adjusted and recorded with your name, so you can see where the gaps come from.')],
            [__('How do I change the language?'), __('Use the SW / EN button at the top of any page. Each user chooses their own language; it does not change anything for others.')],
            [__('My subscription expired. Is my data gone?'), __('No. You can still sign in and read everything. Pay for a plan on the Billing page and recording continues where you left off.')],
            [__('Can I print receipts on a small thermal printer?'), __('Yes. Receipts and documents come in A4 and in 58 mm and 80 mm thermal formats.')],
        ]])
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="grid grid-2">
            <article class="card">
                <div class="icon-badge o">{!! Icons::svg('book') !!}</div>
                <h3>{{ __('Guides and tips') }}</h3>
                <p class="muted">{{ __('Short articles about stock control, profit and managing staff.') }}</p>
                <a href="{{ route('blog') }}">{{ __('Read our resources') }} →</a>
            </article>
            <article class="card">
                <div class="icon-badge">{!! Icons::svg('spark') !!}</div>
                <h3>{{ __('Free setup help') }}</h3>
                <p class="muted">{{ __('New to Mauzo24? We help you enter your products and opening stock and train your staff.') }}</p>
                <a href="{{ route('contactus', ['subject' => 'demo']) }}">{{ __('Book a session') }} →</a>
            </article>
        </div>
    </div>
</section>
@endsection
