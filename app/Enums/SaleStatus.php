<?php

namespace App\Enums;

enum SaleStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('Draft'),
            self::Pending => __('Pending approval'),
            self::Completed => __('Completed'),
            self::Rejected => __('Rejected'),
            self::Cancelled => __('Cancelled'),
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-amber-50 text-amber-900',
            self::Pending => 'bg-sky-50 text-sky-900',
            self::Completed => 'bg-accent-mint text-accent-mint-ink',
            self::Rejected => 'bg-orange-50 text-orange-900',
            self::Cancelled => 'bg-accent-coral text-accent-coral-ink',
        };
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::Pending, self::Rejected, self::Completed], true);
    }

    public function awaitsApproval(): bool
    {
        return $this === self::Pending;
    }
}
