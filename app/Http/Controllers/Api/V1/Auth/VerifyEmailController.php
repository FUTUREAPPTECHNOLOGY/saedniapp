<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\VerifyEmail;
use App\Http\Controllers\Api\BaseApiController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\JsonResponse;

class VerifyEmailController extends BaseApiController
{
    public function __construct(
        private readonly VerifyEmail $verifyEmail
    ) {}

    public function __invoke(EmailVerificationRequest $request): JsonResponse
    {
        $verified = $this->verifyEmail->execute($request->user());

        if (!$verified) {
            return $this->error(__('messages.email_already_verified'), 422);
        }

        return $this->success(null, __('messages.email_verified'));
    }
}
