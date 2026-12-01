@extends('layouts.business')
@section('title', __('Operations settings'))
@section('subtitle', __('Taxes, stock rules and when sales need approval.'))
@section('content')
<form method="POST" action="{{ route('ops.settings.update') }}" class="row g-gs">@csrf @method('PUT')
    <div class="col-lg-6"><div class="card h-100"><div class="card-body">
        <h6 class="card-title">{{ __('Taxes') }}</h6>
        <div class="form-check form-switch mb-3"><input type="hidden" name="tax_enabled" value="0"><input class="form-check-input" type="checkbox" role="switch" id="tax_enabled" name="tax_enabled" value="1" @checked($s['tax.enabled'])><label class="form-check-label" for="tax_enabled">{{ __('Charge tax on sales') }}</label></div>
        <div class="row g-2 mb-3"><div class="col-6"><label class="form-label small" for="tax_name">{{ __('Tax name') }}</label><input id="tax_name" name="tax_name" class="form-control" value="{{ $s['tax.name'] }}" maxlength="20" required></div>
            <div class="col-6"><label class="form-label small" for="tax_rate">{{ __('Rate %') }}</label><input id="tax_rate" name="tax_rate" type="number" step="any" min="0" max="100" class="form-control" value="{{ $s['tax.rate'] }}" required></div></div>
        <div class="form-check"><input type="hidden" name="tax_prices_include_tax" value="0"><input class="form-check-input" type="checkbox" id="incl" name="tax_prices_include_tax" value="1" @checked($s['tax.prices_include_tax'])><label class="form-check-label" for="incl">{{ __('Selling prices already include tax') }}</label></div>
        <div class="form-note">{{ __('Products marked "tax exempt" are never taxed.') }}</div>
    </div></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-body">
        <h6 class="card-title">{{ __('Inventory') }}</h6>
        <div class="form-check form-switch mb-3"><input type="hidden" name="stock_allow_negative" value="0"><input class="form-check-input" type="checkbox" role="switch" id="neg" name="stock_allow_negative" value="1" @checked($s['stock.allow_negative'])><label class="form-check-label" for="neg">{{ __('Allow selling more than is in stock (negative stock)') }}</label></div>
        <label class="form-label small" for="exp">{{ __('Warn about batches expiring within (days)') }}</label><input id="exp" name="stock_expiry_alert_days" type="number" min="0" max="365" class="form-control" value="{{ $s['stock.expiry_alert_days'] }}" required>
    </div></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-body">
        <h6 class="card-title">{{ __('Sale approval') }}</h6>
        <p class="small text-soft">{{ __('Users with the "approve sales" permission (owners, administrators, managers) are never held.') }}</p>
        <label class="form-label small" for="maxd">{{ __('Hold sales with a discount above (%)') }}</label><input id="maxd" name="sales_max_discount_percent" type="number" step="any" min="0" max="100" class="form-control mb-3" value="{{ $s['sales.max_discount_percent'] }}" required>
        <label class="form-label small" for="cla">{{ __('When a credit sale exceeds the customer\'s credit limit') }}</label>
        <select id="cla" name="sales_credit_limit_action" class="form-select mb-3"><option value="approval" @selected($s['sales.credit_limit_action'] === 'approval')>{{ __('Hold it for approval') }}</option><option value="block" @selected($s['sales.credit_limit_action'] === 'block')>{{ __('Block it') }}</option></select>
        <div class="form-check"><input type="hidden" name="sales_approve_all_credit" value="0"><input class="form-check-input" type="checkbox" id="allc" name="sales_approve_all_credit" value="1" @checked($s['sales.approve_all_credit'])><label class="form-check-label" for="allc">{{ __('Every credit sale needs approval') }}</label></div>
    </div></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-body">
        <h6 class="card-title">{{ __('Receipts') }}</h6>
        <label class="form-label small" for="footer">{{ __('Receipt footer') }}</label><textarea id="footer" name="sales_receipt_footer" rows="3" maxlength="300" class="form-control">{{ $s['sales.receipt_footer'] }}</textarea>
    </div></div></div>
    <div class="col-12 text-end"><button class="btn btn-primary">{{ __('Save settings') }}</button></div>
</form>
@endsection
