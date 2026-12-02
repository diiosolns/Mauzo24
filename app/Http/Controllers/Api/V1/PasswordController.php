<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\PasswordChangeRequest;
use App\Models\Api\PersonalAccessToken;
use App\Models\User;
use App\Services\Api\TokenService;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\LegacyPasswordService;
use App\Support\Api\ApiResponse;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

/**
 * Phase 9 — password reset (e-mailed link / token, same broker as the web) and password change.
 * Every password change or reset revokes the user's API tokens on other devices.
 */
class PasswordController extends Controller
{
    public function __construct(private TokenService $tokens, private AuditLogger $audit) {}

    /** Always answers the same way, so it cannot be used to discover which e-mails have accounts. */
    public function forgot(Request $request)
    {
        $request->validate(['email' => ['required', 'email', 'max:150']]);
        $status = Password::sendResetLink(['email' => strtolower(trim($request->input('email')))]);
        $this->audit->log('auth.password_reset_requested', meta: ['channel' => 'api', 'result' => $status]);

        return ApiResponse::message(__('If an account uses this e-mail address, a password reset link has been sent to it.'), 202);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => ['required', 'string', 'max:200'],
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'confirmed', PasswordRule::min(8), 'max:255'],
        ]);
        $resetUser = null;
        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) use (&$resetUser) {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
            $resetUser = $user;
        });
        if ($status !== Password::PASSWORD_RESET) {
            return ApiResponse::error('invalid_reset_token', __($status), 422, ['errors' => ['token' => [__($status)]]]);
        }
        $this->tokens->revokeAll($resetUser, 'password_reset');
        $this->audit->log('auth.password_reset', $resetUser, meta: ['channel' => 'api'], userId: $resetUser->id);

        return ApiResponse::message(__('Your password has been reset. You can now sign in.'));
    }

    public function change(PasswordChangeRequest $request, LegacyPasswordService $passwords)
    {
        $user = $request->user();
        if (! $passwords->check($user, (string) $request->input('current_password'))) {
            return ApiResponse::error('validation_failed', __('validation.current_password'), 422, ['errors' => ['current_password' => [__('validation.current_password')]]]);
        }
        $current = $user->currentAccessToken();
        $currentId = $current instanceof PersonalAccessToken ? $current->id : null;
        $logoutOthers = $request->boolean('logout_other_devices', true);
        // The User model revokes the other tokens itself when the password changes (Phase 10).
        $revoked = $logoutOthers ? $user->tokens()->when($currentId, fn ($q) => $q->where('id', '!=', $currentId))->count() : 0;
        User::$keepTokensOnPasswordChange = ! $logoutOthers;
        try {
            $user->forceFill(['password' => Hash::make($request->input('password'))])->save();
        } finally {
            User::$keepTokensOnPasswordChange = false;
        }
        $this->audit->log('auth.password_changed', $user, meta: ['channel' => 'api', 'revoked_tokens' => $revoked]);

        return ApiResponse::message(__('Password changed.'), 200, ['revoked_tokens' => $revoked]);
    }
}
