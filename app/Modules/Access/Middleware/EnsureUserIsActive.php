<?php

namespace App\Modules\Access\Middleware;

use App\Modules\Access\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs out a deactivated user on their next request.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! $user->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                abort(Response::HTTP_UNAUTHORIZED, __('auth.deactivated'));
            }

            return redirect()->route('access.login')->with('error', __('auth.deactivated'));
        }

        return $next($request);
    }
}
