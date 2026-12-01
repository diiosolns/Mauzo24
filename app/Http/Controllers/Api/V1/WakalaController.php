<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\WakalaTransactionResource;
use App\Models\WakalaInfo;
use App\Models\WakalaTrans;
use App\Services\Specialized\WakalaRecorder;
use App\Support\Api\ApiResponse;
use App\Support\Api\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Phase 9 — mobile-money agency (Wakala): agent lines and transactions. */
class WakalaController extends Controller
{
    use Concerns;

    public function agents()
    {
        return ApiResponse::item(WakalaInfo::forBusiness($this->businessId())->orderBy('operator')->get()->map(fn ($a) => [
            'id' => $a->id, 'operator' => $a->operator, 'agent_no' => $a->agentno, 'agent_name' => $a->agentname, 'service' => $a->service,
            'capital' => (float) \App\Support\Legacy\LegacyMoney::parse($a->capital), 'balance' => (float) \App\Support\Legacy\LegacyMoney::parse($a->balance),
            'status' => $a->status, 'updated_at' => optional($a->updated_at)->utc()->toIso8601ZuluString(),
        ]));
    }

    public function index(Request $request)
    {
        $q = WakalaTrans::forBusiness($this->businessId());
        if (! $request->boolean('include_reversed')) {
            $q->countable();
        }
        ListQuery::apply($request, $q, ['phone', 'reference', 'remarks'], ['transdate' => 'transdate', 'amount' => 'amount', 'created_at' => 'created_at', 'updated_at' => 'updated_at'],
            ['agent_id' => 'agentid', 'type' => 'type', 'status' => 'status'], '-id');

        return ApiResponse::list(ListQuery::paginate($request, $q), WakalaTransactionResource::class);
    }

    public function store(Request $request, WakalaRecorder $recorder)
    {
        $bid = $this->businessId();
        $data = $request->validate([
            'agent_id' => ['required', 'integer', Rule::exists('wakala_info', 'id')->where('businessid', $bid)],
            'type' => ['required', Rule::in(WakalaRecorder::TYPES)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'phone' => ['nullable', 'string', 'max:20'],
            'transdate' => ['required', 'date', 'before_or_equal:tomorrow'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);
        $trans = $this->domain(fn () => $recorder->record($bid, ['agentid' => $data['agent_id']] + $data, $request->user(), ['via' => 'api']));

        return $this->created(new WakalaTransactionResource($trans->fresh()));
    }
}
