<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Electricity;
use App\Models\ElectricityExpense;
use App\Services\Specialized\ElectricityService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Electricity meters (LUKU) and token purchases. */
class ElectricityController extends Controller
{
    use Concerns;

    public function __construct(private ElectricityService $electricity) {}

    public function index(Request $request)
    {
        $bid = $this->businessId();
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());

        return view('operations.electricity.index', [
            'meters' => Electricity::where('businessid', $bid)->orderBy('meter_name')->get(),
            'purchases' => ElectricityExpense::where('businessid', $bid)->latest('id')->limit(50)->get(),
            'summary' => $this->electricity->summary($bid, $from, $to), 'from' => $from, 'to' => $to, 'accounts' => $this->accounts(),
        ]);
    }

    public function storeMeter(Request $request)
    {
        $data = $request->validate(['meter_no' => ['required', 'string', 'max:100'], 'meter_name' => ['required', 'string', 'max:200'],
            'phase' => ['required', Rule::in(['Single Phase', 'Three Phase'])], 'remarks' => ['nullable', 'string', 'max:500']]);
        Electricity::create($data + ['businessid' => $this->businessId(), 'userid' => $request->user()->id, 'type' => 'LUKU', 'accumulative_units' => '0',
            'remarks' => $data['remarks'] ?? '', 'status' => 'Active']);

        return back()->with('success', __('Meter :v1 added.', ['v1' => $data['meter_no']]));
    }

    public function updateMeter(Request $request, string $meter)
    {
        $m = Electricity::where('businessid', $this->businessId())->findOrFail($meter);
        $data = $request->validate(['meter_name' => ['required', 'string', 'max:200'], 'phase' => ['required', Rule::in(['Single Phase', 'Three Phase'])],
            'status' => ['required', Rule::in(['Active', 'Inactive'])], 'remarks' => ['nullable', 'string', 'max:500']]);
        $m->update($data + ['remarks' => $data['remarks'] ?? '']);

        return back()->with('success', __('Meter updated.'));
    }

    public function storeToken(Request $request)
    {
        $data = $request->validate([
            'electricity_id' => ['required', 'integer', Rule::exists('electricity', 'id')->where('businessid', $this->businessId())],
            'amount' => ['required', 'numeric', 'gt:0'], 'units' => ['required', 'numeric', 'gt:0'], 'token' => ['nullable', 'string', 'max:60'],
            'account_id' => $this->accountRule(), 'purchased_at' => ['nullable', 'date'], 'remarks' => ['nullable', 'string', 'max:500'],
        ]);
        $meter = Electricity::where('businessid', $this->businessId())->findOrFail($data['electricity_id']);

        return $this->attempt(fn () => $this->electricity->buyToken($meter, (float) $data['amount'], (float) $data['units'], $request->user(), $data['token'] ?? null,
            $data['account_id'] ?? null, $data['purchased_at'] ?? null, $data['remarks'] ?? null), __('Token recorded for meter :v1 and added to expenses.', ['v1' => $meter->meter_no]));
    }

    public function reverseToken(Request $request, string $purchase)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $p = ElectricityExpense::where('businessid', $this->businessId())->findOrFail($purchase);

        return $this->attempt(fn () => $this->electricity->reverse($p, $request->user(), $data['reason']), __('Token purchase reversed.'));
    }
}
