@extends('layouts.business')
@php
    $labels = \App\Support\DocLabels::all();
    $type = $doc->doc_type;
    $m = fn ($v) => number_format((float) $v, 2);
    $canIssueTypes = \App\Services\Documents\DocumentService::DRAFT_TYPES;
    $relLabel = ['converted' => 'Converted', 'duplicated' => 'Copied', 'credit_note' => 'Credit note', 'receipt' => 'Receipt', 'delivery_note' => 'Delivery note'];
    $isSaleDoc = in_array($type, ['invoice', 'sales_receipt'], true) && $doc->isIssued() && $sale && ! in_array($sale->status, ['Cancelled', 'Rejected'], true);
@endphp
@section('title', $labels[$type].' '.$doc->displayNumber())
@section('subtitle')
    {{ $doc->party->name ?? ($type === 'sales_receipt' ? __('Walk-in customer') : '') }}{{ $doc->party ? ' · ' : '' }}{{ \App\Support\Prefs::date($doc->issue_date) }}
    · @include('documents.partials.badge', ['doc' => $doc, 'state' => $state])
    @if ($doc->transid) · <a href="{{ route('ops.sales.show', $doc->transid) }}">{{ __('Sale #') }}{{ $doc->transid }}</a>@endif
@endsection
@section('actions')
<div class="d-flex flex-wrap gap-2">
    @if ($doc->isDraft())
        @can('documents.create')@if (in_array($type, $canIssueTypes, true))<a href="{{ route('documents.edit', $doc->id) }}" class="btn btn-light"><em class="icon ni ni-edit"></em><span>{{ __('Edit') }}</span></a>@endif @endcan
        @can('documents.issue')@if (in_array($type, $canIssueTypes, true))
            <form method="POST" action="{{ route('documents.issue', $doc->id) }}" data-confirm="{{ $type === 'invoice' ? __('Issue this invoice? The sale is recorded (stock goes out, the customer owes the total) and the invoice can no longer be edited.') : ($type === 'credit_note' ? __('Issue this credit note? The credit is posted to the customer\'s account and cannot be edited.') : __('Issue this document? It gets its number and can no longer be edited.')) }}">@csrf
                <button class="btn btn-primary"><em class="icon ni ni-check-circle"></em><span>{{ __('Issue') }} {{ strtolower($labels[$type]) }}</span></button></form>
        @endif @endcan
    @endif
    <div class="btn-group">
        <a href="{{ route('documents.pdf', [$doc->id, 'download' => 1]) }}" class="btn btn-light"><em class="icon ni ni-download"></em><span>{{ __('PDF') }}</span></a>
        <button type="button" class="btn btn-light dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('More PDF options') }}"></button>
        <div class="dropdown-menu dropdown-menu-end"><ul class="link-list-opt no-bdr">
            @foreach ($templates as $tp)<li><a href="{{ route('documents.pdf', [$doc->id, 'template' => $tp->id]) }}" target="_blank" rel="noopener"><span>{{ $tp->name }}</span></a></li>@endforeach
        </ul></div>
    </div>
    <a href="{{ route('documents.preview', [$doc->id, 'print' => 1, 'template' => request('template')]) }}" target="_blank" rel="noopener" class="btn btn-light" id="printBtn"><em class="icon ni ni-printer"></em><span>{{ __('Print') }}</span></a>
    @if (! $doc->isDraft() && ! $doc->isVoid())
        @can('documents.send')
            <button type="button" class="btn btn-light" data-bs-toggle="modal" data-bs-target="#emailModal"><em class="icon ni ni-mail"></em><span>{{ __('Email') }}</span></button>
            <form method="POST" action="{{ route('documents.share', $doc->id) }}" target="_blank">@csrf<input type="hidden" name="channel" value="whatsapp">
                <button class="btn btn-light"><em class="icon ni ni-whatsapp"></em><span>{{ __('WhatsApp') }}</span></button></form>
        @endcan
    @endif
    <div class="dropdown">
        <button type="button" class="btn btn-light btn-icon dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('More actions') }}"><em class="icon ni ni-more-h"></em></button>
        <div class="dropdown-menu dropdown-menu-end"><ul class="link-list-opt no-bdr">
            @can('documents.create')
                @if (in_array($type, \App\Services\Documents\DocumentService::DUPLICABLE, true))
                    <li><form method="POST" action="{{ route('documents.duplicate', $doc->id) }}">@csrf<button class="dropdown-item"><em class="icon ni ni-copy"></em><span>{{ __('Duplicate') }}</span></button></form></li>
                @endif
                @if (in_array($doc->status, ['issued', 'converted'], true))
                    @foreach ((array) config('documents.types.'.$type.'.convert') as $target)
                        <li><form method="POST" action="{{ route('documents.convert', $doc->id) }}">@csrf<input type="hidden" name="target" value="{{ $target }}"><button class="dropdown-item"><em class="icon ni ni-swap"></em><span>{{ __('Convert to') }} {{ strtolower($labels[$target]) }}</span></button></form></li>
                    @endforeach
                @endif
                @if ($isSaleDoc && $sale->category !== 'Return')
                    <li><a class="dropdown-item" href="{{ route('documents.create', ['credit_note', 'sale' => $doc->transid]) }}"><em class="icon ni ni-file-minus"></em><span>{{ __('Credit note') }}</span></a></li>
                    @if ($type === 'invoice' && $undelivered > 0)<li><a class="dropdown-item" href="{{ route('documents.create', ['delivery_note', 'sale' => $doc->transid]) }}"><em class="icon ni ni-truck"></em><span>{{ __('Delivery note') }}</span></a></li>@endif
                @endif
            @endcan
            @can('documents.send')@if (! $doc->isDraft() && ! $doc->isVoid())
                <li><form method="POST" action="{{ route('documents.share', $doc->id) }}">@csrf<input type="hidden" name="channel" value="link"><button class="dropdown-item"><em class="icon ni ni-link"></em><span>{{ __('Create secure link') }}</span></button></form></li>
            @endif @endcan
            @if ($doc->isDraft())
                @can('documents.create')<li><form method="POST" action="{{ route('documents.void', $doc->id) }}" data-confirm="{{ __('Cancel this draft?') }}" data-confirm-reason="{{ __('Reason') }}">@csrf<button class="dropdown-item text-danger"><em class="icon ni ni-trash"></em><span>{{ __('Cancel draft') }}</span></button></form></li>@endcan
            @elseif (! $doc->isVoid())
                @can('documents.void')<li><form method="POST" action="{{ route('documents.void', $doc->id) }}" data-confirm="{{ in_array($type, ['invoice', 'sales_receipt'], true) ? __('Void this document? The sale is cancelled: stock comes back and payments are reversed. The document stays on record as VOID.') : ($type === 'payment_receipt' ? __('Void this receipt? The payment is reversed and the invoice balance goes back up.') : ($type === 'credit_note' ? __('Void this credit note? The credit is withdrawn from the customer\'s account.') : __('Void this document? It stays on record marked VOID.'))) }}" data-confirm-reason="{{ __('Reason for voiding') }}">@csrf<button class="dropdown-item text-danger"><em class="icon ni ni-na"></em><span>{{ __('Void') }}</span></button></form></li>@endcan
            @endif
        </ul></div>
    </div>
</div>
@endsection
@section('content')
@if (session('share_link'))
    <div class="alert alert-info d-flex flex-wrap gap-2 align-items-center"><span class="text-break flex-grow-1"><strong>{{ __('Secure link:') }}</strong> <span id="shareLink">{{ session('share_link') }}</span></span>
        <button type="button" class="btn btn-sm btn-light" onclick="navigator.clipboard && navigator.clipboard.writeText(document.getElementById('shareLink').textContent)">{{ __('Copy') }}</button></div>
@endif
@if ($doc->isVoid() && $doc->cancel_reason)<div class="alert alert-danger"><strong>{{ ucfirst($doc->status) }}</strong> {{ \App\Support\Prefs::datetime($doc->cancelled_at) }} — {{ $doc->cancel_reason }}</div>@endif
@if ($state && $state['awaiting_approval'])<div class="alert alert-warning">{{ __('The sale of this invoice is held for approval.') }} @can('sales.approve')<a href="{{ route('ops.sales.approvals') }}">{{ __('Review approvals') }}</a>@endcan</div>@endif
@if ($doc->isExpired())<div class="alert alert-warning">{{ __('This quotation expired on') }} {{ \App\Support\Prefs::date($doc->valid_until) }}{{ __('. You can still convert it, or duplicate it with new prices.') }}</div>@endif

<div class="row g-gs">
    <div class="col-xl-8">
        <div class="card card-bordered">
            <div class="card-body p-2 d-flex flex-wrap gap-2 align-items-center justify-content-between">
                <span class="small text-soft ps-2">{{ __('Preview ·') }} {{ $template->name }}{{ $doc->isDraft() ? ' · numbers and the QR code are added when issued' : '' }}</span>
                <form method="GET" class="d-flex gap-2"><label for="tplPick" class="visually-hidden">{{ __('Template') }}</label>
                    <select id="tplPick" name="template" class="form-select form-select-sm" onchange="this.form.submit()">@foreach ($templates as $tp)<option value="{{ $tp->id }}" @selected((string) request('template', $template->id) === (string) $tp->id)>{{ $tp->name }}</option>@endforeach</select></form>
            </div>
            <iframe src="{{ route('documents.preview', [$doc->id, 'template' => request('template')]) }}" title="{{ __('Document preview') }}" style="width: 100%; height: 980px; border: 0; background: #e9ecf1;" loading="lazy"></iframe>
        </div>
    </div>
    <div class="col-xl-4">
        @if ($state && in_array($type, ['invoice', 'sales_receipt'], true) && ! $doc->isVoid())
        <div class="card card-bordered mb-3"><div class="card-body">
            <h6 class="card-title">{{ __('Payment') }}</h6>
            <div class="d-flex justify-content-between"><span>{{ __('Total') }}</span><strong>{{ $doc->currency }} {{ $m($state['total']) }}</strong></div>
            <div class="d-flex justify-content-between"><span>{{ __('Paid') }}</span><span>{{ $m($state['paid']) }}</span></div>
            <div class="d-flex justify-content-between fw-bold {{ $state['state'] === 'overdue' ? 'text-danger' : '' }}"><span>{{ __('Balance') }}</span><span>{{ $m($state['balance']) }}</span></div>
            @if ($doc->due_date)<div class="small text-soft mt-1">{{ __('Due') }} {{ \App\Support\Prefs::date($doc->due_date) }}</div>@endif
            @can('receivables.manage')@if ($state['balance'] > 0.009 && ! $state['awaiting_approval'])
                <hr><form method="POST" action="{{ route('documents.payment', $doc->id) }}">@csrf
                    <div class="row g-2">
                        <div class="col-6"><label class="form-label small" for="pay_amount">{{ __('Amount') }}</label><input id="pay_amount" type="number" step="any" min="0.01" max="{{ $state['balance'] }}" name="amount" class="form-control form-control-sm" value="{{ old('amount', $state['balance']) }}" required></div>
                        <div class="col-6"><label class="form-label small" for="pay_method">{{ __('Method') }}</label><select id="pay_method" name="method" class="form-select form-select-sm">@foreach ($methods as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                        <div class="col-6"><label class="form-label small" for="pay_ref">{{ __('Reference') }}</label><input id="pay_ref" name="reference" maxlength="100" class="form-control form-control-sm" placeholder="{{ __('e.g. M-Pesa code') }}"></div>
                        <div class="col-6"><label class="form-label small" for="pay_date">{{ __('Date') }}</label><input id="pay_date" type="date" name="paid_at" max="{{ now()->toDateString() }}" class="form-control form-control-sm" value="{{ now()->toDateString() }}"></div>
                        @include('operations.partials.account-select', ['label' => __('Into account'), 'wrapperClass' => 'col-12'])
                    </div>
                    <button class="btn btn-primary btn-sm w-100 mt-1">{{ __('Record payment & issue receipt') }}</button>
                </form>
            @endif @endcan
        </div></div>
        @endif

        @if ($type === 'credit_note' && $state)
        <div class="card card-bordered mb-3"><div class="card-body">
            <h6 class="card-title">{{ __('Credit') }}</h6>
            <div class="d-flex justify-content-between"><span>{{ __('Credit note total') }}</span><strong>{{ $m($state['total']) }}</strong></div>
            <div class="d-flex justify-content-between"><span>{{ __('Applied to invoices / refunded') }}</span><span>{{ $m($state['paid']) }}</span></div>
            <div class="d-flex justify-content-between fw-bold"><span>{{ __('Unused customer credit') }}</span><span>{{ $m($state['balance']) }}</span></div>
        </div></div>
        @endif

        @if ($type === 'delivery_note' && $doc->status === 'issued')
        @can('documents.issue')
        <div class="card card-bordered mb-3"><div class="card-body">
            <h6 class="card-title">{{ __('Confirm delivery') }}</h6>
            <form method="POST" action="{{ route('documents.delivered', $doc->id) }}">@csrf
                <label class="form-label small" for="received_by">{{ __('Received by (name)') }}</label><input id="received_by" name="received_by" maxlength="150" class="form-control form-control-sm mb-2" required>
                <button class="btn btn-primary btn-sm">{{ __('Mark as delivered') }}</button></form>
        </div></div>
        @endcan
        @elseif ($type === 'delivery_note' && $doc->received_by)
            <div class="alert alert-success">{{ __('Delivered') }} {{ \App\Support\Prefs::datetime($doc->delivered_at) }} {{ __('· received by') }} {{ $doc->received_by }}</div>
        @endif

        @if ($allocations->isNotEmpty())
        <div class="card card-bordered mb-3"><div class="card-body">
            <h6 class="card-title">{{ __('Payments on this receipt') }}</h6>
            @foreach ($allocations as $a)
                <div class="d-flex justify-content-between small border-bottom py-1"><span>{{ $a->payment->receipt_no ?? '' }} · <a href="{{ route('ops.sales.show', $a->transid) }}">#{{ $a->transid }}</a> @include('operations.partials.status', ['status' => $a->payment->status ?? 'active'])</span><span>{{ $m($a->amount) }}</span></div>
            @endforeach
        </div></div>
        @endif

        @if ($relations->isNotEmpty())
        <div class="card card-bordered mb-3"><div class="card-body">
            <h6 class="card-title">{{ __('Related documents') }}</h6>
            @foreach ($relations as $r)
                <div class="d-flex justify-content-between small py-1 border-bottom">
                    <span>{{ $r['dir'] === 'from' ? ($r['relation'] === 'converted' ? __('Converted from') : ($r['relation'] === 'duplicated' ? __('Copy of') : __('For'))) : ($relLabel[$r['relation']] ?? $r['relation']) }}:
                        <a href="{{ route('documents.show', $r['doc']->id) }}">{{ $labels[$r['doc']->doc_type] }} {{ $r['doc']->displayNumber() }}</a></span>
                    @include('documents.partials.badge', ['doc' => $r['doc'], 'state' => null])
                </div>
            @endforeach
        </div></div>
        @endif

        <div class="card card-bordered mb-3"><div class="card-body">
            <h6 class="card-title">{{ __('History') }}</h6>
            <ul class="list-unstyled small mb-0">
                @foreach ($events as $e)
                    <li class="py-1 border-bottom"><strong>{{ ucfirst(str_replace('_', ' ', $e->event)) }}</strong>@if ($e->from_status !== $e->to_status && $e->to_status) <span class="text-soft">({{ $e->from_status ?? 'new' }} → {{ $e->to_status }})</span>@endif
                        <div class="text-soft">{{ \App\Support\Prefs::datetime($e->created_at) }} · {{ $e->user->name ?? __('System') }}@if (! empty($e->meta['reason'])) · {{ $e->meta['reason'] }}@endif @if (! empty($e->meta['to']) && is_string($e->meta['to'])) · {{ $e->meta['to'] }}@endif</div></li>
                @endforeach
            </ul>
            @if ($deliveries->isNotEmpty())
                <h6 class="card-title mt-3">{{ __('Sent & downloaded') }}</h6>
                <ul class="list-unstyled small mb-0">
                    @foreach ($deliveries as $dl)
                        <li class="py-1 border-bottom">{{ ucfirst($dl->channel) }}@if ($dl->recipient) · {{ $dl->recipient }}@endif @if ($dl->status !== 'sent')<span class="badge text-bg-danger-soft">{{ __((string) $dl->status) }}</span>@endif
                            <div class="text-soft">{{ \App\Support\Prefs::datetime($dl->created_at) }} · {{ $dl->user->name ?? __('Public link') }}@if ($dl->link_expires_at) {{ __('· link valid until') }} {{ \App\Support\Prefs::date($dl->link_expires_at) }}@endif</div></li>
                    @endforeach
                </ul>
            @endif
            @if ($doc->content_hash)<p class="small text-soft mt-3 mb-0 text-break">{{ __('Content fingerprint (SHA-256):') }} {{ substr($doc->content_hash, 0, 16) }}… · <a href="{{ route('documents.public.verify', $doc->public_token) }}" target="_blank" rel="noopener">{{ __('verification page') }}</a></p>@endif
        </div></div>
    </div>
</div>

@can('documents.send')
@if (! $doc->isDraft() && ! $doc->isVoid())
<div class="modal fade" id="emailModal" tabindex="-1" aria-labelledby="emailTitle" aria-hidden="true"><div class="modal-dialog"><div class="modal-content">
    <form method="POST" action="{{ route('documents.email', $doc->id) }}">@csrf
        <div class="modal-header"><h5 class="modal-title" id="emailTitle">{{ __('Email') }} {{ strtolower($labels[$type]) }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button></div>
        <div class="modal-body">
            <label class="form-label" for="em_to">{{ __('To') }}</label><input id="em_to" type="email" name="to" class="form-control mb-2" value="{{ old('to', $doc->party->email ?? '') }}" required>
            <label class="form-label" for="em_cc">{{ __('Cc') }} <span class="text-soft small">{{ __('(optional)') }}</span></label><input id="em_cc" type="email" name="cc" class="form-control mb-2" value="{{ old('cc') }}">
            <label class="form-label" for="em_subject">{{ __('Subject') }}</label><input id="em_subject" name="subject" maxlength="200" class="form-control mb-2" value="{{ old('subject', $labels[$type].' '.$doc->displayNumber()) }}" required>
            <label class="form-label" for="em_msg">{{ __('Message') }}</label><textarea id="em_msg" name="message" rows="5" maxlength="3000" class="form-control">{{ old('message', $shareText."\n\nPlease find the document attached.") }}</textarea>
            <div class="form-check mt-2"><input type="hidden" name="attach" value="0"><input class="form-check-input" type="checkbox" name="attach" value="1" id="em_attach" checked><label class="form-check-label" for="em_attach">{{ __('Attach the PDF (a secure download link is always included)') }}</label></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button><button class="btn btn-primary">{{ __('Send') }}</button></div>
    </form>
</div></div></div>
@endif
@endcan
@endsection
@push('scripts')
<script>
document.getElementById('printBtn') && document.getElementById('printBtn').addEventListener('click', function () {
    fetch(@json(route('documents.printed', $doc->id)), { method: 'POST', headers: { 'X-CSRF-TOKEN': @json(csrf_token()) } }).catch(function () {});
});
</script>
@endpush
