<?php

namespace App\Enums;

enum WorkType: string
{
    case ProductUnloading = 'product_unloading';
    case ProductCounting = 'product_counting';
    case ProductStorage = 'product_storage';
    case SalesOperations = 'sales_operations';
    case ProductDistribution = 'product_distribution';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::ProductUnloading => __('Product Unloading'),
            self::ProductCounting => __('Product Counting'),
            self::ProductStorage => __('Product Storage'),
            self::SalesOperations => __('Sales Operations'),
            self::ProductDistribution => __('Product Distribution'),
            self::Other => __('Other'),
        };
    }
}
