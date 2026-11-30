<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Business;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'numeric', Rule::unique('users', 'phone')],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Create the user without businessid
        $user = User::create([
            'businessid' => 'MB000000',
            'name' => $request->username,
            'username' => $request->phone,
            'phone' => $request->phone,
            'email' => '',
            'role' => 'Owner',
            'password' => Hash::make($request->password),
            'expdate' => now()->addDays(30), // Set expdate to 30 days from now
        ]);

        // Generate businessid in the format MB + 6-digit user ID
        $business_all = Business::orderBy('id', 'desc')->first();
        //dd($business_all);
        $user->businessid = 'MB25' . str_pad($business_all->id + 1, 4, '0', STR_PAD_LEFT);
        $user->save();  // Save the updated businessid

        // Trigger the Registered event for new user registration
        event(new Registered($user));

        //Create default business
        $business = Business::create([
            'businessid' => $user->businessid,
            'userid' => $user->id,
            'name' => $user->name,
            'country' => "Tanzania",
            'city' => "Dar es Salaam",
            'street' => "",
            'website' => "",
            'currency' => "TZS",
            'type' => 2,
            'phone' => $user->phone,
            'email' => $user->email,
            'img' => "def.png",
            'status' => "Active",
            'expdate' => $user->expdate, //now()->addDays(30), // Set expdate to 30 days from now
        ]);

        // Log the user in after registration
        Auth::login($user);

        // Redirect to the dashboard after successful login
        return redirect()->intended(route('dashboard', absolute: false));
    }
}
