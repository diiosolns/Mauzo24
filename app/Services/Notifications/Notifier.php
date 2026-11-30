<?php

namespace App\Services\Notifications;

use App\Models\Business;
use App\Models\Platform\PlatformUserRole;
use App\Models\User;
use App\Notifications\PlatformNotification;
use App\Services\Platform\PlatformAccess;
use App\Services\Platform\PlatformSettings;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Central place that decides WHO receives a notification. Delivery failures
 * (e.g. SMTP down) never break the business operation that triggered them.
 */
class Notifier
{
    public function __construct(private PlatformAccess $access, private PlatformSettings $settings) {}

    public function toUser(?User $user, PlatformNotification $notification): void
    {
        if ($user) {
            $this->safely(fn () => $user->notify($notification));
        }
    }

    public function toBusinessOwner(string $businessid, PlatformNotification $notification): void
    {
        $owner = Business::where('businessid', $businessid)->first()?->owner;
        $this->toUser($owner, $notification);
    }

    /** Platform users holding the ability, plus the configured admin mailbox. */
    public function toPlatform(string $ability, PlatformNotification $notification): void
    {
        foreach ($this->platformUsers() as $user) {
            if ($this->access->can($user, $ability)) {
                $this->toUser($user, $notification);
            }
        }

        $email = $this->settings->get('notifications.admin_email');
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->safely(fn () => Notification::route('mail', $email)->notify($notification));
        }
    }

    /** @return iterable<User> */
    public function platformUsers(): iterable
    {
        $ids = PlatformUserRole::pluck('user_id')
            ->merge(User::whereIn('role', config('platform.legacy_admin_roles', []))->pluck('id'))
            ->unique();

        return User::whereIn('id', $ids)->get();
    }

    private function safely(callable $send): void
    {
        try {
            $send();
        } catch (Throwable $e) {
            Log::warning('Notification delivery failed', ['error' => $e->getMessage()]);
        }
    }
}
