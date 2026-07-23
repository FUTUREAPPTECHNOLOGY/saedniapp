<?php

namespace App\Http\Controllers\Web\Auth;

use App\Actions\Auth\ForgotPassword;
use App\Http\Controllers\Web\BaseWebController;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class ForgotPasswordController extends BaseWebController
{
    public function __construct(
        private readonly ForgotPassword $forgotPassword
    ) {}

    public function showForm(): View
    {
        return view('auth.forgot-password');
    }

    public function send(ForgotPasswordRequest $request): RedirectResponse
    {
        $status = $this->forgotPassword->execute($request->validated('email'));

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('success', __($status));
        }

        return back()->withErrors(['email' => __($status)]);
    }
}
