<?php

namespace App\Enums;

enum AdjustmentType: string
{
    case Increase = 'increase';
    case Decrease = 'decrease';
    case Mixed = 'mixed';

    public function label(): string
    {
        return match ($this) {
            self::Increase => __('Increase'),
            self::Decrease => __('Decrease'),
            self::Mixed => __('Mixed'),
        };
    }
}
