<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class LogoutUser
{
    /**
     * Execute web logout.
     */
    public function executeWeb(): void
    {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
    }

    /**
     * Execute API logout (revoke current token).
     */
    public function executeApi(User $user): void
    {
        $user->currentAccessToken()->delete();
    }
}
