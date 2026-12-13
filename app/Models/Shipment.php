<?php

namespace App\Models;

use App\Enums\ShipmentStatus;
use App\Models\Concerns\HasReferenceNumber;
use App\Models\Concerns\PreventsDeletion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Shipment extends Model
{
    use HasReferenceNumber;
    use PreventsDeletion;

    protected string $referencePrefix = 'SHP';

    protected $fillable = [
        'reference_number',
        'location_id',
        'driver_id',
        'vehicle_id',
        'shipment_date',
        'arrival_time',
        'status',
        'responsible_person',
        'workers_count',
        'driver_name',
        'driver_phone',
        'vehicle_registration',
        'vehicle_type',
        'supplier_name',
        'total_quantity',
        'total_cost',
        'expenses_total',
        'received_at',
        'inventory_posted_at',
        'created_by',
        'confirmed_by',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'shipment_date' => 'date',
            'status' => ShipmentStatus::class,
            'workers_count' => 'integer',
            'total_quantity' => 'decimal:3',
            'total_cost' => 'decimal:2',
            'expenses_total' => 'decimal:2',
            'received_at' => 'datetime',
            'inventory_posted_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function awaitsApproval(): bool
    {
        return $this->status === ShipmentStatus::Pending && ! $this->inventoryHasBeenPosted();
    }

    public function canBeCorrected(): bool
    {
        return $this->status->isEditable() && ! $this->inventoryHasBeenPosted();
    }

    public function landedTotal(): string
    {
        return number_format((float) $this->total_cost + (float) $this->expenses_total, 2, '.', '');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->where(function (Builder $builder) use ($like) {
            $builder
                ->where('reference_number', 'like', $like)
                ->orWhere('responsible_person', 'like', $like)
                ->orWhere('driver_name', 'like', $like)
                ->orWhere('driver_phone', 'like', $like)
                ->orWhere('vehicle_registration', 'like', $like)
                ->orWhere('notes', 'like', $like);
        });
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        if (blank($status)) {
            return $query;
        }

        return $query->where('status', $status);
    }

    public function scopeLocation(Builder $query, ?string $locationId): Builder
    {
        if (blank($locationId)) {
            return $query;
        }

        return $query->where('location_id', $locationId);
    }

    public function scopeDriver(Builder $query, ?string $driverId): Builder
    {
        if (blank($driverId)) {
            return $query;
        }

        return $query->where('driver_id', $driverId);
    }

    public function scopeVehicle(Builder $query, ?string $vehicleId): Builder
    {
        if (blank($vehicleId)) {
            return $query;
        }

        return $query->where('vehicle_id', $vehicleId);
    }

    public function scopeDateBetween(Builder $query, ?string $from, ?string $to): Builder
    {
        if (filled($from)) {
            $query->whereDate('shipment_date', '>=', $from);
        }

        if (filled($to)) {
            $query->whereDate('shipment_date', '<=', $to);
        }

        return $query;
    }

    public function inventoryHasBeenPosted(): bool
    {
        return $this->inventory_posted_at !== null;
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function rejector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function workers(): BelongsToMany
    {
        return $this->belongsToMany(Worker::class, 'shipment_workers')
            ->withPivot(['role', 'wage_amount', 'worker_name', 'location_name'])
            ->withTimestamps();
    }

    public function shipmentWorkers(): HasMany
    {
        return $this->hasMany(ShipmentWorker::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(ShipmentExpense::class)->orderBy('sort_order')->orderBy('id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ShipmentPhoto::class);
    }

    public function inventoryTransactions(): MorphMany
    {
        return $this->morphMany(InventoryTransaction::class, 'source');
    }
}
