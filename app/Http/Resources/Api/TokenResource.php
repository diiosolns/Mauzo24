<?php

namespace App\Http\Resources\Api;

class TokenResource extends ApiResource
{
    public function toArray($request): array
    {
        $current = $request->user()?->currentAccessToken();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'device_id' => $this->device_id,
            'businessid' => $this->businessid,
            'last_used_at' => self::ts($this->last_used_at),
            'last_used_ip' => $this->last_used_ip,
            'expires_at' => self::ts($this->expires_at),
            'is_current' => $current && isset($current->id) && (int) $current->id === (int) $this->id,
            'created_at' => self::ts($this->created_at),
        ];
    }
}
