<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\IncomeResource;
use App\Models\Operations\IncomeEntry;
use App\Services\Finance\IncomeService;
use App\Support\Api\ApiResponse;
use App\Support\Api\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Phase 9 — other income (rent received, interest, commissions …), through IncomeService. */
class IncomeController extends Controller
{
    use Concerns;

    public function __construct(private IncomeService $income) {}

    public function index(Request $request)
    {
        $q = IncomeEntry::where('businessid', $this->businessId());
        ListQuery::apply($request, $q, ['description', 'income_number', 'reference'], ['received_date' => 'received_date', 'amount' => 'amount',
            'created_at' => 'created_at', 'updated_at' => 'updated_at'], ['status' => 'status', 'category_id' => 'category_id', 'account_id' => 'account_id'], '-received_date');

        return ApiResponse::list(ListQuery::paginate($request, $q), IncomeResource::class);
    }

    public function store(Request $request)
    {
        $bid = $this->businessId();
        $data = $request->validate([
            'category_id' => ['nullable', 'integer', Rule::exists('dropdown', 'id')->where('businessid', $bid)->where('cat', IncomeService::CATEGORY)],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'account_id' => ['nullable', 'integer', Rule::exists('bank_info', 'id')->where('businessid', $bid)],
            'customer_id' => ['nullable', 'integer', Rule::exists('customer', 'id')->where('businessid', $bid)],
            'received_date' => ['nullable', 'date', 'before_or_equal:tomorrow'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);
        $entry = $this->domain(fn () => $this->income->record($bid, $data, $request->user()));

        return $this->created(new IncomeResource($entry->fresh()));
    }

    public function reverse(Request $request, int $id)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']]);
        $entry = IncomeEntry::where('businessid', $this->businessId())->findOrFail($id);
        $this->domain(fn () => $this->income->reverse($entry, $request->user(), $data['reason']));

        return ApiResponse::item(new IncomeResource($entry->fresh()));
    }
}
