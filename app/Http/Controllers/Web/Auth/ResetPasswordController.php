<?php

namespace App\Http\Controllers\Web\Auth;

use App\Actions\Auth\ResetPassword;
use App\Http\Controllers\Web\BaseWebController;
use App\Http\Requests\Auth\ResetPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class ResetPasswordController extends BaseWebController
{
    public function __construct(
        private readonly ResetPassword $resetPassword
    ) {}

    public function showForm(string $token): View
    {
        return view('auth.reset-password', ['token' => $token]);
    }

    public function reset(ResetPasswordRequest $request): RedirectResponse
    {
        $status = $this->resetPassword->execute($request->only('email', 'password', 'password_confirmation', 'token'));

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('auth.login')->with('success', __('messages.password_reset_success'));
        }

        return back()->withErrors(['email' => __($status)]);
    }
}
