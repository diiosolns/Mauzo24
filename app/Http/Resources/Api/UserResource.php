<?php

namespace App\Http\Resources\Api;

class UserResource extends ApiResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'username' => $this->username,
            'position' => $this->role,                 // legacy users.role (Owner, Worker, …)
            'status' => $this->status ?? 'Active',
            'active_businessid' => $this->businessid,
            'last_login_at' => self::ts($this->last_login_at),
            'created_at' => self::ts($this->created_at),
            'updated_at' => self::ts($this->updated_at),
        ];
    }
}
