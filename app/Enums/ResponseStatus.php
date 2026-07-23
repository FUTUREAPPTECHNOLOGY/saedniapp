<?php

namespace App\Enums;

enum ResponseStatus: string
{
    case SUCCESS = 'success';
    case ERROR = 'error';
    case FAIL = 'fail';

    public function label(): string
    {
        return match($this) {
            self::SUCCESS => 'Success',
            self::ERROR => 'Error',
            self::FAIL => 'Fail',
        };
    }
}
