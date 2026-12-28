<?php

// Student name: __________ | University ID: __________

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthenticatedSessionController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request)
    {
        $key = 'login:'.strtolower($request->username).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['username' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.'])->onlyInput('username');
        }
        if (! Auth::attempt($request->validated() + ['status' => 'active'])) {
            RateLimiter::hit($key, 60);
            $disabled = User::where('username', $request->username)->where('status', 'inactive')->first();
            $message = $disabled && Hash::check($request->password, $disabled->password)
                ? 'Your account is inactive.' : 'The username or password is incorrect.';

            return back()->withErrors(['username' => $message])->onlyInput('username');
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        $user = $request->user();
        $request->session()->put(['user_id' => $user->id, 'role_id' => $user->role_id, 'department_id' => $user->department_id]);

        return redirect()->route('dashboard');
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You signed out successfully.');
    }
}
