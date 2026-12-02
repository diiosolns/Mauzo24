@extends('platform.layouts.app')
@section('title', __('Platform settings'))
@section('subtitle', __('Branding, support contacts, notifications, subscription rules and feature flags'))

@section('content')
<form method="POST" action="{{ route('platform.settings.update') }}">
    @csrf @method('PUT')
    <div class="row g-gs">
        @foreach ($groups as $group => $keys)
        <div class="col-lg-6">
            <div class="card h-100"><div class="card-body">
                <h6 class="mb-3">{{ __($group) }}</h6>
                @if ($group === 'Support contacts')
                    <p class="small text-soft mb-3">{{ __('Shown on the public website (footer, Contact, About, Support pages and the WhatsApp button). Fields left blank use the default contact details.') }}</p>
                @endif
                @foreach ($keys as $key)
                    @php $field = str_replace('.', '_', $key); $value = old($field, $values[$key]); @endphp
                    <div class="mb-3">
                        @if (in_array($key, config('platform.boolean_settings'), true))
                            <div class="form-check form-switch">
                                <input type="hidden" name="{{ $field }}" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="{{ $field }}" name="{{ $field }}" value="1" @checked($value)>
                                <label class="form-check-label" for="{{ $field }}">{{ $labels[$key] }}</label>
                            </div>
                        @elseif ($key === 'subscriptions.enforcement')
                            <label class="form-label" for="{{ $field }}">{{ $labels[$key] }}</label>
                            <select id="{{ $field }}" name="{{ $field }}" class="form-select">
                                <option value="off" @selected($value === 'off')>{{ __('Off — never restrict') }}</option>
                                <option value="warn" @selected($value === 'warn')>{{ __('Warn — show banners only') }}</option>
                                <option value="enforce" @selected($value === 'enforce')>{{ __('Enforce — read-only until renewed') }}</option>
                            </select>
                            <div class="form-text">{{ __('Enforce blocks all write actions (sales, purchases, edits) for expired or suspended subscriptions; viewing still works. Businesses without a subscription are never restricted.') }}</div>
                        @elseif ($key === 'subscriptions.trial_plan')
                            <label class="form-label" for="{{ $field }}">{{ $labels[$key] }}</label>
                            <select id="{{ $field }}" name="{{ $field }}" class="form-select">@foreach ($plans as $p)<option value="{{ $p->code }}" @selected($value === $p->code)>{{ $p->name }}</option>@endforeach</select>
                        @elseif ($key === 'support.payment_instructions')
                            <label class="form-label" for="{{ $field }}">{{ $labels[$key] }}</label>
                            <textarea id="{{ $field }}" name="{{ $field }}" rows="3" class="form-control" maxlength="1000">{{ $value }}</textarea>
                        @elseif ($key === 'branding.primary_color')
                            <label class="form-label" for="{{ $field }}">{{ $labels[$key] }}</label>
                            <div class="d-flex gap-2"><input type="color" class="form-control form-control-color" value="{{ $value }}" oninput="document.getElementById('{{ $field }}').value=this.value" aria-label="{{ __('Pick colour') }}"><input id="{{ $field }}" name="{{ $field }}" class="form-control" value="{{ $value }}" pattern="#[0-9a-fA-F]{6}"></div>
                        @else
                            <label class="form-label" for="{{ $field }}">{{ $labels[$key] }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" class="form-control" value="{{ $value }}"
                                @if (in_array($key, config('platform.integer_settings'), true)) type="number" min="0" @elseif (str_contains($key, 'email')) type="email" @endif>
                        @endif
                    </div>
                @endforeach
            </div></div>
        </div>
        @endforeach
    </div>
    <div class="text-end mt-3"><button class="btn btn-primary" type="submit">{{ __('Save settings') }}</button></div>
</form>
@endsection
