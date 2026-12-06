<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out deactivated accounts and forces users holding a temporary
 * password to replace it before using any other part of the system.
 */
class EnforceAccountStatus
{
    /**
     * Routes reachable while a password change is pending.
     *
     * @var array<int, string>
     */
    private const array PASSWORD_CHANGE_ROUTES = ['password.change', 'password.change.update', 'logout'];

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        if (! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', __('Your account has been deactivated.'));
        }

        if ($user->must_change_password && ! $request->routeIs(self::PASSWORD_CHANGE_ROUTES)) {
            return redirect()->route('password.change');
        }

        return $next($request);
    }
}
