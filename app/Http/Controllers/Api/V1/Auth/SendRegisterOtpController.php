<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\SendOtp;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Auth\SendRegisterOtpRequest;
use Illuminate\Http\JsonResponse;

class SendRegisterOtpController extends BaseApiController
{
    public function __construct(
        private readonly SendOtp $sendOtp
    ) {}

    public function __invoke(SendRegisterOtpRequest $request): JsonResponse
    {
        $code = $this->sendOtp->execute(
            phone: $request->validated('phone'),
            purpose: 'register',
            name: $request->validated('name'),
        );

        $data = [];

        if (app()->environment('local', 'testing')) {
            $data['otp'] = $code;
        }

        return $this->success($data, __('messages.otp_sent'));
    }
}
