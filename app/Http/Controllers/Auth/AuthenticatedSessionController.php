<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use App\Models\User;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    /*public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }*/


    /*public function store(Request $request)
    {
        $request->validate([
            'phone' => 'required',
            'password' => 'required',
        ]);

        $credentials = $request->only('phone', 'password');

        if (Auth::attempt($credentials, $request->filled('remember'))) {
            $request->session()->regenerate();

            //return redirect()->intended(RouteServiceProvider::HOME);
            return redirect()->intended(route('dashboard', absolute: false));
        }

        return back()->withErrors([
            'phone' => 'The provided credentials do not match our records.',
        ])->withInput();
    }*/

    public function store(Request $request)
    {
        $request->validate([
            'phone' => 'required',
            'password' => 'required',
        ]);

        $credentials = $request->only('phone', 'password');

        if (Auth::attempt($credentials, $request->filled('remember'))) {
            $request->session()->regenerate();

            // Retrieve the authenticated user
            $user = Auth::user();

            // Load the associated business details for the user
            $business = $user->business;

            // Store business details in session
            if ($business) {
                // Store business details in session
                $request->session()->put('business', [
                    'id' => $business->id,
                    'businessid' => $business->businessid,
                    'name' => $business->name,
                    'country' => $business->country,
                    'city' => $business->city,
                    'street' => $business->street,
                    'website' => $business->website,
                    'currency' => $business->currency,
                    'type' => $business->type,
                    'phone' => $business->phone,
                    'email' => $business->email,
                    'img' => $business->img,
                    'status' => $business->status,
                    'expdate' => $business->expdate,
                ]);
            } 

            return redirect()->intended(route('dashboard', absolute: false));
        }

        return back()->withErrors([
            'phone' => 'The provided credentials do not match our records.',
        ])->withInput();
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
