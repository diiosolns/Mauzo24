@extends('layouts.business')
@section('title', __('Invoice :v1', ['v1' => $invoice->invoice_number]))
@section('actions')
    <div class="d-flex gap-2"><button type="button" class="btn btn-light" onclick="window.print()"><em class="icon ni ni-printer"></em><span>{{ __('Print') }}</span></button>
    <a href="{{ route('billing.index') }}" class="btn btn-outline-primary">{{ __('Back to billing') }}</a></div>
@endsection
@section('content')
    @include('billing.partials.invoice-document', ['invoice' => $invoice, 'settings' => $settings])
@endsection
