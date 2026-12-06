<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LocationProductPrice extends Model
{
    protected $fillable = [
        'location_id',
        'product_id',
        'cost_price',
        'selling_price',
        'effective_from',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'effective_from' => 'datetime',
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
                ->whereHas('product', function (Builder $productQuery) use ($like) {
                    $productQuery->where('name', 'like', $like)
                        ->orWhere('sku', 'like', $like);
                })
                ->orWhereHas('location', function (Builder $locationQuery) use ($like) {
                    $locationQuery->where('name', 'like', $like)
                        ->orWhere('code', 'like', $like);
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

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return match ($status) {
            'active' => $query->where('is_active', true),
            'inactive' => $query->where('is_active', false),
            default => $query,
        };
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(PriceHistory::class, 'product_id', 'product_id')
            ->whereColumn('price_histories.location_id', 'location_product_prices.location_id');
    }
}
