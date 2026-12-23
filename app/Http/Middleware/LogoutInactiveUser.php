<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Signs out a library user an admin disabled while they were logged in.
class LogoutInactiveUser
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::guard('user')->user()?->is_active === false) {
            Auth::guard('user')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        return $next($request);
    }
}
