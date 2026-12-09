<?php

namespace App\Http\Controllers;

use App\Models\LoginHistory;
use App\Models\User;
use App\Services\AuditService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PragmaRX\Google2FA\Google2FA;

class MfaController extends Controller
{
    public function __construct(private Google2FA $google2fa) {}

    /**
     * TOTP challenge shown after a successful password login for users who
     * have completed MFA enrollment. Only reachable with a pending
     * login in session (stashed by AuthController after password verify).
     */
    public function challenge(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('mfa_user_id')) {
            return redirect()->route('login');
        }

        return view('auth.mfa-challenge');
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => 'required|string|max:32',
        ]);

        $userId = $request->session()->get('mfa_user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user || ! $user->totp_secret) {
            $request->session()->forget('mfa_user_id');

            return redirect()->route('login');
        }

        $throttleKey = 'mfa-challenge|'.$user->id.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()->withErrors([
                'code' => 'Too many verification attempts. Please sign in again.',
            ]);
        }

        if (! $this->verifyCode($user->totp_secret, $data['code'])) {
            RateLimiter::hit($throttleKey, 300);

            return back()->withErrors(['code' => 'Invalid verification code.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->forget('mfa_user_id');

        Auth::login($user);
        $request->session()->regenerate();

        LoginHistory::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => 'success',
            'logged_in_at' => now(),
        ]);
        AuditService::log('Auth', 'mfa_login', "{$user->name} completed two-factor verification");

        return redirect()->intended(route('dashboard'));
    }

    /**
     * The signed-in user's own MFA enrollment page. A pending secret lives
     * only in session until the user confirms a real code; nothing is
     * written to their account before that.
     */
    public function enroll(Request $request): View
    {
        $user = Auth::user();
        $qrSvg = null;
        $pendingSecret = null;

        if (! $user->mfa_enabled) {
            $pendingSecret = $request->session()->get('mfa_enroll_secret');
            if (! $pendingSecret) {
                $pendingSecret = $this->google2fa->generateSecretKey();
                $request->session()->put('mfa_enroll_secret', $pendingSecret);
            }

            $url = $this->google2fa->getQRCodeUrl(
                (string) config('app.name', 'SarafaERP'),
                $user->email,
                $pendingSecret
            );
            $qrSvg = $this->renderQrSvg($url);
        }

        return view('security.mfa', [
            'user' => $user,
            'qrSvg' => $qrSvg,
            'pendingSecret' => $pendingSecret,
        ]);
    }

    public function enable(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => 'required|string|max:32',
        ]);

        $user = Auth::user();
        $pendingSecret = $request->session()->get('mfa_enroll_secret');

        if (! $pendingSecret || ! $this->verifyCode($pendingSecret, $data['code'])) {
            return back()->withErrors(['code' => 'That code did not match. Scan the QR code again and try the latest code.']);
        }

        $user->forceFill([
            'totp_secret' => $pendingSecret,
            'mfa_enabled' => true,
        ])->save();

        $request->session()->forget('mfa_enroll_secret');
        AuditService::log('Auth', 'mfa_enrolled', "{$user->name} enrolled in two-factor authentication");

        return back()->with('success', 'Two-factor authentication is now enabled for your account.');
    }

    public function disable(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => 'required|string|max:32',
        ]);

        $user = Auth::user();

        if (! $user->totp_secret || ! $this->verifyCode($user->totp_secret, $data['code'])) {
            return back()->withErrors(['code' => 'Invalid verification code.']);
        }

        $user->forceFill([
            'totp_secret' => null,
            'mfa_enabled' => false,
        ])->save();

        AuditService::log('Auth', 'mfa_disabled', "{$user->name} disabled two-factor authentication");

        return back()->with('success', 'Two-factor authentication has been disabled.');
    }

    private function verifyCode(string $secret, string $code): bool
    {
        $normalized = Str::remove(' ', trim($code));

        return $normalized !== '' && $this->google2fa->verifyKey($secret, $normalized, 1);
    }

    private function renderQrSvg(string $url): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(240),
            new SvgImageBackEnd
        );

        return (new Writer($renderer))->writeString($url, 'UTF-8');
    }
}
