<?php

/*
|--------------------------------------------------------------------------
| Reporting (Phase 7)
|--------------------------------------------------------------------------
*/

return [
    'groups' => [
        'sales' => ['label' => 'Sales', 'icon' => 'ni-cart'],
        'inventory' => ['label' => 'Purchases & inventory', 'icon' => 'ni-package'],
        'finance' => ['label' => 'Financial', 'icon' => 'ni-coins'],
        'other' => ['label' => 'Customers, staff & other modules', 'icon' => 'ni-users'],
        'platform' => ['label' => 'Platform', 'icon' => 'ni-building'],
    ],

    'reports' => [
        // Sales
        \App\Reports\Sales\SalesSummary::class,
        \App\Reports\Sales\SalesByProduct::class,
        \App\Reports\Sales\SalesByCustomer::class,
        \App\Reports\Sales\SalesByEmployee::class,
        \App\Reports\Sales\SalesByCategory::class,
        \App\Reports\Sales\CashVsCredit::class,
        \App\Reports\Sales\SalesReturns::class,
        \App\Reports\Sales\DiscountsAndTaxes::class,
        \App\Reports\Sales\OutstandingInvoices::class,
        \App\Reports\Sales\SalesProfitability::class,
        // Purchases & inventory
        \App\Reports\Inventory\PurchasesBySupplier::class,
        \App\Reports\Inventory\PurchaseTrends::class,
        \App\Reports\Inventory\OutstandingSupplierPayments::class,
        \App\Reports\Inventory\StockBalances::class,
        \App\Reports\Inventory\InventoryValuation::class,
        \App\Reports\Inventory\StockMovements::class,
        \App\Reports\Inventory\LowStock::class,
        \App\Reports\Inventory\FastSlowMoving::class,
        \App\Reports\Inventory\StockAdjustments::class,
        \App\Reports\Inventory\StockReconciliation::class,
        // Financial
        \App\Reports\Finance\ProfitAndLoss::class,
        \App\Reports\Finance\IncomeExpenseSummary::class,
        \App\Reports\Finance\ExpensesByCategory::class,
        \App\Reports\Finance\ExpenseDetail::class,
        \App\Reports\Finance\CashFlowSummary::class,
        \App\Reports\Finance\CashBankBalances::class,
        \App\Reports\Finance\CustomerReceivables::class,
        \App\Reports\Finance\SupplierPayables::class,
        \App\Reports\Finance\PaymentCollections::class,
        \App\Reports\Finance\TaxSummary::class,
        \App\Reports\Finance\ProfitTrends::class,
        // Other
        \App\Reports\Other\CustomerStatementReport::class,
        \App\Reports\Other\CustomerHistory::class,
        \App\Reports\Other\EmployeeActivity::class,
        \App\Reports\Other\AssetsRegister::class,
        \App\Reports\Other\ProductionPerformance::class,
        \App\Reports\Other\MaterialConsumption::class,
        \App\Reports\Other\WakalaTransactions::class,
        \App\Reports\Other\WakalaBalances::class,
        \App\Reports\Other\ElectricityExpenses::class,
        \App\Reports\Other\AuditLogReport::class,
        // Platform
        \App\Reports\Platform\Registrations::class,
        \App\Reports\Platform\Revenue::class,
        \App\Reports\Platform\Collections::class,
        \App\Reports\Platform\Subscriptions::class,
        \App\Reports\Platform\Renewals::class,
        \App\Reports\Platform\ExpiredSubscriptions::class,
        \App\Reports\Platform\PaymentReconciliation::class,
        \App\Reports\Platform\UserGrowth::class,
        \App\Reports\Platform\PlatformAudit::class,
    ],

    'exports' => [
        'disk' => env('MAUZO_REPORTS_DISK', 'local'),
        'formats' => ['xlsx' => 'Excel (XLSX)', 'pdf' => 'PDF', 'csv' => 'CSV'],
        // Exports up to this many rows are generated immediately; larger ones go to the database queue.
        'sync_rows' => (int) env('MAUZO_REPORTS_SYNC_ROWS', 3000),
        // PDF is for reading and printing; larger results are cut here (Excel / CSV always contain every row).
        // dompdf needs ~0.2 MB per table row, so keep this modest on shared hosting.
        'pdf_max_rows' => (int) env('MAUZO_REPORTS_PDF_MAX_ROWS', 500),
        'pdf_memory' => env('MAUZO_REPORTS_PDF_MEMORY', '512M'),
        'keep_days' => (int) env('MAUZO_REPORTS_KEEP_DAYS', 7),
        'queue' => env('MAUZO_REPORTS_QUEUE', 'reports'),
        // E-mail attachments larger than this are not attached (the e-mail links to the history page).
        'mail_attach_max_kb' => 8192,
    ],

    'schedules' => [
        'frequencies' => ['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly'],
        'periods' => ['yesterday' => 'Yesterday', 'last_7_days' => 'Last 7 days', 'this_week' => 'This week', 'this_month' => 'This month to date',
            'last_month' => 'Last month', 'last_30_days' => 'Last 30 days', 'this_quarter' => 'This quarter to date', 'this_year' => 'This year to date'],
        'max_recipients' => 10,
    ],
];
