<?php

namespace App\DTOs\Auth;

use App\DTOs\BaseDTO;
use Illuminate\Foundation\Http\FormRequest;

final class LoginDTO extends BaseDTO
{
    public function __construct(
        public readonly string $email,
        public readonly string $password,
        public readonly bool $remember = false,
        public readonly ?string $deviceName = null,
    ) {}

    /**
     * Create a LoginDTO from a FormRequest.
     */
    public static function fromRequest(FormRequest $request): static
    {
        return new self(
            email: $request->validated('email'),
            password: $request->validated('password'),
            remember: (bool) $request->validated('remember', false),
            deviceName: $request->validated('device_name', $request->userAgent() ?? 'web'),
        );
    }
}
