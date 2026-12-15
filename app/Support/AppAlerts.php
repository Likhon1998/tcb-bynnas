<?php

namespace App\Support;

use App\Enums\SaleStatus;
use App\Enums\ShipmentStatus;
use App\Models\InventoryLot;
use App\Models\Sale;
use App\Models\Shipment;
use App\Models\User;
use App\Services\InventoryLedgerService;

class AppAlerts
{
    private const SESSION_KEY = 'app_alerts_seen';

    /**
     * Actionable alerts for the topbar and dashboard.
     *
     * @return list<array{key: string, type: string, title: string, body: string, url: string, count: int}>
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
                    'key' => 'pending_chalans',
                    'type' => 'warning',
                    'title' => __('Waiting for approval'),
                    'body' => __(':count chalan(s) waiting. Review photo and live stock before approving.', ['count' => $pending]),
                    'url' => route('shipments.index', ['status' => 'pending']),
                    'count' => $pending,
                ];
            }
        }

        if ($user->canApproveChalan() || $user->hasPermission('sales.manage')) {
            $pendingSales = (int) LocationAccess::constrain(Sale::query(), $user)
                ->where('status', SaleStatus::Pending)
                ->count();

            if ($pendingSales > 0) {
                $alerts[] = [
                    'key' => 'pending_sales',
                    'type' => 'warning',
                    'title' => __('Sales waiting for approval'),
                    'body' => __(':count sale(s) waiting for admin approval before stock is reduced.', ['count' => $pendingSales]),
                    'url' => route('sales.index', ['status' => 'pending']),
                    'count' => $pendingSales,
                ];
            }
        }

        if ($user->hasPermission('inventory.manage')) {
            $lowStock = app(InventoryLedgerService::class)
                ->lowStockRows(LocationAccess::forceLocationId($user, null))
                ->count();

            if ($lowStock > 0) {
                $alerts[] = [
                    'key' => 'low_stock',
                    'type' => 'danger',
                    'title' => __('Low stock'),
                    'body' => __(':count product line(s) are at or below reorder level.', ['count' => $lowStock]),
                    'url' => route('inventory.low-stock'),
                    'count' => $lowStock,
                ];
            }

            $expiryBase = LocationAccess::constrain(InventoryLot::query()->activeQty(), $user);
            $expired = (clone $expiryBase)->expired()->count();
            $expiringSoon = (clone $expiryBase)->expiringSoon()->count();

            if ($expired > 0) {
                $alerts[] = [
                    'key' => 'expired_lots',
                    'type' => 'danger',
                    'title' => __('Expired stock'),
                    'body' => __(':count lot(s) are past expiry at your locations.', ['count' => $expired]),
                    'url' => route('inventory.expiry', ['status' => 'expired']),
                    'count' => $expired,
                ];
            }

            if ($expiringSoon > 0) {
                $alerts[] = [
                    'key' => 'expiring_lots',
                    'type' => 'warning',
                    'title' => __('Expiring soon'),
                    'body' => __(':count lot(s) expire within :days days.', [
                        'count' => $expiringSoon,
                        'days' => InventoryLot::NEAR_DAYS,
                    ]),
                    'url' => route('inventory.expiry', ['status' => 'soon']),
                    'count' => $expiringSoon,
                ];
            }
        }

        return $alerts;
    }

    /**
     * @param  list<array{key: string, count: int}>  $alerts
     */
    public static function unreadCount(array $alerts): int
    {
        return (int) collect($alerts)
            ->filter(fn (array $alert) => self::isUnread($alert))
            ->sum('count');
    }

    /**
     * @param  array{key: string, count: int}  $alert
     */
    public static function isUnread(array $alert): bool
    {
        $seen = session(self::SESSION_KEY, []);
        $acknowledged = (int) ($seen[$alert['key']] ?? 0);

        return (int) $alert['count'] > $acknowledged;
    }

    /**
     * Acknowledge the current alert counts so the badge clears until something new appears.
     */
    public static function markRead(?User $user): void
    {
        $seen = session(self::SESSION_KEY, []);

        foreach (self::for($user) as $alert) {
            $seen[$alert['key']] = (int) $alert['count'];
        }

        session([self::SESSION_KEY => $seen]);
    }
}
