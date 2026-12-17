<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffMfa
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->can('security.mfa.required') && $user->two_factor_confirmed_at === null) {
            return redirect()->route('security.edit');
        }

        return $next($request);
    }
}
