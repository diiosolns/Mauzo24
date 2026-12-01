@extends($print ? 'operations.partials.print-layout' : 'layouts.business')
@php use App\Support\Money; $m = fn ($v) => Money::biz($v); @endphp
@section('title', __('Statement · :v1', ['v1' => $customer->name]))
@section('subtitle', \App\Support\Prefs::date($from).' – '.\App\Support\Prefs::date($to))
@section('actions')
<div class="d-flex gap-2 flex-wrap">
    <form method="GET" class="d-flex gap-2"><input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control form-control-sm" aria-label="{{ __('From') }}"><input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control form-control-sm" aria-label="{{ __('To') }}"><button class="btn btn-sm btn-light">{{ __('Show') }}</button></form>
    <a href="{{ route('ops.customers.statement', ['customer' => $customer->id, 'from' => $from->toDateString(), 'to' => $to->toDateString(), 'print' => 1]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-light"><em class="icon ni ni-printer"></em><span>{{ __('Print') }}</span></a>
    @can('documents.create')
    <form method="POST" action="{{ route('documents.statement') }}">@csrf<input type="hidden" name="customer_id" value="{{ $customer->id }}"><input type="hidden" name="from" value="{{ $from->toDateString() }}"><input type="hidden" name="to" value="{{ $to->toDateString() }}">
        <button class="btn btn-sm btn-primary"><em class="icon ni ni-file-pdf"></em><span>{{ __('Issue statement (PDF / email)') }}</span></button></form>
    @endcan
</div>
@endsection
@section('content')
<div class="row g-gs">
    <div class="{{ $print ? 'col-12' : 'col-xl-8' }}">
        <div class="card"><div class="card-body">
            @if ($print)<h4 class="mb-0">{{ $business?->name }}</h4><p class="small text-soft">{{ __('Statement of account ·') }} {{ $customer->name }} · {{ \App\Support\Prefs::date($from) }} – {{ \App\Support\Prefs::date($to) }}</p>@endif
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Description') }}</th><th>{{ __('Reference') }}</th><th class="text-end">{{ __('Debit') }}</th><th class="text-end">{{ __('Credit') }}</th><th class="text-end">{{ __('Balance') }}</th></tr></thead>
                <tbody>
                    <tr class="text-soft"><td>{{ \App\Support\Prefs::date($from) }}</td><td colspan="4">{{ __('Opening balance') }}</td><td class="text-end">{{ $m($opening) }}</td></tr>
                    @forelse ($rows as $e)
                        <tr><td class="text-nowrap">{{ \App\Support\Prefs::date($e['date']) }}</td><td>{{ $e['type'] }}</td>
                            <td>@if ($e['link'] && ! $print)<a href="{{ $e['link'] }}">#{{ $e['ref'] }}</a>@else{{ $e['ref'] }}@endif</td>
                            <td class="text-end">{{ $e['debit'] ? $m($e['debit']) : '' }}</td><td class="text-end">{{ $e['credit'] ? $m($e['credit']) : '' }}</td><td class="text-end">{{ $m($e['balance']) }}</td></tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-soft py-3">{{ __('No activity in this period.') }}</td></tr>
                    @endforelse
                </tbody>
                <tfoot><tr><th colspan="5" class="text-end">{{ __('Closing balance') }}</th><th class="text-end">{{ $m($closing) }}</th></tr></tfoot>
            </table></div>
        </div></div>
    </div>
    @unless ($print)
    <div class="col-xl-4">
        <div class="card mb-4"><div class="card-body">
            <div class="small text-soft text-uppercase">{{ __('Current balance') }}</div>
            <div class="h4 {{ $balance > 0 ? 'text-danger' : 'text-success' }}">{{ $m(abs($balance)) }} {{ $balance < 0 ? 'credit' : ($balance > 0 ? 'owed' : '') }}</div>
            <div class="small">{{ __('Credit limit:') }} {{ $customer->credit_limit !== null ? $m($customer->credit_limit) : 'none' }} {{ __('· Terms:') }} {{ $customer->payment_terms_days ? $customer->payment_terms_days.' days' : 'on receipt' }}</div>
        </div></div>
        @if ($open->isNotEmpty())
            @can('receivables.manage')
            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title">{{ __('Receive payment') }}</h6>
                <form method="POST" action="{{ route('ops.customers.payment', $customer->id) }}" data-confirm="{{ __('Record this payment? It is applied to the oldest selected invoices first.') }}" data-confirm-tone="primary">
                    @csrf
                    <div class="small mb-2">{{ __('Apply to:') }}</div>
                    @foreach ($open as $inv)
                        <div class="form-check small"><input class="form-check-input" type="checkbox" name="invoices[]" value="{{ $inv->transid }}" id="inv{{ $inv->id }}" checked>
                            <label class="form-check-label" for="inv{{ $inv->id }}">#{{ $inv->transid }} {{ __('· due') }} {{ \Carbon\Carbon::parse($inv->duedate ?? $inv->transdate)->format('d M') }} · {{ $m((float) $inv->amounttotal - (float) $inv->amountpaid) }}</label></div>
                    @endforeach
                    <div class="row g-2 mt-2">
                        <div class="col-6"><input name="amount" type="number" step="any" min="0" class="form-control" placeholder="{{ __('Amount') }}" required aria-label="{{ __('Amount') }}" value="{{ round($open->sum(fn ($i) => (float) $i->amounttotal - (float) $i->amountpaid), 2) }}"></div>
                        <div class="col-6"><select name="method" class="form-select" aria-label="{{ __('Method') }}">@foreach ($methods as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                        @include('operations.partials.account-select', ['label' => __('Into account'), 'wrapperClass' => 'col-12'])
                        <div class="col-12"><input name="reference" class="form-control form-control-sm" placeholder="{{ __('Reference (optional)') }}" maxlength="100"></div>
                    </div>
                    <button class="btn btn-primary w-100 mt-3">{{ __('Record payment') }}</button>
                </form>
            </div></div>
            @endcan
        @endif
        @can('customers.manage')
        <div class="card"><div class="card-body">
            <h6 class="card-title">{{ __('Credit terms') }}</h6>
            <form method="POST" action="{{ route('ops.customers.terms', $customer->id) }}">
                @csrf @method('PUT')
                <div class="mb-2"><label class="form-label small" for="credit_limit">{{ __('Credit limit') }} <span class="text-soft">{{ __('(blank = no limit)') }}</span></label><input id="credit_limit" name="credit_limit" type="number" step="any" min="0" class="form-control" value="{{ $customer->credit_limit }}"></div>
                <div class="mb-2"><label class="form-label small" for="discount_rate">{{ __('Default discount %') }}</label><input id="discount_rate" name="discount_rate" type="number" step="any" min="0" max="100" class="form-control" value="{{ $customer->discount_rate }}"></div>
                <div class="mb-2"><label class="form-label small" for="payment_terms_days">{{ __('Payment terms (days)') }}</label><input id="payment_terms_days" name="payment_terms_days" type="number" min="0" max="365" class="form-control" value="{{ $customer->payment_terms_days }}"></div>
                <div class="mb-3"><label class="form-label small" for="tin">{{ __('TIN') }}</label><input id="tin" name="tin" class="form-control" maxlength="50" value="{{ $customer->tin }}"></div>
                <button class="btn btn-light w-100">{{ __('Save terms') }}</button>
            </form>
        </div></div>
        @endcan
    </div>
    @endunless
</div>
@endsection
