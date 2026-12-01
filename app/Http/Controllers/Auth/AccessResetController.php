<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Platform\UserAdministration;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/**
 * One-time access reset links issued by platform support (Platform → Users →
 * Reset access). Tokens are single-use, expire after 60 minutes, and only
 * their SHA-256 hash is stored.
 */
class AccessResetController extends Controller
{
    public function __construct(private UserAdministration $users) {}

    public function show(string $token)
    {
        $reset = $this->users->findUsableToken($token);

        return view('auth.access-reset', ['token' => $token, 'valid' => (bool) $reset, 'user' => $reset?->user]);
    }

    public function store(Request $request, string $token)
    {
        $reset = $this->users->findUsableToken($token);
        if (! $reset) {
            return redirect()->route('access-reset.show', $token);
        }
        $request->validate([
            'phone' => ['required', 'string', \Illuminate\Validation\Rule::in([$reset->user->phone])], // proves possession of the account identifier
            'password' => ['required', 'confirmed', Password::defaults()],
        ], ['phone.in' => 'The phone number does not match this account.']);

        $this->users->consumeAccessReset($reset, $request->input('password'));

        return redirect()->route('login')->with('status', __('Your password has been reset. You can now sign in.'));
    }
}
