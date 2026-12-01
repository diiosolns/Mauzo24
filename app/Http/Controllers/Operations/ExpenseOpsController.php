<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Dropdown;
use App\Models\Expense;
use App\Models\Operations\RecurringExpense;
use App\Services\Finance\ExpenseOperations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\Rule;

/** Expense reversal and recurring expenses. */
class ExpenseOpsController extends Controller
{
    use Concerns;

    public function __construct(private ExpenseOperations $ops) {}

    public function reverse(Request $request, string $expense)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $e = Expense::where('businessid', $this->businessId())->findOrFail($expense);

        return $this->attempt(fn () => $this->ops->reverse($e, $request->user(), $data['reason']), __('Expense :v1 reversed; any account payment was returned.', ['v1' => $e->orderno]));
    }

    public function recurring()
    {
        $bid = $this->businessId();

        return view('operations.expenses.recurring', [
            'templates' => RecurringExpense::with('categoryRow', 'account')->where('businessid', $bid)->orderByDesc('is_active')->orderBy('next_run_date')->get(),
            'categories' => Dropdown::where('businessid', $bid)->where('cat', 'Reason')->orderBy('keyword')->get(),
            'accounts' => $this->accounts(), 'frequencies' => config('operations.recurring_frequencies'),
            'posted' => Expense::where('businessid', $bid)->whereNotNull('recurring_expense_id')->latest('id')->limit(15)->get(),
        ]);
    }

    public function storeRecurring(Request $request)
    {
        $bid = $this->businessId();
        $data = $request->validate([
            'category' => ['required', 'integer', Rule::exists('dropdown', 'id')->where('businessid', $bid)->where('cat', 'Reason')],
            'expensename' => ['required', 'string', 'max:100'], 'amount' => ['required', 'numeric', 'gt:0'], 'account_id' => $this->accountRule(),
            'frequency' => ['required', Rule::in(array_keys(config('operations.recurring_frequencies')))], 'next_run_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:next_run_date'], 'remarks' => ['nullable', 'string', 'max:500'],
        ]);
        RecurringExpense::create($data + ['businessid' => $bid, 'is_active' => true, 'user_id' => $request->user()->id]);

        return back()->with('success', __('Recurring expense ":v1" scheduled.', ['v1' => $data['expensename']]));
    }

    public function toggleRecurring(string $template)
    {
        $t = RecurringExpense::where('businessid', $this->businessId())->findOrFail($template);
        $t->update(['is_active' => ! $t->is_active]);

        return back()->with('success', '"'.$t->expensename.'" '.($t->is_active ? 'resumed' : 'paused').'.');
    }

    public function runRecurring()
    {
        Artisan::call('mauzo:post-recurring-expenses', ['--business' => $this->businessId()]);

        return back()->with('success', trim(Artisan::output()));
    }
}
