<?php

namespace App\Enums;

enum SaleStatus: string
{
    case Draft = 'draft';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('Draft'),
            self::Completed => __('Completed'),
            self::Cancelled => __('Cancelled'),
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-amber-50 text-amber-900',
            self::Completed => 'bg-accent-mint text-accent-mint-ink',
            self::Cancelled => 'bg-accent-coral text-accent-coral-ink',
        };
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::Completed], true);
    }
}
