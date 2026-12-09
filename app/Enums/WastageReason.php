<?php

namespace App\Enums;

enum WastageReason: string
{
    case Spoilage = 'spoilage';
    case Spillage = 'spillage';
    case Expired = 'expired';
    case ProcessLoss = 'process_loss';
    case PackagingDamage = 'packaging_damage';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Spoilage => __('Spoilage'),
            self::Spillage => __('Spillage'),
            self::Expired => __('Expired'),
            self::ProcessLoss => __('Process loss'),
            self::PackagingDamage => __('Packaging damage'),
            self::Other => __('Other'),
        };
    }
}
