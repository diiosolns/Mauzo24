<?php

namespace App\Http\Resources\Api;

class WakalaTransactionResource extends ApiResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'agent_id' => $this->agentid,
            'service' => $this->service,
            'type' => $this->type,
            'phone' => $this->phone,
            'amount' => self::num($this->amount),
            'commission' => self::num($this->commission),
            'reference' => $this->reference,
            'status' => $this->status,
            'transdate' => self::ts($this->transdate),
            'remarks' => $this->remarks,
            'reversed_at' => self::ts($this->reversed_at),
            'created_at' => self::ts($this->created_at),
            'updated_at' => self::ts($this->updated_at),
        ];
    }
}
