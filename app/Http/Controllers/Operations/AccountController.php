<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\BankInfo;
use App\Models\BankTrans;
use App\Models\Operations\AccountReconciliation;
use App\Services\Finance\AccountLedger;
use App\Services\Finance\BankingOperations;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Cash, bank and mobile-money accounts: ledger, cash in/out, transfers, reconciliation, cash flow. */
class AccountController extends Controller
{
    use Concerns;

    public function __construct(private AccountLedger $ledger, private BankingOperations $banking) {}

    private function account(string $id): BankInfo
    {
        return BankInfo::where('businessid', $this->businessId())->findOrFail($id);
    }

    public function index()
    {
        $accounts = BankInfo::where('businessid', $this->businessId())->orderBy('accname')->get();

        return view('operations.accounts.index', ['accounts' => $accounts, 'kinds' => config('operations.account_kinds'),
            'totals' => $accounts->groupBy(fn ($a) => $a->kind ?: 'bank')->map(fn ($g) => round($g->sum(fn ($a) => (float) $a->balance), 2))]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(config('operations.account_kinds')))], 'bank' => ['required', 'string', 'max:100'],
            'accname' => ['required', 'string', 'max:200'], 'accno' => ['required', 'string', 'max:100'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'], 'opening_date' => ['nullable', 'date'], 'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        return $this->attempt(fn () => $this->banking->openAccount($this->businessId(), $data, $request->user()), fn ($a) => __('Account ":v1" opened.', ['v1' => $a->accname]));
    }

    public function show(Request $request, string $account)
    {
        $a = $this->account($account);
        $rows = BankTrans::with('user')->where('businessid', $a->businessid)->where('accid', $a->id)
            ->when($request->query('from'), fn ($q, $d) => $q->where('transdate', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->where('transdate', '<=', $d))
            ->orderByDesc('transdate')->orderByDesc('id')->paginate(50)->withQueryString();

        return view('operations.accounts.show', [
            'account' => $a, 'rows' => $rows, 'others' => BankInfo::where('businessid', $a->businessid)->where('id', '!=', $a->id)->orderBy('accname')->get(),
            'reconciliations' => AccountReconciliation::with('user')->where('businessid', $a->businessid)->where('account_id', $a->id)->latest('id')->limit(10)->get(),
        ]);
    }

    /** Cash-in / cash-out with a category (deposit, withdrawal, owner drawings, capital…). */
    public function movement(Request $request, string $account)
    {
        $a = $this->account($account);
        $data = $request->validate(['direction' => ['required', Rule::in(['in', 'out'])], 'amount' => ['required', 'numeric', 'gt:0'],
            'category' => ['required', Rule::in(['deposit', 'withdrawal', 'capital', 'drawings', 'bank_charges', 'interest', 'loan', 'other'])],
            'date' => ['nullable', 'date'], 'remarks' => ['nullable', 'string', 'max:500']]);

        return $this->attempt(fn () => $this->ledger->post($a->businessid, $a->id, $data['direction'], (float) $data['amount'],
            ['category' => $data['category'], 'date' => $data['date'] ?? null, 'remarks' => $data['remarks'] ?? null]), __(':v1 of :v2 recorded.', ['v1' => ($data['direction']==='in'?'Cash in':'Cash out'), 'v2' => number_format((float)$data['amount'],2)]));
    }

    public function transfer(Request $request)
    {
        $bid = $this->businessId();
        $data = $request->validate([
            'from_account_id' => ['required', 'integer', Rule::exists('bank_info', 'id')->where('businessid', $bid)],
            'to_account_id' => ['required', 'integer', 'different:from_account_id', Rule::exists('bank_info', 'id')->where('businessid', $bid)],
            'amount' => ['required', 'numeric', 'gt:0'], 'date' => ['nullable', 'date'], 'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        return $this->attempt(fn () => $this->ledger->transfer($bid, (int) $data['from_account_id'], (int) $data['to_account_id'], (float) $data['amount'], $data['remarks'] ?? null, $data['date'] ?? null), __('Transferred :v1.', ['v1' => number_format((float)$data['amount'],2)]));
    }

    public function reconcile(Request $request, string $account)
    {
        $a = $this->account($account);
        $data = $request->validate(['statement_date' => ['required', 'date', 'before_or_equal:today'], 'statement_balance' => ['required', 'numeric'], 'notes' => ['nullable', 'string', 'max:500']]);

        return $this->attempt(fn () => $this->banking->reconcile($a, $data['statement_date'], (float) $data['statement_balance'], $request->user(), $data['notes'] ?? null),
            fn ($r) => $r->status === 'balanced' ? 'Reconciled: the statement matches the books.' : 'Reconciliation saved with a difference of '.number_format($r->difference, 2).'.');
    }

    public function reverse(string $entry)
    {
        $row = BankTrans::where('businessid', $this->businessId())->findOrFail($entry);
        if ($row->reference_type && ! in_array($row->reference_type, ['opening'], true)) {
            return back()->with('error', __('This entry belongs to a :v1; reverse it from that document instead.', ['v1' => str_replace('_',' ',$row->reference_type)]));
        }

        return $this->attempt(fn () => $this->ledger->reverse($row), __('Entry reversed.'));
    }

    public function cashFlow(Request $request)
    {
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());

        return view('operations.accounts.cashflow', ['flow' => $this->banking->cashFlow($this->businessId(), $from, $to), 'from' => $from, 'to' => $to]);
    }
}
