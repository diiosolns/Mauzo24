@extends('platform.layouts.app')
@section('title', __('Subscription #:v1', ['v1' => $sub->id]))
@section('subtitle')
    {{ $sub->business?->name }} ({{ $sub->businessid }}) · {{ $sub->plan->name }}
@endsection
@section('actions')<a href="{{ $sub->business ? route('platform.businesses.show', $sub->business) : route('platform.subscriptions.index') }}" class="btn btn-light">{{ __('Back to business') }}</a>@endsection

@section('content')
<div class="row g-gs">
    <div class="col-lg-5">
        <div class="card mb-3"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2"><h5 class="mb-0">{{ $sub->plan->name }}</h5>@include('platform.partials.status', ['status' => $sub->status])</div>
            <dl class="row small mb-0">
                <dt class="col-5">{{ __('Billing cycle') }}</dt><dd class="col-7">{{ $sub->billing_cycle ? ucfirst($sub->billing_cycle) : '—' }}</dd>
                <dt class="col-5">{{ __('Price') }}</dt><dd class="col-7">{{ __('TZS') }} {{ \App\Support\Prefs::number((float) $sub->amount, 2) }}</dd>
                <dt class="col-5">{{ __('Starts') }}</dt><dd class="col-7">{{ \App\Support\Prefs::datetime($sub->starts_at) ?? '—' }}</dd>
                <dt class="col-5">{{ __('Ends') }}</dt><dd class="col-7">{{ \App\Support\Prefs::datetime($sub->ends_at) ?? ($sub->status === 'pending' ? 'after activation' : __('No expiry')) }}</dd>
                @if ($sub->trial_ends_at)<dt class="col-5">{{ __('Trial ends') }}</dt><dd class="col-7">{{ \App\Support\Prefs::date($sub->trial_ends_at) }}</dd>@endif
                @if ($sub->grace_ends_at)<dt class="col-5">{{ __('Grace ends') }}</dt><dd class="col-7">{{ \App\Support\Prefs::date($sub->grace_ends_at) }}</dd>@endif
                <dt class="col-5">{{ __('Days left') }}</dt><dd class="col-7">{{ $sub->daysRemaining() ?? '—' }}</dd>
                <dt class="col-5">{{ __('Auto-renew') }}</dt><dd class="col-7">{{ $sub->auto_renew ? __('Yes') : __('No') }}</dd>
                @if ($sub->scheduledPrice)<dt class="col-5">{{ __('Scheduled change') }}</dt><dd class="col-7">{{ $sub->scheduledPrice->label() }} {{ __('at renewal') }}</dd>@endif
                @if ($sub->approved_at)<dt class="col-5">{{ __('Approved') }}</dt><dd class="col-7">{{ \App\Support\Prefs::datetime($sub->approved_at) }}</dd>@endif
                @if ($sub->notes)<dt class="col-5">{{ __('Notes') }}</dt><dd class="col-7">{{ $sub->notes }}</dd>@endif
            </dl>
        </div></div>

        @can('platform.subscriptions.manage')
        <div class="card"><div class="card-body d-grid gap-2">
            <h6 class="mb-1">{{ __('Actions') }}</h6>
            @if ($sub->status === 'pending')
                <form method="POST" action="{{ route('platform.subscriptions.approve', $sub) }}" data-confirm="{{ __('Approve and activate this subscription now, even if its invoice is unpaid?') }}" data-confirm-tone="success" data-confirm-button="{{ __('Approve') }}">
                    @csrf <button class="btn btn-success w-100" type="submit">{{ __('Approve') }} &amp; {{ __('activate') }}</button></form>
            @endif
            @if (in_array($sub->status, ['trial', 'active', 'grace', 'expired']))
                <form method="POST" action="{{ route('platform.subscriptions.suspend', $sub) }}" data-confirm="{{ __('Suspend this subscription?') }}" data-confirm-reason="{{ __('Reason') }}" data-confirm-button="{{ __('Suspend') }}">
                    @csrf <button class="btn btn-warning w-100" type="submit">{{ __('Suspend') }}</button></form>
                <form method="POST" action="{{ route('platform.subscriptions.extend', $sub) }}" class="d-flex gap-2" data-confirm="{{ __('Extend this subscription?') }}" data-confirm-reason="{{ __('Reason for the extension') }}" data-confirm-tone="primary" data-confirm-button="{{ __('Extend') }}">
                    @csrf <input type="number" name="days" min="1" max="366" value="7" class="form-control" aria-label="{{ __('Days to extend') }}" required>
                    <button class="btn btn-outline-primary text-nowrap" type="submit">{{ __('Extend days') }}</button></form>
            @endif
            @if ($sub->status === 'suspended')
                <form method="POST" action="{{ route('platform.subscriptions.reactivate', $sub) }}" data-confirm="{{ __('Reactivate this subscription?') }}" data-confirm-tone="success" data-confirm-button="{{ __('Reactivate') }}">
                    @csrf <button class="btn btn-success w-100" type="submit">{{ __('Reactivate') }}</button></form>
            @endif
            @if (in_array($sub->status, ['active', 'grace', 'expired']) && (float) $sub->amount > 0)
                <form method="POST" action="{{ route('platform.subscriptions.renewal-invoice', $sub) }}">@csrf <button class="btn btn-outline-primary w-100" type="submit">{{ __('Issue renewal invoice') }}</button></form>
                <form method="POST" action="{{ route('platform.subscriptions.auto-renew', $sub) }}">@csrf <button class="btn btn-outline-secondary w-100" type="submit">{{ $sub->auto_renew ? __('Turn off auto-renew') : __('Turn on auto-renew') }}</button></form>
            @endif
            @if ($sub->status !== 'cancelled')
                <form method="POST" action="{{ route('platform.subscriptions.cancel', $sub) }}" data-confirm="{{ __('Cancel this subscription? Unpaid invoices are voided.') }}" data-confirm-reason="{{ __('Reason for cancellation') }}" data-confirm-button="{{ __('Cancel subscription') }}">
                    @csrf <button class="btn btn-outline-danger w-100" type="submit">{{ __('Cancel subscription') }}</button></form>
            @endif
        </div></div>
        @endcan
    </div>
    <div class="col-lg-7">
        <div class="card mb-3"><div class="card-header"><h6 class="mb-0">{{ __('Invoices') }}</h6></div>
            <div class="table-responsive"><table class="table mb-0 small">
                <thead class="table-light"><tr><th>{{ __('Invoice') }}</th><th>{{ __('Type') }}</th><th>{{ __('Period') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Paid') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>@forelse ($invoices as $i)
                    <tr><td><a href="{{ route('platform.invoices.show', $i) }}">{{ $i->invoice_number }}</a></td><td>{{ $i->kind }}</td>
                        <td>{{ $i->period_start?->format('d M y') }} {{ $i->period_end ? '→ '.$i->period_end->format('d M y') : '' }}</td>
                        <td>{{ __('TZS') }} {{ \App\Support\Prefs::number((float) $i->amount) }}@if((float)$i->credit > 0)<div class="text-soft">{{ __('credit') }} {{ \App\Support\Prefs::number((float) $i->credit) }}</div>@endif</td>
                        <td>{{ __('TZS') }} {{ \App\Support\Prefs::number((float) $i->amount_paid) }}</td><td>@include('platform.partials.status', ['status' => $i->status])</td></tr>
                @empty <tr><td colspan="6">@include('platform.partials.empty', ['icon' => 'ni-file-text', 'title' => __('No invoices for this subscription')])</td></tr> @endforelse</tbody>
            </table></div>
        </div>
        <div class="card"><div class="card-header"><h6 class="mb-0">{{ __('Lifecycle') }}</h6></div>
            <ul class="list-group list-group-flush small">
                @forelse ($events as $e)
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between"><span class="fw-medium text-capitalize">{{ str_replace('_', ' ', $e->event) }}</span><span class="text-soft">{{ \App\Support\Prefs::datetime($e->created_at) }}</span></div>
                        <div class="text-soft">{{ $e->from_status ?? '—' }} → {{ $e->to_status ?? '—' }}@if($e->fromPlan && $e->fromPlan->id !== $e->toPlan?->id) · {{ $e->fromPlan->name }} → {{ $e->toPlan?->name }}@endif · {{ $e->actor?->name ?? 'system' }}</div>
                        @if ($e->notes)<div>{{ $e->notes }}</div>@endif
                    </li>
                @empty
                    <li class="list-group-item">@include('platform.partials.empty', ['title' => __('No events')])</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
