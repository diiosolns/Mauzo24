<?php

namespace App\Notifications;

class SuspiciousAccountActivity extends PlatformNotification
{
    public function __construct(public string $description, public ?string $ip = null, public ?string $subject = null) {}

    public function key(): string { return 'suspicious_activity'; }

    public function title(): string { return 'Suspicious account activity'; }

    public function message(): string
    {
        return trim(($this->subject ? $this->subject.': ' : '').$this->description.($this->ip ? " (IP {$this->ip})" : ''));
    }

    public function level(): string { return 'danger'; }
}
