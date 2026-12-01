<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Dropdown;
use App\Models\Operations\IncomeEntry;
use App\Services\Finance\IncomeService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Other income (not sales): categories, recording, history, reversal. */
class IncomeController extends Controller
{
    use Concerns;

    public function __construct(private IncomeService $income) {}

    public function index(Request $request)
    {
        $bid = $this->businessId();
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());
        $q = IncomeEntry::with('category', 'account', 'user')->where('businessid', $bid)->whereDate('received_date', '>=', $from)->whereDate('received_date', '<=', $to)
            ->when($request->query('category'), fn ($w, $c) => $w->where('category_id', $c));

        return view('operations.income.index', [
            'entries' => (clone $q)->latest('received_date')->latest('id')->paginate(25)->withQueryString(),
            'total' => round((float) (clone $q)->where('status', 'active')->sum('amount'), 2),
            'byCategory' => (clone $q)->where('status', 'active')->selectRaw('category_id, SUM(amount) AS t')->groupBy('category_id')->pluck('t', 'category_id'),
            'categories' => $this->income->categories($bid), 'accounts' => $this->accounts(), 'from' => $from, 'to' => $to,
            'customers' => Customer::where('businessid', $bid)->where('type', 'Customer')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $bid = $this->businessId();
        $data = $request->validate([
            'category_id' => ['nullable', 'integer', Rule::exists('dropdown', 'id')->where('businessid', $bid)->where('cat', IncomeService::CATEGORY)],
            'description' => ['required', 'string', 'max:255'], 'amount' => ['required', 'numeric', 'gt:0'], 'account_id' => $this->accountRule(),
            'customer_id' => ['nullable', 'integer', Rule::exists('customer', 'id')->where('businessid', $bid)],
            'received_date' => ['nullable', 'date'], 'reference' => ['nullable', 'string', 'max:100'],
        ]);

        return $this->attempt(fn () => $this->income->record($bid, $data, $request->user()), fn ($e) => __('Income :v1 of :v2 recorded.', ['v1' => $e->income_number, 'v2' => number_format((float)$e->amount,2)]));
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate(['keyword' => ['required', 'string', 'max:200']]);
        Dropdown::firstOrCreate(['businessid' => $this->businessId(), 'cat' => IncomeService::CATEGORY, 'keyword' => $data['keyword']], ['userid' => $request->user()->id, 'rate' => 100]);

        return back()->with('success', __('Income category ":v1" added.', ['v1' => $data['keyword']]));
    }

    public function reverse(Request $request, string $entry)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $e = IncomeEntry::where('businessid', $this->businessId())->findOrFail($entry);

        return $this->attempt(fn () => $this->income->reverse($e, $request->user(), $data['reason']), __('Income :v1 reversed.', ['v1' => $e->income_number]));
    }
}
