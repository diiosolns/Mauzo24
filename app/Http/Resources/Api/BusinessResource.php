<?php

namespace App\Http\Resources\Api;

class BusinessResource extends ApiResource
{
    public function toArray($request): array
    {
        return [
            'businessid' => $this->businessid,
            'name' => $this->name,
            'type' => $this->type,
            'currency' => $this->currency ?: 'TZS',
            'country' => $this->country,
            'city' => $this->city,
            'street' => $this->street,
            'phone' => $this->phone,
            'email' => $this->email,
            'website' => $this->website,
            'status' => $this->status,
            'owner_id' => $this->userid,
            'role' => $this->when(isset($this->m24_role), fn () => $this->m24_role),
            'is_active' => $this->when(isset($this->m24_active), fn () => (bool) $this->m24_active),
            'created_at' => self::ts($this->created_at),
            'updated_at' => self::ts($this->updated_at),
        ];
    }
}
