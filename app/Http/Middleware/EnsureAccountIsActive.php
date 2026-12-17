<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user !== null
            && (
                ! $user->is_active
                || $request->session()->get('auth.session_version') !== $user->session_version
            )
        ) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->guest(route('login'))
                ->with('status', __('Your session is no longer valid. Please log in again to continue.'));
        }

        return $next($request);
    }
}
