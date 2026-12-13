<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    /** @use HasFactory<\Database\Factories\VehicleFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'default_driver_id',
        'name',
        'plate_number',
        'type',
        'capacity',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'decimal:3',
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
                ->where('plate_number', 'like', $like)
                ->orWhere('type', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhere('notes', 'like', $like);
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

    public function displayName(): string
    {
        return $this->name
            ? "{$this->name} ({$this->plate_number})"
            : $this->plate_number;
    }

    public function defaultDriver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'default_driver_id');
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function shipmentHistoryQuery(): Builder
    {
        $plate = mb_strtolower(preg_replace('/\s+/', '', (string) $this->plate_number) ?? '');

        return Shipment::query()->where(function (Builder $query) use ($plate) {
            $query->where('vehicle_id', $this->id)
                ->orWhere(function (Builder $inner) use ($plate) {
                    $inner->whereNull('vehicle_id')
                        ->whereRaw("replace(lower(trim(coalesce(vehicle_registration, ''))), ' ', '') = ?", [$plate]);
                });
        });
    }

    public function stockTransfers(): HasMany
    {
        return $this->hasMany(StockTransfer::class);
    }
}
