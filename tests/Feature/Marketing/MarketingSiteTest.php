<?php

/*
 * Public marketing site: pages, live pricing, contact form (spam guards, notifications) and the
 * platform inbox for website messages.
 */

use App\Models\AuditLog;
use App\Models\Marketing\ContactMessage;
use App\Models\Platform\SubscriptionPlan;
use App\Models\Platform\SubscriptionPlanPrice;
use App\Notifications\ContactMessageReceived;
use App\Services\Platform\PlatformSettings;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;

function contactPayload(array $over = []): array
{
    return $over + [
        'name' => 'Asha Mwinyi', 'phone' => '0712 345 678', 'email' => 'asha@example.test', 'business_name' => 'Duka la Asha',
        'subject' => 'demo', 'message' => 'Ningependa onyesho la mfumo kwa duka langu la Kariakoo.',
        '_ft' => Crypt::encryptString((string) now()->subSeconds(30)->getTimestamp()), 'website' => '',
    ];
}

test('every marketing page renders for guests with the contact details and the WhatsApp button', function () {
    seedPlans();
    foreach (['home', 'pricing', 'aboutus', 'contactus', 'support', 'blog'] as $name) {
        $this->get(route($name))->assertOk()
            ->assertSee('+255 752 194092')->assertSee('diiosolns@gmail.com')->assertSee('Dar es Salaam, Tanzania')
            ->assertSee('https://wa.me/255752194092', false)
            ->assertSee('frontend/css/site.css', false)
            ->assertSee(route('register'), false)->assertSee(route('login'), false);
    }
    $this->get(route('blog.show', 'stock-control-for-small-shops'))->assertOk()->assertSee('Stock control for small shops');
    $this->get('/blog/does-not-exist')->assertNotFound();
    $this->get('/about')->assertRedirect('/aboutus');
    $this->get('/contact')->assertRedirect('/contactus');
    $xml = $this->get(route('sitemap'))->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
    expect($xml)->toContain(route('pricing'))->toContain(route('blog.show', 'know-your-real-profit'));
});

test('pages follow the visitor language (Kiswahili and English)', function () {
    seedPlans();
    $this->post(route('language.switch', 'sw'));
    $this->get(route('home'))->assertOk()->assertSee('lang="sw"', false)->assertSee('Endesha duka lako')->assertSee('Anza majaribio');
    $this->get(route('blog.show', 'know-your-real-profit'))->assertSee('Fedha kwenye droo si faida');
    $this->post(route('language.switch', 'en'));
    $this->get(route('home'))->assertSee('lang="en"', false)->assertSee('Run your shop');
});

test('pricing shows exactly the public plans and active prices billed by the system', function () {
    seedPlans();
    $html = $this->get(route('pricing'))->assertOk()->getContent();
    foreach (['basic' => ['15,000', '42,000', '150,000'], 'standard' => ['30,000', '85,000', '300,000'], 'premium' => ['60,000', '170,000', '600,000']] as $prices) {
        foreach ($prices as $p) {
            expect($html)->toContain($p);
        }
    }
    expect($html)->not->toContain('Legacy (grandfathered)')        // not public
        ->toContain('Up to 3 users')->toContain('Up to 300 products')->toContain('Unlimited users')
        ->toContain('save 7%')->toContain('save 17%');                // quarterly 85,000 vs 3×30,000; annual 300,000 vs 12×30,000

    // A price change in Platform → Plans & pricing shows on the website at once.
    $standard = SubscriptionPlan::where('code', 'standard')->firstOrFail();
    SubscriptionPlanPrice::where('plan_id', $standard->id)->where('billing_cycle', 'monthly')->update(['price' => 35000]);
    $this->get(route('pricing'))->assertSee('35,000')->assertDontSee('>30,000<', false);
    $this->get(route('home'))->assertSee('35,000');

    // Inactive prices and hidden plans disappear.
    SubscriptionPlanPrice::where('plan_id', $standard->id)->where('billing_cycle', 'annual')->update(['is_active' => false]);
    expect($this->get(route('pricing'))->getContent())->not->toContain('300,000');
    SubscriptionPlan::where('code', 'premium')->update(['is_public' => false]);
    expect($this->get(route('pricing'))->getContent())->not->toContain('60,000');
});

test('pricing without any public plan shows a contact prompt instead of made-up prices', function () {
    $this->get(route('pricing'))->assertOk()->assertSee('Our price list is being updated')->assertSee(route('contactus', ['subject' => 'sales']), false);
    $this->get(route('home'))->assertOk()->assertDontSee('Most popular');
});

test('the contact form stores the message and notifies the platform staff and the business inbox', function () {
    Notification::fake();
    $support = platformUser('support');
    $finance = platformUser('finance');   // has no messages.manage

    $this->post(route('contactus.send'), contactPayload())->assertRedirect(route('contactus'))->assertSessionHas('contact_sent');
    $msg = ContactMessage::sole();
    expect($msg->name)->toBe('Asha Mwinyi')->and($msg->subject)->toBe('demo')->and($msg->status)->toBe('new')
        ->and($msg->business_name)->toBe('Duka la Asha')->and($msg->whatsappNumber())->toBe('255712345678');

    Notification::assertSentTo($support, ContactMessageReceived::class);
    Notification::assertNotSentTo($finance, ContactMessageReceived::class);
    Notification::assertSentTo(new AnonymousNotifiable, ContactMessageReceived::class,
        fn ($n, $channels, $notifiable) => ($notifiable->routes['mail'] ?? null) === 'diiosolns@gmail.com');

    $this->get(route('contactus'))->assertSee('your message has been sent');
});

test('the contact form validates input and needs a phone number or an e-mail', function () {
    $this->from(route('contactus'))->post(route('contactus.send'), contactPayload(['phone' => '', 'email' => '']))
        ->assertSessionHasErrors(['phone', 'email']);
    $this->from(route('contactus'))->post(route('contactus.send'), contactPayload(['message' => 'short', 'subject' => 'hack', 'phone' => 'abc']))
        ->assertSessionHasErrors(['message', 'subject', 'phone']);
    $this->post(route('contactus.send'), contactPayload(['email' => '']))->assertSessionHasNoErrors();   // phone alone is enough
    expect(ContactMessage::count())->toBe(1);
});

test('spam guards: the hidden field and instant submissions are accepted silently but not stored', function () {
    Notification::fake();
    $this->post(route('contactus.send'), contactPayload(['website' => 'http://spam.example']))->assertSessionHas('contact_sent');
    $this->post(route('contactus.send'), contactPayload(['_ft' => Crypt::encryptString((string) now()->getTimestamp())]))->assertSessionHas('contact_sent');
    $this->post(route('contactus.send'), contactPayload(['_ft' => 'forged']))->assertSessionHas('contact_sent');
    expect(ContactMessage::count())->toBe(0);
    Notification::assertNothingSent();
});

test('the contact form is rate limited', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->post(route('contactus.send'), contactPayload(['name' => 'Sender '.$i]))->assertRedirect();
    }
    $this->post(route('contactus.send'), contactPayload())->assertStatus(429);
    expect(ContactMessage::count())->toBe(5);
});

test('platform inbox: only staff with messages.manage can read and handle website messages', function () {
    $msg = ContactMessage::create(['name' => 'Juma', 'phone' => '0754000111', 'subject' => 'sales', 'message' => 'Bei ya Premium kwa matawi matatu?', 'status' => 'new']);
    $support = platformUser('support');

    $this->actingAs($support)->get(route('platform.messages.index'))->assertOk()->assertSee('Juma')->assertSee('Pricing and plans');
    $this->actingAs($support)->get(route('platform.messages.show', $msg))->assertOk()->assertSee('Bei ya Premium')->assertSee('https://wa.me/255754000111', false);
    $this->actingAs($support)->put(route('platform.messages.update', $msg), ['status' => 'handled', 'notes' => 'Called him, sending a quote.'])
        ->assertRedirect(route('platform.messages.show', $msg));
    $msg->refresh();
    expect($msg->status)->toBe('handled')->and($msg->handled_by)->toBe($support->id)->and($msg->notes)->toContain('quote')
        ->and(AuditLog::where('event', 'platform.contact_message_updated')->exists())->toBeTrue();
    $this->actingAs($support)->get(route('platform.messages.index', ['status' => 'new']))->assertDontSee('Bei ya Premium');

    $this->actingAs(platformUser('finance'))->get(route('platform.messages.index'))->assertForbidden();
    [$owner] = ownerWithBusiness();
    $this->actingAs($owner)->get(route('platform.messages.show', $msg))->assertForbidden();
    auth()->logout();
    $this->get(route('platform.messages.index'))->assertRedirect(route('login'));
});

test('signed-in users see a link to their dashboard instead of sign-up', function () {
    [$owner] = ownerWithBusiness();
    $this->actingAs($owner)->get(route('home'))->assertOk()->assertSee('Open dashboard')->assertSee(route('dashboard'), false);
});

test('the website uses the support contacts and platform name from Platform settings, with blanks falling back', function () {
    seedPlans();
    $settings = app(PlatformSettings::class);
    $settings->set('support.email', 'help@mauzo24.example');
    $settings->set('support.phone', '+255 711 222 333');
    $settings->set('support.whatsapp', '0744 555 666');
    $settings->set('support.address', 'Mikocheni, Dar es Salaam');
    $settings->set('branding.platform_name', 'Mauzo24 Pro');

    foreach (['home', 'pricing', 'aboutus', 'contactus', 'support', 'blog'] as $name) {
        $this->get(route($name))->assertOk()
            ->assertSee('+255 711 222 333')->assertSee('help@mauzo24.example')->assertSee('Mikocheni, Dar es Salaam')
            ->assertSee('https://wa.me/255744555666', false)->assertSee('Mauzo24 Pro')
            ->assertDontSee('diiosolns@gmail.com')->assertDontSee('+255 752 194092')->assertDontSee('wa.me/255752194092', false);
    }

    // Contact-form messages go to the support e-mail.
    Notification::fake();
    $this->post(route('contactus.send'), contactPayload())->assertRedirect(route('contactus'));
    Notification::assertSentTo(new AnonymousNotifiable, ContactMessageReceived::class,
        fn ($n, $channels, $notifiable) => ($notifiable->routes['mail'] ?? null) === 'help@mauzo24.example');

    // WhatsApp left blank: the support phone is used. Everything blank: the defaults come back.
    $settings->set('support.whatsapp', '');
    $this->get(route('contactus'))->assertSee('https://wa.me/255711222333', false);
    foreach (['support.email', 'support.phone', 'support.address'] as $key) {
        $settings->set($key, '');
    }
    $this->get(route('contactus'))->assertSee('+255 752 194092')->assertSee('diiosolns@gmail.com')
        ->assertSee('Dar es Salaam, Tanzania')->assertSee('https://wa.me/255752194092', false);
});
