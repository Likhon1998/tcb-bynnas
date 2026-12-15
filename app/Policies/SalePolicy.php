<?php

namespace App\Policies;

use App\Enums\SaleStatus;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;

class SalePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (
            Setting::salesRequireApproval()
            && in_array($ability, ['confirm', 'reject'], true)
        ) {
            return false;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('sales.manage');
    }

    public function view(User $user, Sale $sale): bool
    {
        return $user->hasPermission('sales.manage') && $user->canAccessLocation($sale->location_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('sales.manage');
    }

    public function update(User $user, Sale $sale): bool
    {
        if (! $user->hasPermission('sales.manage') || ! $user->canAccessLocation($sale->location_id)) {
            return false;
        }

        if ($sale->status === SaleStatus::Cancelled) {
            return false;
        }

        if ($sale->status === SaleStatus::Pending && Setting::salesRequireApproval()) {
            // Managers may edit pending sales to correct before approval.
            return true;
        }

        return $sale->status->isEditable();
    }

    public function confirm(User $user, Sale $sale): bool
    {
        if (! $user->canAccessLocation($sale->location_id)) {
            return false;
        }

        if (Setting::salesRequireApproval()) {
            return $user->canApproveChalan()
                && $sale->status === SaleStatus::Pending
                && ! $sale->inventoryHasBeenPosted();
        }

        return $user->hasPermission('sales.manage')
            && in_array($sale->status, [SaleStatus::Draft, SaleStatus::Pending], true)
            && ! $sale->inventoryHasBeenPosted();
    }

    public function reject(User $user, Sale $sale): bool
    {
        return $user->canApproveChalan()
            && $user->canAccessLocation($sale->location_id)
            && $sale->status === SaleStatus::Pending
            && ! $sale->inventoryHasBeenPosted();
    }

    public function cancel(User $user, Sale $sale): bool
    {
        return $user->hasPermission('sales.manage')
            && $user->canAccessLocation($sale->location_id)
            && $sale->status !== SaleStatus::Cancelled;
    }
}
