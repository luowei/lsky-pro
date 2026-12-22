<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use App\Services\TwoFactorAuthentication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if (! $this->hasPendingLogin($request)) {
            $this->clearPendingLogin($request);

            return redirect()->route('login')->withErrors([
                'email' => '两步验证会话已过期，请重新登录。',
            ]);
        }

        return view('auth.two-factor-challenge');
    }

    public function store(Request $request, TwoFactorAuthentication $twoFactor): RedirectResponse
    {
        if (! $this->hasPendingLogin($request)) {
            $this->clearPendingLogin($request);

            return redirect()->route('login')->withErrors([
                'email' => '两步验证会话已过期，请重新登录。',
            ]);
        }

        $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ], [], [
            'code' => '验证码或恢复码',
        ]);

        $userId = (int) $request->session()->get('two_factor.login_id');
        $throttleKey = 'two-factor|'.$userId.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'code' => "尝试次数过多，请在 {$seconds} 秒后重试。",
            ]);
        }

        $user = User::query()->find($userId);

        if (! $user || ! $user->hasTwoFactorEnabled()) {
            $this->clearPendingLogin($request);

            return redirect()->route('login')->withErrors([
                'email' => '两步验证状态已变更，请重新登录。',
            ]);
        }

        [$totpCode, $recoveryCode] = $this->parseCode((string) $request->input('code'));

        if (! $twoFactor->verify($user, $totpCode, $recoveryCode)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'code' => '验证码或恢复码无效。',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $remember = (bool) $request->session()->get('two_factor.remember', false);
        $this->clearPendingLogin($request);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended(RouteServiceProvider::HOME);
    }

    private function hasPendingLogin(Request $request): bool
    {
        $expiresAt = (int) $request->session()->get('two_factor.expires_at', 0);

        return $request->session()->has('two_factor.login_id')
            && $expiresAt >= now()->getTimestamp();
    }

    private function clearPendingLogin(Request $request): void
    {
        $request->session()->forget([
            'two_factor.login_id',
            'two_factor.remember',
            'two_factor.expires_at',
        ]);
    }

    private function parseCode(string $code): array
    {
        $code = trim($code);

        if (preg_match('/^\d{6}$/', $code)) {
            return [$code, null];
        }

        return [null, $code];
    }
}
