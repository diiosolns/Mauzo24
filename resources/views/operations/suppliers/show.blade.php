@extends('layouts.business')
@php use App\Support\Money; $m = fn ($v) => Money::biz($v); @endphp
@section('title', $supplier->name)
@section('subtitle', __('Supplier · :v1:v2', ['v1' => ($supplier->contact_person ?: __('no contact person')), 'v2' => ($supplier->phone ? ' · '.$supplier->phone : '')]))
@section('actions')
<div class="d-flex gap-2 flex-wrap">
    @can('purchases.create')<a href="{{ route('ops.po.create', ['supplier' => $supplier->id]) }}" class="btn btn-light btn-sm"><em class="icon ni ni-file-plus"></em><span>{{ __('New order') }}</span></a>@endcan
    @can('purchases.receive')<a href="{{ route('ops.grn.create', ['supplier' => $supplier->id]) }}" class="btn btn-primary btn-sm"><em class="icon ni ni-package"></em><span>{{ __('Receive goods') }}</span></a>@endcan
</div>
@endsection
@section('content')
<div class="row g-gs">
    <div class="col-xl-8">
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">{{ __('Invoices, debit notes and history') }}</h6>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>{{ __('Document') }}</th><th>{{ __('Date') }}</th><th>{{ __('Supplier ref.') }}</th><th class="text-end">{{ __('Total') }}</th><th class="text-end">{{ __('Paid') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>
                @forelse ($docs as $d)
                    <tr><td><a href="{{ route('ops.bills.show', $d->transid) }}">#{{ $d->transid }}</a> <span class="small text-soft">{{ $d->category === 'Return' ? __('Debit note') : __('Invoice') }}</span></td>
                        <td>{{ \App\Support\Prefs::date($d->transdate) }}</td><td>{{ $d->external_ref ?? '—' }}</td>
                        <td class="text-end">{{ $m($d->amounttotal) }}</td><td class="text-end">{{ $m($d->amountpaid) }}</td><td>@include('operations.partials.status', ['status' => $d->status, 'category' => $d->category])</td></tr>
                @empty
                    <tr><td colspan="6" class="text-center text-soft py-3">{{ __('No purchases from this supplier yet.') }}</td></tr>
                @endforelse
                </tbody></table></div>
        </div></div>
        <div class="row g-gs">
            <div class="col-md-6"><div class="card h-100"><div class="card-body">
                <h6 class="card-title">{{ __('Purchase orders') }}</h6>
                @forelse ($orders as $o)<a href="{{ route('ops.po.show', $o->id) }}" class="d-flex justify-content-between border-bottom py-1 small text-reset"><span>{{ $o->po_number }} · {{ \App\Support\Prefs::date($o->order_date) }}</span><span>{{ $m($o->total) }} @include('operations.partials.status', ['status' => $o->status])</span></a>
                @empty<p class="small text-soft mb-0">{{ __('No orders.') }}</p>@endforelse
            </div></div></div>
            <div class="col-md-6"><div class="card h-100"><div class="card-body">
                <h6 class="card-title">{{ __('Payments made') }}</h6>
                @forelse ($payments as $p)<div class="d-flex justify-content-between border-bottom py-1 small"><span>{{ $p->receipt_no }} · #{{ $p->transid }} · {{ $methods[$p->method] ?? $p->method }}</span><span>{{ $m($p->amount) }} @include('operations.partials.status', ['status' => $p->status])</span></div>
                @empty<p class="small text-soft mb-0">{{ __('No payments recorded.') }}</p>@endforelse
            </div></div></div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card mb-4"><div class="card-body">
            <div class="small text-soft text-uppercase">{{ __('You owe') }}</div><div class="h4 {{ $balance > 0 ? 'text-danger' : '' }}">{{ $m($balance) }}</div>
            @if ($balance > 0)
                @can('purchases.pay')
                <form method="POST" action="{{ route('ops.suppliers.payment', $supplier->id) }}" class="mt-3" data-confirm="{{ __('Pay this supplier? The payment is applied to the oldest invoices first.') }}" data-confirm-tone="primary">
                    @csrf
                    <div class="row g-2">
                        <div class="col-6"><input name="amount" type="number" step="any" min="0" max="{{ $balance }}" value="{{ $balance }}" class="form-control" required aria-label="{{ __('Amount') }}"></div>
                        <div class="col-6"><select name="method" class="form-select" aria-label="{{ __('Method') }}">@foreach ($methods as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                        @include('operations.partials.account-select', ['wrapperClass' => 'col-12'])
                        <div class="col-12"><input name="reference" class="form-control form-control-sm" maxlength="100" placeholder="{{ __('Reference (optional)') }}"></div>
                    </div>
                    <button class="btn btn-primary w-100 mt-2">{{ __('Pay supplier') }}</button>
                </form>
                @endcan
            @endif
        </div></div>
        @can('suppliers.manage')
        <div class="card"><div class="card-body">
            <h6 class="card-title">{{ __('Profile') }}</h6>
            <form method="POST" action="{{ route('ops.suppliers.update', $supplier->id) }}">
                @csrf @method('PUT')
                @foreach (['contact_person' => 'Contact person', 'phone' => 'Phone', 'email' => 'E-mail', 'tin' => 'TIN', 'location' => 'Address'] as $f => $label)
                    <div class="mb-2"><label class="form-label small" for="{{ $f }}">{{ $label }}</label><input id="{{ $f }}" name="{{ $f }}" class="form-control form-control-sm" value="{{ old($f, $supplier->$f) }}"></div>
                @endforeach
                <div class="mb-2"><label class="form-label small" for="payment_terms_days">{{ __('Payment terms (days)') }}</label><input id="payment_terms_days" name="payment_terms_days" type="number" min="0" max="365" class="form-control form-control-sm" value="{{ $supplier->payment_terms_days }}"></div>
                <div class="mb-3"><label class="form-label small" for="notes">{{ __('Notes') }}</label><textarea id="notes" name="notes" rows="2" class="form-control form-control-sm">{{ $supplier->notes }}</textarea></div>
                <button class="btn btn-light w-100">{{ __('Save profile') }}</button>
            </form>
        </div></div>
        @endcan
    </div>
</div>
@endsection
