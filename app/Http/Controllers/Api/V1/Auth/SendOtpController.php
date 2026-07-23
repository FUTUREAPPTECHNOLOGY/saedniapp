<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\SendOtp;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Auth\SendOtpRequest;
use Illuminate\Http\JsonResponse;

class SendOtpController extends BaseApiController
{
    public function __construct(
        private readonly SendOtp $sendOtp
    ) {}

    public function __invoke(SendOtpRequest $request): JsonResponse
    {
        $code = $this->sendOtp->execute(
            phone: $request->validated('phone'),
            purpose: 'login',
        );

        $data = [];

        // Return OTP in response only in local/testing env (for testing without SMS)
        if (app()->environment('local', 'testing')) {
            $data['otp'] = $code;
        }

        return $this->success($data, __('messages.otp_sent'));
    }
}
