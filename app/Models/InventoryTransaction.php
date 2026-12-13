<?php

namespace App\Models;

use App\Enums\InventoryTransactionType;
use App\Models\Concerns\HasReferenceNumber;
use App\Models\Concerns\PreventsDeletion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class InventoryTransaction extends Model
{
    use HasReferenceNumber;
    use PreventsDeletion;

    protected string $referencePrefix = 'INV';

    protected $fillable = [
        'reference_number',
        'location_id',
        'product_id',
        'type',
        'quantity',
        'quantity_before',
        'quantity_after',
        'unit_price',
        'source_type',
        'source_id',
        'created_by',
        'notes',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => InventoryTransactionType::class,
            'quantity' => 'decimal:3',
            'quantity_before' => 'decimal:3',
            'quantity_after' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'occurred_at' => 'datetime',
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
                ->where('reference_number', 'like', $like)
                ->orWhere('notes', 'like', $like)
                ->orWhereHas('product', function (Builder $productQuery) use ($like) {
                    $productQuery->where('name', 'like', $like)->orWhere('sku', 'like', $like);
                });
        });
    }

    public function scopeLocation(Builder $query, ?string $locationId): Builder
    {
        if (blank($locationId)) {
            return $query;
        }

        return $query->where('location_id', $locationId);
    }

    public function scopeProduct(Builder $query, ?string $productId): Builder
    {
        if (blank($productId)) {
            return $query;
        }

        return $query->where('product_id', $productId);
    }

    public function scopeType(Builder $query, ?string $type): Builder
    {
        if (blank($type)) {
            return $query;
        }

        return $query->where('type', $type);
    }

    public function scopeDateBetween(Builder $query, ?string $from, ?string $to): Builder
    {
        if (filled($from)) {
            $query->whereDate('occurred_at', '>=', $from);
        }

        if (filled($to)) {
            $query->whereDate('occurred_at', '<=', $to);
        }

        return $query;
    }

    public function absoluteQuantity(): string
    {
        return number_format(abs((float) $this->quantity), 3, '.', '');
    }

    public function displayNotes(?int $limit = null): string
    {
        $notes = trim((string) $this->notes);

        if ($notes === '') {
            return '—';
        }

        $prefixes = [
            'Cancellation stock restore ' => __('Cancellation stock restore'),
            'Edit reversal ' => __('Edit reversal'),
            'Transfer out ' => __('Transfer out'),
            'Transfer in ' => __('Transfer in'),
        ];

        foreach ($prefixes as $prefix => $label) {
            if (str_starts_with($notes, $prefix)) {
                $notes = $label.' '.substr($notes, strlen($prefix));
                break;
            }
        }

        if (in_array($notes, ['Sale', 'Distribution'], true)) {
            $notes = __($notes);
        }

        return $limit ? \Illuminate\Support\Str::limit($notes, $limit) : $notes;
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
