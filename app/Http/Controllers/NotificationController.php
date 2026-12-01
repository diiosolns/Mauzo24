<?php

namespace App\Http\Controllers;

use App\Models\Platform\NotificationPreference;
use App\Services\Platform\PlatformAccess;
use Illuminate\Http\Request;

/**
 * In-app notification centre for every signed-in user (business users and
 * platform staff). Users only ever see their own notifications.
 */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $q = $user->notifications();
        if ($request->query('filter') === 'unread') {
            $q->whereNull('read_at');
        }

        return view('notifications.index', [
            'notifications' => $q->paginate(20)->withQueryString(),
            'unread' => $user->unreadNotifications()->count(),
            'layout' => $this->layout($request),
        ]);
    }

    /** Mark as read and follow the notification's link. */
    public function open(Request $request, string $id)
    {
        $n = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $n->markAsRead();
        $url = $n->data['url'] ?? null;

        return $url && str_starts_with($url, url('/')) ? redirect($url) : redirect()->route('notifications.index');
    }

    public function markRead(Request $request, string $id)
    {
        $request->user()->notifications()->whereKey($id)->firstOrFail()->markAsRead();

        return back()->with('success', __('Notification marked as read.'));
    }

    public function markUnread(Request $request, string $id)
    {
        $request->user()->notifications()->whereKey($id)->firstOrFail()->markAsUnread();

        return back();
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', __('All notifications marked as read.'));
    }

    public function preferences(Request $request)
    {
        return view('notifications.preferences', [
            'catalog' => $this->catalogFor($request),
            'prefs' => NotificationPreference::where('user_id', $request->user()->id)->get()->keyBy('notification_key'),
            'hasEmail' => (bool) $request->user()->routeNotificationForMail(),
            'layout' => $this->layout($request),
        ]);
    }

    public function updatePreferences(Request $request)
    {
        foreach (array_keys($this->catalogFor($request)) as $key) {
            NotificationPreference::updateOrCreate(
                ['user_id' => $request->user()->id, 'notification_key' => $key],
                ['via_database' => $request->boolean("prefs.$key.database"), 'via_mail' => $request->boolean("prefs.$key.mail")],
            );
        }

        return back()->with('success', __('Notification preferences saved.'));
    }

    private function catalogFor(Request $request): array
    {
        $platform = app(PlatformAccess::class)->isPlatformUser($request->user());

        return array_filter(config('platform.notifications'), fn ($n) => $n['audience'] === 'all'
            || ($platform && $n['audience'] === 'platform') || (! $platform && $n['audience'] === 'owner')
            || ($platform && $n['audience'] === 'owner' && $request->user()->businesses()->exists()));
    }

    private function layout(Request $request): string
    {
        return app(PlatformAccess::class)->isPlatformUser($request->user()) ? 'platform.layouts.app' : 'layouts.business';
    }
}
