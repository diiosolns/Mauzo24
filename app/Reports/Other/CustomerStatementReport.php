<?php

namespace App\Reports\Other;

use App\Models\Customer;
use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use App\Services\Sales\CustomerStatement;

class CustomerStatementReport extends BusinessReport
{
    public string $key = 'customer-statement';

    public string $title = 'Customer statement';

    public string $group = 'other';

    public string $description = 'Opening balance, invoices, credit notes, payments and running balance for one customer.';

    public array $permissions = ['reports.view', 'sales.view'];

    public array $filters = ['period', 'customer', 'search'];

    public ?string $requires = 'customer';

    public string $defaultPeriod = 'last_90_days';

    public function columns(ReportContext $c): array
    {
        return [Column::date('date', 'Date'), Column::text('type', 'Type', false), Column::text('ref', 'Reference', false), Column::money('debit', 'Debit'),
            Column::money('credit', 'Credit'), new Column('balance', 'Balance', 'money', false, false)];
    }

    private array $memo = [];

    private function data(ReportContext $c): ?array
    {
        $id = $c->intFilter('customer');
        if (! $id) {
            return null;
        }

        return $this->memo[spl_object_id($c)] ??= (function () use ($c, $id) {
            $customer = Customer::where('businessid', $c->businessid)->where('type', 'Customer')->find($id);

            return $customer ? app(CustomerStatement::class)->build((string) $c->businessid, $customer, $c->from, $c->to) : null;
        })();
    }

    public function rows(ReportContext $c): iterable
    {
        $d = $this->data($c);
        if (! $d) {
            return [];
        }
        $rows = [['date' => $c->from->toDateString(), 'type' => 'Opening balance', 'ref' => '', 'debit' => null, 'credit' => null, 'balance' => $d['opening'], '_style' => 'total']];
        foreach ($d['rows'] as $r) {
            $rows[] = ['date' => $r['date']->toDateString(), 'type' => $r['type'], 'ref' => $r['ref'], 'debit' => $r['debit'] ?: null, 'credit' => $r['credit'] ?: null, 'balance' => $r['balance']];
        }

        return $rows;
    }

    public function summary(ReportContext $c): array
    {
        $d = $this->data($c);
        if (! $d) {
            return [];
        }

        return [['label' => 'Opening balance', 'value' => $d['opening'], 'type' => 'money'], ['label' => 'Invoiced', 'value' => $d['rows']->sum('debit'), 'type' => 'money'],
            ['label' => 'Paid / credited', 'value' => $d['rows']->sum('credit'), 'type' => 'money'], ['label' => 'Closing balance', 'value' => $d['closing'], 'type' => 'money']];
    }

    public function options(ReportContext $c): array
    {
        return ['customer' => $this->partyOptions($c, 'Customer')];
    }
}
