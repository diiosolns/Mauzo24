<?php

namespace App\Http\Resources\Api;

class AccountTransactionResource extends ApiResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'account_id' => $this->accid,
            'type' => $this->type,
            'category' => $this->category,
            'amount' => self::num($this->amount),
            'balance_after' => self::num($this->balance_after),
            'transdate' => self::ts($this->transdate),
            'reference_type' => $this->reference_type,
            'reference_id' => $this->reference_id,
            'transfer_group' => $this->transfer_group,
            'status' => $this->status,
            'remarks' => $this->remarks,
            'reversed_at' => self::ts($this->reversed_at),
            'created_at' => self::ts($this->created_at),
            'updated_at' => self::ts($this->updated_at),
        ];
    }
}
