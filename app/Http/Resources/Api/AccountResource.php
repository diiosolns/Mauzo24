<?php

namespace App\Http\Resources\Api;

/** Cash till, bank account or mobile-money wallet (`bank_info`). */
class AccountResource extends ApiResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'bank' => $this->bank,
            'accno' => $this->accno,
            'accname' => $this->accname,
            'acctype' => $this->acctype,
            'balance' => self::num($this->balance),
            'opening_balance' => self::num($this->opening_balance),
            'opening_date' => self::date($this->opening_date),
            'status' => $this->status,
            'remarks' => $this->remarks,
            'created_at' => self::ts($this->created_at),
            'updated_at' => self::ts($this->updated_at),
        ];
    }
}
