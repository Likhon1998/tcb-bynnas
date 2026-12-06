<?php

namespace App\Policies;

use App\Models\StockTransfer;
use App\Models\User;

class StockTransferPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isSuperAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('stock-transfers.manage');
    }

    public function view(User $user, StockTransfer $transfer): bool
    {
        return $user->hasPermission('stock-transfers.manage')
            && ($user->canAccessLocation($transfer->from_location_id) || $user->canAccessLocation($transfer->to_location_id));
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('stock-transfers.manage');
    }

    public function receive(User $user, StockTransfer $transfer): bool
    {
        return $user->hasPermission('stock-transfers.manage')
            && $user->canAccessLocation($transfer->to_location_id);
    }
}
