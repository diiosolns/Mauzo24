{{-- "Getting started" guide for a new business (App\Services\Onboarding\GettingStarted). --}}
<div class="card mb-4 border-primary m24-guide" id="getting-started">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
            <div>
                <h5 class="mb-1"><em class="icon ni ni-flag text-primary me-1"></em>{{ __('Welcome! Let\'s set up your business') }}</h5>
                <p class="text-soft mb-0">{{ __('Complete these steps to start recording sales and see real figures on your dashboard. Each step ticks itself when it is done.') }}</p>
            </div>
            <form method="POST" action="{{ route('dashboard.guide.dismiss') }}">@csrf
                <button class="btn btn-sm btn-light" title="{{ __('You can open the guide again from My account → Getting started') }}"><em class="icon ni ni-eye-off"></em><span>{{ __('Hide guide') }}</span></button>
            </form>
        </div>
        <div class="d-flex align-items-center gap-2 mb-3">
            <div class="progress flex-grow-1" style="height:8px" role="progressbar" aria-valuenow="{{ $guide['percent'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('Setup progress') }}">
                <div class="progress-bar" style="width: {{ $guide['percent'] }}%"></div>
            </div>
            <span class="small fw-bold text-nowrap">{{ __(':v1 of :v2 done', ['v1' => $guide['done'], 'v2' => $guide['total']]) }}</span>
        </div>
        <div class="row g-3">
            @foreach ($guide['steps'] as $i => $step)
                <div class="col-md-6 col-xl-3">
                    <div class="m24-guide-step h-100 {{ $step['done'] ? 'is-done' : '' }}">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="m24-guide-num">@if ($step['done'])<em class="icon ni ni-check"></em>@else{{ $i + 1 }}@endif</span>
                            <span class="fw-bold">{{ $step['title'] }}</span>
                        </div>
                        <p class="small text-soft mb-2">{{ $step['text'] }}</p>
                        @unless ($step['done'])
                            <div class="d-flex flex-wrap gap-1">
                                @foreach ($step['actions'] as $k => [$label, $url])
                                    <a href="{{ $url }}" class="btn btn-sm {{ $k === 0 ? 'btn-primary' : 'btn-light' }}">{{ $label }}</a>
                                @endforeach
                            </div>
                        @else
                            <span class="small text-success fw-medium">{{ __('Done') }}</span>
                        @endunless
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
<style>
    .m24-guide-step { border: 1px solid var(--bs-border-color, #e5e9f2); border-radius: 10px; padding: 12px 14px; }
    .m24-guide-step.is-done { opacity: .7; }
    .m24-guide-num { width: 26px; height: 26px; flex: none; border-radius: 50%; display: inline-grid; place-items: center; font-size: .8rem; font-weight: 700; background: rgba(95, 56, 249, .12); color: #5f38f9; }
    .m24-guide-step.is-done .m24-guide-num { background: rgba(18, 183, 106, .15); color: #12b76a; }
    html[data-m24-theme="dark"] .m24-guide-step { border-color: var(--m24-border, #2c3850); }
</style>
