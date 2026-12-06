<?php

namespace App\Support;

use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

final class LocationAccess
{
    public static function canAccess(?User $user, ?int $locationId): bool
    {
        if (! $user || ! $locationId) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return (int) $user->location_id === (int) $locationId;
    }

    public static function assertCanAccess(?User $user, ?int $locationId): void
    {
        if (! self::canAccess($user, $locationId)) {
            abort(403, 'You cannot access records for this location.');
        }
    }

    public static function assertCanAccessOrFailValidation(?User $user, mixed $locationId): void
    {
        if (! self::canAccess($user, $locationId ? (int) $locationId : null)) {
            throw ValidationException::withMessages([
                'location_id' => 'You cannot use a location you are not assigned to.',
            ]);
        }
    }

    /**
     * @return Collection<int, Location>
     */
    public static function accessibleLocations(?User $user): Collection
    {
        if (! $user) {
            return collect();
        }

        if ($user->isSuperAdmin()) {
            return Location::query()->orderBy('name')->get();
        }

        if (! $user->location_id) {
            return collect();
        }

        return Location::query()->whereKey($user->location_id)->orderBy('name')->get();
    }

    public static function constrain(Builder $query, ?User $user, string $column = 'location_id'): Builder
    {
        if (! $user || $user->isSuperAdmin()) {
            return $query;
        }

        return $query->where($column, $user->location_id ?: 0);
    }

    public static function forceLocationId(?User $user, mixed $requestedLocationId): ?int
    {
        if (! $user) {
            return null;
        }

        if ($user->isSuperAdmin()) {
            return $requestedLocationId ? (int) $requestedLocationId : null;
        }

        return $user->location_id ? (int) $user->location_id : null;
    }
}
