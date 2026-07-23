<?php

namespace App\Http\Controllers\Web\Auth;

use App\Actions\Auth\LoginUser;
use App\DTOs\Auth\LoginDTO;
use App\Http\Controllers\Web\BaseWebController;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LoginController extends BaseWebController
{
    public function __construct(
        private readonly LoginUser $loginUser
    ) {}

    public function showForm(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $user = $this->loginUser->executeWeb(LoginDTO::fromRequest($request));

        return redirect()->intended(route('dashboard'))->with('success', __('messages.logged_in'));
    }
}
