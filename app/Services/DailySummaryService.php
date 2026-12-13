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
use App\Models\Sale;
use App\Models\Shipment;
use App\Models\StockAdjustment;
use App\Models\User;
use App\Models\WorkerAttendance;
use App\Support\LocationAccess;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DailySummaryService
{
    /**
     * @return array<string, mixed>
     */
    public function forDate(string $date, ?User $user = null): array
    {
        $day = Carbon::parse($date)->toDateString();
        $locations = LocationAccess::accessibleLocations($user);

        $shipments = LocationAccess::constrain(Shipment::query(), $user)
            ->with(['location', 'driver', 'vehicle', 'items.product', 'workers'])
            ->whereDate('shipment_date', $day)
            ->where('status', '!=', ShipmentStatus::Cancelled)
            ->orderBy('location_id')
            ->orderBy('id')
            ->get();

        $sales = LocationAccess::constrain(Sale::query(), $user)
            ->with(['location', 'items.product'])
            ->whereDate('sale_date', $day)
            ->where('status', SaleStatus::Completed)
            ->where('transaction_type', SaleTransactionType::Sale)
            ->orderBy('location_id')
            ->get();

        $distributions = LocationAccess::constrain(Sale::query(), $user)
            ->with(['location', 'items.product'])
            ->whereDate('sale_date', $day)
            ->where('status', SaleStatus::Completed)
            ->where('transaction_type', SaleTransactionType::Distribution)
            ->orderBy('location_id')
            ->get();

        $attendance = LocationAccess::constrain(WorkerAttendance::query(), $user)
            ->with(['worker', 'location'])
            ->whereDate('attendance_date', $day)
            ->orderBy('location_id')
            ->orderBy('worker_id')
            ->get();

        $adjustments = LocationAccess::constrain(StockAdjustment::query(), $user)
            ->with(['location', 'items.product'])
            ->whereDate('adjustment_date', $day)
            ->orderBy('location_id')
            ->get();

        $receivedByLocation = $this->qtyByLocation($day, [InventoryTransactionType::ShipmentIn], $user);
        $soldByLocation = $this->saleMetricsByLocation($sales);
        $inventorySnapshot = $this->remainingInventory($locations);

        $driverNames = $shipments
            ->map(fn (Shipment $s) => $s->driver?->name ?: $s->driver_name)
            ->filter()
            ->unique()
            ->values();

        $vehicleRegs = $shipments
            ->map(fn (Shipment $s) => $s->vehicle?->plate_number ?: $s->vehicle_registration)
            ->filter()
            ->unique()
            ->values();

        $workerNames = $attendance
            ->whereIn('status', [AttendanceStatus::Present, AttendanceStatus::HalfDay])
            ->map(fn (WorkerAttendance $row) => $row->worker?->name)
            ->filter()
            ->unique()
            ->values();

        $notes = collect()
            ->merge($shipments->pluck('notes')->filter())
            ->merge($sales->pluck('notes')->filter())
            ->merge($distributions->pluck('notes')->filter())
            ->merge($adjustments->pluck('notes')->filter())
            ->merge($attendance->pluck('notes')->filter())
            ->unique()
            ->values();

        $receivedTotal = number_format((float) array_sum(array_map('floatval', $receivedByLocation)), 3, '.', '');
        $salesAmountRaw = (float) $sales->sum('total_amount');
        $expenses = LocationAccess::constrain(DailyExpense::query()->with('location'), $user)
            ->whereDate('expense_date', $day)
            ->orderBy('id')
            ->get();
        $expensesAmountRaw = (float) $expenses->sum('amount');
        $salesAmount = number_format($salesAmountRaw, 2, '.', '');
        $expensesAmount = number_format($expensesAmountRaw, 2, '.', '');
        $salesNet = number_format($salesAmountRaw - $expensesAmountRaw, 2, '.', '');
        $soldQty = number_format((float) $sales->sum(fn (Sale $sale) => $sale->items->sum('quantity')), 3, '.', '');

        return [
            'date' => $day,
            'label' => Carbon::parse($day)->translatedFormat('l, d M Y'),
            'totals' => [
                'shipments' => $shipments->count(),
                'products_received' => $receivedTotal,
                'sales_amount' => $salesAmount,
                'expenses_amount' => $expensesAmount,
                'sales_net' => $salesNet,
                'quantity_sold' => $soldQty,
                'distributions' => $distributions->count(),
                'distribution_qty' => number_format((float) $distributions->sum(fn (Sale $sale) => $sale->items->sum('quantity')), 3, '.', ''),
                'active_workers' => $workerNames->count(),
                'adjustments' => $adjustments->count(),
                'remaining_stock' => number_format((float) $inventorySnapshot->sum('stock'), 3, '.', ''),
            ],
            'drivers' => $driverNames,
            'vehicles' => $vehicleRegs,
            'workers' => $workerNames,
            'shipments' => $shipments,
            'receiving_by_location' => $locations->map(fn (Location $location) => [
                'location' => $location->name,
                'quantity' => $receivedByLocation[$location->id] ?? '0.000',
                'shipments' => $shipments->where('location_id', $location->id)->count(),
            ])->all(),
            'sales_by_location' => $locations->map(fn (Location $location) => [
                'location' => $location->name,
                'amount' => $soldByLocation[$location->id]['amount'] ?? '0.00',
                'quantity' => $soldByLocation[$location->id]['quantity'] ?? '0.000',
                'transactions' => $soldByLocation[$location->id]['count'] ?? 0,
            ])->all(),
            'sales' => $sales,
            'expenses' => $expenses,
            'distributions' => $distributions,
            'attendance' => $attendance,
            'adjustments' => $adjustments,
            'remaining_inventory' => $inventorySnapshot,
            'notes' => $notes,
        ];
    }

    /**
     * @param  list<InventoryTransactionType>  $types
     * @return array<int, string>
     */
    private function qtyByLocation(string $day, array $types, ?User $user = null): array
    {
        return LocationAccess::constrain(InventoryTransaction::query(), $user)
            ->selectRaw('location_id, sum(abs(quantity)) as qty')
            ->whereIn('type', $types)
            ->whereDate('occurred_at', $day)
            ->groupBy('location_id')
            ->get()
            ->mapWithKeys(fn ($row) => [
                (int) $row->location_id => number_format((float) $row->qty, 3, '.', ''),
            ])
            ->all();
    }

    /**
     * @param  Collection<int, Sale>  $sales
     * @return array<int, array{amount:string,quantity:string,count:int}>
     */
    private function saleMetricsByLocation(Collection $sales): array
    {
        $grouped = [];

        foreach ($sales->groupBy('location_id') as $locationId => $group) {
            $grouped[(int) $locationId] = [
                'amount' => number_format((float) $group->sum('total_amount'), 2, '.', ''),
                'quantity' => number_format((float) $group->sum(fn (Sale $sale) => $sale->items->sum('quantity')), 3, '.', ''),
                'count' => $group->count(),
            ];
        }

        return $grouped;
    }

    /**
     * @param  Collection<int, Location>  $locations
     * @return Collection<int, object>
     */
    private function remainingInventory(Collection $locations): Collection
    {
        $stocks = LocationInventory::query()
            ->selectRaw('location_id, sum(quantity_on_hand) as stock')
            ->groupBy('location_id')
            ->pluck('stock', 'location_id');

        return $locations->map(fn (Location $location) => (object) [
            'location_id' => $location->id,
            'location' => $location->name,
            'stock' => number_format((float) ($stocks[$location->id] ?? 0), 3, '.', ''),
        ]);
    }
}
