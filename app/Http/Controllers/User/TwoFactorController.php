<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactorAuthentication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class TwoFactorController extends Controller
{
    public function enable(TwoFactorAuthentication $twoFactor): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('settings')->with('status', '两步验证已启用。');
        }

        $user->forceFill([
            'two_factor_secret' => $twoFactor->generateSecret(),
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_used_timestep' => null,
        ])->save();

        return redirect()->route('settings')->with('status', '请扫描二维码或手动输入密钥，然后输入验证码完成启用。');
    }

    public function confirm(Request $request, TwoFactorAuthentication $twoFactor): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ], [], [
            'code' => '验证码',
        ]);

        /** @var User $user */
        $user = Auth::user();

        if (! $user->hasPendingTwoFactorAuthentication()) {
            return redirect()->route('settings')->withErrors([
                'code' => '没有待确认的两步验证配置，请重新开始。',
            ]);
        }

        if (! $twoFactor->verifyEnrollment($user, trim((string) $request->input('code')))) {
            return back()->withErrors([
                'code' => '验证码无效，请检查设备时间后重试。',
            ]);
        }

        $recoveryCodes = $twoFactor->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $twoFactor->hashRecoveryCodes($recoveryCodes),
        ])->save();

        return redirect()->route('settings')
            ->with('status', '两步验证已启用。请立即保存恢复码，页面刷新后将不再显示。')
            ->with('two_factor_recovery_codes', $recoveryCodes);
    }

    public function cancel(): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('settings')->withErrors([
                'code' => '两步验证已启用，不能取消待确认配置。',
            ]);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_used_timestep' => null,
        ])->save();

        return redirect()->route('settings')->with('status', '已取消两步验证配置。');
    }

    public function regenerateRecoveryCodes(Request $request, TwoFactorAuthentication $twoFactor): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
            'code' => ['required', 'string', 'max:64'],
        ], [], [
            'password' => '当前密码',
            'code' => '验证码或恢复码',
        ]);

        /** @var User $user */
        $user = Auth::user();
        $this->ensureSensitiveActionAllowed($request, $user, $twoFactor);

        $recoveryCodes = $twoFactor->generateRecoveryCodes();
        $user->forceFill([
            'two_factor_recovery_codes' => $twoFactor->hashRecoveryCodes($recoveryCodes),
        ])->save();

        return redirect()->route('settings')
            ->with('status', '恢复码已重新生成。请立即保存，页面刷新后将不再显示。')
            ->with('two_factor_recovery_codes', $recoveryCodes);
    }

    public function disable(Request $request, TwoFactorAuthentication $twoFactor): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
            'code' => ['required', 'string', 'max:64'],
        ], [], [
            'password' => '当前密码',
            'code' => '验证码或恢复码',
        ]);

        /** @var User $user */
        $user = Auth::user();
        $this->ensureSensitiveActionAllowed($request, $user, $twoFactor);

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_used_timestep' => null,
        ])->save();

        return redirect()->route('settings')->with('status', '两步验证已关闭。');
    }

    private function ensureSensitiveActionAllowed(
        Request $request,
        User $user,
        TwoFactorAuthentication $twoFactor
    ): void {
        if (! $user->hasTwoFactorEnabled()
            || ! Hash::check((string) $request->input('password'), $user->password)) {
            throw ValidationException::withMessages([
                'code' => '当前密码无效。',
            ]);
        }

        $code = trim((string) $request->input('code'));
        $totpCode = preg_match('/^\d{6}$/', $code) ? $code : null;
        $recoveryCode = $totpCode === null ? $code : null;

        if (! $twoFactor->verify($user, $totpCode, $recoveryCode)) {
            throw ValidationException::withMessages([
                'code' => '验证码或恢复码无效。',
            ]);
        }
    }
}
