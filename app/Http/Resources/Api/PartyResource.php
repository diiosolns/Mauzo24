<?php

namespace App\Http\Resources\Api;

/** Customer or supplier (legacy `customer` table, type = Customer | Supplier). */
class PartyResource extends ApiResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'location' => $this->location,
            'tin' => $this->tin,
            'contact_person' => $this->contact_person,
            'credit_limit' => self::num($this->credit_limit),
            'discount_rate' => self::num($this->discount_rate),
            'payment_terms_days' => $this->payment_terms_days !== null ? (int) $this->payment_terms_days : null,
            'notes' => $this->notes,
            'status' => $this->status,
            'balance' => $this->when(isset($this->m24_balance), fn () => round((float) $this->m24_balance, 2)),
            'created_at' => self::ts($this->created_at),
            'updated_at' => self::ts($this->updated_at),
        ];
    }
}
