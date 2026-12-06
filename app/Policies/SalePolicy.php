<?php

namespace App\Policies;

use App\Models\Sale;
use App\Models\User;

class SalePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isSuperAdmin() ? true : null;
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
        return $user->hasPermission('sales.manage') && $user->canAccessLocation($sale->location_id);
    }

    public function confirm(User $user, Sale $sale): bool
    {
        return $this->update($user, $sale);
    }

    public function cancel(User $user, Sale $sale): bool
    {
        return $this->update($user, $sale);
    }
}
