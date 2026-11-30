@extends('platform.layouts.app')
@section('title', 'Reports')
@section('subtitle', 'Filterable platform reports with CSV export')

@section('content')
@php $icons = ['registrations' => 'ni-building', 'revenue' => 'ni-coins', 'collections' => 'ni-wallet', 'subscriptions' => 'ni-repeat', 'user-growth' => 'ni-users', 'audit' => 'ni-shield-check']; @endphp
<div class="row g-gs">
    @foreach ($reports as $key => $label)
        @if ($key !== 'audit' || app(\App\Services\Platform\PlatformAccess::class)->can(auth()->user(), 'audit.view'))
        <div class="col-sm-6 col-xl-4">
            <a href="{{ route('platform.reports.show', $key) }}" class="card card-full h-100 text-reset">
                <div class="card-body d-flex gap-3 align-items-center">
                    <div class="m24-kpi"><div class="icon-wrap text-bg-primary-soft"><em class="icon ni {{ $icons[$key] }}"></em></div></div>
                    <div><h6 class="mb-0">{{ $label }}</h6><div class="small text-soft">View and export as CSV</div></div>
                </div>
            </a>
        </div>
        @endif
    @endforeach
</div>
@endsection
