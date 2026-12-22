<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private Google2FA $google2fa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->google2fa = new Google2FA();
        View::share('_is_notice', false);
    }

    public function test_user_can_enroll_in_totp_from_settings(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('secret-password'),
        ]);
        View::share('_group', $user->group);

        $this->actingAs($user)
            ->post('/settings/two-factor')
            ->assertRedirect('/settings');

        $user->refresh();
        $this->assertNotEmpty($user->two_factor_secret);
        $this->assertNull($user->two_factor_confirmed_at);

        $this->actingAs($user)
            ->get('/settings')
            ->assertOk()
            ->assertSee('扫码或手动输入密钥');

        $this->actingAs($user)
            ->post('/settings/two-factor/confirm', [
                'code' => $this->google2fa->getCurrentOtp($user->two_factor_secret),
            ])
            ->assertRedirect('/settings')
            ->assertSessionHas('two_factor_recovery_codes');

        $user->refresh();
        $this->assertNotNull($user->two_factor_confirmed_at);
        $this->assertCount(8, $user->two_factor_recovery_codes);
    }

    public function test_totp_enabled_user_must_complete_second_step_before_login(): void
    {
        [$user, $secret] = $this->createTwoFactorUser();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/two-factor-challenge');

        $this->get('/two-factor-challenge')
            ->assertOk()
            ->assertSee('两步验证');

        $response = $this->post('/two-factor-challenge', [
            'code' => $this->google2fa->getCurrentOtp($secret),
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(RouteServiceProvider::HOME);
    }

    public function test_invalid_totp_does_not_authenticate_user(): void
    {
        [$user] = $this->createTwoFactorUser();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->assertRedirect('/two-factor-challenge');

        $this->post('/two-factor-challenge', ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_recovery_code_can_only_be_used_once(): void
    {
        [$user] = $this->createTwoFactorUser();
        $recoveryCode = 'ABCD-EFGH-IJKL-MNOP';
        $user->forceFill([
            'two_factor_recovery_codes' => [hash('sha256', 'ABCDEFGHIJKLMNOP')],
        ])->save();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->assertRedirect('/two-factor-challenge');

        $this->post('/two-factor-challenge', ['code' => $recoveryCode])
            ->assertRedirect(RouteServiceProvider::HOME);
        $this->assertAuthenticatedAs($user);
        $this->assertSame([], $user->fresh()->two_factor_recovery_codes);

        $this->post('/logout');
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->assertRedirect('/two-factor-challenge');

        $this->post('/two-factor-challenge', ['code' => $recoveryCode])
            ->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_used_totp_timestep_cannot_be_replayed(): void
    {
        [$user, $secret] = $this->createTwoFactorUser();
        $code = $this->google2fa->getCurrentOtp($secret);
        $user->forceFill([
            'two_factor_last_used_timestep' => $this->google2fa->getTimestamp(),
        ])->save();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->assertRedirect('/two-factor-challenge');

        $this->post('/two-factor-challenge', ['code' => $code])
            ->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_user_can_disable_two_factor_with_password_and_totp(): void
    {
        [$user, $secret] = $this->createTwoFactorUser();

        $this->actingAs($user)
            ->delete('/settings/two-factor', [
                'password' => 'secret-password',
                'code' => $this->google2fa->getCurrentOtp($secret),
            ])
            ->assertRedirect('/settings');

        $user->refresh();
        $this->assertFalse($user->hasTwoFactorEnabled());
        $this->assertNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_recovery_codes);
    }

    private function createTwoFactorUser(): array
    {
        $secret = $this->google2fa->generateSecretKey(32);

        $user = User::factory()->create([
            'password' => Hash::make('secret-password'),
        ]);
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => [],
            'two_factor_confirmed_at' => now(),
        ])->save();

        return [$user, $secret];
    }
}
