@extends('platform.layouts.app')
@section('title', 'Legacy subscription payments')
@section('subtitle', 'Read-only records from the original subscription_payment table (kept unchanged)')
@section('actions')<a href="{{ route('platform.payments.index') }}" class="btn btn-light">Back to payments</a>@endsection

@section('content')
<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5"><label class="form-label small" for="q">Search</label><input type="search" id="q" name="q" class="form-control" value="{{ request('q') }}" placeholder="Invoice no, control no or pay no"></div>
            <div class="col-md-3"><label class="form-label small" for="paid">Paid</label><select id="paid" name="paid" class="form-select"><option value="">Any</option><option @selected(request('paid')==='Yes')>Yes</option><option @selected(request('paid')==='No')>No</option></select></div>
            <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Filter</button></div>
            <div class="col-md-2 small text-md-end">Total marked paid<br><strong>TZS {{ number_format($totalPaid, 2) }}</strong></div>
        </form>
    </div>
    @if ($records->isEmpty())
        @include('platform.partials.empty', ['icon' => 'ni-archive', 'title' => 'No legacy payment records'])
    @else
    <div class="table-responsive"><table class="table mb-0 small">
        <thead class="table-light"><tr><th>#</th><th>User</th><th>Invoice no</th><th>Control no</th><th>Pay no</th><th>Amount</th><th>Period</th><th>Method</th><th>Paid</th><th>Receipt</th><th>Status</th><th>Expiry</th><th>Created</th></tr></thead>
        <tbody>
        @foreach ($records as $r)
            <tr>
                <td>{{ $r->id }}</td><td>@if($r->user)<a href="{{ route('platform.users.show', $r->user) }}">{{ $r->user->name }}</a>@else #{{ $r->userid }} @endif</td>
                <td>{{ $r->invoiceno }}</td><td>{{ $r->controlno }}</td><td>{{ $r->payno }}</td><td>{{ number_format((float) $r->amount) }}</td>
                <td>{{ $r->period }}</td><td>{{ $r->paymethod }}</td><td>{{ $r->paid }}</td><td>{{ $r->receipt }}</td><td>{{ $r->status }}</td><td>{{ $r->expcreated_at }}</td><td>{{ $r->created_at }}</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <div class="card-body">{{ $records->links() }}</div>
    @endif
</div>
@endsection
