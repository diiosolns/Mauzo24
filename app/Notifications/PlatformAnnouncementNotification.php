<?php

namespace App\Notifications;

use App\Models\Platform\PlatformAnnouncement;

class PlatformAnnouncementNotification extends PlatformNotification
{
    public function __construct(public PlatformAnnouncement $announcement) {}

    public function key(): string { return 'announcement'; }

    public function title(): string { return $this->announcement->title; }

    public function message(): string { return $this->announcement->body; }

    public function level(): string
    {
        return ['critical' => 'danger', 'warning' => 'warning'][$this->announcement->level] ?? 'info';
    }
}
