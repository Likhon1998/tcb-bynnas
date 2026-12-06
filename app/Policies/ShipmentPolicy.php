<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isSuperAdmin() ? true : null;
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
            && $shipment->status->isEditable();
    }

    public function confirm(User $user, Shipment $shipment): bool
    {
        return $user->hasPermission('shipments.manage') && $user->canAccessLocation($shipment->location_id);
    }

    public function cancel(User $user, Shipment $shipment): bool
    {
        return $user->hasPermission('shipments.manage') && $user->canAccessLocation($shipment->location_id);
    }
}
