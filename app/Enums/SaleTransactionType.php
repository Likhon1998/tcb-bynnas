<?php

namespace App\Enums;

enum SaleTransactionType: string
{
    case Sale = 'sale';
    case Distribution = 'distribution';

    public function label(): string
    {
        return match ($this) {
            self::Sale => __('Sale'),
            self::Distribution => __('Distribution'),
        };
    }

    public function isRevenue(): bool
    {
        return $this === self::Sale;
    }

    public function inventoryOutboundType(): InventoryTransactionType
    {
        return match ($this) {
            self::Sale => InventoryTransactionType::SaleOut,
            self::Distribution => InventoryTransactionType::DistributionOut,
        };
    }

    public function inventoryReturnType(): InventoryTransactionType
    {
        return match ($this) {
            self::Sale => InventoryTransactionType::SaleReturn,
            self::Distribution => InventoryTransactionType::DistributionReturn,
        };
    }

    public function referencePrefix(): string
    {
        return match ($this) {
            self::Sale => 'SAL',
            self::Distribution => 'DST',
        };
    }
}
