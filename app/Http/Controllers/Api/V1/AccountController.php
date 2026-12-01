<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\AccountResource;
use App\Http\Resources\Api\AccountTransactionResource;
use App\Models\BankInfo;
use App\Models\BankTrans;
use App\Services\Finance\AccountLedger;
use App\Support\Api\ApiResponse;
use App\Support\Api\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Phase 9 — cash tills, bank accounts and mobile-money wallets, through the AccountLedger. */
class AccountController extends Controller
{
    use Concerns;

    public const CATEGORIES = ['deposit', 'withdrawal', 'capital', 'drawings', 'bank_charges', 'interest', 'loan', 'other'];

    public function __construct(private AccountLedger $ledger) {}

    public function index(Request $request)
    {
        $q = BankInfo::forBusiness($this->businessId());
        ListQuery::apply($request, $q, ['bank', 'accno', 'accname'], ['bank' => 'bank', 'balance' => 'balance', 'updated_at' => 'updated_at'], ['kind' => 'kind', 'status' => 'status'], 'bank');

        return ApiResponse::list(ListQuery::paginate($request, $q), AccountResource::class);
    }

    public function show(int $id)
    {
        return ApiResponse::item(new AccountResource(BankInfo::forBusiness($this->businessId())->findOrFail($id)));
    }

    public function transactions(Request $request, int $id)
    {
        $a = BankInfo::forBusiness($this->businessId())->findOrFail($id);
        $q = BankTrans::forBusiness($a->businessid)->where('accid', $a->id);
        ListQuery::apply($request, $q, ['remarks', 'reference_id'], ['transdate' => 'transdate', 'amount' => 'amount', 'created_at' => 'created_at', 'updated_at' => 'updated_at'],
            ['type' => 'type', 'category' => 'category', 'status' => 'status', 'reference_type' => 'reference_type'], '-id');

        return ApiResponse::list(ListQuery::paginate($request, $q), AccountTransactionResource::class);
    }

    /** Cash-in / cash-out with a category (deposit, withdrawal, owner drawings, capital …). */
    public function post(Request $request, int $id)
    {
        $a = BankInfo::forBusiness($this->businessId())->findOrFail($id);
        $data = $request->validate([
            'direction' => ['required', Rule::in(['in', 'out'])],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'date' => ['nullable', 'date', 'before_or_equal:tomorrow'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);
        $row = $this->domain(fn () => $this->ledger->post($a->businessid, $a->id, $data['direction'], (float) $data['amount'],
            ['category' => $data['category'], 'date' => $data['date'] ?? null, 'remarks' => $data['remarks'] ?? null]));

        return $this->created(new AccountTransactionResource($row->fresh()), ['account_balance' => (float) $a->fresh()->balance]);
    }

    public function transfer(Request $request)
    {
        $bid = $this->businessId();
        $data = $request->validate([
            'from_account_id' => ['required', 'integer', Rule::exists('bank_info', 'id')->where('businessid', $bid)],
            'to_account_id' => ['required', 'integer', 'different:from_account_id', Rule::exists('bank_info', 'id')->where('businessid', $bid)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'date' => ['nullable', 'date', 'before_or_equal:tomorrow'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);
        $rows = $this->domain(fn () => $this->ledger->transfer($bid, (int) $data['from_account_id'], (int) $data['to_account_id'], (float) $data['amount'], $data['remarks'] ?? null, $data['date'] ?? null));

        return $this->created(collect($rows)->map(fn ($r) => (new AccountTransactionResource($r))->resolve($request))->values());
    }
}
