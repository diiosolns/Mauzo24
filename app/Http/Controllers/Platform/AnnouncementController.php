<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Platform\PlatformAnnouncement;
use App\Models\User;
use App\Notifications\PlatformAnnouncementNotification;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\Notifier;
use App\Services\Platform\PlatformSettings;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index()
    {
        return view('platform.announcements.index', [
            'announcements' => PlatformAnnouncement::with('author')->latest('id')->paginate(15),
            'enabled' => app(PlatformSettings::class)->bool('flags.announcements'),
            'audiences' => ['all' => 'Everyone', 'owners' => 'Business owners', 'admins' => 'Platform staff'],
        ]);
    }

    public function store(Request $request, Notifier $notifier, AuditLogger $audit)
    {
        abort_unless(app(PlatformSettings::class)->bool('flags.announcements'), 403, __('Announcements are disabled in platform settings.'));
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'body' => 'required|string|max:5000',
            'audience' => 'required|in:all,owners,admins',
            'level' => 'required|in:info,warning,critical',
        ]);

        $announcement = PlatformAnnouncement::create($data + ['created_by' => $request->user()->id]);
        $notification = new PlatformAnnouncementNotification($announcement);
        $count = 0;

        if ($data['audience'] === 'admins') {
            foreach ($notifier->platformUsers() as $u) {
                $notifier->toUser($u, $notification);
                $count++;
            }
        } else {
            $query = User::query()->where(fn ($q) => $q->whereNull('status')->orWhere('status', 'Active'));
            if ($data['audience'] === 'owners') {
                $query->whereIn('id', \App\Models\Business::select('userid'));
            }
            $query->orderBy('id')->chunkById(200, function ($users) use ($notifier, $notification, &$count) {
                foreach ($users as $u) {
                    $notifier->toUser($u, $notification);
                    $count++;
                }
            });
        }

        $announcement->update(['recipients_count' => $count, 'sent_at' => now()]);
        $audit->log('platform.announcement_sent', $announcement, new: $data + ['recipients' => $count], businessid: '');

        return back()->with('success', __('Announcement sent to :v1 user(s).', ['v1' => $count]));
    }
}
