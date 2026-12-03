@extends('platform.layouts.app')
@section('title', __('Payment statements'))
@section('subtitle', __('Check recorded subscription payments against your M-Pesa, mobile money and bank statements'))
@section('actions')
    <a href="{{ route('platform.payments.index') }}" class="btn btn-light"><em class="icon ni ni-arrow-left"></em><span>{{ __('Payments') }}</span></a>
@endsection

@section('content')
<div class="row g-gs">
    @if ($canVerify)
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-body">
            <h6 class="mb-1">{{ __('Upload a statement') }}</h6>
            <p class="small text-soft">{{ __('Export the statement from the provider (M-Pesa, bank…) as CSV. Each incoming line is matched to a recorded payment by its transaction reference, and the amounts are compared. Nothing is verified until you confirm.') }}</p>
            <form method="POST" action="{{ route('platform.payments.statements.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="mb-3"><label class="form-label" for="provider">{{ __('Provider') }}</label>
                    <select id="provider" name="provider" class="form-select" required>@foreach (config('platform.payment_providers') as $k => $l)<option value="{{ $k }}" @selected(old('provider', 'mpesa') === $k)>{{ __($l) }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label" for="file">{{ __('Statement file (CSV, max 2 MB)') }}</label>
                    <input id="file" name="file" type="file" accept=".csv,.txt,text/csv" class="form-control" required>
                    @error('file')<div class="text-danger small mt-1">{{ $message }}</div>@enderror</div>
                <button class="btn btn-primary w-100" type="submit"><em class="icon ni ni-upload"></em><span>{{ __('Upload and match') }}</span></button>
            </form>
            <hr>
            <p class="small mb-1"><b>{{ __('Columns') }}</b>: <code>reference</code>, <code>amount</code> {{ __('(required)') }}; <code>date</code>, <code>payer</code>, <code>phone</code>, <code>description</code> {{ __('(optional)') }}.</p>
            <p class="small text-soft mb-2">{{ __('Common statement headings such as "Receipt No.", "Completion Time", "Paid In" and "Details" are recognised, and title lines above the header are skipped. Withdrawals and rows with no amount are left out.') }}</p>
            <a href="{{ route('platform.payments.statements.template') }}" class="btn btn-sm btn-light"><em class="icon ni ni-download"></em><span>{{ __('Download CSV template') }}</span></a>
        </div></div>
    </div>
    @endif
    <div class="{{ $canVerify ? 'col-lg-8' : 'col-12' }}">
        <div class="card h-100">
            @if ($statements->isEmpty())
                @include('platform.partials.empty', ['icon' => 'ni-file-text', 'title' => __('No statements uploaded yet'), 'text' => __('Upload a provider statement to reconcile recorded payments.')])
            @else
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead><tr><th>#</th><th>{{ __('Provider') }}</th><th>{{ __('Period') }}</th><th class="text-end">{{ __('Lines') }}</th><th class="text-end">{{ __('Total (TZS)') }}</th><th>{{ __('Status') }}</th><th>{{ __('Uploaded') }}</th></tr></thead>
                    <tbody>
                    @foreach ($statements as $s)
                        <tr>
                            <td><a href="{{ route('platform.payments.statements.show', $s) }}">#{{ $s->id }}</a><div class="small text-soft text-truncate" style="max-width:180px">{{ $s->filename }}</div></td>
                            <td>{{ $s->providerLabel() }}</td>
                            <td class="small">{{ $s->period_from ? \App\Support\Prefs::date($s->period_from).' – '.\App\Support\Prefs::date($s->period_to) : '—' }}</td>
                            <td class="text-end">{{ $s->line_count }}</td>
                            <td class="text-end">{{ \App\Support\Prefs::number((float) $s->total_amount) }}</td>
                            <td>@if ($s->confirmed_at)<span class="badge text-bg-success-soft">{{ __('Confirmed') }}</span>@else<span class="badge text-bg-warning-soft">{{ __('Not confirmed') }}</span>@endif</td>
                            <td class="small">{{ \App\Support\Prefs::datetime($s->created_at) }}<div class="text-soft">{{ $s->uploader?->name }}</div></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-body">{{ $statements->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
