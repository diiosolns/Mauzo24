<?php

namespace App\Http\Resources\Api;

class ExpenseResource extends ApiResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'orderno' => $this->orderno,
            'expensename' => $this->expensename,
            'category' => $this->category,
            'amount' => self::num($this->amount),
            'qnty' => self::num($this->qnty),
            'approval' => $this->approval,
            'status' => $this->status,
            'expdate' => self::ts($this->expdate),
            'account_id' => $this->account_id,
            'remarks' => $this->remarks,
            'reversed_at' => self::ts($this->reversed_at),
            'reversal_reason' => $this->reversal_reason,
            'created_at' => self::ts($this->created_at),
            'updated_at' => self::ts($this->updated_at),
        ];
    }
}
