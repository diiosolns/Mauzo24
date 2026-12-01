@extends('platform.layouts.app')
@section('title', __('Plans & pricing'))
@section('subtitle', __('Subscription plans, TZS prices per billing cycle, and the features each plan unlocks'))
@section('actions')<a href="{{ route('platform.plans.create') }}" class="btn btn-primary"><em class="icon ni ni-plus"></em><span>{{ __('New plan') }}</span></a>@endsection

@section('content')
@if ($plans->isEmpty())
    <div class="card">@include('platform.partials.empty', ['icon' => 'ni-package', 'title' => __('No plans yet'), 'text' => __('Run php artisan mauzo:platform-setup to create the default plans, or add one.')])</div>
@endif
<div class="row g-gs">
@foreach ($plans as $plan)
    <div class="col-md-6 col-xl-3">
        <div class="card h-100 {{ $plan->is_active ? '' : 'opacity-75' }}">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div><h5 class="mb-0">{{ $plan->name }}</h5><div class="small text-soft">{{ $plan->code }}</div></div>
                    <div class="text-end">
                        @if (!$plan->is_active)<span class="badge text-bg-secondary">{{ __('Inactive') }}</span>@endif
                        @if (!$plan->is_public)<span class="badge text-bg-light">{{ __('Hidden') }}</span>@endif
                    </div>
                </div>
                <p class="small text-soft mt-2">{{ $plan->description }}</p>
                <div class="mb-3">
                    @forelse ($plan->prices as $p)
                        <div class="d-flex justify-content-between small border-bottom py-1 {{ $p->is_active ? '' : 'text-decoration-line-through text-soft' }}"><span>{{ ucfirst($p->billing_cycle) }}</span><span class="fw-bold">{{ __('TZS') }} {{ \App\Support\Prefs::number((float) $p->price) }}</span></div>
                    @empty <div class="small text-soft">{{ __('No paid cycles (free / grandfathered)') }}</div> @endforelse
                    @if ($plan->trial_days)<div class="small text-soft mt-1">{{ $plan->trial_days }}{{ __('-day trial') }}</div>@endif
                </div>
                <ul class="list-unstyled small mb-3">
                    @foreach (config('platform.features') as $key => $def)
                        @php $f = $plan->feature($key); @endphp
                        @if ($def['type'] === 'module')
                            <li><em class="icon ni {{ !$f || $f->enabled ? 'ni-check text-success' : 'ni-cross text-danger' }}"></em> {{ $def['label'] }}</li>
                        @else
                            <li><em class="icon ni ni-users text-soft"></em> {{ $def['label'] }}: <strong>{{ $f && $f->limit_value !== null ? \App\Support\Prefs::number($f->limit_value) : __('Unlimited') }}</strong></li>
                        @endif
                    @endforeach
                </ul>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="small"><strong>{{ $subscribers[$plan->id] ?? 0 }}</strong> {{ __('active subscriber(s)') }}</span>
                    <a href="{{ route('platform.plans.edit', $plan) }}" class="btn btn-sm btn-outline-primary">{{ __('Edit') }}</a>
                </div>
            </div>
        </div>
    </div>
@endforeach
</div>
@endsection
