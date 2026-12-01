@php $base = $tp ? ($tp->layout === 'thermal' ? $tp->paper : $tp->layout) : 'classic'; $sfx = $tp->id ?? 'new'; @endphp
<form method="POST" action="{{ $action }}" class="row g-2 align-items-end">@csrf @if ($method !== 'POST') @method($method) @endif
    <div class="col-md-4"><label class="form-label small" for="tn_{{ $sfx }}">{{ __('Name') }}</label><input id="tn_{{ $sfx }}" name="name" maxlength="100" class="form-control form-control-sm" value="{{ $tp->name ?? '' }}" required></div>
    <div class="col-md-3"><label class="form-label small" for="tb_{{ $sfx }}">{{ __('Based on') }}</label><select id="tb_{{ $sfx }}" name="base" class="form-select form-select-sm">
        @foreach (['classic' => 'Classic A4', 'modern' => 'Modern A4', 'thermal80' => 'Thermal 80 mm', 'thermal58' => 'Thermal 58 mm'] as $k => $v)<option value="{{ $k }}" @selected($base === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label small" for="tc_{{ $sfx }}">{{ __('Colour') }}</label><input id="tc_{{ $sfx }}" type="color" name="accent_color" class="form-control form-control-sm form-control-color w-100" value="{{ $tp->accent_color ?? '#1f3a68' }}"></div>
    <div class="col-md-3 d-flex flex-wrap gap-2 small">
        @foreach (['show_logo' => 'Logo', 'show_signature' => 'Signature', 'show_qr' => 'QR'] as $f => $l)
            <div class="form-check"><input type="hidden" name="{{ $f }}" value="0"><input class="form-check-input" type="checkbox" name="{{ $f }}" value="1" id="{{ $f }}_{{ $sfx }}" @checked($tp ? $tp->{$f} : true)><label class="form-check-label" for="{{ $f }}_{{ $sfx }}">{{ $l }}</label></div>
        @endforeach
    </div>
    <div class="col-md-9"><label class="form-label small" for="th_{{ $sfx }}">{{ __('Extra note printed on documents') }} <span class="text-soft">{{ __('(optional)') }}</span></label><input id="th_{{ $sfx }}" name="header_note" maxlength="500" class="form-control form-control-sm" value="{{ $tp->header_note ?? '' }}"></div>
    <div class="col-md-3"><button class="btn btn-sm btn-primary w-100">{{ $tp ? __('Save template') : __('Add template') }}</button></div>
</form>
