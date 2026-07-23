<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\ForgotPassword;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends BaseApiController
{
    public function __construct(
        private readonly ForgotPassword $forgotPassword
    ) {}

    public function __invoke(ForgotPasswordRequest $request): JsonResponse
    {
        $status = $this->forgotPassword->execute($request->validated('email'));

        if ($status === Password::RESET_LINK_SENT) {
            return $this->success(null, __($status));
        }

        return $this->error(__($status), 422);
    }
}
