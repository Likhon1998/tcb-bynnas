<?php

namespace App\Models;

use App\Enums\SaleStatus;
use App\Enums\SaleTransactionType;
use App\Models\Concerns\HasReferenceNumber;
use App\Models\Concerns\PreventsDeletion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Sale extends Model
{
    use HasReferenceNumber;
    use PreventsDeletion;

    protected string $referencePrefix = 'SAL';

    protected $fillable = [
        'reference_number',
        'location_id',
        'sale_date',
        'status',
        'transaction_type',
        'customer_name',
        'customer_phone',
        'responsible_employee',
        'subtotal',
        'discount_amount',
        'total_amount',
        'created_by',
        'confirmed_by',
        'inventory_posted_at',
        'cancelled_at',
        'cancelled_by',
        'notes',
        'rejection_reason',
        'rejected_by',
        'rejected_at',
    ];

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'status' => SaleStatus::class,
            'transaction_type' => SaleTransactionType::class,
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'inventory_posted_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function getReferencePrefix(): string
    {
        $type = $this->transaction_type;

        if ($type instanceof SaleTransactionType) {
            return $type->referencePrefix();
        }

        if (is_string($type) && $type !== '') {
            return SaleTransactionType::from($type)->referencePrefix();
        }

        return 'SAL';
    }

    public function inventoryHasBeenPosted(): bool
    {
        return $this->inventory_posted_at !== null;
    }

    public function isDistribution(): bool
    {
        return $this->transaction_type === SaleTransactionType::Distribution;
    }

    public function revenueAmount(): string
    {
        if (! $this->transaction_type?->isRevenue() || $this->status !== SaleStatus::Completed) {
            return '0.00';
        }

        return number_format((float) $this->total_amount, 2, '.', '');
    }

    public function awaitsApproval(): bool
    {
        return $this->status === SaleStatus::Pending && ! $this->inventoryHasBeenPosted();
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
                ->orWhere('customer_name', 'like', $like)
                ->orWhere('responsible_employee', 'like', $like)
                ->orWhere('notes', 'like', $like);
        });
    }

    public function scopeLocation(Builder $query, ?string $locationId): Builder
    {
        if (blank($locationId)) {
            return $query;
        }

        return $query->where('location_id', $locationId);
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        if (blank($status)) {
            return $query;
        }

        return $query->where('status', $status);
    }

    public function scopeTransactionType(Builder $query, ?string $type): Builder
    {
        if (blank($type)) {
            return $query;
        }

        return $query->where('transaction_type', $type);
    }

    public function scopeDateBetween(Builder $query, ?string $from, ?string $to): Builder
    {
        if (filled($from)) {
            $query->whereDate('sale_date', '>=', $from);
        }

        if (filled($to)) {
            $query->whereDate('sale_date', '<=', $to);
        }

        return $query;
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function rejector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function workers(): BelongsToMany
    {
        return $this->belongsToMany(Worker::class, 'sale_workers')->withTimestamps();
    }

    public function inventoryTransactions(): MorphMany
    {
        return $this->morphMany(InventoryTransaction::class, 'source');
    }
}
