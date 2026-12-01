<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\PhoneLoginRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\LoginGuard;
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
        private LoginGuard $guard,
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
        // Phase 9: the checks are shared with the API sign-in (App\Services\Auth\LoginGuard).
        [$result, $user, $seconds] = $this->guard->check($phone, (string) $request->input('password'), $request->ip());

        if ($result === LoginGuard::LOCKED) {
            event(new Lockout($request));

            throw ValidationException::withMessages([
                'phone' => trans('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)]),
            ]);
        }
        if ($result === LoginGuard::INVALID) {
            return back()->withErrors([
                'phone' => __('The provided credentials do not match our records.'),
            ])->onlyInput('phone');
        }
        // Phase 2: platform-suspended accounts cannot sign in.
        if ($result === LoginGuard::SUSPENDED) {
            return back()->withErrors(['phone' => __('Your account has been suspended. Please contact support.')])->onlyInput('phone');
        }

        Auth::login($user, $request->filled('remember'));
        $request->session()->regenerate();

        // Verifies users.businessid and populates session('business') for legacy views.
        $business = app(BusinessContext::class)->resolve();
        $this->guard->recordLogin($user, $request->ip(), $business?->businessid);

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
