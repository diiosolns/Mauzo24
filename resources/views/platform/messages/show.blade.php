@extends('platform.layouts.app')
@section('title', __('Message from :v1', ['v1' => $message->name]))
@section('subtitle', $message->subjectLabel().' · '.\App\Support\Prefs::datetime($message->created_at))
@section('actions')<a href="{{ route('platform.messages.index') }}" class="btn btn-light"><em class="icon ni ni-arrow-left"></em><span>{{ __('All messages') }}</span></a>@endsection

@section('content')
<div class="row g-gs">
    <div class="col-lg-7">
        <div class="card h-100"><div class="card-body">
            <div style="white-space:pre-line">{{ $message->message }}</div>
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card mb-3"><div class="card-body">
            <dl class="row mb-0 small">
                <dt class="col-5">{{ __('Name') }}</dt><dd class="col-7">{{ $message->name }}</dd>
                @if ($message->business_name)<dt class="col-5">{{ __('Business') }}</dt><dd class="col-7">{{ $message->business_name }}</dd>@endif
                @if ($message->phone)<dt class="col-5">{{ __('Phone') }}</dt><dd class="col-7"><a href="tel:{{ $message->whatsappNumber() ? '+'.$message->whatsappNumber() : $message->phone }}">{{ $message->phone }}</a></dd>@endif
                @if ($message->email)<dt class="col-5">{{ __('E-mail') }}</dt><dd class="col-7"><a href="mailto:{{ $message->email }}">{{ $message->email }}</a></dd>@endif
                <dt class="col-5">{{ __('Language') }}</dt><dd class="col-7">{{ strtoupper((string) $message->locale) }}</dd>
                <dt class="col-5">{{ __('Status') }}</dt><dd class="col-7">{{ $message->status === 'new' ? __('New') : __('Handled') }}@if ($message->handler) · {{ $message->handler->name }}, {{ \App\Support\Prefs::datetime($message->handled_at) }}@endif</dd>
            </dl>
            <div class="d-flex flex-wrap gap-2 mt-3">
                @if ($message->whatsappNumber())<a class="btn btn-sm btn-success" target="_blank" rel="noopener" href="https://wa.me/{{ $message->whatsappNumber() }}"><em class="icon ni ni-whatsapp"></em><span>{{ __('Reply on WhatsApp') }}</span></a>@endif
                @if ($message->email)<a class="btn btn-sm btn-primary" href="mailto:{{ $message->email }}?subject={{ rawurlencode('Mauzo24: '.$message->subjectLabel()) }}"><em class="icon ni ni-mail"></em><span>{{ __('Reply by e-mail') }}</span></a>@endif
            </div>
        </div></div>
        <form method="POST" action="{{ route('platform.messages.update', $message) }}" class="card"><div class="card-body">
            @csrf @method('PUT')
            <div class="mb-3"><label class="form-label" for="notes">{{ __('Internal notes') }}</label>
                <textarea id="notes" name="notes" rows="4" maxlength="3000" class="form-control" placeholder="{{ __('Who answered, what was agreed, next step…') }}">{{ old('notes', $message->notes) }}</textarea></div>
            <div class="mb-3"><label class="form-label" for="status">{{ __('Status') }}</label>
                <select id="status" name="status" class="form-select"><option value="new" @selected($message->status === 'new')>{{ __('New') }}</option><option value="handled" @selected($message->status === 'handled')>{{ __('Handled') }}</option></select></div>
            <button class="btn btn-primary w-100">{{ __('Save') }}</button>
        </div></form>
    </div>
</div>
@endsection
