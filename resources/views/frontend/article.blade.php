@extends('frontend.layout')
@php use App\Support\Marketing\Articles; @endphp
@section('title', Articles::local($article['title']))
@section('description', Articles::local($article['excerpt']))

@section('content')
<section class="page-hero">
    <div class="container">
        <p><a href="{{ route('blog') }}">← {{ __('All resources') }}</a></p>
        <span class="eyebrow">{{ Articles::local($article['tag']) }}</span>
        <h1 style="max-width:860px;margin-left:auto;margin-right:auto">{{ Articles::local($article['title']) }}</h1>
        <p class="muted">{{ \Illuminate\Support\Carbon::parse($article['date'])->translatedFormat('j F Y') }} · {{ __(':n min read', ['n' => $article['minutes']]) }}</p>
    </div>
</section>
<section class="section" style="padding-top:16px">
    <article class="container prose">
        <p class="lead">{{ Articles::local($article['excerpt']) }}</p>
        @foreach (Articles::local($article['body']) as $block)
            @if (isset($block['h']))
                <h2>{{ $block['h'] }}</h2>
            @elseif (isset($block['ul']))
                <ul>@foreach ($block['ul'] as $li)<li>{{ $li }}</li>@endforeach</ul>
            @else
                <p>{{ $block['p'] }}</p>
            @endif
        @endforeach
        <div class="card mt-3">
            <h3>{{ __('Try it in your own business') }}</h3>
            <p class="muted">{{ __('Mauzo24 puts these habits into daily practice. Start a free trial or ask us for a demo.') }}</p>
            <div class="flex gap wrap"><a class="btn btn-primary" href="{{ route('register') }}">{{ __('Start free trial') }}</a><a class="btn btn-ghost" href="{{ route('contactus', ['subject' => 'demo']) }}">{{ __('Book a free demo') }}</a></div>
        </div>
    </article>
</section>
@if ($more)
<section class="section section-soft">
    <div class="container">
        <div class="section-head"><h2>{{ __('Keep reading') }}</h2></div>
        <div class="grid grid-2">@foreach ($more as $a)@include('frontend.partials.post-card', ['a' => $a])@endforeach</div>
    </div>
</section>
@endif
@endsection
