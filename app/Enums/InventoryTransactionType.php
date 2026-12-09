<?php

namespace App\Enums;

enum InventoryTransactionType: string
{
    case OpeningBalance = 'opening_balance';
    case ShipmentIn = 'shipment_in';
    case SaleOut = 'sale_out';
    case SaleReturn = 'sale_return';
    case DistributionOut = 'distribution_out';
    case DistributionReturn = 'distribution_return';
    case DamageOut = 'damage_out';
    case WastageOut = 'wastage_out';
    case AdjustmentIn = 'adjustment_in';
    case AdjustmentOut = 'adjustment_out';
    case TransferIn = 'transfer_in';
    case TransferOut = 'transfer_out';

    public function label(): string
    {
        return match ($this) {
            self::OpeningBalance => __('Opening Stock'),
            self::ShipmentIn => __('Stock Received'),
            self::SaleOut => __('Stock Sold'),
            self::SaleReturn => __('Sale Return / Cancel'),
            self::DistributionOut => __('Stock Distributed'),
            self::DistributionReturn => __('Distribution Return / Cancel'),
            self::DamageOut => __('Damaged / Lost'),
            self::WastageOut => __('Wastage'),
            self::AdjustmentIn => __('Stock Adjustment (In)'),
            self::AdjustmentOut => __('Stock Adjustment (Out)'),
            self::TransferIn => __('Stock In (Transfer)'),
            self::TransferOut => __('Stock Out (Transfer)'),
        };
    }

    public function isInbound(): bool
    {
        return in_array($this, [
            self::OpeningBalance,
            self::ShipmentIn,
            self::SaleReturn,
            self::DistributionReturn,
            self::AdjustmentIn,
            self::TransferIn,
        ], true);
    }

    /**
     * @return 'opening'|'received'|'stock_in'|'sold'|'sold_return'|'distributed'|'distributed_return'|'damaged'|'wastage'|'adjustment_in'|'adjustment_out'
     */
    public function ledgerBucket(): string
    {
        return match ($this) {
            self::OpeningBalance => 'opening',
            self::ShipmentIn => 'received',
            self::TransferIn => 'stock_in',
            self::SaleOut => 'sold',
            self::SaleReturn => 'sold_return',
            self::DistributionOut, self::TransferOut => 'distributed',
            self::DistributionReturn => 'distributed_return',
            self::DamageOut => 'damaged',
            self::WastageOut => 'wastage',
            self::AdjustmentIn => 'adjustment_in',
            self::AdjustmentOut => 'adjustment_out',
        };
    }
}
