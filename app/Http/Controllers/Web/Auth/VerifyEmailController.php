<?php

namespace App\Http\Controllers\Web\Auth;

use App\Actions\Auth\VerifyEmail;
use App\Http\Controllers\Web\BaseWebController;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerifyEmailController extends BaseWebController
{
    public function __construct(
        private readonly VerifyEmail $verifyEmail
    ) {}

    public function notice(): View|RedirectResponse
    {
        if (auth()->user()?->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        return view('auth.verify-email');
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $this->verifyEmail->execute($request->user());

        return redirect()->route('dashboard')->with('success', __('messages.email_verified'));
    }

    public function resend(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('success', __('messages.email_verified'));
    }
}
