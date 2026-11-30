<?php

use App\Models\Platform\NotificationPreference;
use App\Notifications\PlatformAnnouncementNotification;
use App\Notifications\SuspiciousAccountActivity;
use App\Services\Platform\PlatformSettings;
use Illuminate\Support\Facades\Notification;

beforeEach(fn () => seedPlans());

test('users only see their own notifications and can mark them read/unread', function () {
    [$a] = ownerWithBusiness();
    [$b] = ownerWithBusiness();
    $a->notify(new SuspiciousAccountActivity('A-ONLY'));
    $b->notify(new SuspiciousAccountActivity('B-ONLY'));
    $n = $a->notifications()->first();

    $this->actingAs($a)->get(route('notifications.index'))->assertOk()->assertSee('A-ONLY')->assertDontSee('B-ONLY');
    $this->actingAs($a)->post(route('notifications.read', $b->notifications()->first()->id))->assertNotFound();

    $this->actingAs($a)->post(route('notifications.read', $n->id));
    expect($n->fresh()->read_at)->not->toBeNull();
    $this->actingAs($a)->post(route('notifications.unread', $n->id));
    expect($n->fresh()->read_at)->toBeNull();
    $this->actingAs($a)->post(route('notifications.read-all'));
    expect($a->unreadNotifications()->count())->toBe(0);
});

test('opening a notification marks it read and follows its link', function () {
    [$owner, $biz] = ownerWithBusiness();
    activePaidSubscription($biz, 'basic');
    $n = $owner->notifications()->where('data', 'like', '%payment_received%')->firstOrFail();

    $this->actingAs($owner)->get(route('notifications.open', $n->id))->assertRedirect(route('billing.index'));
    expect($n->fresh()->read_at)->not->toBeNull();
});

test('the business layout shows the unread badge and real notifications', function () {
    [$owner] = ownerWithBusiness();
    $owner->notify(new SuspiciousAccountActivity('Bell test'));

    $this->actingAs($owner)->get(route('sales.index'))->assertOk()->assertSee('Bell test')->assertDontSee('Added 3 New Images');
});

test('preferences can disable a channel', function () {
    Notification::fake();
    [$owner] = ownerWithBusiness(['email' => 'owner@example.com']);

    $this->actingAs($owner)->put(route('notifications.preferences.update'), ['prefs' => [
        'suspicious_activity' => ['database' => '1', 'mail' => '0'],
    ]])->assertSessionHas('success');

    $owner->notify(new SuspiciousAccountActivity('x'));
    Notification::assertSentTo($owner, SuspiciousAccountActivity::class, fn ($n, $channels) => $channels === ['database']);
});

test('e-mail is sent only when enabled and the user has an address', function () {
    Notification::fake();
    [$withEmail] = ownerWithBusiness(['email' => 'a@example.com']);
    [$noEmail] = ownerWithBusiness(['email' => '']);

    $withEmail->notify(new SuspiciousAccountActivity('x'));
    $noEmail->notify(new SuspiciousAccountActivity('x'));
    Notification::assertSentTo($withEmail, SuspiciousAccountActivity::class, fn ($n, $c) => in_array('mail', $c, true));
    Notification::assertSentTo($noEmail, SuspiciousAccountActivity::class, fn ($n, $c) => $c === ['database']);

    app(PlatformSettings::class)->set('notifications.mail_enabled', false);
    $withEmail->notify(new SuspiciousAccountActivity('y'));
    Notification::assertSentTo($withEmail, SuspiciousAccountActivity::class, fn ($n, $c) => $c === ['database'] && $n->description === 'y');
});

test('mail rendering works end-to-end with the array mailer', function () {
    [$owner] = ownerWithBusiness(['email' => 'mail@example.com']);
    $owner->notify(new SuspiciousAccountActivity('Rendered mail'));

    expect($owner->notifications()->count())->toBe(1);
});

test('announcements reach the chosen audience', function () {
    Notification::fake();
    [$owner, $biz] = ownerWithBusiness();
    $worker = employeeOf($biz);
    $admin = platformUser('admin');

    $this->actingAs($admin)->post(route('platform.announcements.store'), [
        'title' => 'Maintenance Sunday', 'body' => 'System down 02:00-03:00', 'audience' => 'owners', 'level' => 'warning',
    ])->assertSessionHas('success');

    Notification::assertSentTo($owner, PlatformAnnouncementNotification::class);
    Notification::assertNotSentTo($worker, PlatformAnnouncementNotification::class);
    expect(\App\Models\Platform\PlatformAnnouncement::sole()->recipients_count)->toBeGreaterThanOrEqual(1);
});

test('announcements can be disabled by flag', function () {
    app(PlatformSettings::class)->set('flags.announcements', false);

    $this->actingAs(platformUser('admin'))->post(route('platform.announcements.store'), [
        'title' => 'x', 'body' => 'y', 'audience' => 'all', 'level' => 'info',
    ])->assertForbidden();
});

test('preferences page lists the right notification types per audience', function () {
    [$owner] = ownerWithBusiness();
    $this->actingAs($owner)->get(route('notifications.preferences'))->assertOk()->assertSee('Upcoming renewal')->assertDontSee('New business registration');
    $this->actingAs(platformUser())->get(route('notifications.preferences'))->assertOk()->assertSee('New business registration');
});
