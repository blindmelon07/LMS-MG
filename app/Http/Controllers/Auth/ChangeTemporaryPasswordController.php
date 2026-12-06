<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangeTemporaryPasswordRequest;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class ChangeTemporaryPasswordController extends Controller
{
    /**
     * Show the mandatory first-login password change form.
     */
    public function edit(Request $request): Response|RedirectResponse
    {
        if (! $request->user()->must_change_password) {
            return to_route('dashboard');
        }

        return Inertia::render('auth/change-password', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    /**
     * Replace the temporary password with the user's own password.
     */
    public function update(ChangeTemporaryPasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->forceFill([
            'password' => $request->validated('password'),
            'must_change_password' => false,
            'temporary_password_expires_at' => null,
        ])->save();

        Audit::record('user.password_changed', $user, 'Replaced temporary password');

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Password changed. Welcome to LILA-HUB!')]);

        return to_route('dashboard');
    }
}
