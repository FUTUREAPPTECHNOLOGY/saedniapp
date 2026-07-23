<?php

namespace App\Actions\Auth;

use Illuminate\Support\Facades\Password;

class ForgotPassword
{
    /**
     * Send the password reset link.
     */
    public function execute(string $email): string
    {
        return Password::sendResetLink(['email' => $email]);
    }
}
