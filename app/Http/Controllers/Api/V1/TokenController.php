<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactorAuthentication;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class TokenController extends Controller
{
    public function store(Request $request, TwoFactorAuthentication $twoFactor): Response
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'password' => 'required',
                'totp_code' => 'nullable|string|max:32',
                'two_factor_code' => 'nullable|string|max:32',
                'recovery_code' => 'nullable|string|max:64',
            ]);
        } catch (ValidationException $e) {
            return $this->fail($e->validator->errors()->first());
        }

        /** @var User|null $user */
        $user = User::query()->where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return $this->fail('The email address or password is incorrect.');
        }

        if ($user->hasTwoFactorEnabled()) {
            $totpCode = $request->input('totp_code', $request->input('two_factor_code'));

            if (! $twoFactor->verify($user, $totpCode, $request->input('recovery_code'))) {
                return $this->fail('A valid two-factor authentication code or recovery code is required.');
            }
        }

        $token = $user->createToken($user->email)->plainTextToken;

        return $this->success('success', compact('token'));
    }

    public function clear(): Response
    {
        /** @var User $user */
        $user = Auth::user();
        $user->tokens()->delete();
        return $this->success();
    }
}
