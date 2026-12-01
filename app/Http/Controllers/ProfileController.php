<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Business;
use App\Models\BusinessMembership;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            // Platform staff see their profile inside the platform admin; everyone else in the business layout.
            'layout' => app(\App\Services\Platform\PlatformAccess::class)->isPlatformUser($user) ? 'platform.layouts.app' : 'layouts.business',
            'ownsBusiness' => Business::where('userid', $user->id)->exists(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $old = $user->only(['name', 'email']);
        $user->fill($request->validated());

        // The legacy users table has no email_verified_at column; the Breeze code
        // that reset it produced an SQL error whenever the e-mail changed.

        $user->save();
        app(AuditLogger::class)->log('user.profile_updated', $user, $old, $user->only(['name', 'email']));

        return Redirect::route('profile.edit')->with('status', __('profile-updated'));
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // Deleting an owner would orphan every business, product and transaction they own.
        if (Business::where('userid', $user->id)->exists()) {
            return Redirect::back()->withErrors(
                ['password' => 'Business owners cannot delete their account while they own businesses. Please contact support.'],
                'userDeletion'
            );
        }

        app(AuditLogger::class)->log('user.self_deleted', $user);

        Auth::logout();

        BusinessMembership::where('user_id', $user->id)->delete();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
