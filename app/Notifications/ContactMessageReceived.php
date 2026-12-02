<?php

namespace App\Notifications;

use App\Models\Marketing\ContactMessage;
use Illuminate\Support\Str;

class ContactMessageReceived extends PlatformNotification
{
    public function __construct(public ContactMessage $contact) {}

    public function key(): string
    {
        return 'contact_message';
    }

    public function title(): string
    {
        return 'New message from the website';
    }

    public function message(): string
    {
        $from = $this->contact->name.($this->contact->business_name ? " ({$this->contact->business_name})" : '');
        $reach = trim(implode(' · ', array_filter([$this->contact->phone, $this->contact->email])));

        return "{$from} — {$this->contact->subjectLabel()}".($reach ? " — {$reach}" : '').': '.Str::limit($this->contact->message, 300);
    }

    public function url(): ?string
    {
        return route('platform.messages.show', $this->contact->id);
    }
}
