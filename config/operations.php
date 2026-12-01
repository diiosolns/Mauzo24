<?php

/*
|--------------------------------------------------------------------------
| Business operations defaults (Phase 5)
|--------------------------------------------------------------------------
| Every value can be overridden per business in Settings → Operations
| (table business_settings). Keys are dot-notation and typed by `casts`.
*/

return [
    'defaults' => [
        // Taxes (VAT etc.). Prices entered at the POS include tax when prices_include_tax is true.
        'tax.enabled' => false,
        'tax.name' => 'VAT',
        'tax.rate' => 18.0,
        'tax.prices_include_tax' => true,

        // Inventory
        'stock.allow_negative' => false,       // sell / issue more than is in stock
        'stock.expiry_alert_days' => 30,       // batches expiring within N days are flagged

        // Sales approval rules (users with sales.approve are never held)
        'sales.max_discount_percent' => 100.0, // discounts above this % are held for approval
        'sales.credit_limit_action' => 'approval', // approval | block — when a credit sale exceeds the customer limit
        'sales.approve_all_credit' => false,   // every credit sale is held for approval
        'sales.receipt_footer' => 'Thank you for your business!',

        // Purchases
        'purchases.approve_orders' => false,   // purchase orders need purchases.approve before ordering
    ],

    'casts' => [
        'tax.enabled' => 'bool', 'tax.rate' => 'float', 'tax.prices_include_tax' => 'bool',
        'stock.allow_negative' => 'bool', 'stock.expiry_alert_days' => 'int',
        'sales.max_discount_percent' => 'float', 'sales.approve_all_credit' => 'bool',
        'purchases.approve_orders' => 'bool',
    ],

    // Payment methods for sales, purchases, income and expenses. 'credit_note' is internal (returns / exchanges).
    'payment_methods' => [
        'cash' => 'Cash',
        'mobile_money' => 'Mobile money',
        'bank_transfer' => 'Bank transfer',
        'card' => 'Card',
        'cheque' => 'Cheque',
    ],

    // Cash / bank / mobile-money account kinds (bank_info.kind).
    'account_kinds' => [
        'cash' => 'Cash (till / safe)',
        'bank' => 'Bank account',
        'mobile_money' => 'Mobile money wallet',
    ],

    'stock_movement_types' => [
        'opening' => 'Opening balance',
        'purchase' => 'Purchase / goods received',
        'sale' => 'Sale',
        'sale_return' => 'Customer return',
        'purchase_return' => 'Return to supplier',
        'adjustment_in' => 'Adjustment (increase)',
        'adjustment_out' => 'Adjustment (decrease)',
        'damaged' => 'Damaged stock written off',
        'expired' => 'Expired stock written off',
        'receive' => 'Stock received (other)',
        'issue' => 'Stock issued (internal use)',
        'transfer_in' => 'Transfer in',
        'transfer_out' => 'Transfer out',
        'count' => 'Stock count reconciliation',
        'production_in' => 'Production output',
        'production_out' => 'Production material used',
        'reversal' => 'Reversal',
    ],

    'recurring_frequencies' => [
        'weekly' => 'Weekly',
        'monthly' => 'Monthly',
        'quarterly' => 'Quarterly',
        'yearly' => 'Yearly',
    ],

    'attachments' => [
        'disk' => env('MAUZO_ATTACHMENTS_DISK', 'local'),
        'max_kb' => 5120,
        'mimes' => 'jpg,jpeg,png,webp,pdf',
    ],
];
