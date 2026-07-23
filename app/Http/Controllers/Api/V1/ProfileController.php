<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Auth\ChangePassword;
use App\Actions\Auth\UpdateProfile;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends BaseApiController
{
    public function __construct(
        private readonly UpdateProfile $updateProfile,
        private readonly ChangePassword $changePassword
    ) {}

    public function show(Request $request): JsonResponse
    {
        return $this->success(new UserResource($request->user()));
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->updateProfile->execute(
            $request->user(),
            $request->only('name', 'email', 'phone', 'locale'),
            $request->hasFile('avatar') ? $request->file('avatar') : null
        );

        return $this->success(new UserResource($user), __('messages.profile_updated'));
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $this->changePassword->execute(
            $request->user(),
            $request->validated('current_password'),
            $request->validated('password')
        );

        return $this->success(null, __('messages.password_changed'));
    }

    public function updateFcmToken(Request $request): JsonResponse
    {
        $request->validate([
            'fcm_token' => ['required', 'string'],
        ]);

        $request->user()->update(['fcm_token' => $request->input('fcm_token')]);

        return $this->success(null, __('messages.fcm_token_updated'));
    }
}
