@extends('layouts.business')
@section('title', __('Exports'))
@section('subtitle', __('Download your records as CSV (opens in Excel)'))
@section('actions')@include('platform.partials.period-filter')@endsection

@section('content')
<div class="row g-gs">
    @forelse ($types as $key => $t)
        <div class="col-md-4">
            <div class="card h-100"><div class="card-body d-flex flex-column">
                <h5>{{ $t['label'] }}</h5>
                <p class="small text-soft flex-grow-1">{{ \App\Support\Prefs::date($period->from) }} – {{ \App\Support\Prefs::date($period->to) }}</p>
                <a href="{{ route('exports.download', [$key] + $period->query()) }}" class="btn btn-primary"><em class="icon ni ni-download"></em><span>{{ __('Download CSV') }}</span></a>
            </div></div>
        </div>
    @empty
        <div class="col-12"><div class="card">@include('platform.partials.empty', ['icon' => 'ni-download', 'title' => 'Nothing you can export', 'text' => 'Your role does not include viewing sales, purchases or expenses.'])</div></div>
    @endforelse
</div>
@endsection
