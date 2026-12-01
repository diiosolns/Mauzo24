@extends('layouts.business')
@section('title', __('Documents'))
@section('subtitle', __('Quotations, invoices, receipts, credit notes, delivery notes, statements and purchase orders.'))
@section('actions')
    <ul class="d-flex flex-wrap gap g-2">
        @can('documents.settings')<li><a href="{{ route('documents.settings.edit') }}" class="btn btn-light"><em class="icon ni ni-setting"></em><span>{{ __('Document settings') }}</span></a></li>@endcan
        @can('documents.create')
            @can('receivables.manage')<li><button type="button" class="btn btn-light" data-bs-toggle="modal" data-bs-target="#statementModal"><em class="icon ni ni-file-text"></em><span>{{ __('Statement') }}</span></button></li>@endcan
            <li class="dropdown">
                <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><em class="icon ni ni-plus"></em><span>{{ __('New document') }}</span></button>
                <div class="dropdown-menu dropdown-menu-end">
                    <ul class="link-list-opt no-bdr">
                        <li><a href="{{ route('documents.create', 'quotation') }}"><span>{{ __('Quotation') }}</span></a></li>
                        <li><a href="{{ route('documents.create', 'proforma') }}"><span>{{ __('Proforma invoice') }}</span></a></li>
                        <li><a href="{{ route('documents.create', 'invoice') }}"><span>{{ __('Invoice') }}</span></a></li>
                    </ul>
                    <div class="px-3 pb-2 small text-soft">{{ __('Credit notes, delivery notes and receipts start from an invoice or sale.') }}</div>
                </div>
            </li>
        @endcan
    </ul>
@endsection
@section('content')
@php $labels = config('documents.labels.en'); @endphp
<ul class="nav nav-tabs mb-3 flex-nowrap overflow-auto" role="tablist">
    <li class="nav-item"><a class="nav-link {{ ! $type ? 'active' : '' }}" href="{{ route('documents.index', request()->except(['type', 'page'])) }}">{{ __('All') }} <span class="badge text-bg-light">{{ $counts->sum() }}</span></a></li>
    @foreach ($types as $tp)
        <li class="nav-item"><a class="nav-link text-nowrap {{ $type === $tp ? 'active' : '' }}" href="{{ route('documents.index', ['type' => $tp] + request()->except(['type', 'page'])) }}">{{ $labels[$tp] }} <span class="badge text-bg-light">{{ $counts[$tp] ?? 0 }}</span></a></li>
    @endforeach
</ul>

<form method="GET" class="card card-bordered mb-3"><div class="card-body py-3">
    @if ($type)<input type="hidden" name="type" value="{{ $type }}">@endif
    <div class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label small" for="q">{{ __('Search') }}</label><input id="q" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Number, reference, customer') }}"></div>
        <div class="col-md-2"><label class="form-label small" for="status">{{ __('Status') }}</label>
            <select id="status" name="status" class="form-select"><option value="">{{ __('Any') }}</option>@foreach (config('documents.statuses') as $k => $s)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $s['label'] }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label small" for="party">{{ __('Customer / supplier') }}</label>
            <select id="party" name="party" class="form-select"><option value="">{{ __('Any') }}</option>@foreach ($customers as $c)<option value="{{ $c->id }}" @selected((string) request('party') === (string) $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><label class="form-label small" for="from">{{ __('From') }}</label><input id="from" type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div class="col-6 col-md-2"><label class="form-label small" for="to">{{ __('To') }}</label><input id="to" type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        <div class="col-12 d-flex gap-2"><button class="btn btn-primary btn-sm">{{ __('Filter') }}</button>@if (request()->hasAny(['q', 'status', 'party', 'from', 'to']))<a href="{{ route('documents.index', $type ? ['type' => $type] : []) }}" class="btn btn-light btn-sm">{{ __('Clear') }}</a>@endif</div>
    </div>
</div></form>

<div class="card card-bordered">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Type') }}</th><th>{{ __('Customer / supplier') }}</th><th>{{ __('Date') }}</th><th class="text-end">{{ __('Total') }}</th><th class="text-end">{{ __('Balance') }}</th><th>{{ __('Status') }}</th></tr></thead>
            <tbody>
            @forelse ($documents as $d)
                @php $st = $states[$d->id] ?? null; @endphp
                <tr>
                    <td><a href="{{ route('documents.show', $d->id) }}" class="fw-bold">{{ $d->displayNumber() }}</a>@if ($d->reference)<div class="small text-soft">{{ __('Ref') }} {{ $d->reference }}</div>@endif</td>
                    <td class="text-nowrap">{{ $labels[$d->doc_type] ?? $d->doc_type }}</td>
                    <td>{{ $d->party->name ?? ($d->doc_type === 'sales_receipt' ? __('Walk-in customer') : '—') }}</td>
                    <td class="text-nowrap">{{ \App\Support\Prefs::date($d->issue_date) }}@if ($d->due_date && $d->doc_type === 'invoice')<div class="small text-soft">{{ __('Due') }} {{ \App\Support\Prefs::date($d->due_date) }}</div>@endif</td>
                    <td class="text-end text-nowrap">{{ config('documents.types.'.$d->doc_type.'.priced') ? $d->currency.' '.\App\Support\Prefs::number($d->total, 2) : '—' }}</td>
                    <td class="text-end text-nowrap">{{ $st && $d->doc_type !== 'credit_note' && ! $d->isVoid() ? \App\Support\Prefs::number($st['balance'], 2) : '' }}</td>
                    <td class="text-nowrap">@include('documents.partials.badge', ['doc' => $d, 'state' => $st])</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-soft py-5">{{ __('No documents yet.') }}@can('documents.create') {{ __('Create a quotation or invoice with') }} <strong>{{ __('New document') }}</strong>{{ __(', or open a sale and choose') }} <strong>{{ __('Invoice / receipt') }}</strong>.@endcan</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($documents->hasPages())<div class="card-inner">{{ $documents->links() }}</div>@endif
</div>

@can('receivables.manage')
<div class="modal fade" id="statementModal" tabindex="-1" aria-labelledby="statementTitle" aria-hidden="true"><div class="modal-dialog"><div class="modal-content">
    <form method="POST" action="{{ route('documents.statement') }}">@csrf
        <div class="modal-header"><h5 class="modal-title" id="statementTitle">{{ __('Customer statement') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button></div>
        <div class="modal-body">
            <label class="form-label" for="st_customer">{{ __('Customer') }}</label>
            <select id="st_customer" name="customer_id" class="form-select mb-3" required><option value="">{{ __('Choose…') }}</option>@foreach ($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
            <div class="row g-2"><div class="col-6"><label class="form-label" for="st_from">{{ __('From') }}</label><input id="st_from" type="date" name="from" class="form-control" value="{{ now()->subMonths(3)->startOfMonth()->toDateString() }}" required></div>
                <div class="col-6"><label class="form-label" for="st_to">{{ __('To') }}</label><input id="st_to" type="date" name="to" class="form-control" value="{{ now()->toDateString() }}" required></div></div>
            <p class="form-note mt-2">{{ __('The statement is issued with a number and frozen as of today; issue a new one for a later date.') }}</p>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button><button class="btn btn-primary">{{ __('Issue statement') }}</button></div>
    </form>
</div></div></div>
@endcan
@endsection
