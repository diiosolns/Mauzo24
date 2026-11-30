<?php

namespace App\Notifications;

use App\Models\Business;

class BusinessStatusChanged extends PlatformNotification
{
    public function __construct(public Business $business, public string $status, public ?string $reason = null) {}

    public function key(): string { return 'business_suspended'; }

    public function title(): string { return "Business {$this->business->name}: ".strtolower($this->status); }

    public function message(): string
    {
        $text = match ($this->status) {
            'Suspended' => "{$this->business->name} has been suspended by the platform.",
            'Archived' => "{$this->business->name} has been archived by the platform.",
            default => "{$this->business->name} is active again.",
        };

        return $text.($this->reason ? " Reason: {$this->reason}" : '');
    }

    public function level(): string { return $this->status === 'Active' ? 'success' : 'danger'; }
}
