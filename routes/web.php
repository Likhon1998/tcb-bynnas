<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AppAlertController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\CsrfTokenController;
use App\Http\Controllers\DailyExpenseController;
use App\Http\Controllers\DailySummaryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\FleetController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\PricingController;
use App\Http\Controllers\ProductBrandController;
use App\Http\Controllers\ProductCategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductUnitController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\WastageController;
use App\Http\Controllers\WorkerController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::get('/csrf-token', CsrfTokenController::class)->name('csrf.token');

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/alerts/read', [AppAlertController::class, 'markRead'])
        ->name('alerts.read');

    Route::get('/dashboard', DashboardController::class)
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    Route::middleware('permission:locations.manage')->group(function () {
        Route::resource('locations', LocationController::class)->except(['destroy']);
        Route::patch('locations/{location}/toggle-status', [LocationController::class, 'toggleStatus'])
            ->name('locations.toggle-status');
    });

    // Products — write (create / edit / delete): super-admin only via products.manage
    Route::middleware('permission:products.manage')->group(function () {
        Route::get('products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('products', [ProductController::class, 'store'])->name('products.store');
        Route::get('products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
        Route::patch('products/{product}/toggle-status', [ProductController::class, 'toggleStatus'])
            ->name('products.toggle-status');

        Route::get('product-categories', [ProductCategoryController::class, 'index'])->name('product-categories.index');
        Route::post('product-categories', [ProductCategoryController::class, 'store'])->name('product-categories.store');
        Route::put('product-categories/{product_category}', [ProductCategoryController::class, 'update'])->name('product-categories.update');
        Route::delete('product-categories/{product_category}', [ProductCategoryController::class, 'destroy'])->name('product-categories.destroy');

        Route::get('product-units', [ProductUnitController::class, 'index'])->name('product-units.index');
        Route::post('product-units', [ProductUnitController::class, 'store'])->name('product-units.store');
        Route::put('product-units/{product_unit}', [ProductUnitController::class, 'update'])->name('product-units.update');
        Route::delete('product-units/{product_unit}', [ProductUnitController::class, 'destroy'])->name('product-units.destroy');

        Route::get('product-brands', [ProductBrandController::class, 'index'])->name('product-brands.index');
        Route::post('product-brands', [ProductBrandController::class, 'store'])->name('product-brands.store');
        Route::put('product-brands/{product_brand}', [ProductBrandController::class, 'update'])->name('product-brands.update');
        Route::delete('product-brands/{product_brand}', [ProductBrandController::class, 'destroy'])->name('product-brands.destroy');
    });

    // Products — read (index / show) + Pricing: accessible to branch roles (products.view) and super-admin (products.manage)
    Route::middleware('permission:products.view,products.manage')->group(function () {
        Route::get('products', [ProductController::class, 'index'])->name('products.index');
        Route::get('products/{product}', [ProductController::class, 'show'])->name('products.show');

        Route::get('pricing', [PricingController::class, 'index'])->name('pricing.index');
        Route::get('pricing/history', [PricingController::class, 'history'])->name('pricing.history');
        Route::get('pricing/current', [PricingController::class, 'current'])->name('pricing.current');
        Route::get('pricing/create', [PricingController::class, 'create'])->name('pricing.create');
        Route::post('pricing', [PricingController::class, 'store'])->name('pricing.store');
        Route::get('pricing/{location_product_price}', [PricingController::class, 'show'])->name('pricing.show');
        Route::get('pricing/{location_product_price}/edit', [PricingController::class, 'edit'])->name('pricing.edit');
        Route::put('pricing/{location_product_price}', [PricingController::class, 'update'])->name('pricing.update');
        Route::patch('pricing/{location_product_price}/toggle-status', [PricingController::class, 'toggleStatus'])
            ->name('pricing.toggle-status');
    });

    Route::middleware('permission:fleet.manage')->group(function () {
        Route::get('fleet', FleetController::class)->name('fleet.index');
        Route::resource('drivers', DriverController::class);
        Route::patch('drivers/{driver}/toggle-status', [DriverController::class, 'toggleStatus'])
            ->name('drivers.toggle-status');
        Route::resource('vehicles', VehicleController::class);
        Route::patch('vehicles/{vehicle}/toggle-status', [VehicleController::class, 'toggleStatus'])
            ->name('vehicles.toggle-status');
    });

    Route::middleware('permission:shipments.manage')->group(function () {
        Route::resource('shipments', ShipmentController::class)->except(['destroy']);
        Route::get('shipments/{shipment}/confirm', [ShipmentController::class, 'confirmForm'])
            ->name('shipments.confirm');
        Route::post('shipments/{shipment}/confirm', [ShipmentController::class, 'confirm'])
            ->name('shipments.confirm.store');
        Route::post('shipments/{shipment}/reject', [ShipmentController::class, 'reject'])
            ->name('shipments.reject');
        Route::post('shipments/{shipment}/cancel', [ShipmentController::class, 'cancel'])
            ->name('shipments.cancel');
        Route::get('shipments/{shipment}/print', [ShipmentController::class, 'print'])
            ->name('shipments.print');
        Route::post('shipments/{shipment}/photos', [ShipmentController::class, 'storePhotos'])
            ->name('shipments.photos.store');
    });

    Route::middleware('permission:inventory.manage,stock-adjustments.manage')->group(function () {
        Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('inventory/ledger', [InventoryController::class, 'ledger'])->name('inventory.ledger');
        Route::get('inventory/low-stock', [InventoryController::class, 'lowStock'])->name('inventory.low-stock');
        Route::get('inventory/expiry', [InventoryController::class, 'expiry'])->name('inventory.expiry');
        Route::get('inventory/opening', [InventoryController::class, 'createOpening'])->name('inventory.opening.create');
        Route::post('inventory/opening', [InventoryController::class, 'storeOpening'])->name('inventory.opening.store');
        Route::get('inventory/adjustments/create', [InventoryController::class, 'createAdjustment'])->name('inventory.adjustments.create');
        Route::post('inventory/adjustments', [InventoryController::class, 'storeAdjustment'])->name('inventory.adjustments.store');
        Route::get('inventory/{location}/{product}', [InventoryController::class, 'show'])->name('inventory.show');
        Route::redirect('stock-adjustments', '/inventory/adjustments/create')->name('stock-adjustments.index');
    });

    Route::middleware('permission:wastage.manage,inventory.manage')->group(function () {
        Route::get('wastages', [WastageController::class, 'index'])->name('wastages.index');
        Route::get('wastages/create', [WastageController::class, 'create'])->name('wastages.create');
        Route::post('wastages', [WastageController::class, 'store'])->name('wastages.store');
        Route::get('wastages/{wastage}', [WastageController::class, 'show'])->name('wastages.show');
        Route::post('wastages/{wastage}/evidence', [WastageController::class, 'storeEvidence'])->name('wastages.evidence.store');
    });

    Route::middleware('permission:sales.manage')->group(function () {
        Route::get('sales', [SaleController::class, 'index'])->name('sales.index');
        Route::get('sales/create', [SaleController::class, 'create'])->name('sales.create');
        Route::get('sales/by-product', [SaleController::class, 'byProduct'])->name('sales.by-product');
        Route::get('sales/export/excel', [SaleController::class, 'exportExcel'])->name('sales.export.excel');
        Route::post('sales', [SaleController::class, 'store'])->name('sales.store');
        Route::get('sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
        Route::get('sales/{sale}/edit', [SaleController::class, 'edit'])->name('sales.edit');
        Route::put('sales/{sale}', [SaleController::class, 'update'])->name('sales.update');
        Route::post('sales/{sale}/confirm', [SaleController::class, 'confirm'])->name('sales.confirm');
        Route::post('sales/{sale}/reject', [SaleController::class, 'reject'])->name('sales.reject');
        Route::post('sales/{sale}/cancel', [SaleController::class, 'cancel'])->name('sales.cancel');
        Route::get('sales/{sale}/print', [SaleController::class, 'print'])->name('sales.print');
        Route::get('sales/{sale}/pdf', [SaleController::class, 'exportPdf'])->name('sales.export.pdf');
    });

    Route::middleware('permission:expenses.manage')->group(function () {
        Route::get('expenses', [DailyExpenseController::class, 'index'])->name('expenses.index');
        Route::get('expenses/create', [DailyExpenseController::class, 'create'])->name('expenses.create');
        Route::post('expenses', [DailyExpenseController::class, 'store'])->name('expenses.store');
        Route::delete('expenses/{expense}', [DailyExpenseController::class, 'destroy'])->name('expenses.destroy');
    });

    Route::middleware('permission:workers.manage')->group(function () {
        Route::resource('workers', WorkerController::class);
        Route::patch('workers/{worker}/toggle-status', [WorkerController::class, 'toggleStatus'])
            ->name('workers.toggle-status');

        Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('attendance/create', [AttendanceController::class, 'create'])->name('attendance.create');
        Route::post('attendance', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::get('attendance/daily-summary', [AttendanceController::class, 'dailySummary'])->name('attendance.daily-summary');
        Route::get('attendance/monthly-report', [AttendanceController::class, 'monthlyReport'])->name('attendance.monthly-report');
        Route::get('attendance/labour-cost', [AttendanceController::class, 'labourCost'])->name('attendance.labour-cost');
        Route::get('attendance/{attendance}/edit', [AttendanceController::class, 'edit'])->name('attendance.edit');
        Route::put('attendance/{attendance}', [AttendanceController::class, 'update'])->name('attendance.update');
        Route::delete('attendance/{attendance}', [AttendanceController::class, 'destroy'])->name('attendance.destroy');
    });

    Route::middleware('permission:reports.view')->group(function () {
        Route::get('daily-summary', [DailySummaryController::class, 'index'])->name('daily-summary.index');
        Route::get('daily-summary/print', [DailySummaryController::class, 'print'])->name('daily-summary.print');
        Route::get('daily-summary/pdf', [DailySummaryController::class, 'exportPdf'])->name('daily-summary.export.pdf');
        Route::get('daily-summary/excel', [DailySummaryController::class, 'exportExcel'])->name('daily-summary.export.excel');

        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/{report}', [ReportController::class, 'show'])->name('reports.show');
        Route::get('reports/{report}/print', [ReportController::class, 'print'])->name('reports.print');
        Route::get('reports/{report}/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
        Route::get('reports/{report}/excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');

        Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('activity-logs/{activity_log}', [ActivityLogController::class, 'show'])->name('activity-logs.show');
    });

    Route::middleware('permission:stock-transfers.manage')->group(function () {
        Route::get('stock-transfers', [StockTransferController::class, 'index'])->name('stock-transfers.index');
        Route::get('stock-transfers/create', [StockTransferController::class, 'create'])->name('stock-transfers.create');
        Route::post('stock-transfers', [StockTransferController::class, 'store'])->name('stock-transfers.store');
        Route::get('stock-transfers/{stock_transfer}', [StockTransferController::class, 'show'])->name('stock-transfers.show');
        Route::post('stock-transfers/{stock_transfer}/receive', [StockTransferController::class, 'receive'])
            ->name('stock-transfers.receive');
    });

    Route::middleware('permission:users.manage')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])
            ->name('users.toggle-status');
    });

    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::put('settings/general', [SettingsController::class, 'updateGeneral'])->name('settings.general');
        Route::put('settings/roles/{role}/permissions', [SettingsController::class, 'updateRolePermissions'])
            ->name('settings.role-permissions');
    });
});

require __DIR__.'/auth.php';
