@extends($layout)
@section('title', __('Preferences'))
@section('subtitle', __('Language, theme, time zone and how dates and numbers are shown to you.'))
@section('content')
<form method="POST" action="{{ route('preferences.update') }}" class="row g-gs">@csrf @method('PUT')
    <div class="col-lg-6"><div class="card card-bordered h-100"><div class="card-body">
        <h6 class="card-title">{{ __('Language and theme') }}</h6>
        <fieldset class="mb-3">
            <legend class="form-label">{{ __('Language') }}</legend>
            @foreach (config('preferences.locales') as $code => $name)
                <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="locale" id="locale_{{ $code }}" value="{{ $code }}" @checked(old('locale', $prefs['locale']) === $code)>
                    <label class="form-check-label" for="locale_{{ $code }}" lang="{{ $code }}">{{ $name }}</label></div>
            @endforeach
        </fieldset>
        <fieldset>
            <legend class="form-label">{{ __('Theme') }}</legend>
            @foreach (config('preferences.themes') as $code => $name)
                <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="theme" id="theme_{{ $code }}" value="{{ $code }}" @checked(old('theme', $prefs['theme']) === $code)>
                    <label class="form-check-label" for="theme_{{ $code }}">{{ __($name) }}</label></div>
            @endforeach
            <div class="form-note">{{ __('System follows the light or dark setting of your phone or computer.') }}</div>
        </fieldset>
    </div></div></div>
    <div class="col-lg-6"><div class="card card-bordered h-100"><div class="card-body">
        <h6 class="card-title">{{ __('Time, dates and numbers') }}</h6>
        <label class="form-label" for="timezone">{{ __('Time zone') }}</label>
        <select id="timezone" name="timezone" class="form-select mb-3 @error('timezone') is-invalid @enderror" data-searchable>
            <optgroup label="{{ __('Common') }}">@foreach ($common as $z)<option value="{{ $z }}" @selected(old('timezone', $prefs['timezone']) === $z)>{{ str_replace('_', ' ', $z) }}</option>@endforeach</optgroup>
            <optgroup label="{{ __('All time zones') }}">@foreach ($zones as $z)<option value="{{ $z }}" @selected(old('timezone', $prefs['timezone']) === $z)>{{ str_replace('_', ' ', $z) }}</option>@endforeach</optgroup>
        </select>
        @error('timezone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        <label class="form-label" for="date_format">{{ __('Date format') }}</label>
        <select id="date_format" name="date_format" class="form-select mb-3">
            @foreach (config('preferences.date_formats') as $k => [$d, $dt, $ex])<option value="{{ $k }}" @selected(old('date_format', $prefs['date_format']) === $k)>{{ $ex }}</option>@endforeach
        </select>
        <label class="form-label" for="number_format">{{ __('Number format') }}</label>
        <select id="number_format" name="number_format" class="form-select">
            @foreach (config('preferences.number_formats') as $k => [$dp, $ts, $ex])<option value="{{ $k }}" @selected(old('number_format', $prefs['number_format']) === $k)>{{ $ex }}</option>@endforeach
        </select>
        <div class="form-note">{{ __('Business documents (invoices, receipts) keep the business settings; amounts typed in forms always use a dot for decimals.') }}</div>
    </div></div></div>
    <div class="col-12"><div class="card card-bordered"><div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>{{ __('Notification preferences are managed per event.') }} <a href="{{ route('notifications.preferences') }}">{{ __('Notification preferences') }}</a></span>
        <button type="submit" class="btn btn-primary">{{ __('Save preferences') }}</button>
    </div></div></div>
</form>
@endsection
