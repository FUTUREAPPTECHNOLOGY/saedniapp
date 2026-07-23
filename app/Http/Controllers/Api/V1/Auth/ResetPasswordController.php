<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\ResetPassword;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Auth\ResetPasswordRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;

class ResetPasswordController extends BaseApiController
{
    public function __construct(
        private readonly ResetPassword $resetPassword
    ) {}

    public function __invoke(ResetPasswordRequest $request): JsonResponse
    {
        $status = $this->resetPassword->execute(
            $request->only('email', 'password', 'password_confirmation', 'token')
        );

        if ($status === Password::PASSWORD_RESET) {
            return $this->success(null, __('messages.password_reset_success'));
        }

        return $this->error(__($status), 422);
    }
}
