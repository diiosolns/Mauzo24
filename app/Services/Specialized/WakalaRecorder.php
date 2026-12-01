<?php

namespace App\Services\Specialized;

use App\Models\User;
use App\Models\WakalaTrans;
use App\Services\Audit\AuditLogger;
use App\Services\Finance\BalanceService;
use Illuminate\Support\Facades\DB;

/**
 * Mobile-money agency (Wakala) transactions, shared by the web form and the API (Phase 9).
 * Cash-In uses the agent's e-float (refused when it is not enough); Cash-Out adds to it.
 */
class WakalaRecorder
{
    public const TYPES = ['Cash-In', 'Cash-Out'];

    public function __construct(private BalanceService $balances, private AuditLogger $audit) {}

    public function record(string $businessid, array $data, User $user, array $auditMeta = []): WakalaTrans
    {
        $amount = (float) $data['amount'];
        $trans = DB::transaction(function () use ($businessid, $data, $user, $amount) {
            $agent = $this->balances->lockAgent($businessid, $data['agentid']);
            if ($data['type'] === 'Cash-In') {
                $this->balances->debit($agent, $amount, 'Transaction amount exceeds the agent balance.');
            } else {
                $this->balances->credit($agent, $amount);
            }

            return WakalaTrans::create([
                'businessid' => $businessid,
                'userid' => $user->id,
                'agentid' => $agent->id,
                'phone' => $data['phone'] ?? null,
                'service' => $agent->service,
                'amount' => $amount,
                'type' => $data['type'],
                'remarks' => $data['remarks'] ?? null,
                'status' => 'Active',
                'transdate' => $data['transdate'], // legacy varchar format kept as submitted (validated date)
            ]);
        });
        $this->audit->log('wakala.transaction_created', $trans, new: $trans->only(['agentid', 'amount', 'type']), meta: $auditMeta);

        return $trans;
    }
}
