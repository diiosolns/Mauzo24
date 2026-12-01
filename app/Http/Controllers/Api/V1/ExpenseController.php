<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\ExpenseResource;
use App\Models\Expense;
use App\Services\Audit\AuditLogger;
use App\Services\Finance\ExpenseOperations;
use App\Services\Finance\ExpenseRecorder;
use App\Support\Api\ApiResponse;
use App\Support\Api\ListQuery;
use App\Support\Platform\Period;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Phase 9 — expenses (same rules as the web: approval, account posting, reversal, attachments). */
class ExpenseController extends Controller
{
    use Concerns;

    public function index(Request $request)
    {
        $q = Expense::forBusiness($this->businessId());
        if (! $request->boolean('include_reversed')) {
            $q->countable();
        }
        if ($request->filled('period') || $request->filled('from') || $request->filled('to')) {
            $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
            $p = $request->filled('period') ? Period::fromRequest($request) : Period::make('custom', $request->query('from'), $request->query('to'));
            $q->whereBetween('expdate', [$p->from, $p->to]);
        }
        ListQuery::apply($request, $q, ['expensename', 'orderno', 'remarks'], ['expdate' => 'expdate', 'amount' => 'amount', 'created_at' => 'created_at', 'updated_at' => 'updated_at'],
            ['approval' => 'approval', 'category' => 'category', 'account_id' => 'account_id', 'status' => 'status'], '-expdate');
        if (! $request->has('per_page')) {
            $request->query->set('per_page', 50);   // original /api/v1/expenses page size
        }

        return ApiResponse::list(ListQuery::paginate($request, $q), ExpenseResource::class);
    }

    public function show(int $id)
    {
        return ApiResponse::item(new ExpenseResource(Expense::forBusiness($this->businessId())->findOrFail($id)));
    }

    public function store(Request $request, ExpenseRecorder $recorder)
    {
        $bid = $this->businessId();
        $data = $request->validate([
            'expensename' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'date' => ['required', 'date', 'before_or_equal:tomorrow'],
            'category' => ['nullable', 'integer', 'min:1'],
            'qnty' => ['nullable', 'integer', 'min:1'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'account_id' => ['nullable', 'integer', Rule::exists('bank_info', 'id')->where('businessid', $bid)],
        ]);
        $expense = $this->domain(fn () => $recorder->record($bid, $data, $request->user(), $this->can('expenses.approve'), ['via' => 'api']));

        return $this->created(new ExpenseResource($expense->fresh()));
    }

    public function approve(Request $request, int $id, AuditLogger $audit)
    {
        $expense = Expense::forBusiness($this->businessId())->findOrFail($id);
        if ($expense->approval === 'Accepted') {
            return ApiResponse::item(new ExpenseResource($expense), 200, ['message' => __('Expense was already approved.')]);
        }
        if ((int) $expense->userid === (int) $request->user()->id) {
            return ApiResponse::error('self_approval', __('You cannot approve an expense you recorded yourself.'), 403);
        }
        $expense->update(['approval' => 'Accepted', 'approved_by' => $request->user()->id]);
        $audit->log('expense.approved', $expense, ['approval' => 'Pending'], ['approval' => 'Accepted'], meta: ['via' => 'api']);

        return ApiResponse::item(new ExpenseResource($expense->fresh()));
    }

    public function reverse(Request $request, int $id, ExpenseOperations $ops)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']]);
        $expense = Expense::forBusiness($this->businessId())->findOrFail($id);
        $this->domain(fn () => $ops->reverse($expense, $request->user(), $data['reason']));

        return ApiResponse::item(new ExpenseResource($expense->fresh()));
    }

    /** Receipt photo / PDF. Validated by type, size and content (images are checked to be real images). */
    public function attach(Request $request, int $id, ExpenseOperations $ops, AuditLogger $audit)
    {
        $request->validate(['file' => ['required', 'file', 'max:'.(int) config('api.upload_max_kb', 5120),
            'mimes:'.implode(',', config('api.upload_mimes')), 'mimetypes:image/jpeg,image/png,application/pdf']]);
        $expense = Expense::forBusiness($this->businessId())->findOrFail($id);
        $file = $request->file('file');
        if (str_starts_with((string) $file->getMimeType(), 'image/') && @getimagesize($file->getRealPath()) === false) {
            return ApiResponse::error('validation_failed', __('The file is not a valid image.'), 422, ['errors' => ['file' => [__('The file is not a valid image.')]]]);
        }
        $a = $ops->attach($this->businessId(), 'expense', $expense->id, $file, $request->user());
        $audit->log('attachment.uploaded', $expense, new: ['attachment' => $a->id, 'name' => $a->original_name, 'size' => $a->size], meta: ['via' => 'api']);

        return $this->created(['id' => $a->id, 'original_name' => $a->original_name, 'mime' => $a->mime, 'size' => (int) $a->size]);
    }
}
