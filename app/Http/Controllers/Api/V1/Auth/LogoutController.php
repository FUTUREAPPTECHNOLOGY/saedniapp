<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\LogoutUser;
use App\Http\Controllers\Api\BaseApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LogoutController extends BaseApiController
{
    public function __construct(
        private readonly LogoutUser $logoutUser
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $this->logoutUser->executeApi($request->user());

        return $this->success(null, __('messages.logged_out'));
    }
}
