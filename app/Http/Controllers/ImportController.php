<?php

namespace App\Http\Controllers;

use App\Services\Imports\CsvImport;
use Illuminate\Http\Request;

/** Bulk entry from CSV: products, sales, purchases (template → fill in → check → import). */
class ImportController extends Controller
{
    /** type => [permission, title, back route, back label] */
    private const TYPES = [
        'products' => ['inventory.adjust', 'Import products', 'product.index', 'Products'],
        'sales' => ['sales.create', 'Import sales', 'sales.index', 'All sales'],
        'purchases' => ['purchases.create', 'Import purchases', 'purchases.index', 'All purchases'],
    ];

    public function show(string $type)
    {
        $this->authorizeType($type);

        return view('backend.imports.show', $this->viewData($type) + ['result' => session('import_result')]);
    }

    public function template(string $type)
    {
        $this->authorizeType($type);

        return response(CsvImport::template($type), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="mauzo24-'.$type.'-template.csv"',
        ]);
    }

    public function run(Request $request, string $type, CsvImport $import)
    {
        $this->authorizeType($type);
        $request->validate([
            'file' => ['required', 'file', 'max:'.CsvImport::MAX_KB, 'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel,text/x-csv,application/octet-stream', 'extensions:csv,txt'],
        ], [], ['file' => __('CSV file')]);

        @set_time_limit(300);
        $result = $import->run($type, $request->file('file'), $this->businessId(), $request->user(), $request->input('action') === 'check');
        $result['file'] = $request->file('file')->getClientOriginalName();

        return redirect()->route('imports.show', $type)->with('import_result', $result);
    }

    private function authorizeType(string $type): void
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        $this->requirePermission(self::TYPES[$type][0]);
    }

    private function viewData(string $type): array
    {
        [, $title, $back, $backLabel] = self::TYPES[$type];

        return ['type' => $type, 'title' => __($title), 'back' => [route($back, auth()->id()), __($backLabel)], 'columns' => CsvImport::columns($type)];
    }
}
