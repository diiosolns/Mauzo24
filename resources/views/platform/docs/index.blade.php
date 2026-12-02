@extends('platform.layouts.app')
@section('title', __('System documentation'))
@section('subtitle', __('Guides, release notes and technical documents for Mauzo24'))
@section('actions')<a href="{{ route('platform.docs.api') }}" class="btn btn-primary"><em class="icon ni ni-code"></em><span>{{ __('API documentation') }}</span></a>@endsection

@section('content')
@foreach ($groups as $group => $docs)
    <h6 class="overline-title mt-4 mb-3">{{ __($group) }}</h6>
    <div class="row g-gs">
        @foreach ($docs as $d)
            <div class="col-sm-6 col-xl-4">
                <a href="{{ route('platform.docs.show', $d['slug']) }}" class="card card-bordered h-100 text-reset text-decoration-none">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-2 mb-2"><em class="icon ni ni-file-text text-primary fs-4"></em><span class="fw-bold">{{ __($d['title']) }}</span></div>
                        @if ($d['summary'])<p class="small text-soft mb-2">{{ $d['summary'] }}</p>@endif
                        <div class="small text-soft">{{ __('Updated :v1', ['v1' => \App\Support\Prefs::date(\Illuminate\Support\Carbon::createFromTimestamp($d['updated']))]) }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
@endforeach
@endsection
