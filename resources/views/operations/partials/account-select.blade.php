{{-- Optional "paid from / received into" account (cash, bank, mobile money). $name, $label, $selected, $wrapperClass, $required --}}
@php
    $m24Accounts = $accounts ?? \App\Models\BankInfo::where('businessid', app(\App\Services\Tenancy\BusinessContext::class)->id())->orderBy('accname')->get();
    $m24Kinds = config('operations.account_kinds');
@endphp
<div class="{{ $wrapperClass ?? 'col-lg-6' }}">
    <div class="form-group">
        <label class="form-label" for="{{ $name ?? 'account_id' }}">{{ $label ?? __('Paid from account') }} @unless($required ?? false)<span class="text-soft small">{{ __('(optional)') }}</span>@endunless</label>
        <select name="{{ $name ?? 'account_id' }}" id="{{ $name ?? 'account_id' }}" class="form-select" @if($required ?? false) required @endif>
            <option value="">{{ ($required ?? false) ? __('Choose an account') : __('Not linked to an account') }}</option>
            @foreach ($m24Accounts as $acc)
                <option value="{{ $acc->id }}" @selected((string) old($name ?? 'account_id', $selected ?? '') === (string) $acc->id)>{{ $acc->accname }} · {{ $acc->bank }}{{ $acc->kind ? ' ('.($m24Kinds[$acc->kind] ?? $acc->kind).')' : '' }} — {{ \App\Support\Prefs::number((float) $acc->balance) }}</option>
            @endforeach
        </select>
    </div>
</div>
