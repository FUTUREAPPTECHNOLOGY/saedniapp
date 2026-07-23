<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\VerifyOtp;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;

class VerifyRegisterOtpController extends BaseApiController
{
    public function __construct(
        private readonly VerifyOtp $verifyOtp
    ) {}

    public function __invoke(VerifyOtpRequest $request): JsonResponse
    {
        $result = $this->verifyOtp->execute(
            phone: $request->validated('phone'),
            code: $request->validated('code'),
            purpose: 'register',
            deviceName: $request->validated('device_name', $request->userAgent() ?? 'api'),
        );

        return $this->success([
            'user'        => new UserResource($result['user']),
            'token'       => $result['token'],
            'token_type'  => 'Bearer',
            'is_new_user' => $result['is_new_user'],
        ], __('messages.logged_in'), $result['is_new_user'] ? 201 : 200);
    }
}
