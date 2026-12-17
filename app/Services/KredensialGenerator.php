<?php

namespace App\Services;

use Illuminate\Support\Str;

class KredensialGenerator
{
    public const DEFAULT_PASSWORD = '123456';

    public function password(int $length = 10): string
    {
        return Str::password($length, true, true, false, false);
    }

    public function defaultPassword(): string
    {
        return self::DEFAULT_PASSWORD;
    }
}
