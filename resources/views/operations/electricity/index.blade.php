@extends('layouts.business')
@php use App\Support\Money; use App\Support\Legacy\LegacyMoney; @endphp
@section('title', 'Electricity')
@section('subtitle', 'Prepaid meters (LUKU): token purchases are recorded as expenses and tracked per meter.')
@section('content')
<div class="card mb-3"><div class="card-body">
    <form class="d-flex gap-2 flex-wrap mb-3" method="GET"><input type="date" name="from" value="{{ $from }}" class="form-control" style="max-width:170px" aria-label="From"><input type="date" name="to" value="{{ $to }}" class="form-control" style="max-width:170px" aria-label="To"><button class="btn btn-light">Show</button></form>
    <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Meter</th><th class="text-end">Purchases</th><th class="text-end">Units bought</th><th class="text-end">Amount</th><th class="text-end">Cost per unit</th><th class="text-end">Units to date</th></tr></thead>
        <tbody>@forelse ($summary as $s)<tr><td>{{ $s['meter']->meter_name }} <span class="small text-soft">{{ $s['meter']->meter_no }} · {{ $s['meter']->phase }}</span></td><td class="text-end">{{ $s['purchases'] }}</td>
            <td class="text-end">{{ Money::qty($s['units']) }}</td><td class="text-end">{{ Money::biz($s['amount']) }}</td><td class="text-end">{{ $s['cost_per_unit'] !== null ? Money::biz($s['cost_per_unit'], 2) : '—' }}</td><td class="text-end">{{ Money::qty(LegacyMoney::parse($s['meter']->accumulative_units)) }}</td></tr>
        @empty<tr><td colspan="6" class="text-center text-soft py-3">No meters yet.</td></tr>@endforelse</tbody>
    </table></div>
</div></div>
<div class="row g-gs">
    <div class="col-lg-8"><div class="card"><div class="card-body"><h6 class="card-title">Token purchases</h6><div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>Date</th><th>Meter</th><th>Token</th><th class="text-end">Units</th><th class="text-end">Amount</th><th>Status</th><th></th></tr></thead>
        <tbody>@forelse ($purchases as $p)<tr><td>{{ $p->purchased_at?->format('d M Y') ?? $p->created_at?->format('d M Y') }}</td><td>{{ $p->meter_no }}</td><td class="small">{{ $p->token ?? '—' }}</td>
            <td class="text-end">{{ Money::qty(LegacyMoney::parse($p->unit)) }}</td><td class="text-end">{{ Money::biz(LegacyMoney::parse($p->amount)) }}</td><td>@include('operations.partials.status', ['status' => $p->status])</td>
            <td>@if ($p->status !== 'Reversed') @can('expenses.delete')<form method="POST" action="{{ route('ops.electricity.tokens.reverse', $p->id) }}" data-confirm="Reverse this token purchase and its expense?" data-confirm-reason="Reason">@csrf<button class="btn btn-link btn-sm p-0 text-danger">Reverse</button></form>@endcan @endif</td></tr>
        @empty<tr><td colspan="7" class="text-center text-soft py-3">No purchases yet.</td></tr>@endforelse</tbody>
    </table></div></div></div></div>
    @can('expenses.create')
    <div class="col-lg-4">
        <div class="card mb-3"><div class="card-body"><h6 class="card-title">Record a token purchase</h6>
            <form method="POST" action="{{ route('ops.electricity.tokens.store') }}">@csrf
                <div class="mb-2"><select name="electricity_id" class="form-select" required aria-label="Meter"><option value="">Choose meter</option>@foreach ($meters->where('status', 'Active') as $mtr)<option value="{{ $mtr->id }}">{{ $mtr->meter_name }} · {{ $mtr->meter_no }}</option>@endforeach</select></div>
                <div class="row g-2 mb-2"><div class="col-6"><input name="amount" type="number" step="any" min="0" class="form-control" placeholder="Amount paid" required aria-label="Amount"></div><div class="col-6"><input name="units" type="number" step="any" min="0" class="form-control" placeholder="Units (kWh)" required aria-label="Units"></div></div>
                <div class="row g-2 mb-2"><div class="col-6"><input name="token" class="form-control" placeholder="Token number" maxlength="60" aria-label="Token"></div><div class="col-6"><input name="purchased_at" type="date" class="form-control" value="{{ now()->toDateString() }}" aria-label="Date"></div></div>
                <div class="row g-0 mb-3">@include('operations.partials.account-select', ['wrapperClass' => 'col-12', 'accounts' => $accounts])</div>
                <button class="btn btn-primary w-100">Save</button>
            </form></div></div>
        <div class="card"><div class="card-body"><h6 class="card-title">Add meter</h6>
            <form method="POST" action="{{ route('ops.electricity.meters.store') }}">@csrf
                <div class="mb-2"><input name="meter_name" class="form-control" placeholder="Name (e.g. Shop)" required maxlength="200" aria-label="Meter name"></div>
                <div class="mb-2"><input name="meter_no" class="form-control" placeholder="Meter number" required maxlength="100" aria-label="Meter number"></div>
                <div class="mb-3"><select name="phase" class="form-select" aria-label="Phase"><option>Single Phase</option><option>Three Phase</option></select></div>
                <button class="btn btn-light w-100">Add meter</button>
            </form></div></div>
    </div>
    @endcan
</div>
@endsection
