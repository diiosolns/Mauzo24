@extends('platform.layouts.app')
@section('title', __('Statement #:v1', ['v1' => $statement->id]))
@section('subtitle', $statement->providerLabel().' · '.$statement->filename)
@section('actions')
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('platform.payments.statements.index') }}" class="btn btn-light"><em class="icon ni ni-arrow-left"></em><span>{{ __('Statements') }}</span></a>
        @if ($canVerify && ! $statement->confirmed_at)
            <form method="POST" action="{{ route('platform.payments.statements.rematch', $statement) }}">@csrf<button class="btn btn-light" type="submit"><em class="icon ni ni-reload"></em><span>{{ __('Match again') }}</span></button></form>
            <form method="POST" action="{{ route('platform.payments.statements.confirm', $statement) }}" onsubmit="return confirm(@js(__('Verify the :v1 matched pending payment(s) and apply payments without an invoice to the oldest unpaid invoice?', ['v1' => $pendingMatched])))">@csrf
                <button class="btn btn-primary" type="submit" @disabled($counts['matched'] === 0)><em class="icon ni ni-check-circle"></em><span>{{ __('Confirm statement') }}</span></button></form>
        @endif
    </div>
@endsection

@section('content')
<div class="row g-gs mb-3">
    <div class="col-6 col-lg-3">@include('platform.partials.kpi', ['label' => __('Matched'), 'value' => $counts['matched'], 'icon' => 'ni-check-circle', 'tone' => 'success', 'sub' => e(__(':v1 still pending verification', ['v1' => $pendingMatched])), 'href' => route('platform.payments.statements.show', [$statement, 'status' => 'matched'])])</div>
    <div class="col-6 col-lg-3">@include('platform.partials.kpi', ['label' => __('Amount differs'), 'value' => $counts['amount_mismatch'], 'icon' => 'ni-alert-circle', 'tone' => 'danger', 'href' => route('platform.payments.statements.show', [$statement, 'status' => 'amount_mismatch'])])</div>
    <div class="col-6 col-lg-3">@include('platform.partials.kpi', ['label' => __('No payment recorded'), 'value' => $counts['unmatched'], 'icon' => 'ni-help', 'tone' => 'warning', 'href' => route('platform.payments.statements.show', [$statement, 'status' => 'unmatched'])])</div>
    <div class="col-6 col-lg-3">@include('platform.partials.kpi', ['label' => __('Duplicates / ignored'), 'value' => $counts['duplicate'] + $counts['ignored'], 'icon' => 'ni-copy', 'tone' => 'secondary'])</div>
</div>

<div class="card mb-3"><div class="card-body small d-flex flex-wrap gap-4">
    <div><span class="text-soft">{{ __('Period') }}:</span> <b>{{ $statement->period_from ? \App\Support\Prefs::date($statement->period_from).' – '.\App\Support\Prefs::date($statement->period_to) : '—' }}</b></div>
    <div><span class="text-soft">{{ __('Incoming lines') }}:</span> <b>{{ $statement->line_count }}</b></div>
    <div><span class="text-soft">{{ __('Total') }}:</span> <b>{{ __('TZS') }} {{ \App\Support\Prefs::number((float) $statement->total_amount) }}</b></div>
    <div><span class="text-soft">{{ __('Uploaded') }}:</span> <b>{{ \App\Support\Prefs::datetime($statement->created_at) }}</b> {{ $statement->uploader?->name }}</div>
    @if ($statement->confirmed_at)
        <div><span class="badge text-bg-success-soft">{{ __('Confirmed') }}</span> {{ \App\Support\Prefs::datetime($statement->confirmed_at) }} {{ $statement->confirmer?->name }} · {{ __(':v1 verified', ['v1' => $statement->verified_count]) }}</div>
    @endif
</div></div>

<div class="card mb-3">
    <div class="card-body border-bottom d-flex flex-wrap gap-2 align-items-center">
        <span class="small text-soft me-1">{{ __('Show') }}:</span>
        <a href="{{ route('platform.payments.statements.show', $statement) }}" class="btn btn-sm {{ $filter ? 'btn-light' : 'btn-primary' }}">{{ __('All') }}</a>
        @foreach (\App\Models\Platform\PaymentStatementLine::STATUSES as $k => $label)
            <a href="{{ route('platform.payments.statements.show', [$statement, 'status' => $k]) }}" class="btn btn-sm {{ $filter === $k ? 'btn-primary' : 'btn-light' }}">{{ __($label) }} ({{ $counts[$k] }})</a>
        @endforeach
    </div>
    @if ($lines->isEmpty())
        @include('platform.partials.empty', ['icon' => 'ni-list', 'title' => __('No lines in this view')])
    @else
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>{{ __('Line') }}</th><th>{{ __('Date') }}</th><th>{{ __('Reference') }}</th><th>{{ __('Payer') }}</th><th class="text-end">{{ __('Statement (TZS)') }}</th><th>{{ __('Recorded payment') }}</th><th>{{ __('Result') }}</th>@if ($canVerify && ! $statement->confirmed_at)<th></th>@endif</tr></thead>
            <tbody>
            @foreach ($lines as $line)
                @php $p = $line->payment; $tone = ['matched' => 'success', 'amount_mismatch' => 'danger', 'unmatched' => 'warning', 'duplicate' => 'secondary', 'ignored' => 'secondary'][$line->status] ?? 'light'; @endphp
                <tr>
                    <td class="text-soft">{{ $line->line_no }}</td>
                    <td class="small">{{ $line->txn_date ? \App\Support\Prefs::datetime($line->txn_date, false) : '—' }}</td>
                    <td><code>{{ $line->reference }}</code>@if ($line->description)<div class="small text-soft text-truncate" style="max-width:200px">{{ $line->description }}</div>@endif</td>
                    <td class="small">{{ $line->payer ?: '—' }}<div class="text-soft">{{ $line->phone }}</div></td>
                    <td class="text-end">{{ \App\Support\Prefs::number((float) $line->amount) }}</td>
                    <td class="small">
                        @if ($p)
                            <a href="{{ route('platform.payments.show', $p) }}">{{ $p->reference }}</a> · {{ $p->business?->name ?? $p->businessid }}
                            <div>{{ __('TZS') }} {{ \App\Support\Prefs::number((float) $p->amount) }} @include('platform.partials.status', ['status' => $p->status])
                                @if ($p->invoice) · {{ $p->invoice->invoice_number }} @endif</div>
                        @else — @endif
                    </td>
                    <td><span class="badge text-bg-{{ $tone }}-soft">{{ $line->statusLabel() }}</span>
                        @if ($line->status === 'amount_mismatch' && $p)<div class="small text-danger">{{ __('Difference') }}: {{ \App\Support\Prefs::number((float) $line->amount - (float) $p->amount) }}</div>@endif
                        @if ($line->confirmed_at)<div class="small text-success">{{ __('Confirmed') }}</div>@endif
                        @if ($line->note)<div class="small text-soft">{{ $line->note }}</div>@endif</td>
                    @if ($canVerify && ! $statement->confirmed_at)
                    <td class="text-nowrap">
                        @if (in_array($line->status, ['unmatched', 'amount_mismatch'], true))
                            <details class="small"><summary class="text-primary" style="cursor:pointer">{{ __('Resolve') }}</summary>
                                <form method="POST" action="{{ route('platform.payments.statements.link', [$statement, $line]) }}" class="d-flex gap-1 mt-1">@csrf
                                    <input name="payment_reference" class="form-control form-control-sm" placeholder="{{ __('PAY-… or provider ref') }}" required maxlength="100" aria-label="{{ __('Payment reference') }}">
                                    <button class="btn btn-sm btn-light" type="submit">{{ __('Link') }}</button></form>
                                @if ($line->status === 'unmatched' && $canRecord)
                                    <a class="d-inline-block mt-1" href="{{ route('platform.payments.create', ['provider_reference' => $line->reference, 'amount' => (float) $line->amount, 'paid_at' => $line->txn_date?->format('Y-m-d\TH:i'), 'payer_name' => $line->payer, 'payer_phone' => $line->phone, 'provider' => $statement->provider]) }}">{{ __('Record this payment') }}</a>
                                @endif
                                <form method="POST" action="{{ route('platform.payments.statements.ignore', [$statement, $line]) }}" class="d-flex gap-1 mt-1">@csrf
                                    <input name="reason" class="form-control form-control-sm" placeholder="{{ __('Reason, e.g. not a subscription') }}" required maxlength="255" aria-label="{{ __('Reason') }}">
                                    <button class="btn btn-sm btn-light" type="submit">{{ __('Ignore') }}</button></form>
                            </details>
                        @endif
                    </td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-body">{{ $lines->links() }}</div>
    @endif
</div>

<div class="card">
    <div class="card-body">
        <h6 class="mb-1">{{ __('Pending payments not on this statement') }}</h6>
        <p class="small text-soft mb-2">{{ __('Payments recorded with this provider during the statement period that no statement line accounts for. Check the reference with the business before verifying, or reject them.') }}</p>
        @if ($missing->isEmpty())
            <p class="small mb-0 text-success">{{ __('None — every pending payment in this period is on the statement.') }}</p>
        @else
            <ul class="list-unstyled small mb-0">
                @foreach ($missing as $m)
                    <li class="py-1 border-bottom"><a href="{{ route('platform.payments.show', $m) }}">{{ $m->reference }}</a> · {{ $m->business?->name ?? $m->businessid }} · {{ __('ref') }} <code>{{ $m->provider_reference ?: '—' }}</code> · {{ __('TZS') }} {{ \App\Support\Prefs::number((float) $m->amount) }} · {{ \App\Support\Prefs::datetime($m->paid_at) }}</li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endsection
