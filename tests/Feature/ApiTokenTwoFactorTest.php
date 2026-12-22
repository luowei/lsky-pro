<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class ApiTokenTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private Google2FA $google2fa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->google2fa = new Google2FA();
    }

    public function test_user_without_totp_can_still_create_token_with_password_only(): void
    {
        $user = $this->createUser();

        $response = $this->postJson('/api/v1/tokens', [
            'email' => $user->email,
            'password' => 'secret-password',
        ]);

        $response->assertOk()->assertJson([
            'status' => true,
        ]);
        $this->assertNotEmpty($response->json('data.token'));
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_totp_enabled_user_cannot_create_token_without_second_factor(): void
    {
        [$user] = $this->createTwoFactorUser();

        $this->postJson('/api/v1/tokens', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->assertOk()->assertJson([
            'status' => false,
        ]);

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_totp_enabled_user_can_create_token_with_totp(): void
    {
        [$user, $secret] = $this->createTwoFactorUser();

        $response = $this->postJson('/api/v1/tokens', [
            'email' => $user->email,
            'password' => 'secret-password',
            'totp_code' => $this->google2fa->getCurrentOtp($secret),
        ]);

        $response->assertOk()->assertJson([
            'status' => true,
        ]);
        $token = $response->json('data.token');
        $this->assertNotEmpty($token);
        $this->assertSame(1, $user->tokens()->count());

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/profile')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_totp_enabled_user_can_create_token_with_single_use_recovery_code(): void
    {
        [$user] = $this->createTwoFactorUser();
        $recoveryCode = 'ABCD-EFGH-IJKL-MNOP';
        $user->forceFill([
            'two_factor_recovery_codes' => [hash('sha256', 'ABCDEFGHIJKLMNOP')],
        ])->save();

        $this->postJson('/api/v1/tokens', [
            'email' => $user->email,
            'password' => 'secret-password',
            'recovery_code' => $recoveryCode,
        ])->assertOk()->assertJson(['status' => true]);

        $this->assertSame(1, $user->tokens()->count());
        $this->assertSame([], $user->fresh()->two_factor_recovery_codes);

        $this->postJson('/api/v1/tokens', [
            'email' => $user->email,
            'password' => 'secret-password',
            'recovery_code' => $recoveryCode,
        ])->assertOk()->assertJson(['status' => false]);

        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_existing_bearer_token_keeps_working_after_totp_is_enabled(): void
    {
        $user = $this->createUser();
        $token = $user->createToken('existing')->plainTextToken;

        $user->forceFill([
            'two_factor_secret' => $this->google2fa->generateSecretKey(32),
            'two_factor_recovery_codes' => [],
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/profile')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);
    }

    private function createUser(): User
    {
        return User::factory()->create([
            'password' => Hash::make('secret-password'),
        ]);
    }

    private function createTwoFactorUser(): array
    {
        $secret = $this->google2fa->generateSecretKey(32);
        $user = $this->createUser();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => [],
            'two_factor_confirmed_at' => now(),
        ])->save();

        return [$user, $secret];
    }
}
