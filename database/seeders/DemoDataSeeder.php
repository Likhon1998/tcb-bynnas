<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\InventoryTransactionType;
use App\Enums\SaleStatus;
use App\Enums\SaleTransactionType;
use App\Enums\ShipmentStatus;
use App\Enums\TransferStatus;
use App\Enums\WorkType;
use App\Models\Driver;
use App\Models\Location;
use App\Models\Product;
use App\Models\Role;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Shipment;
use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Worker;
use App\Models\WorkerAttendance;
use App\Services\ActivityLogger;
use App\Services\InventoryService;
use App\Services\PricingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::query()->where('slug', 'super-admin')->firstOrFail();
        $managerRole = Role::query()->where('slug', 'location-manager')->firstOrFail();
        $dataEntryRole = Role::query()->where('slug', 'data-entry-operator')->firstOrFail();
        $salesRole = Role::query()->where('slug', 'sales-operator')->firstOrFail();

        $demoPassword = Hash::make('12345678');

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@eyasin.com'],
            [
                'role_id' => $adminRole->id,
                'location_id' => null,
                'name' => 'TCB Admin',
                'password' => $demoPassword,
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );

        User::query()->where('email', 'admin@tcb.local')->delete();

        Setting::putMany([
            'company_name' => 'TCB Inventory',
            'company_tagline' => 'Business Management by BYNNAS',
            'currency_code' => 'BDT',
            'currency_symbol' => '৳',
            'timezone' => 'Asia/Dhaka',
            'low_stock_alert_enabled' => true,
        ]);

        $locations = Location::query()->orderBy('id')->get();
        $products = Product::query()->with('unit')->orderBy('id')->get();

        $drivers = collect([
            ['name' => 'Abdul Malek', 'phone' => '01820000001', 'license_number' => 'DL-1001'],
            ['name' => 'Jahangir Alam', 'phone' => '01820000002', 'license_number' => 'DL-1002'],
            ['name' => 'Faruk Ahmed', 'phone' => '01820000003', 'license_number' => 'DL-1003'],
            ['name' => 'Shahidul Islam', 'phone' => '01820000004', 'license_number' => 'DL-1004'],
            ['name' => 'Kamrul Hasan', 'phone' => '01820000005', 'license_number' => 'DL-1005'],
        ])->map(function (array $driver) {
            return Driver::query()->updateOrCreate(
                ['license_number' => $driver['license_number']],
                $driver + ['is_active' => true]
            );
        });

        $vehicles = collect([
            ['plate_number' => 'DHAKA-MA-11-1234', 'name' => 'Truck 01', 'type' => 'Truck', 'capacity' => 8000, 'driver' => 0],
            ['plate_number' => 'DHAKA-MA-22-5678', 'name' => 'Truck 02', 'type' => 'Truck', 'capacity' => 6000, 'driver' => 1],
            ['plate_number' => 'DHAKA-KA-33-9012', 'name' => 'Pickup 01', 'type' => 'Pickup', 'capacity' => 1500, 'driver' => 2],
            ['plate_number' => 'DHAKA-GA-44-4455', 'name' => 'Covered Van 01', 'type' => 'Van', 'capacity' => 2500, 'driver' => 3],
            ['plate_number' => 'DHAKA-CHA-55-7788', 'name' => 'Truck 03', 'type' => 'Truck', 'capacity' => 9000, 'driver' => 4],
        ])->map(function (array $vehicle) use ($drivers) {
            $driverIndex = $vehicle['driver'];
            unset($vehicle['driver']);

            return Vehicle::query()->updateOrCreate(
                ['plate_number' => $vehicle['plate_number']],
                $vehicle + [
                    'default_driver_id' => $drivers[$driverIndex]->id,
                    'is_active' => true,
                ]
            );
        });

        $pricing = app(PricingService::class);
        $inventory = app(InventoryService::class);
        $logger = app(ActivityLogger::class);

        foreach ($locations as $index => $location) {
            User::query()->updateOrCreate(
                ['email' => 'manager.'.strtolower($location->code).'@tcb.local'],
                [
                    'role_id' => $managerRole->id,
                    'location_id' => $location->id,
                    'name' => ($location->contact_person ?: $location->name).' (Manager)',
                    'password' => $demoPassword,
                    'email_verified_at' => now(),
                    'is_active' => true,
                ]
            );

            if ($index === 0) {
                User::query()->updateOrCreate(
                    ['email' => 'dataentry.'.strtolower($location->code).'@tcb.local'],
                    [
                        'role_id' => $dataEntryRole->id,
                        'location_id' => $location->id,
                        'name' => $location->name.' Data Entry',
                        'password' => $demoPassword,
                        'email_verified_at' => now(),
                        'is_active' => true,
                    ]
                );

                User::query()->updateOrCreate(
                    ['email' => 'sales.'.strtolower($location->code).'@tcb.local'],
                    [
                        'role_id' => $salesRole->id,
                        'location_id' => $location->id,
                        'name' => $location->name.' Sales Operator',
                        'password' => $demoPassword,
                        'email_verified_at' => now(),
                        'is_active' => true,
                    ]
                );
            }

            foreach (['Loader', 'Store Keeper', 'Sales Assistant', 'Helper'] as $position) {
                Worker::query()->updateOrCreate(
                    [
                        'location_id' => $location->id,
                        'name' => $position.' '.$location->code,
                    ],
                    [
                        'phone' => '0191'.str_pad((string) (($location->id * 10) + strlen($position)), 7, '0', STR_PAD_LEFT),
                        'position' => $position,
                        'daily_wage' => match ($position) {
                            'Store Keeper' => 900,
                            'Sales Assistant' => 800,
                            default => 750,
                        },
                        'joined_at' => now()->subMonths(6),
                        'is_active' => true,
                    ]
                );
            }

            foreach ($products as $productOffset => $product) {
                $locationMarkup = 1 + ($index * 0.02) + ($productOffset * 0.005);

                $pricing->setLocationPrice(
                    locationId: $location->id,
                    productId: $product->id,
                    sellingPrice: round((float) $product->default_cost * $locationMarkup * 1.12, 2),
                    costPrice: round((float) $product->default_cost * $locationMarkup, 2),
                    actor: $admin,
                    reason: 'Initial location price setup'
                );
            }

            $openingLines = $products->take(6)->map(function (Product $product, int $offset) {
                return [
                    'product_id' => $product->id,
                    'quantity' => 80 + ($offset * 15),
                    'unit_price' => $product->default_cost,
                ];
            })->values()->all();

            $driver = $drivers[$index % $drivers->count()];
            $vehicle = $vehicles[$index % $vehicles->count()];

            $openingShipment = Shipment::query()->firstOrCreate(
                [
                    'location_id' => $location->id,
                    'supplier_name' => 'Opening Stock Supplier',
                    'shipment_date' => now()->subDays(7)->toDateString(),
                ],
                [
                    'driver_id' => $driver->id,
                    'vehicle_id' => $vehicle->id,
                    'arrival_time' => '09:30',
                    'responsible_person' => $location->contact_person ?: 'Store Keeper',
                    'workers_count' => 2,
                    'driver_name' => $driver->name,
                    'driver_phone' => $driver->phone,
                    'vehicle_registration' => $vehicle->plate_number,
                    'vehicle_type' => $vehicle->type,
                    'status' => ShipmentStatus::Received,
                    'total_quantity' => collect($openingLines)->sum('quantity'),
                    'total_cost' => collect($openingLines)->sum(
                        fn (array $line) => $line['quantity'] * (float) $line['unit_price']
                    ),
                    'received_at' => now()->subDays(7),
                    'inventory_posted_at' => now()->subDays(7),
                    'created_by' => $admin->id,
                    'confirmed_by' => $admin->id,
                    'notes' => 'Seeded opening shipment for demo inventory',
                ]
            );

            if ($openingShipment->items()->count() === 0) {
                foreach ($openingLines as $line) {
                    $product = $products->firstWhere('id', $line['product_id']);
                    $openingShipment->items()->create([
                        'product_id' => $line['product_id'],
                        'expected_quantity' => $line['quantity'],
                        'received_quantity' => $line['quantity'],
                        'quantity' => $line['quantity'],
                        'unit_name' => $product?->unit?->abbreviation ?? $product?->unit?->name,
                        'unit_cost' => $line['unit_price'],
                        'line_total' => $line['quantity'] * (float) $line['unit_price'],
                    ]);
                }

                $workers = Worker::query()->where('location_id', $location->id)->take(2)->get();
                foreach ($workers as $worker) {
                    $openingShipment->shipmentWorkers()->firstOrCreate(
                        ['worker_id' => $worker->id],
                        [
                            'worker_name' => $worker->name,
                            'role' => 'Unloading',
                            'location_name' => $location->name,
                            'wage_amount' => $worker->daily_wage,
                        ]
                    );
                }

                if ($openingShipment->inventoryTransactions()->count() === 0) {
                    $inventory->applyInboundLines(
                        locationId: $location->id,
                        lines: $openingLines,
                        type: InventoryTransactionType::ShipmentIn,
                        source: $openingShipment,
                        actor: $admin,
                    );
                }
            }

            $this->seedTodayShipment($location, $products, $drivers, $vehicles, $admin, $inventory, $index);
            $this->seedSalesHistory($location, $products, $admin, $inventory, $index);
            $this->seedAttendance($location, $admin);

            // Draft sale for UI demos
            Sale::query()->firstOrCreate(
                [
                    'location_id' => $location->id,
                    'customer_name' => 'Pending Counter Order',
                    'sale_date' => now()->toDateString(),
                    'status' => SaleStatus::Draft,
                ],
                [
                    'transaction_type' => SaleTransactionType::Sale,
                    'customer_phone' => '01711112222',
                    'responsible_employee' => 'Sales Assistant '.$location->code,
                    'subtotal' => 0,
                    'discount_amount' => 0,
                    'total_amount' => 0,
                    'created_by' => $admin->id,
                    'notes' => 'Seeded draft sale',
                ]
            );
        }

        $this->seedStockTransfer($locations, $products, $drivers, $vehicles, $admin, $inventory);

        $logger->log(
            action: 'system.seeded',
            description: 'Demo dataset seeded for TCB inventory',
            user: $admin,
            properties: [
                'locations' => $locations->count(),
                'products' => $products->count(),
                'users' => User::query()->count(),
                'workers' => Worker::query()->count(),
            ]
        );
    }

    protected function seedTodayShipment(
        Location $location,
        $products,
        $drivers,
        $vehicles,
        User $admin,
        InventoryService $inventory,
        int $index,
    ): void {
        $driver = $drivers[$index % $drivers->count()];
        $vehicle = $vehicles[$index % $vehicles->count()];
        $lines = $products->take(3)->values()->map(function (Product $product, int $offset) {
            return [
                'product_id' => $product->id,
                'quantity' => 20 + ($offset * 5),
                'unit_price' => $product->default_cost,
            ];
        })->all();

        $shipment = Shipment::query()->firstOrCreate(
            [
                'location_id' => $location->id,
                'supplier_name' => 'Daily Supply Co.',
                'shipment_date' => now()->toDateString(),
            ],
            [
                'driver_id' => $driver->id,
                'vehicle_id' => $vehicle->id,
                'arrival_time' => sprintf('%02d:15', 8 + ($index % 4)),
                'responsible_person' => $location->contact_person ?: 'Store Keeper',
                'workers_count' => 2,
                'driver_name' => $driver->name,
                'driver_phone' => $driver->phone,
                'vehicle_registration' => $vehicle->plate_number,
                'vehicle_type' => $vehicle->type,
                'status' => ShipmentStatus::Received,
                'total_quantity' => collect($lines)->sum('quantity'),
                'total_cost' => collect($lines)->sum(fn (array $line) => $line['quantity'] * (float) $line['unit_price']),
                'received_at' => now()->subHours(3 - ($index % 3)),
                'inventory_posted_at' => now()->subHours(3 - ($index % 3)),
                'created_by' => $admin->id,
                'confirmed_by' => $admin->id,
                'notes' => 'Seeded today receiving shipment',
            ]
        );

        if ($shipment->items()->count() === 0) {
            foreach ($lines as $line) {
                $product = $products->firstWhere('id', $line['product_id']);
                $shipment->items()->create([
                    'product_id' => $line['product_id'],
                    'expected_quantity' => $line['quantity'],
                    'received_quantity' => $line['quantity'],
                    'quantity' => $line['quantity'],
                    'unit_name' => $product?->unit?->abbreviation ?? $product?->unit?->name,
                    'unit_cost' => $line['unit_price'],
                    'line_total' => $line['quantity'] * (float) $line['unit_price'],
                ]);
            }

            if ($shipment->inventoryTransactions()->count() === 0) {
                $inventory->applyInboundLines(
                    locationId: $location->id,
                    lines: $lines,
                    type: InventoryTransactionType::ShipmentIn,
                    source: $shipment,
                    actor: $admin,
                );
            }
        }

        // One pending inbound draft at central only
        if ($index === 0) {
            Shipment::query()->firstOrCreate(
                [
                    'location_id' => $location->id,
                    'supplier_name' => 'Awaiting Gate Pass Supplier',
                    'shipment_date' => now()->toDateString(),
                    'status' => ShipmentStatus::Pending,
                ],
                [
                    'driver_id' => $driver->id,
                    'vehicle_id' => $vehicle->id,
                    'arrival_time' => '16:00',
                    'responsible_person' => $location->contact_person,
                    'workers_count' => 1,
                    'driver_name' => $driver->name,
                    'driver_phone' => $driver->phone,
                    'vehicle_registration' => $vehicle->plate_number,
                    'vehicle_type' => $vehicle->type,
                    'total_quantity' => 40,
                    'total_cost' => 40 * (float) $products->first()->default_cost,
                    'created_by' => $admin->id,
                    'notes' => 'Seeded pending shipment',
                ]
            );
        }
    }

    protected function seedSalesHistory(
        Location $location,
        $products,
        User $admin,
        InventoryService $inventory,
        int $index,
    ): void {
        $saleProduct = $products[$index % $products->count()];
        $secondProduct = $products[($index + 1) % $products->count()];

        $priceFor = function (Product $product) use ($location) {
            return (float) ($location->productPrices()
                ->where('product_id', $product->id)
                ->value('selling_price') ?? $product->default_cost);
        };

        // Historical completed sales for charts (last 14 days)
        for ($day = 13; $day >= 1; $day--) {
            if ($day % 2 === 1 && $index > 2) {
                continue;
            }

            $qty = 3 + (($index + $day) % 5);
            $unitPrice = $priceFor($saleProduct);
            $date = now()->subDays($day)->toDateString();

            $sale = Sale::query()->firstOrCreate(
                [
                    'location_id' => $location->id,
                    'customer_name' => 'Retail Customer '.$day,
                    'sale_date' => $date,
                    'transaction_type' => SaleTransactionType::Sale,
                ],
                [
                    'status' => SaleStatus::Completed,
                    'customer_phone' => '0171'.str_pad((string) ($day * 10 + $index), 7, '0', STR_PAD_LEFT),
                    'responsible_employee' => 'Sales Assistant '.$location->code,
                    'subtotal' => $qty * $unitPrice,
                    'discount_amount' => $day % 4 === 0 ? 50 : 0,
                    'total_amount' => ($qty * $unitPrice) - ($day % 4 === 0 ? 50 : 0),
                    'created_by' => $admin->id,
                    'confirmed_by' => $admin->id,
                    'inventory_posted_at' => now()->subDays($day),
                    'notes' => 'Seeded historical sale',
                ]
            );

            if ($sale->items()->count() === 0) {
                $sale->items()->create([
                    'product_id' => $saleProduct->id,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $qty * $unitPrice,
                ]);

                if ($sale->inventoryTransactions()->count() === 0) {
                    $inventory->applyOutboundLines(
                        locationId: $location->id,
                        lines: [[
                            'product_id' => $saleProduct->id,
                            'quantity' => $qty,
                            'unit_price' => $unitPrice,
                        ]],
                        type: InventoryTransactionType::SaleOut,
                        source: $sale,
                        actor: $admin,
                    );
                }
            }
        }

        // Today's completed sale
        $todayQty = 4 + ($index % 3);
        $todayPrice = $priceFor($saleProduct);
        $todaySale = Sale::query()->firstOrCreate(
            [
                'location_id' => $location->id,
                'customer_name' => 'Today Walk-in',
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Sale,
                'status' => SaleStatus::Completed,
            ],
            [
                'customer_phone' => '0173000000'.$index,
                'responsible_employee' => 'Sales Assistant '.$location->code,
                'subtotal' => $todayQty * $todayPrice,
                'discount_amount' => 0,
                'total_amount' => $todayQty * $todayPrice,
                'created_by' => $admin->id,
                'confirmed_by' => $admin->id,
                'inventory_posted_at' => now()->subHour(),
                'notes' => 'Seeded today sale',
            ]
        );

        if ($todaySale->items()->count() === 0) {
            $todaySale->items()->create([
                'product_id' => $saleProduct->id,
                'quantity' => $todayQty,
                'unit_price' => $todayPrice,
                'line_total' => $todayQty * $todayPrice,
            ]);

            if ($todaySale->inventoryTransactions()->count() === 0) {
                $inventory->applyOutboundLines(
                    locationId: $location->id,
                    lines: [[
                        'product_id' => $saleProduct->id,
                        'quantity' => $todayQty,
                        'unit_price' => $todayPrice,
                    ]],
                    type: InventoryTransactionType::SaleOut,
                    source: $todaySale,
                    actor: $admin,
                );
            }
        }

        // Today's distribution
        $distQty = 2 + ($index % 2);
        $distPrice = $priceFor($secondProduct);
        $distribution = Sale::query()->firstOrCreate(
            [
                'location_id' => $location->id,
                'customer_name' => 'Fair Price Outlet '.$location->code,
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Distribution,
            ],
            [
                'status' => SaleStatus::Completed,
                'customer_phone' => '0183000000'.$index,
                'responsible_employee' => 'Store Keeper '.$location->code,
                'subtotal' => $distQty * $distPrice,
                'discount_amount' => 0,
                'total_amount' => $distQty * $distPrice,
                'created_by' => $admin->id,
                'confirmed_by' => $admin->id,
                'inventory_posted_at' => now()->subMinutes(40),
                'notes' => 'Seeded today distribution',
            ]
        );

        if ($distribution->items()->count() === 0) {
            $distribution->items()->create([
                'product_id' => $secondProduct->id,
                'quantity' => $distQty,
                'unit_price' => $distPrice,
                'line_total' => $distQty * $distPrice,
            ]);

            if ($distribution->inventoryTransactions()->count() === 0) {
                $inventory->applyOutboundLines(
                    locationId: $location->id,
                    lines: [[
                        'product_id' => $secondProduct->id,
                        'quantity' => $distQty,
                        'unit_price' => $distPrice,
                    ]],
                    type: InventoryTransactionType::DistributionOut,
                    source: $distribution,
                    actor: $admin,
                );
            }
        }
    }

    protected function seedAttendance(Location $location, User $admin): void
    {
        $workers = Worker::query()->where('location_id', $location->id)->get();

        foreach ($workers as $i => $worker) {
            WorkerAttendance::query()->updateOrCreate(
                [
                    'worker_id' => $worker->id,
                    'location_id' => $location->id,
                    'attendance_date' => now()->toDateString(),
                    'shift_code' => 'main',
                ],
                [
                    'status' => $i === 3 ? AttendanceStatus::Absent : AttendanceStatus::Present,
                    'work_type' => $i % 2 === 0 ? WorkType::ProductUnloading->value : WorkType::ProductStorage->value,
                    'responsibility' => $worker->position,
                    'check_in' => $i === 3 ? null : '09:00:00',
                    'check_out' => $i === 3 ? null : '17:30:00',
                    'working_hours' => $i === 3 ? 0 : 8.5,
                    'wage_amount' => $i === 3 ? 0 : $worker->daily_wage,
                    'recorded_by' => $admin->id,
                ]
            );

            // Yesterday present mark
            WorkerAttendance::query()->updateOrCreate(
                [
                    'worker_id' => $worker->id,
                    'location_id' => $location->id,
                    'attendance_date' => now()->subDay()->toDateString(),
                    'shift_code' => 'main',
                ],
                [
                    'status' => AttendanceStatus::Present,
                    'work_type' => WorkType::SalesOperations->value,
                    'responsibility' => $worker->position,
                    'check_in' => '09:00:00',
                    'check_out' => '18:00:00',
                    'working_hours' => 9,
                    'wage_amount' => $worker->daily_wage,
                    'recorded_by' => $admin->id,
                ]
            );
        }
    }

    protected function seedStockTransfer(
        $locations,
        $products,
        $drivers,
        $vehicles,
        User $admin,
        InventoryService $inventory,
    ): void {
        if ($locations->count() < 2) {
            return;
        }

        $from = $locations[0];
        $to = $locations[1];
        $product = $products->first();
        $qty = 10;

        $transfer = StockTransfer::query()->firstOrCreate(
            [
                'from_location_id' => $from->id,
                'to_location_id' => $to->id,
                'transfer_date' => now()->subDay()->toDateString(),
                'notes' => 'Seeded completed stock transfer',
            ],
            [
                'status' => TransferStatus::Completed,
                'driver_id' => $drivers[0]->id,
                'vehicle_id' => $vehicles[0]->id,
                'completed_at' => now()->subDay(),
                'created_by' => $admin->id,
            ]
        );

        if ($transfer->items()->count() === 0) {
            $transfer->items()->create([
                'product_id' => $product->id,
                'quantity' => $qty,
            ]);

            if ($transfer->inventoryTransactions()->count() === 0) {
                $inventory->transferStock(
                    fromLocationId: $from->id,
                    toLocationId: $to->id,
                    lines: [[
                        'product_id' => $product->id,
                        'quantity' => $qty,
                        'unit_price' => $product->default_cost,
                    ]],
                    source: $transfer,
                    actor: $admin,
                );
            }
        }
    }
}
