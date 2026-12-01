<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Services\Operations\BusinessSettings;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Settings → Operations: taxes, stock rules, sale approval rules, receipt text. */
class OperationsSettingsController extends Controller
{
    public function edit(BusinessSettings $settings)
    {
        return view('operations.settings', ['s' => $settings->all($this->businessId())]);
    }

    public function update(Request $request, BusinessSettings $settings)
    {
        $data = $request->validate([
            'tax_enabled' => ['nullable', 'boolean'], 'tax_name' => ['required', 'string', 'max:20'], 'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'tax_prices_include_tax' => ['nullable', 'boolean'], 'stock_allow_negative' => ['nullable', 'boolean'],
            'stock_expiry_alert_days' => ['required', 'integer', 'min:0', 'max:365'], 'sales_max_discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'sales_credit_limit_action' => ['required', Rule::in(['approval', 'block'])], 'sales_approve_all_credit' => ['nullable', 'boolean'],
            'sales_receipt_footer' => ['nullable', 'string', 'max:300'],
        ]);
        $before = $settings->all($this->businessId());
        $settings->set($this->businessId(), [
            'tax.enabled' => (bool) ($data['tax_enabled'] ?? false), 'tax.name' => $data['tax_name'], 'tax.rate' => (float) $data['tax_rate'],
            'tax.prices_include_tax' => (bool) ($data['tax_prices_include_tax'] ?? false), 'stock.allow_negative' => (bool) ($data['stock_allow_negative'] ?? false),
            'stock.expiry_alert_days' => (int) $data['stock_expiry_alert_days'], 'sales.max_discount_percent' => (float) $data['sales_max_discount_percent'],
            'sales.credit_limit_action' => $data['sales_credit_limit_action'], 'sales.approve_all_credit' => (bool) ($data['sales_approve_all_credit'] ?? false),
            'sales.receipt_footer' => (string) ($data['sales_receipt_footer'] ?? ''),
        ], $request->user()->id);
        app(\App\Services\Audit\AuditLogger::class)->log('settings.operations_updated', meta: ['before' => $before, 'after' => $settings->all($this->businessId())]);

        return back()->with('success', __('Operations settings saved.'));
    }
}
