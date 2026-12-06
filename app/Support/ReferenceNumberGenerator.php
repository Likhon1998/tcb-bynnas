<?php

namespace App\Support;

use Illuminate\Support\Str;

class ReferenceNumberGenerator
{
    public static function make(string $prefix): string
    {
        return sprintf(
            '%s-%s-%s',
            Str::upper($prefix),
            now()->format('Ymd'),
            Str::upper(Str::random(6))
        );
    }
}
