<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\LoginUser;
use App\DTOs\Auth\LoginDTO;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;

class LoginController extends BaseApiController
{
    public function __construct(
        private readonly LoginUser $loginUser
    ) {}

    public function __invoke(LoginRequest $request): JsonResponse
    {
        $result = $this->loginUser->executeApi(LoginDTO::fromRequest($request));

        return $this->success([
            'user' => new UserResource($result['user']),
            'token' => $result['token'],
            'token_type' => 'Bearer',
        ], __('messages.logged_in'));
    }
}
