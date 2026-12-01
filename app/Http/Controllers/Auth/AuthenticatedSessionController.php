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
            $this->reportSuspicious($phone, $request->ip(), 'Repeated failed sign-in attempts; sign-in temporarily locked');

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
                'phone' => __('The provided credentials do not match our records.'),
            ])->onlyInput('phone');
        }

        // Phase 2: platform-suspended accounts cannot sign in.
        if (($user->status ?? 'Active') !== 'Active') {
            $this->audit->log('auth.login_blocked_suspended', $user, userId: $user->id);

            return back()->withErrors(['phone' => __('Your account has been suspended. Please contact support.')])->onlyInput('phone');
        }

        $recentFailures = \App\Models\AuditLog::where('event', 'auth.login_failed')->where('user_id', $user->id)
            ->where('created_at', '>=', now()->subMinutes(30))->count();
        $knownIp = \App\Models\AuditLog::where('event', 'auth.login')->where('user_id', $user->id)
            ->where('ip_address', $request->ip())->exists();
        $firstLogin = ! \App\Models\AuditLog::where('event', 'auth.login')->where('user_id', $user->id)->exists();

        RateLimiter::clear($throttleKey);

        if ($this->passwords->upgradeIfNeeded($user, (string) $request->input('password'))) {
            $this->audit->log('auth.password_rehashed', $user, userId: $user->id, businessid: $user->businessid);
        }

        Auth::login($user, $request->filled('remember'));
        $request->session()->regenerate();

        // Verifies users.businessid and populates session('business') for legacy views.
        $business = app(BusinessContext::class)->resolve();

        $this->audit->log('auth.login', $user, businessid: $business?->businessid);
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->saveQuietly();

        // Successful sign-in from a new device/IP right after several failures.
        if (! $firstLogin && ! $knownIp && $recentFailures >= 3) {
            $this->reportSuspicious($phone, $request->ip(), "Signed in from a new IP after {$recentFailures} failed attempts", $user);
        }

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

    private function reportSuspicious(string $phone, ?string $ip, string $description, ?User $user = null): void
    {
        $user ??= User::where('phone', $phone)->orderBy('id')->first();
        $notifier = app(\App\Services\Notifications\Notifier::class);
        $notification = new \App\Notifications\SuspiciousAccountActivity($description, $ip, $user ? "{$user->name} ({$phone})" : $phone);

        $this->audit->log('security.suspicious_activity', $user, meta: ['description' => $description, 'phone' => $phone], userId: $user?->id);
        $notifier->toUser($user, $notification);
        $notifier->toPlatform('users.manage', $notification);
    }
}
