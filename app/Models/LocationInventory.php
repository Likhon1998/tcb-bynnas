<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocationInventory extends Model
{
    protected $fillable = [
        'location_id',
        'product_id',
        'quantity_on_hand',
        'quantity_reserved',
        'last_moved_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity_on_hand' => 'decimal:3',
            'quantity_reserved' => 'decimal:3',
            'last_moved_at' => 'datetime',
        ];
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

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->whereHas('product', function (Builder $builder) use ($like) {
            $builder->where('name', 'like', $like)
                ->orWhere('sku', 'like', $like);
        });
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereRaw(
            'quantity_on_hand <= (select reorder_level from products where products.id = location_inventories.product_id and products.deleted_at is null)'
        )->whereRaw(
            '(select reorder_level from products where products.id = location_inventories.product_id and products.deleted_at is null) > 0'
        );
    }

    public function availableQuantity(): string
    {
        return bcsub((string) $this->quantity_on_hand, (string) $this->quantity_reserved, 3);
    }

    public function isLowStock(): bool
    {
        $reorder = (string) ($this->product?->reorder_level ?? 0);

        if (bccomp($reorder, '0', 3) <= 0) {
            return false;
        }

        return bccomp((string) $this->quantity_on_hand, $reorder, 3) <= 0;
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
