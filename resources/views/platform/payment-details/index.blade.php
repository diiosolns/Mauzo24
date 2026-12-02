@extends('platform.layouts.app')
@section('title', __('Payment details'))
@section('subtitle', __('Where businesses pay their subscription. Active details are shown on every business\'s Billing page and on unpaid invoices.'))

@section('content')
<div class="row g-gs">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><h6 class="mb-0">{{ __('Payment details') }}</h6></div>
            <ul class="list-group list-group-flush">
                @forelse ($accounts as $a)
                    <li class="list-group-item d-flex flex-wrap justify-content-between gap-2 {{ $a->is_active ? '' : 'opacity-50' }}">
                        <div>
                            <span class="badge text-bg-primary-soft me-1">{{ $a->typeLabel() }}</span>
                            <span class="fw-bold">{{ $a->provider }}</span>
                            <div class="h5 mb-0 mt-1" style="letter-spacing:.04em">{{ $a->account_number }}</div>
                            <div class="small">{{ $a->account_name }}@if ($a->branch) · {{ $a->branch }}@endif @if ($a->swift_code) · SWIFT {{ $a->swift_code }}@endif</div>
                            @if ($a->instructions)<div class="small text-soft" style="white-space:pre-line">{{ $a->instructions }}</div>@endif
                            @unless ($a->is_active)<span class="badge text-bg-light mt-1">{{ __('Hidden') }}</span>@endunless
                        </div>
                        <div class="d-flex gap-1 align-items-start">
                            <a href="{{ route('platform.payment-details.index', ['edit' => $a->id]) }}" class="btn btn-sm btn-light"><em class="icon ni ni-edit"></em><span>{{ __('Edit') }}</span></a>
                            <form method="POST" action="{{ route('platform.payment-details.toggle', $a) }}">@csrf<button class="btn btn-sm btn-light">{{ $a->is_active ? __('Hide') : __('Show') }}</button></form>
                            <form method="POST" action="{{ route('platform.payment-details.destroy', $a) }}" data-confirm="{{ __('Delete these payment details?') }}">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger" aria-label="{{ __('Delete') }}"><em class="icon ni ni-trash"></em></button></form>
                        </div>
                    </li>
                @empty
                    <li class="list-group-item">@include('platform.partials.empty', ['icon' => 'ni-wallet', 'title' => __('No payment details yet'), 'text' => __('Add your Lipa Namba, mobile money numbers and bank accounts so businesses know where to pay.')])</li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-lg-5">
        @php $e = $edit; @endphp
        <form method="POST" action="{{ $e ? route('platform.payment-details.update', $e) : route('platform.payment-details.store') }}" class="card" id="pdForm">
            @csrf @if ($e) @method('PUT') @endif
            <div class="card-header"><h6 class="mb-0">{{ $e ? __('Edit payment details') : __('Add payment details') }}</h6></div>
            <div class="card-body">
                <div class="mb-3"><label class="form-label" for="type">{{ __('Type') }}</label>
                    <select id="type" name="type" class="form-select">@foreach ($types as $k => $l)<option value="{{ $k }}" @selected(old('type', $e?->type) === $k)>{{ __($l) }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label" for="provider">{{ __('Provider / bank') }}</label>
                    <input id="provider" name="provider" class="form-control @error('provider') is-invalid @enderror" required maxlength="60" list="pdProviders" value="{{ old('provider', $e?->provider) }}" placeholder="{{ __('e.g. M-Pesa, Airtel Money, CRDB Bank') }}">
                    <datalist id="pdProviders">@foreach (['M-Pesa', 'Airtel Money', 'Mixx by Yas (Tigo Pesa)', 'HaloPesa', 'CRDB Bank', 'NMB Bank', 'NBC Bank', 'Equity Bank', 'Stanbic Bank', 'Exim Bank'] as $p)<option value="{{ $p }}">@endforeach</datalist>
                    @error('provider')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label class="form-label" for="account_number" data-label-number>{{ __('Number') }}</label>
                    <input id="account_number" name="account_number" class="form-control @error('account_number') is-invalid @enderror" required maxlength="60" value="{{ old('account_number', $e?->account_number) }}" placeholder="{{ __('Lipa Namba, phone number or account number') }}">
                    @error('account_number')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label class="form-label" for="account_name">{{ __('Account name') }}</label>
                    <input id="account_name" name="account_name" class="form-control @error('account_name') is-invalid @enderror" required maxlength="120" value="{{ old('account_name', $e?->account_name) }}" placeholder="{{ __('Name the payer will see when confirming') }}">
                    @error('account_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="row g-2 mb-3" data-bank-only>
                    <div class="col-7"><label class="form-label" for="branch">{{ __('Branch') }}</label><input id="branch" name="branch" class="form-control" maxlength="100" value="{{ old('branch', $e?->branch) }}"></div>
                    <div class="col-5"><label class="form-label" for="swift_code">SWIFT</label><input id="swift_code" name="swift_code" class="form-control" maxlength="20" value="{{ old('swift_code', $e?->swift_code) }}"></div>
                </div>
                <div class="mb-3"><label class="form-label" for="instructions">{{ __('Instructions') }} <span class="text-soft">({{ __('optional') }})</span></label>
                    <textarea id="instructions" name="instructions" rows="3" maxlength="1000" class="form-control" placeholder="{{ __('e.g. Dial *150*00#, choose Lipa by M-Pesa, enter the Lipa Namba and your invoice number as reference.') }}">{{ old('instructions', $e?->instructions) }}</textarea></div>
                <div class="row g-2 align-items-end">
                    <div class="col-5"><label class="form-label" for="sort_order">{{ __('Order') }}</label><input id="sort_order" name="sort_order" type="number" min="0" max="999" class="form-control" value="{{ old('sort_order', $e?->sort_order ?? 0) }}"></div>
                    <div class="col-7"><div class="form-check mb-2"><input type="hidden" name="is_active" value="0"><input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $e?->is_active ?? true))><label class="form-check-label" for="is_active">{{ __('Show on the Billing page') }}</label></div></div>
                </div>
            </div>
            <div class="card-footer d-flex gap-2">
                <button class="btn btn-primary">{{ $e ? __('Save changes') : __('Add') }}</button>
                @if ($e)<a href="{{ route('platform.payment-details.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>@endif
            </div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
(function () {
    var t = document.getElementById('type'), bank = document.querySelector('[data-bank-only]'), lbl = document.querySelector('[data-label-number]');
    var labels = { lipa_namba: @json(__('Lipa Namba')), mobile_money: @json(__('Phone number')), bank: @json(__('Account number')) };
    function apply() { bank.hidden = t.value !== 'bank'; lbl.textContent = labels[t.value] || lbl.textContent; }
    t.addEventListener('change', apply); apply();
})();
</script>
@endpush
