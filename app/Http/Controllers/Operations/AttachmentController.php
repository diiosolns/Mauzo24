<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Operations\Attachment;
use App\Models\Operations\GoodsReceipt;
use App\Models\Operations\IncomeEntry;
use App\Models\Transaction;
use App\Services\Finance\ExpenseOperations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Receipt / document uploads, stored on a private disk and only served to
 * users of the same business who may view the record they belong to.
 */
class AttachmentController extends Controller
{
    /** type => [model resolver, view permission, attach permission] */
    private function types(): array
    {
        $bid = $this->businessId();

        return [
            'expense' => [fn ($id) => Expense::where('businessid', $bid)->find($id), 'expenses.view', 'expenses.create'],
            'income' => [fn ($id) => IncomeEntry::where('businessid', $bid)->find($id), 'income.view', 'income.create'],
            'purchase' => [fn ($id) => Transaction::where('businessid', $bid)->where('transid', $id)->first(), 'purchases.view', 'purchases.update'],
            'goods_receipt' => [fn ($id) => GoodsReceipt::where('businessid', $bid)->find($id), 'purchases.view', 'purchases.receive'],
            'asset' => [fn ($id) => \App\Models\Asset::where('businessid', $bid)->find($id), 'assets.view', 'assets.update'],
        ];
    }

    public function store(Request $request, ExpenseOperations $ops)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys($this->types()))], 'id' => ['required', 'regex:/^[A-Za-z0-9._\/-]{1,50}$/'],
            'file' => ['required', 'file', 'max:'.config('operations.attachments.max_kb'), 'mimes:'.config('operations.attachments.mimes')],
        ]);
        [$resolve, , $permission] = $this->types()[$data['type']];
        $this->requirePermission($permission);
        abort_unless($resolve((string) $data['id']), 404);
        $ops->attach($this->businessId(), $data['type'], (string) $data['id'], $request->file('file'), $request->user());

        return back()->with('success', __('Attachment uploaded.'));
    }

    private function attachment(string $id): Attachment
    {
        $a = Attachment::where('businessid', $this->businessId())->findOrFail($id);
        [, $view] = $this->types()[$a->attachable_type] ?? abort(404);
        $this->requirePermission($view);

        return $a;
    }

    public function download(string $attachment)
    {
        $a = $this->attachment($attachment);
        abort_unless(Storage::disk($a->disk)->exists($a->path), 404);

        return Storage::disk($a->disk)->download($a->path, $a->original_name);
    }

    public function destroy(string $attachment, ExpenseOperations $ops)
    {
        $a = $this->attachment($attachment);
        [, , $permission] = $this->types()[$a->attachable_type];
        $this->requirePermission($permission);
        $ops->detach($a);

        return back()->with('success', __('Attachment removed.'));
    }
}
