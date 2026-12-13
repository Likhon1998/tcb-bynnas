<?php

namespace App\Support;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;
use App\Services\InventoryLedgerService;

class AppAlerts
{
    /**
     * Actionable alerts for the topbar and dashboard.
     *
     * @return list<array{type: string, title: string, body: string, url: string, count: int}>
     */
    public static function for(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $alerts = [];

        if ($user->canApproveChalan() || $user->hasPermission('shipments.manage')) {
            $pending = (int) LocationAccess::constrain(Shipment::query(), $user)
                ->where('status', ShipmentStatus::Pending)
                ->count();

            if ($pending > 0) {
                $alerts[] = [
                    'type' => 'warning',
                    'title' => __('Waiting for approval'),
                    'body' => __(':count chalan(s) waiting. Review photo and live stock before approving.', ['count' => $pending]),
                    'url' => route('shipments.index', ['status' => 'pending']),
                    'count' => $pending,
                ];
            }
        }

        if ($user->hasPermission('inventory.manage')) {
            $lowStock = app(InventoryLedgerService::class)
                ->lowStockRows(LocationAccess::forceLocationId($user, null))
                ->count();

            if ($lowStock > 0) {
                $alerts[] = [
                    'type' => 'danger',
                    'title' => __('Low stock'),
                    'body' => __(':count product line(s) are at or below reorder level.', ['count' => $lowStock]),
                    'url' => route('inventory.low-stock'),
                    'count' => $lowStock,
                ];
            }
        }

        return $alerts;
    }
}
