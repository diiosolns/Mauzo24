@php $m = \App\Support\Marketing\Contact::details(); @endphp
<section class="section-sm">
    <div class="container">
        <div class="cta reveal">
            <div>
                <h2>{{ __('Ready to see your business clearly?') }}</h2>
                <p class="mb-0">{{ __('Create your account in two minutes, or talk to us first — we answer on WhatsApp.') }}</p>
            </div>
            <div class="cta-actions">
                <a class="btn btn-white" href="{{ route('register') }}">{{ __('Start free trial') }}</a>
                <a class="btn btn-light" href="https://wa.me/{{ $m['whatsapp'] }}" target="_blank" rel="noopener">{!! \App\Support\Marketing\Icons::whatsapp('ico') !!} {{ __('Chat on WhatsApp') }}</a>
            </div>
        </div>
    </div>
</section>
