<?php

namespace App\Policies;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (in_array($ability, ['confirm', 'reject'], true)) {
            return false;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('shipments.manage');
    }

    public function view(User $user, Shipment $shipment): bool
    {
        return $user->hasPermission('shipments.manage') && $user->canAccessLocation($shipment->location_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('shipments.manage');
    }

    public function update(User $user, Shipment $shipment): bool
    {
        return $user->hasPermission('shipments.manage')
            && $user->canAccessLocation($shipment->location_id)
            && $shipment->status->isEditable()
            && ! $shipment->inventoryHasBeenPosted();
    }

    public function confirm(User $user, Shipment $shipment): bool
    {
        return $user->canApproveChalan()
            && $user->canAccessLocation($shipment->location_id)
            && $shipment->status === ShipmentStatus::Pending
            && ! $shipment->inventoryHasBeenPosted();
    }

    public function reject(User $user, Shipment $shipment): bool
    {
        return $this->confirm($user, $shipment);
    }

    public function cancel(User $user, Shipment $shipment): bool
    {
        return $user->hasPermission('shipments.manage')
            && $user->canAccessLocation($shipment->location_id)
            && $shipment->status->isEditable()
            && ! $shipment->inventoryHasBeenPosted();
    }
}
