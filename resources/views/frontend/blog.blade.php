@extends('frontend.layout')
@section('title', __('Resources'))
@section('description', __('Practical guides for Tanzanian business owners: stock control, profit, staff and using Mauzo24.'))

@section('content')
<section class="page-hero">
    <div class="container">
        <span class="eyebrow">{{ __('Resources') }}</span>
        <h1>{{ __('Guides for business owners') }}</h1>
        <p class="lead">{{ __('Practical advice on stock, money and staff — written for small and growing businesses in Tanzania.') }}</p>
    </div>
</section>
<section class="section" style="padding-top:24px">
    <div class="container">
        <div class="grid grid-3">
            @foreach ($articles as $a)
                @include('frontend.partials.post-card', ['a' => $a])
            @endforeach
        </div>
    </div>
</section>
@include('frontend.partials.cta')
@endsection
