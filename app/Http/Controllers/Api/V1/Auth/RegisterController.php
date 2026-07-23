<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\RegisterUser;
use App\DTOs\Auth\RegisterDTO;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;

class RegisterController extends BaseApiController
{
    public function __construct(
        private readonly RegisterUser $registerUser
    ) {}

    public function __invoke(RegisterRequest $request): JsonResponse
    {
        $user = $this->registerUser->execute(
            RegisterDTO::fromRequest($request),
            $request->hasFile('avatar') ? $request->file('avatar') : null
        );

        $token = $user->createToken($request->validated('device_name', 'api'))->plainTextToken;

        return $this->success([
            'user' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], __('messages.registered'), 201);
    }
}
