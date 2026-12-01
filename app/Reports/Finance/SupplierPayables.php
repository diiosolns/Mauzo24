<?php

namespace App\Reports\Finance;

class SupplierPayables extends CustomerReceivables
{
    public string $key = 'supplier-payables';

    public string $title = 'Supplier payables (aging)';

    public string $description = 'What is owed to each supplier, split by how long it is overdue.';

    public array $permissions = ['reports.view', 'purchases.view'];

    protected string $kind = 'purchase';
}
