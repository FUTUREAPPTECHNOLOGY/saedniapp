<?php

namespace App\Http\Controllers\Web\Auth;

use App\Actions\Auth\RegisterUser;
use App\DTOs\Auth\RegisterDTO;
use App\Http\Controllers\Web\BaseWebController;
use App\Http\Requests\Auth\RegisterRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegisterController extends BaseWebController
{
    public function __construct(
        private readonly RegisterUser $registerUser
    ) {}

    public function showForm(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $this->registerUser->execute(
            RegisterDTO::fromRequest($request),
            $request->hasFile('avatar') ? $request->file('avatar') : null
        );

        return redirect()->route('auth.login')->with('success', __('messages.registered'));
    }
}
