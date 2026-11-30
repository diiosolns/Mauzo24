<?php

namespace App\Notifications;

use App\Models\Business;

class BusinessRegistered extends PlatformNotification
{
    public function __construct(public Business $business, public string $channel = 'self-registration') {}

    public function key(): string { return 'business_registered'; }

    public function title(): string { return 'New business registered'; }

    public function message(): string
    {
        return "{$this->business->name} ({$this->business->businessid}) registered via {$this->channel}.";
    }

    public function url(): ?string { return route('platform.businesses.show', $this->business->id); }

    public function level(): string { return 'success'; }
}
