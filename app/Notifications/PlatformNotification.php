<?php

namespace App\Notifications;

use App\Models\Platform\NotificationPreference;
use App\Services\Platform\PlatformSettings;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Base for all Mauzo24 notifications.
 *
 * Channels: database (in-app centre) + mail. Each user can switch either
 * channel off per notification key (notification_preferences). Mail also
 * requires the platform setting notifications.mail_enabled and a valid
 * e-mail address. Sent synchronously (no queue worker needed on cPanel).
 */
abstract class PlatformNotification extends Notification
{
    abstract public function key(): string;

    abstract public function title(): string;

    abstract public function message(): string;

    public function url(): ?string
    {
        return null;
    }

    public function level(): string
    {
        return 'info'; // info, success, warning, danger
    }

    public function via(object $notifiable): array
    {
        $mailOn = app(PlatformSettings::class)->bool('notifications.mail_enabled');

        if ($notifiable instanceof AnonymousNotifiable) {
            return $mailOn ? ['mail'] : [];
        }

        $pref = NotificationPreference::where('user_id', $notifiable->getKey())
            ->where('notification_key', $this->key())->first();

        $channels = [];
        if ($pref === null || $pref->via_database) {
            $channels[] = 'database';
        }
        if ($mailOn && ($pref === null || $pref->via_mail) && $notifiable->routeNotificationFor('mail', $this)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'key' => $this->key(),
            'title' => $this->title(),
            'message' => $this->message(),
            'url' => $this->url(),
            'level' => $this->level(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $brand = app(PlatformSettings::class)->get('branding.platform_name', 'Mauzo24');
        $mail = (new MailMessage)
            ->subject("[$brand] ".$this->title())
            ->line($this->message());

        if ($this->url()) {
            $mail->action('Open '.$brand, $this->url());
        }

        return $mail;
    }
}
