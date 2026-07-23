<?php

namespace App\DTOs;

use Illuminate\Foundation\Http\FormRequest;

abstract class BaseDTO
{
    /**
     * Create a DTO instance from a validated FormRequest.
     */
    abstract public static function fromRequest(FormRequest $request): static;

    /**
     * Convert the DTO to an array.
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
