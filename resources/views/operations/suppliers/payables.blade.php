@extends('layouts.business')
@php use App\Support\Money; @endphp
@section('title', 'Outstanding payables')
@section('subtitle', 'Unpaid supplier invoices, oldest due first.')
@section('content')
<div class="card mb-3"><div class="card-body"><div class="small text-soft text-uppercase">Total owed to suppliers</div><div class="h4 mb-0">{{ Money::biz($total) }}</div></div></div>
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
    <thead><tr><th>Invoice</th><th>Supplier</th><th>Supplier ref.</th><th>Date</th><th>Due</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Balance</th></tr></thead>
    <tbody>
    @forelse ($bills as $b)
        @php $due = \Carbon\Carbon::parse($b->duedate ?? $b->transdate); @endphp
        <tr><td><a href="{{ route('ops.bills.show', $b->transid) }}">#{{ $b->transid }}</a></td><td>{{ $suppliers[$b->customerid] ?? '—' }}</td><td>{{ $b->external_ref ?? '—' }}</td>
            <td>{{ \Carbon\Carbon::parse($b->transdate)->format('d M Y') }}</td><td class="{{ $due->isPast() ? 'text-danger' : '' }}">{{ $due->format('d M Y') }}</td>
            <td class="text-end">{{ Money::biz($b->amounttotal) }}</td><td class="text-end">{{ Money::biz($b->amountpaid) }}</td><td class="text-end fw-medium">{{ Money::biz((float) $b->amounttotal - (float) $b->amountpaid) }}</td></tr>
    @empty
        <tr><td colspan="8">@include('platform.partials.empty', ['icon' => 'ni-check-circle', 'title' => 'No unpaid supplier invoices'])</td></tr>
    @endforelse
    </tbody></table></div></div></div>
@endsection
