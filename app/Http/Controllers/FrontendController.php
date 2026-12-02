<?php

namespace App\Http\Controllers;

use App\Models\Marketing\ContactMessage;
use App\Notifications\ContactMessageReceived;
use App\Services\Marketing\PricingCatalog;
use App\Services\Notifications\Notifier;
use App\Services\Platform\PlatformSettings;
use App\Support\Marketing\Articles;
use App\Support\Marketing\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Public marketing site: home, pricing (live from the plans the system bills), about,
 * contact form (stored + platform staff notified), support, resources, sitemap.
 */
class FrontendController extends Controller
{
    public function __construct(private PricingCatalog $pricing) {}

    public function index(): View
    {
        return view('frontend.index', ['pricing' => $this->pricing->get(), 'articles' => array_slice(Articles::all(), 0, 3)]);
    }

    public function pricing(): View
    {
        return view('frontend.pricing', ['pricing' => $this->pricing->get()]);
    }

    public function aboutus(): View
    {
        return view('frontend.aboutus', ['pricing' => $this->pricing->get()]);
    }

    public function support(): View
    {
        return view('frontend.support');
    }

    public function blog(): View
    {
        return view('frontend.blog', ['articles' => Articles::all()]);
    }

    public function article(string $slug): View
    {
        $article = Articles::find($slug) ?? abort(404);
        $more = array_values(array_filter(Articles::all(), fn ($a) => $a['slug'] !== $slug));

        return view('frontend.article', ['article' => $article, 'more' => array_slice($more, 0, 2)]);
    }

    public function contactus(Request $request): View
    {
        $subject = (string) $request->query('subject', '');

        return view('frontend.contactus', [
            'subjects' => config('marketing.contact_subjects'),
            'selected' => array_key_exists($subject, config('marketing.contact_subjects')) ? $subject : old('subject', 'sales'),
            'plan' => (string) $request->query('plan', ''),
            'formToken' => Crypt::encryptString((string) now()->getTimestamp()),
        ]);
    }

    public function sendMessage(Request $request, Notifier $notifier): RedirectResponse
    {
        // Spam guards: a hidden field people never fill, and a minimum time on the page.
        if (filled($request->input('website')) || $this->tooFast((string) $request->input('_ft'))) {
            return redirect()->route('contactus')->with('contact_sent', true);   // look successful, store nothing
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{9,20}$/'],
            'email' => ['nullable', 'required_without:phone', 'email:filter', 'max:190'],
            'business_name' => ['nullable', 'string', 'max:150'],
            'subject' => ['required', Rule::in(array_keys(config('marketing.contact_subjects')))],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ], [], [
            'name' => __('name'), 'phone' => __('phone'), 'email' => __('email'),
            'business_name' => __('business name'), 'subject' => __('subject'), 'message' => __('message'),
        ]);

        $contact = ContactMessage::create($data + [
            'locale' => app()->getLocale(), 'ip' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255), 'status' => ContactMessage::NEW,
        ]);

        // Platform staff who answer messages (in-app + e-mail) and the address the business publishes.
        $notifier->toPlatform('messages.manage', new ContactMessageReceived($contact));
        $to = Contact::notifyEmail();
        if (filter_var($to, FILTER_VALIDATE_EMAIL) && strcasecmp((string) $to, (string) app(PlatformSettings::class)->get('notifications.admin_email')) !== 0) {
            try {
                Notification::route('mail', $to)->notifyNow(new ContactMessageReceived($contact), ['mail']);
            } catch (\Throwable $e) {
                report($e);   // the message is saved; e-mail problems must not lose it
            }
        }

        return redirect()->route('contactus')->with('contact_sent', true);
    }

    public function sitemap(): Response
    {
        $urls = [route('home'), route('pricing'), route('aboutus'), route('contactus'), route('support'), route('blog')];
        foreach (Articles::all() as $a) {
            $urls[] = route('blog.show', $a['slug']);
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>'.e($u).'</loc></url>'."\n";
        }

        return response($xml."</urlset>\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function tooFast(string $token): bool
    {
        try {
            $started = (int) Crypt::decryptString($token);
        } catch (\Throwable) {
            return true;   // missing or forged token
        }

        return now()->getTimestamp() - $started < 3;
    }
}
