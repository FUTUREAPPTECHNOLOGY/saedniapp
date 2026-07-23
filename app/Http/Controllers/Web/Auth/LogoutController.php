<?php

namespace App\Http\Controllers\Web\Auth;

use App\Actions\Auth\LogoutUser;
use App\Http\Controllers\Web\BaseWebController;
use Illuminate\Http\RedirectResponse;

class LogoutController extends BaseWebController
{
    public function __construct(
        private readonly LogoutUser $logoutUser
    ) {}

    public function logout(): RedirectResponse
    {
        $this->logoutUser->executeWeb();

        return redirect()->route('auth.login')->with('success', __('messages.logged_out'));
    }
}
