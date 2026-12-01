@extends('layouts.business')

@section('title', __('Search'))
@section('subtitle', $term !== '' ? __('Results for ":q"', ['q' => $term]) : __('Products, customers, sales and documents'))

@section('content')
<div class="card card-gutter-md mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('search') }}" role="search" class="d-flex gap-2">
            <label for="searchPageQ" class="visually-hidden">{{ __('Search') }}</label>
            <input id="searchPageQ" type="search" name="q" value="{{ $term }}" class="form-control" minlength="2" maxlength="100"
                   placeholder="{{ __('Product, barcode, customer, phone, sale or document number…') }}" autofocus>
            <button class="btn btn-primary" type="submit"><em class="icon ni ni-search"></em><span>{{ __('Search') }}</span></button>
        </form>
    </div>
</div>

@if (mb_strlen($term) < 2)
    @include('partials.empty-state', ['icon' => 'ni-search', 'title' => __('Type at least 2 characters'), 'text' => __('Search covers only your active business and the records your role may open.')])
@elseif ($groups === [])
    @include('partials.empty-state', ['icon' => 'ni-search', 'title' => __('No results for ":q".', ['q' => $term]), 'text' => __('Check the spelling or try part of a name, phone number or document number.')])
@else
    <div class="row g-gs">
        @foreach ($groups as $g)
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><h6 class="mb-0">{{ $g['label'] }} <span class="badge text-bg-light">{{ count($g['items']) }}</span></h6></div>
                <ul class="list-group list-group-flush">
                    @foreach ($g['items'] as $it)
                    <li class="list-group-item">
                        <a href="{{ $it['url'] }}" class="d-flex align-items-center gap-2 text-reset">
                            <em class="icon ni {{ $it['icon'] }} fs-4 text-primary" aria-hidden="true"></em>
                            <span class="d-block text-truncate"><span class="fw-medium d-block text-truncate">{{ $it['title'] }}</span><small class="text-soft d-block text-truncate">{{ $it['subtitle'] }}</small></span>
                        </a>
                    </li>
                    @endforeach
                </ul>
            </div>
        </div>
        @endforeach
    </div>
@endif
@endsection
