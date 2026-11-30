<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\PhoneLoginRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\LegacyPasswordService;
use App\Services\Tenancy\BusinessContext;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private LegacyPasswordService $passwords,
        private AuditLogger $audit,
    ) {}

    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Phone + password login (Mauzo uses phone numbers, not e-mail).
     *
     * Phase 1 changes: brute-force throttling per phone+IP, md5/sha1 legacy hash
     * support with transparent bcrypt upgrade (Laravel 11 otherwise throws a 500
     * on non-bcrypt hashes), audit trail, and the active business is resolved
     * through BusinessContext instead of being trusted from users.businessid.
     */
    public function store(PhoneLoginRequest $request): RedirectResponse
    {
        $phone = trim((string) $request->input('phone'));
        $throttleKey = Str::transliterate(Str::lower($phone).'|'.$request->ip());
        $maxAttempts = (int) config('mauzo.login_max_attempts', 5);

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            event(new Lockout($request));
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->audit->log('auth.lockout', meta: ['phone' => $phone, 'seconds' => $seconds]);

            throw ValidationException::withMessages([
                'phone' => trans('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)]),
            ]);
        }

        // users.phone is not unique at the database level; match Auth::attempt (first row).
        $user = User::where('phone', $phone)->orderBy('id')->first();

        if (! $user || ! $this->passwords->check($user, (string) $request->input('password'))) {
            RateLimiter::hit($throttleKey, (int) config('mauzo.login_decay_seconds', 60));
            $this->audit->log('auth.login_failed', $user, meta: ['phone' => $phone], userId: $user?->id);

            return back()->withErrors([
                'phone' => 'The provided credentials do not match our records.',
            ])->onlyInput('phone');
        }

        RateLimiter::clear($throttleKey);

        if ($this->passwords->upgradeIfNeeded($user, (string) $request->input('password'))) {
            $this->audit->log('auth.password_rehashed', $user, userId: $user->id, businessid: $user->businessid);
        }

        Auth::login($user, $request->filled('remember'));
        $request->session()->regenerate();

        // Verifies users.businessid and populates session('business') for legacy views.
        $business = app(BusinessContext::class)->resolve();

        $this->audit->log('auth.login', $user, businessid: $business?->businessid);

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $this->audit->log('auth.logout');

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
