<?php

namespace App\Reports\Other;

use App\Models\Asset;
use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use App\Services\Specialized\AssetService;

class AssetsRegister extends BusinessReport
{
    public string $key = 'assets-register';

    public string $title = 'Assets register';

    public string $group = 'other';

    public string $description = 'Every asset with cost, book value, accumulated depreciation, condition and status.';

    public array $permissions = ['reports.view', 'assets.view'];

    public array $filters = ['category', 'status', 'search'];

    public ?string $defaultSort = 'name';

    public string $defaultDir = 'asc';

    public string $orientation = 'landscape';

    public ?string $note = 'Book value is the value recorded on the asset (updated by depreciation and revaluation in Mauzo24). Disposed assets show their disposal proceeds.';

    public function columns(ReportContext $c): array
    {
        return [Column::text('name', 'Asset'), Column::text('category', 'Category'), Column::text('serial', 'Serial no.', false), Column::text('location', 'Location', false),
            Column::date('acquired', 'Acquired'), Column::qty('qty', 'Qty', false), Column::money('cost', 'Cost'), Column::money('depreciation', 'Accum. depreciation'),
            Column::money('book_value', 'Book value'), Column::text('condition', 'Condition', false), Column::text('status', 'Status')];
    }

    private array $memo = [];

    public function rows(ReportContext $c): iterable
    {
        return $this->memo[spl_object_id($c)] ??= Asset::where('businessid', $c->businessid)
            ->when($c->filter('category'), fn ($q, $cat) => $q->where('category', $cat))
            ->when($c->filter('status'), fn ($q, $s) => $s === 'disposed' ? $q->where('status', 'Disposed') : $q->where(fn ($w) => $w->whereNull('status')->orWhere('status', '!=', 'Disposed')))
            ->orderBy('name')->get()->map(function (Asset $a) {
                $cost = AssetService::cost($a);
                $book = $a->status === 'Disposed' ? 0.0 : AssetService::bookValue($a);

                return ['name' => $a->name, 'category' => $a->category ?: '—', 'serial' => $a->serial_no, 'location' => $a->location, 'acquired' => $a->acquired_date,
                    'qty' => (float) $a->qnty, 'cost' => round($cost, 2), 'depreciation' => round(max(0, $cost - ($a->status === 'Disposed' ? $cost : $book)), 2),
                    'book_value' => round($book, 2), 'condition' => trim(($a->condition ?? '').' · '.($a->working_status ?? ''), ' ·'), 'status' => $a->status ?: 'Active'];
            })->all();
    }

    public function summary(ReportContext $c): array
    {
        $r = collect($this->rows($c));

        return [['label' => 'Assets', 'value' => $r->count(), 'type' => 'int'], ['label' => 'Cost', 'value' => $r->sum('cost'), 'type' => 'money'],
            ['label' => 'Book value', 'value' => $r->sum('book_value'), 'type' => 'money'], ['label' => 'Accumulated depreciation', 'value' => $r->sum('depreciation'), 'type' => 'money']];
    }

    public function options(ReportContext $c): array
    {
        return ['category' => Asset::where('businessid', $c->businessid)->whereNotNull('category')->distinct()->orderBy('category')->pluck('category', 'category')->all(),
            'status' => ['active' => 'In use', 'disposed' => 'Disposed']];
    }
}
