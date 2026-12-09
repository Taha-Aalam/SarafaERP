<?php

namespace App\Http\Controllers;

use App\Models\LoginHistory;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $demoUsers = collect();

        if (config('app.demo_login_enabled', false)) {
            $demoUsers = User::query()
                ->where('email', 'like', '%@sarafaerp.in')
                ->where('is_active', true)
                ->with('branch')
                ->orderBy('role')
                ->orderBy('name')
                ->get();
        }

        return view('auth.login', [
            'demoUsers' => $demoUsers,
        ]);
    }

    public function demoLogin(Request $request, User $user)
    {
        // Passwordless sign-in is a demo-only convenience. It must never be
        // reachable on a production deployment, even if the flag is
        // accidentally flipped on there.
        abort_unless(config('app.demo_login_enabled', false), 404);
        abort_if(app()->environment('production'), 404);

        abort_unless(Str::endsWith(Str::lower($user->email), '@sarafaerp.in'), 403);
        abort_unless($user->is_active, 403);

        Auth::login($user);
        $request->session()->regenerate();

        Log::info('Demo login for '.$user->email.' at '.now()->toDateTimeString());

        return redirect()->route($user->hasRole('artisan') ? 'workshop.index' : 'dashboard');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email|max:254',
            'password' => 'required|string|max:128',
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ])->onlyInput('email');
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();

            if (! $user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                LoginHistory::create([
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'status' => 'blocked_inactive',
                    'logged_in_at' => now(),
                ]);

                return back()->withErrors([
                    'email' => 'Your account has been deactivated. Please contact your administrator.',
                ])->onlyInput('email');
            }

            RateLimiter::clear($throttleKey);

            // Enrolled users still have a TOTP step before the session is
            // fully authenticated. Users with mfa_enabled but no completed
            // enrollment (no secret) are never challenged/locked out.
            if ($user->mfa_enabled && $user->totp_secret) {
                Auth::logout();
                $request->session()->put('mfa_user_id', $user->id);
                $request->session()->regenerate();

                return redirect()->route('login.mfa');
            }

            $request->session()->regenerate();

            LoginHistory::create([
                'user_id' => $user->id,
                'email' => $user->email,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'status' => 'success',
                'logged_in_at' => now(),
            ]);

            AuditService::log('Auth', 'login', "{$user->name} logged in");

            if ($user->hasRole('artisan')) {
                return redirect()->route('workshop.index');
            }

            return redirect()->intended(route('dashboard'));
        }

        RateLimiter::hit($throttleKey, 60);

        LoginHistory::create([
            'email' => $credentials['email'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => 'failed',
            'logged_in_at' => now(),
        ]);

        return back()->withErrors(['email' => 'Invalid email or password.'])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            AuditService::log('Auth', 'logout', Auth::user()->name.' logged out');
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been signed out.');
    }
}
