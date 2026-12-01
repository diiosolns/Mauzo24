<?php

/*
|--------------------------------------------------------------------------
| Business documents (Phase 6)
|--------------------------------------------------------------------------
| Document types, numbering defaults, labels (English / Swahili) and the
| fiscalization driver. Per-business branding lives in business_settings
| (documents.* keys, see config/operations.php).
*/

return [

    /*
     | party      customer | supplier
     | priced     shows prices and totals
     | lines      user-editable line items
     | module     base permission needed to see documents of this type
     | prefix     default numbering prefix ({YYYY} is replaced by the year)
     | convert    types this document can be converted into
     | paper      default template group: a4 | receipt
     */
    'types' => [
        'quotation' => ['party' => 'customer', 'priced' => true, 'lines' => true, 'module' => 'sales.view', 'prefix' => 'QT-{YYYY}-', 'convert' => ['proforma', 'invoice'], 'paper' => 'a4'],
        'proforma' => ['party' => 'customer', 'priced' => true, 'lines' => true, 'module' => 'sales.view', 'prefix' => 'PI-{YYYY}-', 'convert' => ['invoice'], 'paper' => 'a4'],
        'invoice' => ['party' => 'customer', 'priced' => true, 'lines' => true, 'module' => 'sales.view', 'prefix' => 'INV-{YYYY}-', 'convert' => [], 'paper' => 'a4'],
        'sales_receipt' => ['party' => 'customer', 'priced' => true, 'lines' => false, 'module' => 'sales.view', 'prefix' => 'SR-{YYYY}-', 'convert' => [], 'paper' => 'receipt'],
        'payment_receipt' => ['party' => 'customer', 'priced' => true, 'lines' => false, 'module' => 'sales.view', 'prefix' => 'RCT-{YYYY}-', 'convert' => [], 'paper' => 'receipt'],
        'credit_note' => ['party' => 'customer', 'priced' => true, 'lines' => true, 'module' => 'sales.view', 'prefix' => 'CN-{YYYY}-', 'convert' => [], 'paper' => 'a4'],
        'delivery_note' => ['party' => 'customer', 'priced' => false, 'lines' => true, 'module' => 'sales.view', 'prefix' => 'DN-{YYYY}-', 'convert' => [], 'paper' => 'a4'],
        'statement' => ['party' => 'customer', 'priced' => true, 'lines' => false, 'module' => 'receivables.manage', 'prefix' => 'ST-{YYYY}-', 'convert' => [], 'paper' => 'a4'],
        'purchase_order' => ['party' => 'supplier', 'priced' => true, 'lines' => false, 'module' => 'purchases.view', 'prefix' => 'LPO-{YYYY}-', 'convert' => [], 'paper' => 'a4'],
    ],

    // Statuses stored on documents.status. Payment state (unpaid / partial / paid / overdue)
    // is derived from the linked transaction, never stored twice.
    'statuses' => [
        'draft' => ['label' => 'Draft', 'class' => 'secondary'],
        'issued' => ['label' => 'Issued', 'class' => 'info'],
        'converted' => ['label' => 'Converted', 'class' => 'primary'],
        'delivered' => ['label' => 'Delivered', 'class' => 'success'],
        'void' => ['label' => 'Void', 'class' => 'danger'],
        'cancelled' => ['label' => 'Cancelled', 'class' => 'danger'],
    ],

    'languages' => ['en' => 'English', 'sw' => 'Kiswahili'],

    'currencies' => ['TZS', 'USD', 'KES', 'UGX', 'EUR', 'GBP'],

    /*
     | Fiscalization (TRA EFD / VFD). The default driver does nothing: a normal
     | PDF from Mauzo24 is NOT a TRA fiscal receipt. An authorised integration
     | implements App\Contracts\Documents\Fiscalizer and is selected here.
     */
    'fiscal' => [
        'driver' => env('MAUZO_FISCAL_DRIVER', 'none'),
        'drivers' => [
            'none' => \App\Services\Documents\Fiscal\NullFiscalizer::class,
        ],
    ],

    // Fonts and cache for dompdf (writable on cPanel: storage/).
    'pdf' => [
        'font_dir' => storage_path('fonts'),
        'default_font' => 'DejaVu Sans',
        'dpi' => 96,
    ],

    'labels' => [
        'en' => [
            'quotation' => 'Quotation', 'proforma' => 'Proforma Invoice', 'invoice' => 'Invoice', 'tax_invoice' => 'Tax Invoice',
            'sales_receipt' => 'Sales Receipt', 'payment_receipt' => 'Payment Receipt', 'credit_note' => 'Credit Note',
            'delivery_note' => 'Delivery Note', 'statement' => 'Statement of Account', 'purchase_order' => 'Purchase Order',
            'number' => 'No.', 'date' => 'Date', 'due_date' => 'Due date', 'valid_until' => 'Valid until', 'reference' => 'Reference',
            'bill_to' => 'Bill to', 'deliver_to' => 'Deliver to', 'supplier' => 'Supplier', 'customer' => 'Customer', 'received_from' => 'Received from',
            'item' => 'Description', 'qty' => 'Qty', 'unit' => 'Unit', 'unit_price' => 'Unit price', 'discount' => 'Discount', 'tax' => 'Tax', 'amount' => 'Amount',
            'subtotal' => 'Subtotal', 'total' => 'Total', 'amount_paid' => 'Amount paid', 'balance_due' => 'Balance due', 'paid' => 'Paid',
            'payment_details' => 'Payment details', 'bank' => 'Bank', 'mobile_money' => 'Mobile money', 'notes' => 'Notes', 'terms' => 'Terms & conditions',
            'authorised_signature' => 'Authorised signature', 'received_by' => 'Received by (name & signature)', 'delivered_by' => 'Delivered by',
            'tin' => 'TIN', 'vrn' => 'VRN', 'phone' => 'Phone', 'email' => 'Email', 'page' => 'Page',
            'period' => 'Period', 'opening_balance' => 'Opening balance', 'closing_balance' => 'Closing balance', 'debit' => 'Debit', 'credit' => 'Credit',
            'balance' => 'Balance', 'type' => 'Type', 'method' => 'Method', 'invoice_no' => 'Invoice', 'allocated' => 'Allocated',
            'against_invoice' => 'Against invoice', 'reason' => 'Reason', 'expected' => 'Expected delivery', 'ordered' => 'Ordered',
            'void' => 'VOID', 'draft' => 'DRAFT', 'verify' => 'Scan to verify', 'not_fiscal' => 'This document is not a TRA fiscal receipt.',
            'fiscal_ref' => 'Fiscal ref.', 'thank_you' => 'Thank you!', 'served_by' => 'Served by', 'change' => 'Change',
        ],
        'sw' => [
            'quotation' => 'Nukuu ya Bei', 'proforma' => 'Ankara ya Awali', 'invoice' => 'Ankara', 'tax_invoice' => 'Ankara ya Kodi',
            'sales_receipt' => 'Stakabadhi ya Mauzo', 'payment_receipt' => 'Stakabadhi ya Malipo', 'credit_note' => 'Hati ya Marejesho',
            'delivery_note' => 'Hati ya Uwasilishaji', 'statement' => 'Taarifa ya Akaunti', 'purchase_order' => 'Agizo la Ununuzi',
            'number' => 'Na.', 'date' => 'Tarehe', 'due_date' => 'Tarehe ya mwisho', 'valid_until' => 'Inatumika hadi', 'reference' => 'Kumbukumbu',
            'bill_to' => 'Kwa', 'deliver_to' => 'Wasilisha kwa', 'supplier' => 'Msambazaji', 'customer' => 'Mteja', 'received_from' => 'Imepokelewa kutoka',
            'item' => 'Maelezo', 'qty' => 'Idadi', 'unit' => 'Kipimo', 'unit_price' => 'Bei ya kipimo', 'discount' => 'Punguzo', 'tax' => 'Kodi', 'amount' => 'Kiasi',
            'subtotal' => 'Jumla ndogo', 'total' => 'Jumla', 'amount_paid' => 'Kiasi kilicholipwa', 'balance_due' => 'Salio linalodaiwa', 'paid' => 'Imelipwa',
            'payment_details' => 'Maelezo ya malipo', 'bank' => 'Benki', 'mobile_money' => 'Pesa kwa simu', 'notes' => 'Maelezo', 'terms' => 'Masharti',
            'authorised_signature' => 'Sahihi iliyoidhinishwa', 'received_by' => 'Imepokelewa na (jina na sahihi)', 'delivered_by' => 'Imewasilishwa na',
            'tin' => 'TIN', 'vrn' => 'VRN', 'phone' => 'Simu', 'email' => 'Barua pepe', 'page' => 'Ukurasa',
            'period' => 'Kipindi', 'opening_balance' => 'Salio la mwanzo', 'closing_balance' => 'Salio la mwisho', 'debit' => 'Deni', 'credit' => 'Mkopo',
            'balance' => 'Salio', 'type' => 'Aina', 'method' => 'Njia', 'invoice_no' => 'Ankara', 'allocated' => 'Kilichogawiwa',
            'against_invoice' => 'Dhidi ya ankara', 'reason' => 'Sababu', 'expected' => 'Tarehe ya kupokea', 'ordered' => 'Iliyoagizwa',
            'void' => 'IMEFUTWA', 'draft' => 'RASIMU', 'verify' => 'Changanua kuthibitisha', 'not_fiscal' => 'Hati hii si stakabadhi ya kodi ya TRA.',
            'fiscal_ref' => 'Kumb. ya kodi', 'thank_you' => 'Asante!', 'served_by' => 'Umehudumiwa na', 'change' => 'Chenji',
        ],
    ],
];
