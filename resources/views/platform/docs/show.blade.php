@extends('platform.layouts.app')
@include('platform.docs._styles')
@section('title', __($title))
@section('subtitle', __($group).' · '.__('Updated :v1', ['v1' => \App\Support\Prefs::date(\Illuminate\Support\Carbon::createFromTimestamp($updated))]))
@section('actions')
    <div class="d-flex flex-wrap gap-2 m24-doc-actions">
        @if ($isApi)
            <a href="{{ route('platform.docs.show', $slug === 'api' ? 'api-endpoints' : 'api') }}" class="btn btn-light"><em class="icon ni ni-list-index"></em><span>{{ $slug === 'api' ? __('All endpoints') : __('API guide') }}</span></a>
        @endif
        <a href="{{ route('platform.docs.index') }}" class="btn btn-light"><em class="icon ni ni-book-read"></em><span>{{ __('All documents') }}</span></a>
        <button type="button" class="btn btn-light" onclick="window.print()"><em class="icon ni ni-printer"></em><span>{{ __('Print') }}</span></button>
    </div>
@endsection

@section('content')
<div class="row g-gs">
    <div class="col-lg-9">
        @if ($downloads)
            <div class="alert alert-light d-flex flex-wrap align-items-center gap-2 mb-3 m24-doc-actions">
                <span class="me-1">{{ __('For developers:') }}</span>
                @foreach ($downloads as $f)
                    <a href="{{ route('platform.docs.download', $f['key']) }}" class="btn btn-sm btn-primary"><em class="icon ni ni-download"></em><span>{{ $f['key'] === 'openapi' ? __('OpenAPI 3 specification') : __('Postman collection') }} ({{ number_format($f['size'] / 1024) }} KB)</span></a>
                @endforeach
            </div>
        @endif
        <div class="card"><div class="card-body"><article class="m24-doc">{!! $html !!}</article></div></div>
    </div>
    @if (count($toc) > 2)
        <div class="col-lg-3 d-none d-lg-block">
            <nav class="m24-doc-toc m24-doc-actions" aria-label="{{ __('On this page') }}">
                <h6 class="overline-title mb-2">{{ __('On this page') }}</h6>
                @foreach ($toc as $t)
                    <a href="#{{ $t['id'] }}" class="lvl-{{ $t['level'] }}">{{ $t['text'] }}</a>
                @endforeach
            </nav>
        </div>
    @endif
</div>
@endsection
