<?php

namespace App\Http\Controllers\Web;

use App\Actions\Auth\ChangePassword;
use App\Actions\Auth\UpdateProfile;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProfileController extends BaseWebController
{
    public function __construct(
        private readonly UpdateProfile $updateProfile,
        private readonly ChangePassword $changePassword
    ) {}

    public function edit(): View
    {
        return view('profile.edit', ['user' => auth()->user()]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $this->updateProfile->execute(
            auth()->user(),
            $request->only('name', 'email', 'phone', 'locale'),
            $request->hasFile('avatar') ? $request->file('avatar') : null
        );

        return $this->success('profile.edit', __('messages.profile_updated'));
    }

    public function changePassword(ChangePasswordRequest $request): RedirectResponse
    {
        $this->changePassword->execute(
            auth()->user(),
            $request->validated('current_password'),
            $request->validated('password')
        );

        return $this->success('profile.edit', __('messages.password_changed'));
    }
}
