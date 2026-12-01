@extends('layouts.business')
@section('title', __('Document settings'))
@section('subtitle', __('What every quotation, invoice, receipt and statement shows. Issued documents keep what they were issued with.'))
@section('actions')<a href="{{ route('documents.index') }}" class="btn btn-light"><em class="icon ni ni-arrow-left"></em><span>{{ __('Documents') }}</span></a>@endsection
@section('content')
@php $labels = \App\Support\DocLabels::all(); @endphp
<div class="row g-gs">
    <div class="col-xl-8">
        <form method="POST" action="{{ route('documents.settings.update') }}">@csrf @method('PUT')
        <div class="card card-bordered mb-3"><div class="card-body">
            <h6 class="card-title">{{ __('Business details on documents') }}</h6>
            <p class="small text-soft">{{ __('Leave blank to use the business profile (') }}{{ $brand['name'] }}).</p>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label" for="business_name">{{ __('Business name') }}</label><input id="business_name" name="business_name" maxlength="200" class="form-control" value="{{ old('business_name', $s['documents.business_name']) }}" placeholder="{{ $brand['name'] }}"></div>
                <div class="col-md-6"><label class="form-label" for="address">{{ __('Address') }}</label><input id="address" name="address" maxlength="300" class="form-control" value="{{ old('address', $s['documents.address']) }}" placeholder="{{ __('e.g. Plot 12, Kariakoo, Dar es Salaam') }}"></div>
                <div class="col-md-6"><label class="form-label" for="phone">{{ __('Phone') }}</label><input id="phone" name="phone" maxlength="50" class="form-control" value="{{ old('phone', $s['documents.phone']) }}"></div>
                <div class="col-md-6"><label class="form-label" for="email">{{ __('Email') }}</label><input id="email" type="email" name="email" maxlength="200" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $s['documents.email']) }}">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-6"><label class="form-label" for="tin">{{ __('TIN (TRA)') }}</label><input id="tin" name="tin" maxlength="30" class="form-control @error('tin') is-invalid @enderror" value="{{ old('tin', $s['documents.tin']) }}" placeholder="123-456-789">@error('tin')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-6"><label class="form-label" for="vrn">{{ __('VRN (VAT registered businesses)') }}</label><input id="vrn" name="vrn" maxlength="30" class="form-control @error('vrn') is-invalid @enderror" value="{{ old('vrn', $s['documents.vrn']) }}">@error('vrn')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-note">{{ __('With a VRN and tax enabled, invoices are titled "Tax Invoice".') }}</div></div>
            </div>
        </div></div>

        <div class="card card-bordered mb-3"><div class="card-body">
            <h6 class="card-title">{{ __('How customers pay you') }}</h6>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label" for="bank_details">{{ __('Bank details') }}</label><textarea id="bank_details" name="bank_details" rows="3" maxlength="500" class="form-control" placeholder="{{ __('CRDB Bank · A/C 0150123456789 · Duka Ltd') }}">{{ old('bank_details', $s['documents.bank_details']) }}</textarea></div>
                <div class="col-md-6"><label class="form-label" for="mobile_money_details">{{ __('Mobile money') }}</label><textarea id="mobile_money_details" name="mobile_money_details" rows="3" maxlength="500" class="form-control" placeholder="{{ __('M-Pesa Lipa Namba 123456 · Tigo Pesa 0713 000 000') }}">{{ old('mobile_money_details', $s['documents.mobile_money_details']) }}</textarea></div>
            </div>
            <p class="form-note mt-2">{{ __('Shown on quotations, proforma invoices and invoices.') }}</p>
        </div></div>

        <div class="card card-bordered mb-3"><div class="card-body">
            <h6 class="card-title">{{ __('Defaults') }}</h6>
            <div class="row g-3">
                <div class="col-6 col-md-3"><label class="form-label" for="currency">{{ __('Currency') }}</label><select id="currency" name="currency" class="form-select">@foreach (config('documents.currencies') as $c)<option @selected(old('currency', $s['documents.currency']) === $c)>{{ $c }}</option>@endforeach</select></div>
                <div class="col-6 col-md-3"><label class="form-label" for="language">{{ __('Language') }}</label><select id="language" name="language" class="form-select">@foreach (config('documents.languages') as $k => $v)<option value="{{ $k }}" @selected(old('language', $s['documents.language']) === $k)>{{ $v }}</option>@endforeach</select></div>
                <div class="col-6 col-md-3"><label class="form-label" for="payment_terms_days">{{ __('Payment terms (days)') }}</label><input id="payment_terms_days" type="number" min="0" max="365" name="payment_terms_days" class="form-control" value="{{ old('payment_terms_days', $s['documents.payment_terms_days']) }}" required></div>
                <div class="col-6 col-md-3"><label class="form-label" for="quote_validity_days">{{ __('Quotes valid (days)') }}</label><input id="quote_validity_days" type="number" min="1" max="365" name="quote_validity_days" class="form-control" value="{{ old('quote_validity_days', $s['documents.quote_validity_days']) }}" required></div>
                <div class="col-md-6"><label class="form-label" for="template">{{ __('Template for A4 documents') }}</label><select id="template" name="template" class="form-select">@foreach ($templates as $tp)<option value="{{ $tp->code }}" @selected(old('template', $s['documents.template']) === $tp->code)>{{ $tp->name }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label" for="receipt_template">{{ __('Template for receipts') }}</label><select id="receipt_template" name="receipt_template" class="form-select">@foreach ($templates as $tp)<option value="{{ $tp->code }}" @selected(old('receipt_template', $s['documents.receipt_template']) === $tp->code)>{{ $tp->name }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label" for="signatory_name">{{ __('Authorised signatory') }}</label><input id="signatory_name" name="signatory_name" maxlength="100" class="form-control" value="{{ old('signatory_name', $s['documents.signatory_name']) }}"></div>
                <div class="col-md-6"><label class="form-label" for="signatory_title">{{ __('Title') }}</label><input id="signatory_title" name="signatory_title" maxlength="100" class="form-control" value="{{ old('signatory_title', $s['documents.signatory_title']) }}" placeholder="{{ __('Director') }}"></div>
                <div class="col-12"><label class="form-label" for="terms">{{ __('Default terms & conditions') }}</label><textarea id="terms" name="terms" rows="3" maxlength="3000" class="form-control">{{ old('terms', $s['documents.terms']) }}</textarea></div>
                <div class="col-md-8"><label class="form-label" for="footer">{{ __('Footer') }}</label><input id="footer" name="footer" maxlength="500" class="form-control" value="{{ old('footer', $s['documents.footer']) }}"></div>
                <div class="col-md-4"><label class="form-label" for="link_expiry_days">{{ __('Shared links valid (days)') }}</label><input id="link_expiry_days" type="number" min="1" max="90" name="link_expiry_days" class="form-control" value="{{ old('link_expiry_days', $s['documents.link_expiry_days']) }}" required></div>
            </div>
            <button class="btn btn-primary mt-3">{{ __('Save settings') }}</button>
        </div></div>
        </form>

        <form method="POST" action="{{ route('documents.settings.numbering') }}">@csrf @method('PUT')
        <div class="card card-bordered mb-3"><div class="card-body">
            <h6 class="card-title">{{ __('Numbering') }}</h6>
            <p class="small text-soft">{{ __('Numbers are given when a document is issued (drafts have none), so issued numbers have no gaps.') }} <code>{{ __('{YYYY}') }}</code> / <code>{{ __('{YY}') }}</code> {{ __('insert the year. A number that was already used is never given again. Purchase orders keep their purchase order number.') }}</p>
            @error('seq.*')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
            <div class="table-responsive"><table class="table table-sm align-middle">
                <thead><tr><th>{{ __('Document') }}</th><th>{{ __('Prefix') }}</th><th style="width: 90px;">{{ __('Digits') }}</th><th style="width: 120px;">{{ __('Next number') }}</th><th>{{ __('Restart yearly') }}</th><th>{{ __('Next') }}</th></tr></thead>
                <tbody>
                @foreach ($sequences as $type => $seq)
                    <tr><td>{{ $labels[$type] }}</td>
                        <td><input name="seq[{{ $type }}][prefix]" maxlength="30" class="form-control form-control-sm" value="{{ old('seq.'.$type.'.prefix', $seq->prefix) }}" aria-label="{{ __(':v1 prefix', ['v1' => $labels[$type]]) }}" required></td>
                        <td><input type="number" min="1" max="10" name="seq[{{ $type }}][padding]" class="form-control form-control-sm" value="{{ old('seq.'.$type.'.padding', $seq->padding) }}" aria-label="{{ __(':v1 digits', ['v1' => $labels[$type]]) }}" required></td>
                        <td><input type="number" min="1" name="seq[{{ $type }}][next_number]" class="form-control form-control-sm" value="{{ old('seq.'.$type.'.next_number', $seq->reset_yearly && $seq->current_year !== (int) now()->format('Y') ? 1 : $seq->next_number) }}" aria-label="{{ __(':v1 next number', ['v1' => $labels[$type]]) }}" required></td>
                        <td><input type="hidden" name="seq[{{ $type }}][reset_yearly]" value="0"><input type="checkbox" class="form-check-input" name="seq[{{ $type }}][reset_yearly]" value="1" @checked($seq->reset_yearly) aria-label="{{ __(':v1 restart yearly', ['v1' => $labels[$type]]) }}"></td>
                        <td class="text-nowrap small"><code>{{ $seq->preview() }}</code></td></tr>
                @endforeach
                </tbody>
            </table></div>
            <button class="btn btn-primary btn-sm">{{ __('Save numbering') }}</button>
        </div></div>
        </form>

        <div class="card card-bordered mb-3"><div class="card-body">
            <h6 class="card-title">{{ __('Templates') }}</h6>
            <div class="table-responsive"><table class="table table-sm align-middle">
                <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Layout') }}</th><th>{{ __('Colour') }}</th><th>{{ __('Shows') }}</th><th></th></tr></thead>
                <tbody>
                @foreach ($templates as $tp)
                    <tr><td>{{ $tp->name }} @if ($tp->is_system)<span class="badge text-bg-light">{{ __('Built-in') }}</span>@endif</td>
                        <td>{{ ucfirst($tp->layout) }} · {{ $tp->paper === 'a4' ? 'A4' : ($tp->paper === 'thermal58' ? '58 mm' : '80 mm') }}</td>
                        <td><span class="d-inline-block rounded" style="width: 18px; height: 18px; background: {{ $tp->accent_color }}; vertical-align: middle;"></span></td>
                        <td class="small">{{ collect(['logo' => $tp->show_logo, 'signature' => $tp->show_signature, 'QR' => $tp->show_qr])->filter()->keys()->implode(', ') ?: '—' }}</td>
                        <td class="text-end text-nowrap"><a href="{{ route('documents.templates.preview', $tp->id) }}" target="_blank" rel="noopener" class="btn btn-sm btn-light">{{ __('Preview') }}</a>
                            @unless ($tp->is_system)
                                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="collapse" data-bs-target="#tpl{{ $tp->id }}" aria-expanded="false">{{ __('Edit') }}</button>
                                <form method="POST" action="{{ route('documents.templates.destroy', $tp->id) }}" class="d-inline" data-confirm="{{ __('Delete this template?') }}">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger">{{ __('Delete') }}</button></form>
                            @endunless</td></tr>
                    @unless ($tp->is_system)
                    <tr class="collapse" id="tpl{{ $tp->id }}"><td colspan="5">@include('documents.partials.template-form', ['tp' => $tp, 'action' => route('documents.templates.update', $tp->id), 'method' => 'PUT'])</td></tr>
                    @endunless
                @endforeach
                </tbody>
            </table></div>
            <h6 class="mt-3">{{ __('Add a template') }}</h6>
            @include('documents.partials.template-form', ['tp' => null, 'action' => route('documents.templates.store'), 'method' => 'POST'])
        </div></div>
    </div>

    <div class="col-xl-4">
        @foreach (['logo' => ['Logo', $logo], 'signature' => ['Signature', $signature]] as $kind => [$title, $img])
        <div class="card card-bordered mb-3"><div class="card-body">
            <h6 class="card-title">{{ $title }}</h6>
            <div class="border rounded d-flex align-items-center justify-content-center mb-2 bg-white" style="height: 110px;">
                @if ($img)<img src="{{ $img }}" alt="{{ $title }}" style="max-height: 100px; max-width: 90%;">@else<span class="text-soft small">{{ __('No') }} {{ strtolower($title) }}</span>@endif
            </div>
            <form method="POST" action="{{ route('documents.settings.image') }}" enctype="multipart/form-data" class="d-flex gap-2">@csrf
                <input type="hidden" name="kind" value="{{ $kind }}">
                <label class="visually-hidden" for="img_{{ $kind }}">{{ $title }} {{ __('file') }}</label>
                <input id="img_{{ $kind }}" type="file" name="image" accept="image/png,image/jpeg" class="form-control form-control-sm" required>
                <button class="btn btn-sm btn-primary">{{ __('Upload') }}</button>
            </form>
            <div class="form-note">{{ __('PNG or JPG, up to 1 MB.') }}{{ $kind === 'signature' ? ' A scan on a white or transparent background.' : '' }}</div>
            @if ($img)<form method="POST" action="{{ route('documents.settings.image.remove', $kind) }}" class="mt-2" data-confirm="{{ __('Remove the :v1 from new documents?', ['v1' => strtolower($title)]) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger">{{ __('Remove') }}</button></form>@endif
        </div></div>
        @endforeach
        <div class="card card-bordered"><div class="card-body">
            <h6 class="card-title">{{ __('TRA fiscal receipts') }}</h6>
            <p class="small mb-2">{{ __('Documents from Mauzo24 are business documents. They are') }} <strong>{{ __('not') }}</strong> {{ __('TRA fiscal receipts (EFD / VFD), and each receipt and invoice says so.') }}</p>
            <p class="small text-soft mb-0">{{ __('Fiscalization driver:') }} <code>{{ config('documents.fiscal.driver') }}</code>{{ __('. An authorised EFD / VFD integration can be connected later without changing your documents.') }}</p>
        </div></div>
    </div>
</div>
@endsection
