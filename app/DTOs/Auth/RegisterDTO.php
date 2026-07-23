<?php

namespace App\DTOs\Auth;

use App\DTOs\BaseDTO;
use Illuminate\Foundation\Http\FormRequest;

final class RegisterDTO extends BaseDTO
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $password,
        public readonly ?string $phone = null,
        public readonly ?string $locale = null,
    ) {}

    /**
     * Create a RegisterDTO from a FormRequest.
     */
    public static function fromRequest(FormRequest $request): static
    {
        return new self(
            name: $request->validated('name'),
            email: $request->validated('email'),
            password: $request->validated('password'),
            phone: $request->validated('phone'),
            locale: $request->validated('locale', config('app.locale')),
        );
    }
}
