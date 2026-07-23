<?php

namespace App\Actions\Auth;

use App\DTOs\Auth\LoginDTO;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginUser
{
    /**
     * Execute the login action for web (session-based).
     */
    public function executeWeb(LoginDTO $dto): User
    {
        if (!Auth::attempt(['email' => $dto->email, 'password' => $dto->password], $dto->remember)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        $user = Auth::user();
        request()->session()->regenerate();

        return $user;
    }

    /**
     * Execute the login action for API (token-based).
     */
    public function executeApi(LoginDTO $dto): array
    {
        $user = User::where('email', $dto->email)->first();

        if (!$user || !\Illuminate\Support\Facades\Hash::check($dto->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        $token = $user->createToken($dto->deviceName ?? 'api')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }
}
