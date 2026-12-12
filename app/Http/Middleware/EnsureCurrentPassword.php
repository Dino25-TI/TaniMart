<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureCurrentPassword
{
    public function handle(Request $request, Closure $next)
    {
        if ($user = $request->user()) {
            $key = 'auth_password_hash.' . $user->id;
            $hash = $user->getAuthPassword();
            $stored = $request->session()->get($key);
            $guard = Auth::guard('web');
            $rememberHash = $guard->viaRemember()
                ? (explode('|', (string) $request->cookie($guard->getRecallerName()))[2] ?? '')
                : null;
            if (($stored !== null && !hash_equals($hash, $stored))
                || ($rememberHash !== null && !hash_equals($hash, $rememberHash))) {
                Auth::guard('web')->logoutCurrentDevice();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                throw new AuthenticationException('Unauthenticated.', ['web']);
            }
            $request->session()->put($key, $hash);
        }

        // A password change in this session keeps this device signed in.
        $response = $next($request);
        if ($user = $request->user()) {
            $request->session()->put('auth_password_hash.' . $user->id, $user->getAuthPassword());
        }
        return $response;
    }
}
