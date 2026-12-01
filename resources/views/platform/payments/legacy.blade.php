@extends('platform.layouts.app')
@section('title', __('Legacy subscription payments'))
@section('subtitle', __('Read-only records from the original subscription_payment table (kept unchanged)'))
@section('actions')<a href="{{ route('platform.payments.index') }}" class="btn btn-light">{{ __('Back to payments') }}</a>@endsection

@section('content')
<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5"><label class="form-label small" for="q">{{ __('Search') }}</label><input type="search" id="q" name="q" class="form-control" value="{{ request('q') }}" placeholder="{{ __('Invoice no, control no or pay no') }}"></div>
            <div class="col-md-3"><label class="form-label small" for="paid">{{ __('Paid') }}</label><select id="paid" name="paid" class="form-select"><option value="">{{ __('Any') }}</option><option @selected(request('paid')==='Yes')>{{ __('Yes') }}</option><option @selected(request('paid')==='No')>{{ __('No') }}</option></select></div>
            <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">{{ __('Filter') }}</button></div>
            <div class="col-md-2 small text-md-end">{{ __('Total marked paid') }}<br><strong>{{ __('TZS') }} {{ \App\Support\Prefs::number($totalPaid, 2) }}</strong></div>
        </form>
    </div>
    @if ($records->isEmpty())
        @include('platform.partials.empty', ['icon' => 'ni-archive', 'title' => __('No legacy payment records')])
    @else
    <div class="table-responsive"><table class="table mb-0 small">
        <thead class="table-light"><tr><th>#</th><th>{{ __('User') }}</th><th>{{ __('Invoice no') }}</th><th>{{ __('Control no') }}</th><th>{{ __('Pay no') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Period') }}</th><th>{{ __('Method') }}</th><th>{{ __('Paid') }}</th><th>{{ __('Receipt') }}</th><th>{{ __('Status') }}</th><th>{{ __('Expiry') }}</th><th>{{ __('Created') }}</th></tr></thead>
        <tbody>
        @foreach ($records as $r)
            <tr>
                <td>{{ $r->id }}</td><td>@if($r->user)<a href="{{ route('platform.users.show', $r->user) }}">{{ $r->user->name }}</a>@else #{{ $r->userid }} @endif</td>
                <td>{{ $r->invoiceno }}</td><td>{{ $r->controlno }}</td><td>{{ $r->payno }}</td><td>{{ \App\Support\Prefs::number((float) $r->amount) }}</td>
                <td>{{ $r->period }}</td><td>{{ $r->paymethod }}</td><td>{{ $r->paid }}</td><td>{{ $r->receipt }}</td><td>{{ __((string) $r->status) }}</td><td>{{ $r->expcreated_at }}</td><td>{{ $r->created_at }}</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <div class="card-body">{{ $records->links() }}</div>
    @endif
</div>
@endsection
