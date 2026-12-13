<?php

namespace App\Enums;

enum ReportType: string
{
    case DailyShipments = 'daily_shipments';
    case LocationInventory = 'location_inventory';
    case DailySales = 'daily_sales';
    case DailySalesAmount = 'daily_sales_amount';
    case MonthlySales = 'monthly_sales';
    case ProductWise = 'product_wise';
    case WorkerAttendance = 'worker_attendance';
    case DriverVehicle = 'driver_vehicle';
    case StockMovement = 'stock_movement';
    case LocationComparison = 'location_comparison';

    public function label(): string
    {
        return match ($this) {
            self::DailyShipments => __('Daily Shipment Report'),
            self::LocationInventory => __('Location-wise Inventory Report'),
            self::DailySales => __('Daily Sales Report'),
            self::DailySalesAmount => __('Daily Sales Amount Report'),
            self::MonthlySales => __('Monthly Sales Report'),
            self::ProductWise => __('Product-wise Report'),
            self::WorkerAttendance => __('Worker Attendance Report'),
            self::DriverVehicle => __('Driver and Vehicle Report'),
            self::StockMovement => __('Stock Movement Report'),
            self::LocationComparison => __('Location Comparison Report'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::DailyShipments => __('Shipments, drivers, vehicles and received quantities by period.'),
            self::LocationInventory => __('Current available stock by location and product.'),
            self::DailySales => __('Completed sales and sold quantities for the selected days.'),
            self::DailySalesAmount => __('How much was sold each day, using saved unit prices.'),
            self::MonthlySales => __('Month-grouped sold quantities and posts.'),
            self::ProductWise => __('Product movement across sales and distribution.'),
            self::WorkerAttendance => __('Attendance, hours and wages by worker and location.'),
            self::DriverVehicle => __('Shipment activity by driver and vehicle.'),
            self::StockMovement => __('Ledger movements: received, sold, distributed and adjustments.'),
            self::LocationComparison => __('Side-by-side operational KPIs for all locations.'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::DailyShipments => 'truck',
            self::LocationInventory => 'warehouse',
            self::DailySales, self::DailySalesAmount, self::MonthlySales, self::ProductWise => 'shopping-cart',
            self::WorkerAttendance => 'hard-hat',
            self::DriverVehicle => 'car',
            self::StockMovement => 'sliders-horizontal',
            self::LocationComparison => 'map-pin',
        };
    }

    public function usesLiveStock(): bool
    {
        return $this === self::LocationInventory;
    }

    public function usesProductFilter(): bool
    {
        return in_array($this, [
            self::LocationInventory,
            self::DailySales,
            self::DailySalesAmount,
            self::MonthlySales,
            self::ProductWise,
            self::StockMovement,
        ], true);
    }

    public function usesLocationFilter(): bool
    {
        return true;
    }

    public function usesSearchFilter(): bool
    {
        return $this !== self::LocationComparison && $this !== self::MonthlySales;
    }
}
