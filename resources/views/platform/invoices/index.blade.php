@extends('platform.layouts.app')
@section('title', 'Invoices')
@section('subtitle', 'Subscription and manual invoices (TZS)')
@section('actions')
    @can('platform.subscriptions.manage')
    <button class="btn btn-primary" type="button" onclick="document.getElementById('manualInvoice').classList.toggle('d-none')"><em class="icon ni ni-plus"></em><span>Manual invoice</span></button>
    @endcan
@endsection

@section('content')
@can('platform.subscriptions.manage')
<form method="POST" action="{{ route('platform.invoices.store') }}" class="card mb-3 {{ $errors->any() ? '' : 'd-none' }}" id="manualInvoice">
    @csrf
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label small" for="inv_business">Business ID</label><input id="inv_business" name="businessid" class="form-control" required value="{{ old('businessid') }}" placeholder="MB25…"></div>
        <div class="col-md-2"><label class="form-label small" for="inv_amount">Amount (TZS)</label><input id="inv_amount" name="amount" type="number" min="1" step="0.01" class="form-control" required value="{{ old('amount') }}"></div>
        <div class="col-md-4"><label class="form-label small" for="inv_desc">Description</label><input id="inv_desc" name="description" class="form-control" required maxlength="500" value="{{ old('description') }}" placeholder="e.g. Setup & training fee"></div>
        <div class="col-md-2"><label class="form-label small" for="inv_due">Due</label><input id="inv_due" name="due_at" type="date" class="form-control" value="{{ old('due_at') }}"></div>
        <div class="col-md-1"><button class="btn btn-primary w-100" type="submit">Create</button></div>
    </div>
</form>
@endcan
<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5"><label class="form-label small" for="q">Search</label><input type="search" id="q" name="q" class="form-control" value="{{ request('q') }}" placeholder="Invoice number, business name or ID"></div>
            <div class="col-md-3"><label class="form-label small" for="status">Status</label>
                <select id="status" name="status" class="form-select"><option value="">Any</option><option value="outstanding" @selected(request('status')==='outstanding')>Outstanding</option>
                    @foreach (['unpaid', 'partially_paid', 'paid', 'void', 'refunded'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>@endforeach</select></div>
            <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary flex-grow-1" type="submit">Filter</button><a href="{{ route('platform.invoices.index') }}" class="btn btn-light">Reset</a></div>
            <div class="col-md-2 text-md-end small">Outstanding total<br><strong>TZS {{ number_format($outstanding, 2) }}</strong></div>
        </form>
    </div>
    @if ($invoices->isEmpty())
        @include('platform.partials.empty', ['icon' => 'ni-file-text', 'title' => 'No invoices found'])
    @else
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead class="table-light"><tr><th>Invoice</th><th>Business</th><th>Type</th><th>Amount</th><th>Paid</th><th>Status</th><th>Due</th><th></th></tr></thead>
        <tbody>
        @foreach ($invoices as $i)
            <tr>
                <td>{{ $i->invoice_number }}<div class="small text-soft">{{ $i->issued_at?->format('d M Y') }}</div></td>
                <td>{{ $i->business?->name ?? $i->businessid }}</td>
                <td>{{ $i->kind }}<div class="small text-soft">{{ $i->plan?->name }} {{ $i->billing_cycle }}</div></td>
                <td>TZS {{ number_format((float) $i->amount) }}</td><td>TZS {{ number_format((float) $i->amount_paid) }}</td>
                <td>@include('platform.partials.status', ['status' => $i->status])</td>
                <td class="small {{ $i->isOutstanding() && $i->due_at?->isPast() ? 'text-danger fw-bold' : '' }}">{{ $i->due_at?->format('d M Y') }}</td>
                <td class="text-end"><a href="{{ route('platform.invoices.show', $i) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <div class="card-body">{{ $invoices->links() }}</div>
    @endif
</div>
@endsection
