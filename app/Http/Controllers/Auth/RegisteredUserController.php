<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Tenancy\BusinessContext;
use App\Services\Tenancy\BusinessIdGenerator;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View|RedirectResponse
    {
        if (! app(\App\Services\Platform\PlatformSettings::class)->bool('flags.registration_open')) {
            return redirect()->route('login')->withErrors(['phone' => __('New registrations are currently closed. Please contact support.')]);
        }

        return view('auth.register');
    }

    /**
     * Register an Owner and their default business.
     *
     * Phase 1 fixes: the businessid used to be guessed as MAX(business.id)+1,
     * which crashed on an empty table and could collide under concurrency, and
     * user + business were created outside a transaction (a failure left an
     * orphan user with businessid 'MB000000'). `username` (= phone) is unique in
     * the database but was not validated, producing a raw SQL error.
     */
    public function store(Request $request, BusinessIdGenerator $ids, AuditLogger $audit): RedirectResponse
    {
        $settings = app(\App\Services\Platform\PlatformSettings::class);
        if (! $settings->bool('flags.registration_open')) {
            return redirect()->route('login')->withErrors(['phone' => __('New registrations are currently closed. Please contact support.')]);
        }

        $request->validate([
            'username' => ['required', 'string', 'max:100'],   // the business / brand name
            'phone' => ['required', 'numeric', 'max_digits:20',
                Rule::unique('users', 'phone'), Rule::unique('users', 'username')],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [], ['username' => __('business / brand name')]);

        $expdate = now()->addDays(30);

        [$user, $business] = DB::transaction(function () use ($request, $ids, $expdate) {
            $user = User::create([
                'businessid' => BusinessIdGenerator::PLACEHOLDER,
                'name' => $request->username,
                'username' => $request->phone,
                'phone' => $request->phone,
                'email' => '',
                'role' => 'Owner',
                'password' => Hash::make($request->password),
                'expdate' => $expdate,
            ]);

            $business = Business::create([
                'businessid' => BusinessIdGenerator::PLACEHOLDER,
                'userid' => $user->id,
                'name' => $user->name,
                'country' => 'Tanzania',
                'city' => 'Dar es Salaam',
                'street' => '',
                'website' => '',
                'currency' => 'TZS',
                'type' => 2,
                'phone' => $user->phone,
                'email' => '',
                'img' => 'def.png',
                'status' => 'Active',
                'expdate' => $expdate,
            ]);

            $business->businessid = $ids->forBusiness($business);
            $business->save();

            $user->businessid = $business->businessid;
            $user->save();

            return [$user, $business];
        });

        app(BusinessContext::class)->grantMembership($business->businessid, $user, 'Owner', 'owner');

        // Phase 2: free trial + platform notification
        app(\App\Services\Platform\BusinessAdministration::class)->recordStatus($business, null, 'Active', 'Self-registration', $user);
        if ($settings->bool('flags.trial_on_registration') && \App\Models\Platform\SubscriptionPlan::exists()) {
            app(\App\Services\Subscriptions\SubscriptionService::class)->startTrial($business->businessid, $user);
        }
        app(\App\Services\Notifications\Notifier::class)->toPlatform('businesses.view', new \App\Notifications\BusinessRegistered($business));

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        $audit->log('auth.registered', $user, new: ['businessid' => $business->businessid], businessid: $business->businessid);

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
