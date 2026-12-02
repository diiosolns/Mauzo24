@extends('frontend.layout')
@php use App\Support\Marketing\Icons; $m = \App\Support\Marketing\Contact::details(); @endphp
@section('title', __('Contact us'))
@section('description', __('Talk to the Mauzo24 team in :location: WhatsApp or call :phone, e-mail :email, or send us a message.', ['location' => $m['location'], 'phone' => $m['phone'], 'email' => $m['email']]))

@section('content')
<section class="page-hero">
    <div class="container">
        <span class="eyebrow">{{ __('Contact') }}</span>
        <h1>{{ __('Let’s talk about your business') }}</h1>
        <p class="lead">{{ __('Questions about plans, a free demo, or help with your account — send us a message and we will reply quickly, usually the same day.') }}</p>
    </div>
</section>

<section class="section" style="padding-top:24px">
    <div class="container contact-grid">
        <aside class="card">
            <h3>{{ __('Reach us directly') }}</h3>
            <div class="contact-item"><div class="icon-badge g" style="margin:0">{!! Icons::whatsapp('ico') !!}</div>
                <div><small>WhatsApp</small><a href="https://wa.me/{{ $m['whatsapp'] }}" target="_blank" rel="noopener">{{ $m['phone'] }}</a><br><span class="muted">{{ __('Fastest reply') }}</span></div></div>
            <div class="contact-item"><div class="icon-badge" style="margin:0">{!! Icons::svg('call') !!}</div>
                <div><small>{{ __('Phone') }}</small><a href="tel:{{ preg_replace('/[^+0-9]/', '', $m['phone']) }}">{{ $m['phone'] }}</a></div></div>
            <div class="contact-item"><div class="icon-badge b" style="margin:0">{!! Icons::svg('mail') !!}</div>
                <div><small>{{ __('E-mail') }}</small><a href="mailto:{{ $m['email'] }}">{{ $m['email'] }}</a></div></div>
            <div class="contact-item"><div class="icon-badge o" style="margin:0">{!! Icons::svg('pin') !!}</div>
                <div><small>{{ __('Office') }}</small><b>{{ $m['location'] }}</b></div></div>
            <div class="contact-item"><div class="icon-badge r" style="margin:0">{!! Icons::svg('clock') !!}</div>
                <div><small>{{ __('Hours') }}</small><b>{{ __($m['hours']) }}</b></div></div>
        </aside>

        <div class="card">
            @if (session('contact_sent'))
                <div class="alert alert-ok" role="status">{!! Icons::svg('check') !!}<div><b>{{ __('Thank you — your message has been sent.') }}</b><br>{{ __('We will get back to you soon. For anything urgent, WhatsApp us on :phone.', ['phone' => $m['phone']]) }}</div></div>
            @endif
            @if ($errors->any())
                <div class="alert alert-err" role="alert">{!! Icons::svg('help') !!}<div>{{ __('Please check the highlighted fields.') }}</div></div>
            @endif

            <h3>{{ __('Send us a message') }}</h3>
            <form method="POST" action="{{ route('contactus.send') }}" novalidate>
                @csrf
                <input type="hidden" name="_ft" value="{{ $formToken }}">
                <div class="hp" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" type="text" tabindex="-1" autocomplete="off"></div>

                <div class="form-row">
                    <div class="field">
                        <label for="name">{{ __('Your name') }}</label>
                        <input class="input @error('name') invalid @enderror" id="name" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name">
                        @error('name')<div class="err">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label for="business_name">{{ __('Business name') }} <span class="opt">({{ __('optional') }})</span></label>
                        <input class="input @error('business_name') invalid @enderror" id="business_name" name="business_name" value="{{ old('business_name') }}" maxlength="150" autocomplete="organization">
                        @error('business_name')<div class="err">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="phone">{{ __('Phone or WhatsApp') }}</label>
                        <input class="input @error('phone') invalid @enderror" id="phone" name="phone" value="{{ old('phone') }}" maxlength="30" inputmode="tel" autocomplete="tel" placeholder="07XX XXX XXX">
                        @error('phone')<div class="err">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label for="email">{{ __('E-mail') }} <span class="opt">({{ __('optional if you give a phone') }})</span></label>
                        <input class="input @error('email') invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" maxlength="190" autocomplete="email">
                        @error('email')<div class="err">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="field">
                    <label for="subject">{{ __('What can we help with?') }}</label>
                    <select class="input @error('subject') invalid @enderror" id="subject" name="subject">
                        @foreach ($subjects as $key => $label)
                            <option value="{{ $key }}" @selected(old('subject', $selected) === $key)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                    @error('subject')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="message">{{ __('Message') }}</label>
                    <textarea class="input @error('message') invalid @enderror" id="message" name="message" required minlength="10" maxlength="3000" placeholder="{{ __('Tell us about your business and what you need…') }}">{{ old('message', $plan !== '' ? __('I am interested in the :plan plan.', ['plan' => ucfirst($plan)]) : '') }}</textarea>
                    @error('message')<div class="err">{{ $message }}</div>@enderror
                </div>
                <button class="btn btn-primary btn-block" type="submit">{{ __('Send message') }} {!! Icons::svg('arrow') !!}</button>
                <p class="form-note">{{ __('We use your details only to answer this message.') }}</p>
            </form>
        </div>
    </div>
</section>
@endsection
