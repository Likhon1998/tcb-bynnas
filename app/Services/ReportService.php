<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\InventoryTransactionType;
use App\Enums\ReportType;
use App\Enums\SaleStatus;
use App\Enums\SaleTransactionType;
use App\Enums\ShipmentStatus;
use App\Models\InventoryTransaction;
use App\Models\Location;
use App\Models\LocationInventory;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Shipment;
use App\Models\WorkerAttendance;
use App\Support\DateRange;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * @param  array{
     *     period?: string|null,
     *     date_from?: string|null,
     *     date_to?: string|null,
     *     location_id?: int|string|null,
     *     product_id?: int|string|null,
     *     search?: string|null
     * }  $filters
     * @return array{
     *     type: ReportType,
     *     title: string,
     *     description: string,
     *     range: DateRange,
     *     filters: array<string, mixed>,
     *     columns: list<string>,
     *     rows: list<list<string|int|float|null>>,
     *     summary: array<string, string|int|float>,
     *     chart: array{labels: list<string>, datasets: list<array<string, mixed>>}|null
     * }
     */
    public function build(ReportType $type, array $filters = []): array
    {
        $defaultPeriod = in_array($type, [ReportType::MonthlySales, ReportType::DailySalesAmount], true)
            ? 'this_month'
            : 'today';
        $range = $type->usesLiveStock()
            ? DateRange::fromRequest(['period' => 'custom', 'date_from' => Carbon::today()->toDateString(), 'date_to' => Carbon::today()->toDateString()])
            : DateRange::fromRequest($filters, $defaultPeriod);

        $locationId = filled($filters['location_id'] ?? null) ? (int) $filters['location_id'] : null;
        $productId = filled($filters['product_id'] ?? null) ? (int) $filters['product_id'] : null;
        $search = trim((string) ($filters['search'] ?? ''));

        $payload = match ($type) {
            ReportType::DailyShipments => $this->dailyShipments($range, $locationId, $search),
            ReportType::LocationInventory => $this->locationInventory($locationId, $productId, $search),
            ReportType::DailySales => $this->dailySales($range, $locationId, $productId, $search),
            ReportType::DailySalesAmount => $this->dailySalesAmount($range, $locationId, $productId, $search),
            ReportType::MonthlySales => $this->monthlySales($range, $locationId, $productId),
            ReportType::ProductWise => $this->productWise($range, $locationId, $productId, $search),
            ReportType::WorkerAttendance => $this->workerAttendance($range, $locationId, $search),
            ReportType::DriverVehicle => $this->driverVehicle($range, $locationId, $search),
            ReportType::StockMovement => $this->stockMovement($range, $locationId, $productId, $search),
            ReportType::LocationComparison => $this->locationComparison($range, $locationId),
        };

        return [
            'type' => $type,
            'title' => $type->label(),
            'description' => $type->description(),
            'range' => $range,
            'filters' => [
                'period' => $range->preset,
                'date_from' => $range->from,
                'date_to' => $range->to,
                'location_id' => $locationId,
                'product_id' => $productId,
                'search' => $search,
            ],
            'columns' => $payload['columns'],
            'rows' => $payload['rows'],
            'summary' => $payload['summary'],
            'chart' => $this->usableChart($payload['chart'] ?? null),
        ];
    }

    /**
     * Drop charts that add noise (empty, single slice, or all-zero).
     *
     * @param  array{labels?: list<string>, datasets?: list<array<string, mixed>>}|null  $chart
     * @return array{labels: list<string>, datasets: list<array<string, mixed>>}|null
     */
    private function usableChart(?array $chart): ?array
    {
        if ($chart === null) {
            return null;
        }

        $labels = array_values($chart['labels'] ?? []);
        $datasets = array_values($chart['datasets'] ?? []);

        if (count($labels) < 2 || $datasets === []) {
            return null;
        }

        $hasData = false;
        foreach ($datasets as $dataset) {
            foreach ($dataset['data'] ?? [] as $value) {
                if (abs((float) $value) > 0) {
                    $hasData = true;
                    break 2;
                }
            }
        }

        if (! $hasData) {
            return null;
        }

        return [
            'labels' => $labels,
            'datasets' => $datasets,
        ];
    }

    /**
     * @return list<array{type: ReportType, label: string, description: string, icon: string}>
     */
    public function catalog(): array
    {
        return collect(ReportType::cases())->map(fn (ReportType $type) => [
            'type' => $type,
            'label' => $type->label(),
            'description' => $type->description(),
            'icon' => $type->icon(),
        ])->all();
    }

    /**
     * @param  array<string, mixed>  $report
     */
    public function toCsv(array $report): string
    {
        $handle = fopen('php://temp', 'r+');
        fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($handle, [$report['title']]);
        fputcsv($handle, ['Period', $report['range']->label]);
        fputcsv($handle, []);
        fputcsv($handle, $report['columns']);

        foreach ($report['rows'] as $row) {
            fputcsv($handle, $row);
        }

        fputcsv($handle, []);
        fputcsv($handle, ['Summary']);
        foreach ($report['summary'] as $key => $value) {
            fputcsv($handle, [str_replace('_', ' ', ucfirst($key)), $value]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return $csv;
    }

    /**
     * @return array{columns: list<string>, rows: list<list<mixed>>, summary: array<string, mixed>, chart: array<string, mixed>}
     */
    private function dailyShipments(DateRange $range, ?int $locationId, string $search): array
    {
        $shipments = Shipment::query()
            ->with(['location', 'driver', 'vehicle', 'items'])
            ->where('status', '!=', ShipmentStatus::Cancelled)
            ->dateBetween($range->from, $range->to)
            ->location($locationId)
            ->search($search !== '' ? $search : null)
            ->orderBy('shipment_date')
            ->orderBy('id')
            ->get();

        $rows = $shipments->map(function (Shipment $shipment) {
            $expected = $shipment->items->sum(fn ($item) => (float) ($item->expected_quantity ?? $item->received_quantity ?? $item->quantity));
            $received = $shipment->inventoryHasBeenPosted()
                ? $shipment->items->sum(fn ($item) => (float) ($item->received_quantity ?? $item->quantity))
                : 0;

            return [
                $shipment->reference_number,
                $shipment->shipment_date?->format('Y-m-d'),
                $shipment->location?->name,
                $shipment->status->label(),
                $shipment->driver?->name ?: $shipment->driver_name,
                $shipment->vehicle?->plate_number ?: $shipment->vehicle_registration,
                number_format((float) $expected, 3, '.', ''),
                number_format((float) $received, 3, '.', ''),
            ];
        })->all();

        $receivedTotal = array_sum(array_map(fn ($row) => (float) $row[7], $rows));

        return [
            'columns' => ['Reference', 'Date', 'Location', 'Status', 'Driver', 'Vehicle', 'Expected Qty', 'Received Qty'],
            'rows' => $rows,
            'summary' => [
                'shipments' => count($rows),
                'received_quantity' => number_format($receivedTotal, 3, '.', ''),
            ],
            'chart' => [
                'labels' => $shipments->groupBy(fn (Shipment $s) => $s->location?->name ?: 'Unknown')->keys()->values()->all(),
                'datasets' => [[
                    'label' => 'Shipments',
                    'data' => $shipments->groupBy(fn (Shipment $s) => $s->location?->name ?: 'Unknown')
                        ->map->count()
                        ->values()
                        ->all(),
                ]],
            ],
        ];
    }

    /**
     * @return array{columns: list<string>, rows: list<list<mixed>>, summary: array<string, mixed>, chart: array<string, mixed>}
     */
    private function locationInventory(?int $locationId, ?int $productId, string $search): array
    {
        $rowsQuery = LocationInventory::query()
            ->with(['location', 'product.unit'])
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->when($productId, fn ($q) => $q->where('product_id', $productId))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->whereHas('product', fn ($p) => $p->where('name', 'like', $like)->orWhere('sku', 'like', $like));
            })
            ->orderBy('location_id')
            ->orderBy('product_id')
            ->get();

        $rows = $rowsQuery->map(fn (LocationInventory $row) => [
            $row->location?->name,
            $row->product?->sku,
            $row->product?->name,
            $row->product?->unit?->abbreviation,
            number_format((float) $row->quantity_on_hand, 3, '.', ''),
            number_format((float) ($row->product?->reorder_level ?? 0), 3, '.', ''),
            (float) $row->quantity_on_hand <= (float) ($row->product?->reorder_level ?? 0) ? __('Low') : __('OK'),
        ])->all();

        $byLocation = $rowsQuery->groupBy(fn ($row) => $row->location?->name ?: 'Unknown');

        return [
            'columns' => ['Location', 'SKU', 'Product', 'Unit', 'On Hand', 'Reorder Level', 'Status'],
            'rows' => $rows,
            'summary' => [
                'rows' => count($rows),
                'total_on_hand' => number_format((float) $rowsQuery->sum('quantity_on_hand'), 3, '.', ''),
            ],
            'chart' => [
                'labels' => $byLocation->keys()->values()->all(),
                'datasets' => [[
                    'label' => 'Available stock',
                    'data' => $byLocation->map(fn ($group) => round((float) $group->sum('quantity_on_hand'), 3))->values()->all(),
                ]],
            ],
        ];
    }

    /**
     * @return array{columns: list<string>, rows: list<list<mixed>>, summary: array<string, mixed>, chart: array<string, mixed>}
     */
    private function dailySales(DateRange $range, ?int $locationId, ?int $productId, string $search): array
    {
        $sales = Sale::query()
            ->with(['location', 'items.product'])
            ->where('status', SaleStatus::Completed)
            ->where('transaction_type', SaleTransactionType::Sale)
            ->dateBetween($range->from, $range->to)
            ->location($locationId)
            ->search($search !== '' ? $search : null)
            ->when($productId, fn ($q) => $q->whereHas('items', fn ($i) => $i->where('product_id', $productId)))
            ->orderBy('sale_date')
            ->orderBy('id')
            ->get();

        $rows = [];
        foreach ($sales as $sale) {
            foreach ($sale->items as $item) {
                if ($productId && (int) $item->product_id !== $productId) {
                    continue;
                }
                $rows[] = [
                    $sale->reference_number,
                    $sale->sale_date?->format('Y-m-d'),
                    $sale->location?->name,
                    $sale->responsible_employee,
                    $item->product?->name,
                    number_format((float) $item->quantity, 3, '.', ''),
                    number_format((float) $item->unit_price, 2, '.', ''),
                    number_format((float) $item->line_total, 2, '.', ''),
                ];
            }
        }

        $byDay = $sales->groupBy(fn (Sale $sale) => $sale->sale_date?->format('Y-m-d') ?: 'n/a');

        return [
            'columns' => ['Reference', 'Date', 'Location', 'Employee', 'Product', 'Qty', 'Unit Price', 'Line Total'],
            'rows' => $rows,
            'summary' => [
                'transactions' => $sales->count(),
                'quantity_sold' => number_format((float) $sales->sum(fn (Sale $s) => $s->items->sum('quantity')), 3, '.', ''),
                'sales_amount' => number_format((float) $sales->sum('total_amount'), 2, '.', ''),
            ],
            'chart' => [
                'labels' => $byDay->keys()->values()->all(),
                'datasets' => [[
                    'label' => 'Sales amount',
                    'data' => $byDay->map(fn ($group) => round((float) $group->sum('total_amount'), 2))->values()->all(),
                ]],
            ],
        ];
    }

    /**
     * @return array{columns: list<string>, rows: list<list<mixed>>, summary: array<string, mixed>, chart: array<string, mixed>}
     */
    private function dailySalesAmount(DateRange $range, ?int $locationId, ?int $productId, string $search): array
    {
        $sales = Sale::query()
            ->with(['location', 'items'])
            ->where('status', SaleStatus::Completed)
            ->where('transaction_type', SaleTransactionType::Sale)
            ->dateBetween($range->from, $range->to)
            ->location($locationId)
            ->search($search !== '' ? $search : null)
            ->when($productId, fn ($q) => $q->whereHas('items', fn ($i) => $i->where('product_id', $productId)))
            ->orderBy('sale_date')
            ->orderBy('id')
            ->get();

        $grouped = [];
        foreach ($sales as $sale) {
            $date = $sale->sale_date?->format('Y-m-d') ?: 'n/a';
            $locationName = $sale->location?->name ?: '—';
            $key = $date.'|'.$sale->location_id;
            $grouped[$key] ??= [
                'date' => $date,
                'location' => $locationName,
                'transactions' => 0,
                'qty' => 0.0,
                'amount' => 0.0,
            ];
            $grouped[$key]['transactions']++;

            if ($productId) {
                foreach ($sale->items as $item) {
                    if ((int) $item->product_id !== $productId) {
                        continue;
                    }
                    $grouped[$key]['qty'] += (float) $item->quantity;
                    $grouped[$key]['amount'] += (float) $item->line_total;
                }
            } else {
                $grouped[$key]['qty'] += (float) $sale->items->sum('quantity');
                $grouped[$key]['amount'] += (float) $sale->total_amount;
            }
        }

        ksort($grouped);

        $rows = collect($grouped)->map(fn (array $row) => [
            $row['date'],
            $row['location'],
            $row['transactions'],
            number_format($row['qty'], 3, '.', ''),
            number_format($row['amount'], 2, '.', ''),
        ])->values()->all();

        $byDay = collect($grouped)->groupBy('date');

        return [
            'columns' => ['Date', 'Location', 'Transactions', 'Qty Sold', 'Sales Amount'],
            'rows' => $rows,
            'summary' => [
                'days' => $byDay->count(),
                'transactions' => $sales->count(),
                'quantity_sold' => number_format((float) collect($grouped)->sum('qty'), 3, '.', ''),
                'sales_amount' => number_format((float) collect($grouped)->sum('amount'), 2, '.', ''),
            ],
            'chart' => [
                'labels' => $byDay->keys()->values()->all(),
                'datasets' => [[
                    'label' => 'Sales amount',
                    'data' => $byDay->map(fn ($group) => round((float) $group->sum('amount'), 2))->values()->all(),
                ]],
            ],
        ];
    }

    /**
     * @return array{columns: list<string>, rows: list<list<mixed>>, summary: array<string, mixed>, chart: array<string, mixed>}
     */
    private function monthlySales(DateRange $range, ?int $locationId, ?int $productId): array
    {
        $driver = DB::connection()->getDriverName();
        $monthExpr = $driver === 'sqlite'
            ? "strftime('%Y-%m', sale_date)"
            : "DATE_FORMAT(sale_date, '%Y-%m')";
        $monthExprSales = $driver === 'sqlite'
            ? "strftime('%Y-%m', sales.sale_date)"
            : "DATE_FORMAT(sales.sale_date, '%Y-%m')";

        $query = Sale::query()
            ->selectRaw("{$monthExpr} as month_key, location_id, sum(total_amount) as revenue, count(*) as txn_count")
            ->where('status', SaleStatus::Completed)
            ->where('transaction_type', SaleTransactionType::Sale)
            ->dateBetween($range->from, $range->to)
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->when($productId, fn ($q) => $q->whereHas('items', fn ($i) => $i->where('product_id', $productId)))
            ->groupBy('month_key', 'location_id')
            ->orderBy('month_key')
            ->get();

        $locations = Location::query()->get()->keyBy('id');
        $qtyByKey = SaleItem::query()
            ->selectRaw("{$monthExprSales} as month_key, sales.location_id, sum(sale_items.quantity) as qty")
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', SaleStatus::Completed)
            ->where('sales.transaction_type', SaleTransactionType::Sale)
            ->whereDate('sales.sale_date', '>=', $range->from)
            ->whereDate('sales.sale_date', '<=', $range->to)
            ->when($locationId, fn ($q) => $q->where('sales.location_id', $locationId))
            ->when($productId, fn ($q) => $q->where('sale_items.product_id', $productId))
            ->groupBy('month_key', 'sales.location_id')
            ->get()
            ->keyBy(fn ($row) => $row->month_key.'|'.$row->location_id);

        $rows = $query->map(function ($row) use ($locations, $qtyByKey) {
            $key = $row->month_key.'|'.$row->location_id;

            return [
                $row->month_key,
                $locations[$row->location_id]->name ?? ('#'.$row->location_id),
                (int) $row->txn_count,
                number_format((float) ($qtyByKey[$key]->qty ?? 0), 3, '.', ''),
                number_format((float) $row->revenue, 2, '.', ''),
            ];
        })->all();

        $byMonth = collect($rows)->groupBy(0);

        return [
            'columns' => ['Month', 'Location', 'Transactions', 'Qty Sold', 'Sales Amount'],
            'rows' => $rows,
            'summary' => [
                'months' => $byMonth->count(),
                'sales_amount' => number_format((float) collect($rows)->sum(fn ($r) => (float) $r[4]), 2, '.', ''),
            ],
            'chart' => [
                'labels' => $byMonth->keys()->values()->all(),
                'datasets' => [[
                    'label' => 'Sales amount',
                    'data' => $byMonth->map(fn ($group) => round($group->sum(fn ($r) => (float) $r[4]), 2))->values()->all(),
                ]],
            ],
        ];
    }

    /**
     * @return array{columns: list<string>, rows: list<list<mixed>>, summary: array<string, mixed>, chart: array<string, mixed>}
     */
    private function productWise(DateRange $range, ?int $locationId, ?int $productId, string $search): array
    {
        $items = SaleItem::query()
            ->selectRaw('product_id, sales.transaction_type, sum(quantity) as qty, sum(line_total) as amount')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', SaleStatus::Completed)
            ->whereDate('sales.sale_date', '>=', $range->from)
            ->whereDate('sales.sale_date', '<=', $range->to)
            ->when($locationId, fn ($q) => $q->where('sales.location_id', $locationId))
            ->when($productId, fn ($q) => $q->where('sale_items.product_id', $productId))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->whereExists(function ($sub) use ($like) {
                    $sub->selectRaw('1')
                        ->from('products')
                        ->whereColumn('products.id', 'sale_items.product_id')
                        ->where(function ($p) use ($like) {
                            $p->where('name', 'like', $like)->orWhere('sku', 'like', $like);
                        });
                });
            })
            ->groupBy('product_id', 'sales.transaction_type')
            ->get();

        $products = Product::query()->whereIn('id', $items->pluck('product_id'))->get()->keyBy('id');
        $grouped = [];

        foreach ($items as $item) {
            $id = (int) $item->product_id;
            $grouped[$id] ??= [
                'sku' => $products[$id]->sku ?? '',
                'name' => $products[$id]->name ?? ('#'.$id),
                'sold_qty' => 0.0,
                'sold_amount' => 0.0,
                'dist_qty' => 0.0,
            ];

            if ($item->transaction_type === SaleTransactionType::Sale->value || $item->transaction_type === SaleTransactionType::Sale) {
                $grouped[$id]['sold_qty'] += (float) $item->qty;
                $grouped[$id]['sold_amount'] += (float) $item->amount;
            } else {
                $grouped[$id]['dist_qty'] += (float) $item->qty;
            }
        }

        $rows = collect($grouped)
            ->sortByDesc('sold_amount')
            ->map(fn ($row) => [
                $row['sku'],
                $row['name'],
                number_format($row['sold_qty'], 3, '.', ''),
                number_format($row['sold_amount'], 2, '.', ''),
                number_format($row['dist_qty'], 3, '.', ''),
            ])
            ->values()
            ->all();

        return [
            'columns' => ['SKU', 'Product', 'Sold Qty', 'Sales Amount', 'Distributed Qty'],
            'rows' => $rows,
            'summary' => [
                'products' => count($rows),
                'sales_amount' => number_format((float) collect($grouped)->sum('sold_amount'), 2, '.', ''),
            ],
            'chart' => [
                'labels' => collect($rows)->take(8)->pluck(1)->all(),
                'datasets' => [[
                    'label' => 'Sales amount',
                    'data' => collect($rows)->take(8)->map(fn ($r) => (float) $r[3])->all(),
                ]],
            ],
        ];
    }

    /**
     * @return array{columns: list<string>, rows: list<list<mixed>>, summary: array<string, mixed>, chart: array<string, mixed>}
     */
    private function workerAttendance(DateRange $range, ?int $locationId, string $search): array
    {
        $rowsQuery = WorkerAttendance::query()
            ->with(['worker', 'location'])
            ->dateBetween($range->from, $range->to)
            ->location($locationId)
            ->search($search !== '' ? $search : null)
            ->orderBy('attendance_date')
            ->orderBy('location_id')
            ->get();

        $rows = $rowsQuery->map(fn (WorkerAttendance $row) => [
            $row->attendance_date?->format('Y-m-d'),
            $row->location?->name,
            $row->worker?->name,
            $row->status->label(),
            $row->work_type?->label(),
            $row->shift_code,
            number_format((float) $row->working_hours, 2, '.', ''),
            number_format((float) $row->wage_amount, 2, '.', ''),
        ])->all();

        $present = $rowsQuery->whereIn('status', [AttendanceStatus::Present, AttendanceStatus::HalfDay]);

        return [
            'columns' => ['Date', 'Location', 'Worker', 'Status', 'Work Type', 'Shift', 'Hours', 'Wage'],
            'rows' => $rows,
            'summary' => [
                'entries' => count($rows),
                'active_workers' => $present->pluck('worker_id')->unique()->count(),
                'hours' => number_format((float) $rowsQuery->sum('working_hours'), 2, '.', ''),
                'wages' => number_format((float) $rowsQuery->sum('wage_amount'), 2, '.', ''),
            ],
            'chart' => [
                'labels' => $rowsQuery->groupBy(fn ($r) => $r->location?->name ?: 'Unknown')->keys()->values()->all(),
                'datasets' => [[
                    'label' => 'Attendance entries',
                    'data' => $rowsQuery->groupBy(fn ($r) => $r->location?->name ?: 'Unknown')->map->count()->values()->all(),
                ]],
            ],
        ];
    }

    /**
     * @return array{columns: list<string>, rows: list<list<mixed>>, summary: array<string, mixed>, chart: array<string, mixed>}
     */
    private function driverVehicle(DateRange $range, ?int $locationId, string $search): array
    {
        $shipments = Shipment::query()
            ->with(['driver', 'vehicle', 'location'])
            ->where('status', '!=', ShipmentStatus::Cancelled)
            ->dateBetween($range->from, $range->to)
            ->location($locationId)
            ->search($search !== '' ? $search : null)
            ->orderBy('shipment_date')
            ->get();

        $vehiclesByPlate = \App\Models\Vehicle::query()
            ->get(['plate_number', 'type'])
            ->keyBy(fn (\App\Models\Vehicle $vehicle) => mb_strtolower(preg_replace('/\s+/', '', (string) $vehicle->plate_number) ?? ''));

        $rows = $shipments->map(function (Shipment $shipment) use ($vehiclesByPlate) {
            $plate = $shipment->vehicle?->plate_number ?: $shipment->vehicle_registration;
            $plateKey = mb_strtolower(preg_replace('/\s+/', '', (string) $plate) ?? '');
            $matchedType = $plateKey !== '' ? ($vehiclesByPlate[$plateKey]->type ?? null) : null;

            return [
                $shipment->shipment_date?->format('Y-m-d'),
                $shipment->reference_number,
                $shipment->location?->name,
                $shipment->driver?->name ?: $shipment->driver_name,
                $plate,
                $shipment->vehicle?->type ?: ($shipment->vehicle_type ?: $matchedType),
                number_format((float) $shipment->total_quantity, 3, '.', ''),
                $shipment->status->label(),
            ];
        })->all();

        return [
            'columns' => ['Date', 'Shipment', 'Location', 'Driver', 'Vehicle', 'Vehicle Type', 'Qty', 'Status'],
            'rows' => $rows,
            'summary' => [
                'trips' => count($rows),
                'drivers' => $shipments->map(fn ($s) => $s->driver_id ?: $s->driver_name)->filter()->unique()->count(),
                'vehicles' => $shipments->map(fn ($s) => $s->vehicle_id ?: $s->vehicle_registration)->filter()->unique()->count(),
            ],
            'chart' => [
                'labels' => $shipments->groupBy(fn ($s) => $s->driver?->name ?: ($s->driver_name ?: 'Unassigned'))->keys()->values()->take(10)->all(),
                'datasets' => [[
                    'label' => 'Trips',
                    'data' => $shipments->groupBy(fn ($s) => $s->driver?->name ?: ($s->driver_name ?: 'Unassigned'))
                        ->map->count()
                        ->values()
                        ->take(10)
                        ->all(),
                ]],
            ],
        ];
    }

    /**
     * @return array{columns: list<string>, rows: list<list<mixed>>, summary: array<string, mixed>, chart: array<string, mixed>}
     */
    private function stockMovement(DateRange $range, ?int $locationId, ?int $productId, string $search): array
    {
        $txns = InventoryTransaction::query()
            ->with(['location', 'product'])
            ->whereDate('occurred_at', '>=', $range->from)
            ->whereDate('occurred_at', '<=', $range->to)
            ->location($locationId)
            ->product($productId)
            ->search($search !== '' ? $search : null)
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get();

        $rows = $txns->map(fn (InventoryTransaction $txn) => [
            $txn->occurred_at?->format('Y-m-d H:i'),
            $txn->reference_number,
            $txn->location?->name,
            $txn->product?->name,
            $txn->type->label(),
            number_format((float) $txn->quantity, 3, '.', ''),
            number_format((float) $txn->quantity_after, 3, '.', ''),
        ])->all();

        $received = $txns->where('type', InventoryTransactionType::ShipmentIn)->sum(fn ($t) => abs((float) $t->quantity));
        $sold = $txns->where('type', InventoryTransactionType::SaleOut)->sum(fn ($t) => abs((float) $t->quantity))
            - $txns->where('type', InventoryTransactionType::SaleReturn)->sum(fn ($t) => abs((float) $t->quantity));
        $distributed = $txns->where('type', InventoryTransactionType::DistributionOut)->sum(fn ($t) => abs((float) $t->quantity))
            - $txns->where('type', InventoryTransactionType::DistributionReturn)->sum(fn ($t) => abs((float) $t->quantity));

        return [
            'columns' => ['When', 'Reference', 'Location', 'Product', 'Type', 'Qty Change', 'Balance After'],
            'rows' => $rows,
            'summary' => [
                'movements' => count($rows),
                'received' => number_format((float) $received, 3, '.', ''),
                'sold_net' => number_format((float) $sold, 3, '.', ''),
                'distributed_net' => number_format((float) $distributed, 3, '.', ''),
            ],
            'chart' => [
                'labels' => ['Received', 'Sold (net)', 'Distributed (net)'],
                'datasets' => [[
                    'label' => 'Quantity',
                    'data' => [round((float) $received, 3), round((float) $sold, 3), round((float) $distributed, 3)],
                ]],
            ],
        ];
    }

    /**
     * @return array{columns: list<string>, rows: list<list<mixed>>, summary: array<string, mixed>, chart: array<string, mixed>}
     */
    private function locationComparison(DateRange $range, ?int $locationId): array
    {
        $locations = Location::query()
            ->where('is_active', true)
            ->when($locationId, fn ($q) => $q->where('id', $locationId))
            ->orderBy('name')
            ->get();

        $stock = LocationInventory::query()
            ->selectRaw('location_id, sum(quantity_on_hand) as qty')
            ->groupBy('location_id')
            ->pluck('qty', 'location_id');

        $received = InventoryTransaction::query()
            ->selectRaw('location_id, sum(abs(quantity)) as qty')
            ->where('type', InventoryTransactionType::ShipmentIn)
            ->whereDate('occurred_at', '>=', $range->from)
            ->whereDate('occurred_at', '<=', $range->to)
            ->groupBy('location_id')
            ->pluck('qty', 'location_id');

        $sales = Sale::query()
            ->selectRaw('location_id, sum(total_amount) as amount, count(*) as txn_count')
            ->where('status', SaleStatus::Completed)
            ->where('transaction_type', SaleTransactionType::Sale)
            ->dateBetween($range->from, $range->to)
            ->groupBy('location_id')
            ->get()
            ->keyBy('location_id');

        $soldQty = SaleItem::query()
            ->selectRaw('sales.location_id, sum(sale_items.quantity) as qty')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', SaleStatus::Completed)
            ->where('sales.transaction_type', SaleTransactionType::Sale)
            ->whereDate('sales.sale_date', '>=', $range->from)
            ->whereDate('sales.sale_date', '<=', $range->to)
            ->groupBy('sales.location_id')
            ->pluck('qty', 'location_id');

        $shipments = Shipment::query()
            ->selectRaw('location_id, count(*) as total')
            ->where('status', '!=', ShipmentStatus::Cancelled)
            ->dateBetween($range->from, $range->to)
            ->groupBy('location_id')
            ->pluck('total', 'location_id');

        $workers = WorkerAttendance::query()
            ->selectRaw('location_id, count(distinct worker_id) as total')
            ->whereIn('status', [AttendanceStatus::Present, AttendanceStatus::HalfDay])
            ->dateBetween($range->from, $range->to)
            ->groupBy('location_id')
            ->pluck('total', 'location_id');

        $rows = $locations->map(fn (Location $location) => [
            $location->name,
            number_format((float) ($stock[$location->id] ?? 0), 3, '.', ''),
            number_format((float) ($received[$location->id] ?? 0), 3, '.', ''),
            number_format((float) ($soldQty[$location->id] ?? 0), 3, '.', ''),
            number_format((float) ($sales[$location->id]->amount ?? 0), 2, '.', ''),
            (int) ($shipments[$location->id] ?? 0),
            (int) ($workers[$location->id] ?? 0),
        ])->all();

        return [
            'columns' => ['Location', 'Available Stock', 'Received', 'Sold Qty', 'Sales Amount', 'Shipments', 'Active Workers'],
            'rows' => $rows,
            'summary' => [
                'locations' => count($rows),
                'total_sales' => number_format((float) collect($rows)->sum(fn ($r) => (float) $r[4]), 2, '.', ''),
                'total_stock' => number_format((float) collect($rows)->sum(fn ($r) => (float) $r[1]), 3, '.', ''),
            ],
            'chart' => [
                'labels' => collect($rows)->pluck(0)->all(),
                'datasets' => [[
                    'label' => 'Sales amount',
                    'data' => collect($rows)->map(fn ($r) => (float) $r[4])->all(),
                ]],
            ],
        ];
    }
}
