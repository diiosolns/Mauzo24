<?php

namespace App\Http\Resources\Api;

class IncomeResource extends ApiResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'income_number' => $this->income_number,
            'category_id' => $this->category_id,
            'description' => $this->description,
            'amount' => self::num($this->amount),
            'account_id' => $this->account_id,
            'customer_id' => $this->customer_id,
            'received_date' => self::date($this->received_date),
            'reference' => $this->reference,
            'status' => $this->status,
            'reversed_at' => self::ts($this->reversed_at),
            'reversal_reason' => $this->reversal_reason,
            'created_at' => self::ts($this->created_at),
            'updated_at' => self::ts($this->updated_at),
        ];
    }
}
