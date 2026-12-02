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

        // Business documents (Phase 6). Empty values fall back to the business profile.
        'documents.business_name' => '',
        'documents.address' => '',
        'documents.phone' => '',
        'documents.email' => '',
        'documents.tin' => '',                  // TRA Taxpayer Identification Number
        'documents.vrn' => '',                  // VAT Registration Number
        'documents.bank_details' => '',         // e.g. "CRDB Bank · A/C 0150xxxxxxx · Duka Ltd"
        'documents.mobile_money_details' => '', // e.g. "M-Pesa Lipa Namba 123456"
        'documents.currency' => 'TZS',
        'documents.payment_terms_days' => 30,
        'documents.quote_validity_days' => 30,
        'documents.terms' => 'Payment is due within the agreed terms. Goods remain the property of the seller until paid in full.',
        'documents.footer' => 'Thank you for your business.',
        'documents.language' => 'en',           // en | sw
        'documents.template' => 'classic',      // A4 template code for invoices, quotations, …
        'documents.receipt_template' => 'thermal80', // receipts: thermal80 | thermal58 | an A4 template
        'documents.signatory_name' => '',
        'documents.signatory_title' => '',
        'documents.logo_path' => '',            // private disk path (uploaded in Document settings)
        'documents.signature_path' => '',
        'documents.link_expiry_days' => 14,     // secure download links in emails / WhatsApp

        // Dashboard "Getting started" guide hidden by the owner.
        'onboarding.dismissed' => false,
    ],

    'casts' => [
        'tax.enabled' => 'bool', 'tax.rate' => 'float', 'tax.prices_include_tax' => 'bool',
        'stock.allow_negative' => 'bool', 'stock.expiry_alert_days' => 'int',
        'sales.max_discount_percent' => 'float', 'sales.approve_all_credit' => 'bool',
        'purchases.approve_orders' => 'bool',
        'documents.payment_terms_days' => 'int', 'documents.quote_validity_days' => 'int', 'documents.link_expiry_days' => 'int',
        'onboarding.dismissed' => 'bool',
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
