@extends('platform.layouts.app')
@section('title', 'Record payment')
@section('subtitle', 'Record money received by cash, bank transfer or mobile money. It stays pending until verified against the statement.')
@section('actions')<a href="{{ route('platform.payments.index') }}" class="btn btn-light">Cancel</a>@endsection

@section('content')
<form method="POST" action="{{ route('platform.payments.store') }}" class="card">
    @csrf
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="invoice_id">Invoice</label>
                <select id="invoice_id" name="invoice_id" class="form-select" onchange="var o=this.selectedOptions[0]; if(o.dataset.business){document.getElementById('businessid').value=o.dataset.business; document.getElementById('amount').value=o.dataset.balance;}">
                    <option value="">— No invoice (reconcile later) —</option>
                    @foreach ($openInvoices as $i)
                        <option value="{{ $i->id }}" data-business="{{ $i->businessid }}" data-balance="{{ $i->balance() }}" @selected(old('invoice_id', $invoice?->id) == $i->id)>{{ $i->invoice_number }} · {{ $i->business?->name ?? $i->businessid }} · balance TZS {{ number_format($i->balance()) }}</option>
                    @endforeach
                </select></div>
            <div class="col-md-6"><label class="form-label" for="businessid">Business ID *</label><input id="businessid" name="businessid" class="form-control" required value="{{ old('businessid', $businessid) }}"></div>
            <div class="col-md-4"><label class="form-label" for="method">Method *</label>
                <select id="method" name="method" class="form-select" required>@foreach (config('platform.payment_methods') as $k => $l)<option value="{{ $k }}" @selected(old('method', 'mobile_money') === $k)>{{ $l }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label" for="provider">Provider / bank</label>
                <select id="provider" name="provider" class="form-select"><option value="">—</option>@foreach (config('platform.payment_providers') as $k => $l)<option value="{{ $k }}" @selected(old('provider') === $k)>{{ $l }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label" for="provider_reference">Transaction / receipt reference</label><input id="provider_reference" name="provider_reference" class="form-control" maxlength="100" value="{{ old('provider_reference') }}"></div>
            <div class="col-md-4"><label class="form-label" for="amount">Amount (TZS) *</label><input id="amount" name="amount" type="number" step="0.01" min="1" class="form-control" required value="{{ old('amount', $invoice?->balance()) }}"></div>
            <div class="col-md-4"><label class="form-label" for="paid_at">Date paid *</label><input id="paid_at" name="paid_at" type="datetime-local" class="form-control" required value="{{ old('paid_at', now()->format('Y-m-d\TH:i')) }}"></div>
            <div class="col-md-4"><label class="form-label" for="payer_name">Payer name</label><input id="payer_name" name="payer_name" class="form-control" value="{{ old('payer_name') }}"></div>
            <div class="col-md-4"><label class="form-label" for="payer_phone">Payer phone</label><input id="payer_phone" name="payer_phone" class="form-control" value="{{ old('payer_phone') }}"></div>
            <div class="col-md-8"><label class="form-label" for="notes">Notes</label><input id="notes" name="notes" class="form-control" maxlength="1000" value="{{ old('notes') }}"></div>
            @if ($canVerify)
            <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="verify_now" value="1" id="verify_now" @checked(old('verify_now'))><label class="form-check-label" for="verify_now">I have confirmed this payment on the bank / mobile-money statement — verify it now</label></div></div>
            @endif
        </div>
    </div>
    <div class="card-footer text-end"><button class="btn btn-primary" type="submit">Record payment</button></div>
</form>
@endsection
