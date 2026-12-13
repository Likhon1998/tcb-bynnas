<?php

namespace App\Enums;

enum ShipmentStatus: string
{
    case Pending = 'pending';
    case Rejected = 'rejected';
    case Received = 'received';
    case PartiallyReceived = 'partially_received';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Waiting for approval'),
            self::Rejected => __('Sent back'),
            self::Received => __('Received'),
            self::PartiallyReceived => __('Partially Received'),
            self::Cancelled => __('Cancelled'),
        };
    }

    public function isEditable(): bool
    {
        return $this === self::Pending || $this === self::Rejected;
    }

    public function isOpen(): bool
    {
        return $this === self::Pending;
    }

    public function awaitsApproval(): bool
    {
        return $this === self::Pending;
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-50 text-amber-900',
            self::Rejected => 'bg-accent-coral text-accent-coral-ink',
            self::Received => 'bg-accent-mint text-accent-mint-ink',
            self::PartiallyReceived => 'bg-accent-lavender text-accent-lavender-ink',
            self::Cancelled => 'bg-accent-coral text-accent-coral-ink',
        };
    }
}
