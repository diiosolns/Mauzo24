<?php

/*
|--------------------------------------------------------------------------
| Business analytics (Phase 4)
|--------------------------------------------------------------------------
| Accounting rules used by App\Services\Analytics\*. See docs/PHASE_04_REPORT.md.
*/

return [

    // Dashboard results are cached per filter set and data version (0 disables caching).
    'cache_minutes' => (int) env('MAUZO_ANALYTICS_CACHE_MINUTES', 10),

    // Header / line statuses that mean "cancelled or reversed": never counted.
    // Phase 5: 'Pending' = sale held for approval (not yet a sale; no stock issued).
    'void_statuses' => ['Cancelled', 'Canceled', 'Reversed', 'Void', 'Voided', 'Deleted', 'Rejected', 'Pending'],

    // Expenses with these approval values are not counted as costs.
    'excluded_expense_approvals' => ['Rejected'],

    // Default reorder level when a product has none (product.reorder_level).
    'low_stock_threshold' => (float) env('MAUZO_LOW_STOCK_THRESHOLD', 5),

    // Products in stock with no sale for this many days are "slow-moving".
    'slow_moving_days' => 60,

    // Expense category flagged when it grows by at least this ratio AND this share of total expenses.
    'expense_spike_ratio' => 1.5,
    'expense_spike_min_share' => 0.05,

    // Revenue drop (vs previous period) that raises a "declining sales" insight.
    'decline_threshold' => -0.10,

    // Supplier bills / subscription invoices due within this many days are "upcoming".
    'obligation_window_days' => 14,

    'payment_methods' => [
        'cash' => 'Cash',
        'mobile_money' => 'Mobile money',
        'bank_transfer' => 'Bank transfer',
        'card' => 'Card',
        'cheque' => 'Cheque',
        'credit' => 'On credit',
    ],

    'periods' => [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'last_7_days' => 'Last 7 days',
        'this_week' => 'This week',
        'this_month' => 'This month',
        'last_month' => 'Last month',
        'last_30_days' => 'Last 30 days',
        'this_quarter' => 'This quarter',
        'last_90_days' => 'Last 90 days',
        'this_year' => 'This year',
        'last_year' => 'Last year',
        'custom' => 'Custom range',
    ],

    'transaction_types' => [
        'all' => 'All activity',
        'sales' => 'Product sales',
        'services' => 'Service income',
        'purchases' => 'Purchases',
        'expenses' => 'Expenses',
    ],

    'payment_statuses' => [
        'all' => 'Any payment status',
        'paid' => 'Fully paid',
        'partial' => 'Partially paid',
        'unpaid' => 'Unpaid',
    ],
];
