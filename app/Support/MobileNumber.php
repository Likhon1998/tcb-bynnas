<?php

namespace App\Support;

final class MobileNumber
{
    public static function normalize(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $value) ?: '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '880') && strlen($digits) >= 13) {
            $digits = substr($digits, 2);
        }

        return $digits;
    }

    /**
     * @return list<string>
     */
    public static function rules(bool $required = false): array
    {
        return [
            $required ? 'required' : 'nullable',
            'string',
            'regex:/^01[3-9]\d{8}$/',
        ];
    }

    public static function message(): string
    {
        return __('Enter a valid Bangladesh mobile number (11 digits, e.g. 01712345678).');
    }
}
