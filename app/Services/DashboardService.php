<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\InventoryTransactionType;
use App\Enums\SaleStatus;
use App\Enums\SaleTransactionType;
use App\Enums\ShipmentStatus;
use App\Models\DailyExpense;
use App\Models\InventoryTransaction;
use App\Models\Location;
use App\Models\LocationInventory;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Shipment;
use App\Models\User;
use App\Models\WorkerAttendance;
use App\Support\AppAlerts;
use App\Support\DateRange;
use App\Support\LocationAccess;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function __construct(
        private readonly InventoryLedgerService $ledgerService,
    ) {
    }

    /**
     * @return array{
     *     date: string,
     *     cards: array<string, int|string>,
     *     locations: list<array<string, mixed>>,
     *     low_stock: Collection,
     *     charts: array<string, mixed>
     * }
     */
    public function build(?User $user = null, ?string $date = null): array
    {
        $day = $date ? Carbon::parse($date)->toDateString() : Carbon::today()->toDateString();
        $locations = LocationAccess::accessibleLocations($user)->filter(fn (Location $l) => $l->is_active)->values();

        $pendingShipments = (int) LocationAccess::constrain(Shipment::query(), $user)
            ->where('status', ShipmentStatus::Pending)
            ->count();

        $rejectedShipments = (int) LocationAccess::constrain(Shipment::query(), $user)
            ->where('status', ShipmentStatus::Rejected)
            ->count();

        $isAdminView = $user?->isSuperAdmin() ?? true;
        $primaryLocation = $locations->first();

        return [
            'date' => $day,
            'is_admin_view' => $isAdminView,
            'is_branch_view' => ! $isAdminView,
            'branch' => $primaryLocation ? [
                'id' => $primaryLocation->id,
                'name' => $primaryLocation->name,
                'code' => $primaryLocation->code,
            ] : null,
            'cards' => $this->centralCards($day, $user),
            'locations' => $locations->map(fn (Location $location) => $this->locationCard($location, $day))->all(),
            'low_stock' => $this->ledgerService->lowStockRows(LocationAccess::forceLocationId($user, null))->take(12),
            'charts' => $this->charts($locations, $user),
            'pending_shipments' => $pendingShipments,
            'rejected_shipments' => $rejectedShipments,
            'alerts' => AppAlerts::for($user),
            'recent_shipments' => LocationAccess::constrain(
                Shipment::query()->with(['location', 'driver', 'vehicle']), $user
            )
                ->latest('shipment_date')
                ->latest('id')
                ->limit(6)
                ->get(),
            'recent_sales' => LocationAccess::constrain(
                Sale::query()->with(['location']), $user
            )
                ->latest('sale_date')
                ->latest('id')
                ->limit(6)
                ->get(),
        ];
    }

    /**
     * @return array<string, int|string>
     */
    private function centralCards(string $day, ?User $user = null): array
    {
        $availableStock = (string) (LocationAccess::constrain(LocationInventory::query(), $user)->sum('quantity_on_hand') ?? 0);

        $shipmentsToday = LocationAccess::constrain(Shipment::query(), $user)
            ->whereDate('shipment_date', $day)
            ->where('status', '!=', ShipmentStatus::Cancelled)
            ->count();

        $receivedToday = $this->movementQty($day, $day, [InventoryTransactionType::ShipmentIn], null, $user);

        $salesTodayQuery = LocationAccess::constrain(Sale::query(), $user)
            ->whereDate('sale_date', $day)
            ->where('status', SaleStatus::Completed)
            ->where('transaction_type', SaleTransactionType::Sale);

        $salesToday = (float) (clone $salesTodayQuery)->sum('total_amount');
        $salesCountToday = (int) (clone $salesTodayQuery)->count();
        $expensesToday = (float) LocationAccess::constrain(DailyExpense::query(), $user)
            ->whereDate('expense_date', $day)
            ->sum('amount');
        $salesNetToday = $salesToday - $expensesToday;

        $soldQtyToday = $this->soldQtyFromSales($day, $day, null, $user);

        $activeWorkers = (int) LocationAccess::constrain(WorkerAttendance::query(), $user)
            ->whereDate('attendance_date', $day)
            ->whereIn('status', [AttendanceStatus::Present, AttendanceStatus::HalfDay])
            ->selectRaw('count(distinct worker_id) as aggregate')
            ->value('aggregate');

        $vehicleArrivals = LocationAccess::constrain(Shipment::query(), $user)
            ->whereDate('shipment_date', $day)
            ->where('status', '!=', ShipmentStatus::Cancelled)
            ->where(function ($query) {
                $query->whereNotNull('vehicle_id')
                    ->orWhereNotNull('vehicle_registration');
            })
            ->count();

        $lowStockCount = $this->ledgerService->lowStockRows(LocationAccess::forceLocationId($user, null))->count();
        $yesterday = Carbon::parse($day)->subDay()->toDateString();

        $salesYesterday = LocationAccess::constrain(Sale::query(), $user)
            ->whereDate('sale_date', $yesterday)
            ->where('status', SaleStatus::Completed)
            ->where('transaction_type', SaleTransactionType::Sale)
            ->sum('total_amount');

        $shipmentsYesterday = LocationAccess::constrain(Shipment::query(), $user)
            ->whereDate('shipment_date', $yesterday)
            ->where('status', '!=', ShipmentStatus::Cancelled)
            ->count();

        $workersYesterday = (int) LocationAccess::constrain(WorkerAttendance::query(), $user)
            ->whereDate('attendance_date', $yesterday)
            ->whereIn('status', [AttendanceStatus::Present, AttendanceStatus::HalfDay])
            ->selectRaw('count(distinct worker_id) as aggregate')
            ->value('aggregate');

        $stockNetToday = (float) LocationAccess::constrain(InventoryTransaction::query(), $user)
            ->whereDate('occurred_at', $day)
            ->sum('quantity');

        return [
            'total_locations' => $user && ! $user->isSuperAdmin()
                ? Location::query()->where('is_active', true)->whereKey($user->location_id)->count()
                : Location::query()->where('is_active', true)->count(),
            'total_products' => Product::query()->where('is_active', true)->count(),
            'total_available_stock' => number_format((float) $availableStock, 3, '.', ''),
            'todays_shipments' => $shipmentsToday,
            'todays_received_quantity' => $receivedToday,
            'todays_sales' => number_format($salesToday, 2, '.', ''),
            'todays_expenses' => number_format($expensesToday, 2, '.', ''),
            'todays_sales_net' => number_format($salesNetToday, 2, '.', ''),
            'todays_sales_count' => $salesCountToday,
            'todays_sold_quantity' => $soldQtyToday,
            'todays_active_workers' => $activeWorkers,
            'todays_vehicle_arrivals' => $vehicleArrivals,
            'low_stock_products' => $lowStockCount,
            'sales_delta' => $this->changeLabel((float) $salesToday, (float) $salesYesterday),
            'shipments_delta' => $this->changeLabel((float) $shipmentsToday, (float) $shipmentsYesterday),
            'stock_delta' => [
                'label' => ($stockNetToday > 0 ? '+' : '').number_format($stockNetToday, 0),
                'up' => $stockNetToday >= 0,
            ],
            'workers_delta' => $this->changeLabel((float) $activeWorkers, (float) $workersYesterday),
        ];
    }

    /**
     * @return array{label: string, up: bool}
     */
    private function changeLabel(float $today, float $yesterday): array
    {
        $diff = $today - $yesterday;

        if (abs($yesterday) < 0.0005) {
            $label = ($diff > 0 ? '+' : '').number_format($diff, abs($diff - round($diff)) < 0.001 ? 0 : 2);
        } else {
            $pct = ($diff / abs($yesterday)) * 100;
            $label = ($pct > 0 ? '+' : '').number_format($pct, 0).'%';
        }

        return [
            'label' => $label,
            'up' => $diff >= 0,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function locationCard(Location $location, string $day): array
    {
        $stock = (string) (LocationInventory::query()
            ->where('location_id', $location->id)
            ->sum('quantity_on_hand') ?? 0);

        $received = $this->movementQty($day, $day, [InventoryTransactionType::ShipmentIn], $location->id);
        $soldQty = $this->soldQtyFromSales($day, $day, $location->id);

        $salesAmount = Sale::query()
            ->where('location_id', $location->id)
            ->whereDate('sale_date', $day)
            ->where('status', SaleStatus::Completed)
            ->where('transaction_type', SaleTransactionType::Sale)
            ->sum('total_amount');

        $workers = (int) WorkerAttendance::query()
            ->where('location_id', $location->id)
            ->whereDate('attendance_date', $day)
            ->whereIn('status', [AttendanceStatus::Present, AttendanceStatus::HalfDay])
            ->selectRaw('count(distinct worker_id) as aggregate')
            ->value('aggregate');

        $shipments = Shipment::query()
            ->where('location_id', $location->id)
            ->whereDate('shipment_date', $day)
            ->where('status', '!=', ShipmentStatus::Cancelled)
            ->count();

        return [
            'id' => $location->id,
            'name' => $location->name,
            'code' => $location->code,
            'available_stock' => number_format((float) $stock, 3, '.', ''),
            'received_quantity' => $received,
            'sold_quantity' => $soldQty,
            'sales_amount' => number_format((float) $salesAmount, 2, '.', ''),
            'active_workers' => $workers,
            'shipments' => $shipments,
        ];
    }

    /**
     * @param  Collection<int, Location>  $locations
     * @return array<string, mixed>
     */
    private function charts(Collection $locations, ?User $user = null): array
    {
        $trendRange = DateRange::lastDays(14);
        $monthRange = DateRange::fromRequest(['period' => 'this_month']);

        return [
            'sales_trend' => $this->dailySalesTrend($trendRange, $user),
            'location_sales' => $this->locationSalesComparison($monthRange, $locations),
            'product_sales' => $this->productSalesChart($monthRange, $user),
            'shipment_overview' => $this->shipmentOverview($trendRange, $user),
            'inventory_movement' => $this->inventoryMovementChart($monthRange, $user),
        ];
    }

    /**
     * @return array{labels: list<string>, datasets: list<array<string, mixed>>}
     */
    private function dailySalesTrend(DateRange $range, ?User $user = null): array
    {
        $rows = LocationAccess::constrain(Sale::query(), $user)
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->selectRaw('sales.sale_date as day, sum(sale_items.quantity) as qty_out')
            ->where('sales.status', SaleStatus::Completed)
            ->where('sales.transaction_type', SaleTransactionType::Sale)
            ->whereDate('sales.sale_date', '>=', $range->from)
            ->whereDate('sales.sale_date', '<=', $range->to)
            ->groupBy('day')
            ->pluck('qty_out', 'day');

        $rows = $this->sumByDay($rows);

        $labels = [];
        $values = [];

        foreach (CarbonPeriod::create($range->from, $range->to) as $day) {
            $key = $day->toDateString();
            $labels[] = $day->translatedFormat('d M');
            $values[] = round((float) ($rows[$key] ?? 0), 3);
        }

        return [
            'labels' => $labels,
            'datasets' => [[
                'label' => __('Qty out'),
                'data' => $values,
            ]],
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<string, mixed>  $rows
     * @return array<string, float>
     */
    private function sumByDay($rows): array
    {
        $normalized = [];

        foreach ($rows as $day => $value) {
            $key = Carbon::parse((string) $day)->toDateString();
            $normalized[$key] = ($normalized[$key] ?? 0) + (float) $value;
        }

        return $normalized;
    }

    /**
     * @param  Collection<int, Location>  $locations
     * @return array{labels: list<string>, datasets: list<array<string, mixed>>}
     */
    private function locationSalesComparison(DateRange $range, Collection $locations): array
    {
        $rows = Sale::query()
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->selectRaw('sales.location_id as location_id, sum(sale_items.quantity) as qty_out')
            ->where('sales.status', SaleStatus::Completed)
            ->where('sales.transaction_type', SaleTransactionType::Sale)
            ->whereDate('sales.sale_date', '>=', $range->from)
            ->whereDate('sales.sale_date', '<=', $range->to)
            ->whereIn('sales.location_id', $locations->pluck('id'))
            ->groupBy('sales.location_id')
            ->pluck('qty_out', 'location_id');

        $labels = [];
        $values = [];

        foreach ($locations as $location) {
            $labels[] = $location->name;
            $values[] = round((float) ($rows[$location->id] ?? 0), 3);
        }

        return [
            'labels' => $labels,
            'datasets' => [[
                'label' => __('Qty out'),
                'data' => $values,
            ]],
        ];
    }

    /**
     * @return array{labels: list<string>, datasets: list<array<string, mixed>>}
     */
    private function productSalesChart(DateRange $range, ?User $user = null): array
    {
        $rows = SaleItem::query()
            ->selectRaw('product_id, sum(quantity) as qty')
            ->whereHas('sale', function ($query) use ($range, $user) {
                LocationAccess::constrain($query, $user);
                $query->where('status', SaleStatus::Completed)
                    ->whereDate('sale_date', '>=', $range->from)
                    ->whereDate('sale_date', '<=', $range->to);
            })
            ->groupBy('product_id')
            ->orderByDesc('qty')
            ->limit(8)
            ->with('product:id,name')
            ->get();

        return [
            'labels' => $rows->map(fn ($row) => $row->product?->name ?? 'Product #'.$row->product_id)->all(),
            'datasets' => [[
                'label' => __('Qty out'),
                'data' => $rows->map(fn ($row) => round((float) $row->qty, 3))->all(),
            ]],
        ];
    }

    /**
     * @return array{labels: list<string>, datasets: list<array<string, mixed>>}
     */
    private function shipmentOverview(DateRange $range, ?User $user = null): array
    {
        $counts = LocationAccess::constrain(Shipment::query(), $user)
            ->selectRaw('shipment_date as day, count(*) as total')
            ->where('status', '!=', ShipmentStatus::Cancelled)
            ->whereDate('shipment_date', '>=', $range->from)
            ->whereDate('shipment_date', '<=', $range->to)
            ->groupBy('day')
            ->pluck('total', 'day');

        $received = LocationAccess::constrain(InventoryTransaction::query(), $user)
            ->selectRaw('date(occurred_at) as day, sum(abs(quantity)) as qty')
            ->where('type', InventoryTransactionType::ShipmentIn)
            ->whereDate('occurred_at', '>=', $range->from)
            ->whereDate('occurred_at', '<=', $range->to)
            ->groupBy('day')
            ->pluck('qty', 'day');

        $counts = $this->sumByDay($counts);
        $received = $this->sumByDay($received);

        $labels = [];
        $shipmentCounts = [];
        $receivedQty = [];

        foreach (CarbonPeriod::create($range->from, $range->to) as $day) {
            $key = $day->toDateString();
            $labels[] = $day->translatedFormat('d M');
            $shipmentCounts[] = (int) ($counts[$key] ?? 0);
            $receivedQty[] = round((float) ($received[$key] ?? 0), 3);
        }

        return [
            'labels' => $labels,
            'datasets' => [
                ['label' => __('Shipments'), 'data' => $shipmentCounts],
                ['label' => __('Received qty'), 'data' => $receivedQty],
            ],
        ];
    }

    /**
     * @return array{labels: list<string>, datasets: list<array<string, mixed>>}
     */
    private function inventoryMovementChart(DateRange $range, ?User $user = null): array
    {
        $received = (float) $this->movementQty($range->from, $range->to, [InventoryTransactionType::ShipmentIn], null, $user);
        $sold = (float) $this->netMovementQty(
            $range->from,
            $range->to,
            InventoryTransactionType::SaleOut,
            InventoryTransactionType::SaleReturn,
            null,
            $user,
        );
        $distributed = (float) $this->netMovementQty(
            $range->from,
            $range->to,
            InventoryTransactionType::DistributionOut,
            InventoryTransactionType::DistributionReturn,
            null,
            $user,
        );
        $adjustments = (float) $this->netMovementQty(
            $range->from,
            $range->to,
            InventoryTransactionType::AdjustmentIn,
            InventoryTransactionType::AdjustmentOut,
            null,
            $user,
        );

        return [
            'labels' => [__('Received'), __('Sold'), __('Distributed'), __('Net adjustments')],
            'datasets' => [[
                'label' => __('Quantity'),
                'data' => [
                    round($received, 3),
                    round($sold, 3),
                    round($distributed, 3),
                    round($adjustments, 3),
                ],
            ]],
        ];
    }

    /**
     * @param  list<InventoryTransactionType>  $types
     */
    private function movementQty(string $from, string $to, array $types, ?int $locationId = null, ?User $user = null): string
    {
        $qty = InventoryTransaction::query()
            ->whereIn('type', $types)
            ->whereDate('occurred_at', '>=', $from)
            ->whereDate('occurred_at', '<=', $to)
            ->when(
                $locationId,
                fn ($q) => $q->where('location_id', $locationId),
                fn ($q) => LocationAccess::constrain($q, $user),
            )
            ->sum(DB::raw('abs(quantity)'));

        return number_format((float) $qty, 3, '.', '');
    }

    private function netMovementQty(
        string $from,
        string $to,
        InventoryTransactionType $out,
        InventoryTransactionType $ret,
        ?int $locationId = null,
        ?User $user = null,
    ): string {
        $outbound = InventoryTransaction::query()
            ->where('type', $out)
            ->whereDate('occurred_at', '>=', $from)
            ->whereDate('occurred_at', '<=', $to)
            ->when(
                $locationId,
                fn ($q) => $q->where('location_id', $locationId),
                fn ($q) => LocationAccess::constrain($q, $user),
            )
            ->sum(DB::raw('abs(quantity)'));

        $returned = InventoryTransaction::query()
            ->where('type', $ret)
            ->whereDate('occurred_at', '>=', $from)
            ->whereDate('occurred_at', '<=', $to)
            ->when(
                $locationId,
                fn ($q) => $q->where('location_id', $locationId),
                fn ($q) => LocationAccess::constrain($q, $user),
            )
            ->sum(DB::raw('abs(quantity)'));

        return number_format((float) bcsub((string) $outbound, (string) $returned, 3), 3, '.', '');
    }

    private function soldQtyFromSales(string $from, string $to, ?int $locationId = null, ?User $user = null): string
    {
        $qty = SaleItem::query()
            ->whereHas('sale', function ($query) use ($from, $to, $locationId, $user) {
                $query->where('status', SaleStatus::Completed)
                    ->where('transaction_type', SaleTransactionType::Sale)
                    ->whereDate('sale_date', '>=', $from)
                    ->whereDate('sale_date', '<=', $to)
                    ->when(
                        $locationId,
                        fn ($q) => $q->where('location_id', $locationId),
                        fn ($q) => LocationAccess::constrain($q, $user),
                    );
            })
            ->sum('quantity');

        return number_format((float) $qty, 3, '.', '');
    }
}
