<?php

namespace App\Http\Resources\Api;

class DeviceResource extends ApiResource
{
    public function toArray($request): array
    {
        $current = $request->user()?->currentAccessToken();

        return [
            'id' => $this->id,
            'device_id' => $this->device_uid,
            'name' => $this->name,
            'platform' => $this->platform,
            'app_version' => $this->app_version,
            'os_version' => $this->os_version,
            'last_ip' => $this->last_ip,
            'last_seen_at' => self::ts($this->last_seen_at),
            'last_sync_at' => self::ts($this->last_sync_at),
            'last_sync_status' => $this->last_sync_status,
            'active_tokens' => $this->whenCounted('tokens'),
            'is_current' => $current && isset($current->device_id) && (int) $current->device_id === (int) $this->id,
            'revoked_at' => self::ts($this->revoked_at),
            'created_at' => self::ts($this->created_at),
        ];
    }
}
