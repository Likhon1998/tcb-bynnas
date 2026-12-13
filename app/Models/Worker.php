<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Worker extends Model
{
    /** @use HasFactory<\Database\Factories\WorkerFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'location_id',
        'name',
        'phone',
        'address',
        'position',
        'daily_wage',
        'joined_at',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'daily_wage' => 'decimal:2',
            'joined_at' => 'date',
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
                ->orWhere('address', 'like', $like)
                ->orWhere('position', 'like', $like)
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

    public function scopeLocation(Builder $query, ?string $locationId): Builder
    {
        if (blank($locationId)) {
            return $query;
        }

        return $query->where('location_id', $locationId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Worker Type display alias for position. */
    public function workerType(): ?string
    {
        return $this->position;
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(WorkerAttendance::class);
    }

    public function shipments(): BelongsToMany
    {
        return $this->belongsToMany(Shipment::class, 'shipment_workers')
            ->withPivot(['role', 'wage_amount', 'worker_name', 'location_name'])
            ->withTimestamps();
    }

    public function sales(): BelongsToMany
    {
        return $this->belongsToMany(Sale::class, 'sale_workers')->withTimestamps();
    }

    public function participationQuery(): Builder
    {
        $name = mb_strtolower(trim((string) $this->name));

        return \App\Models\ShipmentWorker::query()
            ->where(function (Builder $query) use ($name) {
                $query->where('worker_id', $this->id)
                    ->orWhere(function (Builder $inner) use ($name) {
                        $inner->whereNull('worker_id')
                            ->whereRaw('lower(trim(worker_name)) = ?', [$name])
                            ->whereHas('shipment', fn (Builder $shipment) => $shipment->where('location_id', $this->location_id));
                    });
            })
            ->whereHas('shipment');
    }
}
