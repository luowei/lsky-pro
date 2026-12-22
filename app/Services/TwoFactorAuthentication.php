<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Exceptions\Google2FAException;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorAuthentication
{
    public const WINDOW = 1;

    private Google2FA $google2fa;

    public function __construct()
    {
        $this->google2fa = new Google2FA();
        $this->google2fa->setWindow(self::WINDOW);
    }

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function otpAuthUrl(User $user, string $secret): string
    {
        return $this->google2fa->getQRCodeUrl('Lsky Pro', $user->email, $secret);
    }

    public function qrCodeSvg(string $otpAuthUrl): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(220, 2),
            new SvgImageBackEnd()
        );

        return (new Writer($renderer))->writeString($otpAuthUrl);
    }

    public function verify(User $user, ?string $totpCode = null, ?string $recoveryCode = null): bool
    {
        if (! $user->hasTwoFactorEnabled()) {
            return true;
        }

        if (blank($totpCode) && blank($recoveryCode)) {
            return false;
        }

        return DB::transaction(function () use ($user, $totpCode, $recoveryCode): bool {
            $lockedUser = User::query()->whereKey($user->getKey())->lockForUpdate()->first();

            if (! $lockedUser) {
                return false;
            }

            if (! $lockedUser->hasTwoFactorEnabled()) {
                return true;
            }

            if (filled($totpCode)) {
                return $this->verifyTotp($lockedUser, (string) $totpCode);
            }

            return $this->consumeRecoveryCode($lockedUser, (string) $recoveryCode);
        });
    }

    public function verifyEnrollment(User $user, string $totpCode): bool
    {
        return DB::transaction(function () use ($user, $totpCode): bool {
            $lockedUser = User::query()->whereKey($user->getKey())->lockForUpdate()->first();

            if (! $lockedUser || empty($lockedUser->two_factor_secret)) {
                return false;
            }

            return $this->verifyTotp($lockedUser, $totpCode);
        });
    }

    public function generateRecoveryCodes(): array
    {
        $codes = [];

        for ($index = 0; $index < 8; $index++) {
            $codes[] = implode('-', str_split(strtoupper(Str::random(16)), 4));
        }

        return $codes;
    }

    public function hashRecoveryCodes(array $codes): array
    {
        return array_map(fn (string $code): string => $this->hashRecoveryCode($code), $codes);
    }

    private function verifyTotp(User $user, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code);

        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        try {
            $secret = $user->two_factor_secret;

            if (empty($secret)) {
                return false;
            }

            $timestep = $this->google2fa->verifyKeyNewer(
                $secret,
                $code,
                $user->two_factor_last_used_timestep,
                self::WINDOW
            );
        } catch (DecryptException|Google2FAException $exception) {
            return false;
        }

        if ($timestep === false) {
            return false;
        }

        $user->forceFill(['two_factor_last_used_timestep' => $timestep])->save();

        return true;
    }

    private function consumeRecoveryCode(User $user, string $code): bool
    {
        try {
            $hashes = $user->two_factor_recovery_codes ?: [];
        } catch (DecryptException $exception) {
            return false;
        }

        $providedHash = $this->hashRecoveryCode($code);

        foreach ($hashes as $index => $hash) {
            if (is_string($hash) && hash_equals($hash, $providedHash)) {
                unset($hashes[$index]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($hashes)])->save();

                return true;
            }
        }

        return false;
    }

    private function hashRecoveryCode(string $code): string
    {
        $normalized = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));

        return hash('sha256', $normalized);
    }
}
