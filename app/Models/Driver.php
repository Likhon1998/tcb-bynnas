<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Driver extends Model
{
    /** @use HasFactory<\Database\Factories\DriverFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'phone',
        'license_number',
        'nid_number',
        'address',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->where(function (Builder $builder) use ($like) {
            $builder
                ->where('name', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('license_number', 'like', $like)
                ->orWhere('nid_number', 'like', $like)
                ->orWhere('address', 'like', $like);
        });
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return match ($status) {
            'active' => $query->where('is_active', true),
            'inactive' => $query->where('is_active', false),
            default => $query,
        };
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function identificationSummary(): string
    {
        return collect([
            $this->license_number ? 'License: '.$this->license_number : null,
            $this->nid_number ? 'NID: '.$this->nid_number : null,
        ])->filter()->implode(' · ') ?: '—';
    }

    public function defaultVehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class, 'default_driver_id');
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function shipmentHistoryQuery(): EloquentBuilder
    {
        $name = mb_strtolower(trim((string) $this->name));
        $phone = trim((string) $this->phone);

        return Shipment::query()->where(function (Builder $query) use ($name, $phone) {
            $query->where('driver_id', $this->id)
                ->orWhere(function (Builder $inner) use ($name, $phone) {
                    $inner->whereNull('driver_id')
                        ->whereRaw('lower(trim(driver_name)) = ?', [$name]);

                    if ($phone !== '') {
                        $inner->where(function (Builder $phones) use ($phone) {
                            $phones->whereNull('driver_phone')
                                ->orWhere('driver_phone', '')
                                ->orWhere('driver_phone', $phone);
                        });
                    }
                });
        });
    }

    public function stockTransfers(): HasMany
    {
        return $this->hasMany(StockTransfer::class);
    }
}
