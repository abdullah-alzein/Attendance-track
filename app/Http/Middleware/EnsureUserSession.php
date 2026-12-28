<?php

// Student name: __________ | University ID: __________

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureUserSession
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user->status !== 'active' || $request->session()->get('user_id') !== $user->id
            || $request->session()->get('role_id') !== $user->role_id
            || $request->session()->get('department_id') !== $user->department_id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['username' => 'Please sign in again.']);
        }

        return $next($request);
    }
}
