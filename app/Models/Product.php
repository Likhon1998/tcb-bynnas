<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    /** @use HasFactory<\Database\Factories\ProductFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'product_category_id',
        'product_unit_id',
        'product_brand_id',
        'pack_name',
        'piece_name',
        'pieces_per_carton',
        'base_qty_per_piece',
        'name',
        'sku',
        'barcode',
        'description',
        'image_path',
        'default_cost',
        'reorder_level',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_cost' => 'decimal:2',
            'reorder_level' => 'decimal:3',
            'pieces_per_carton' => 'integer',
            'base_qty_per_piece' => 'decimal:3',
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
                ->orWhere('sku', 'like', $like)
                ->orWhere('barcode', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhereHas('brand', function (Builder $brandQuery) use ($like) {
                    $brandQuery->where('name', 'like', $like);
                });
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

    public function scopeCategory(Builder $query, ?string $categoryId): Builder
    {
        if (blank($categoryId)) {
            return $query;
        }

        return $query->where('product_category_id', $categoryId);
    }

    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        return Storage::disk('public')->url($this->image_path);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class, 'product_unit_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(ProductBrand::class, 'product_brand_id');
    }

    public function packName(): string
    {
        $name = trim((string) ($this->pack_name ?? ''));

        return $name !== '' ? $name : __('Carton');
    }

    public function pieceName(): string
    {
        $name = trim((string) ($this->piece_name ?? ''));
        if ($name !== '') {
            return $name;
        }

        $unit = strtolower((string) ($this->unit?->abbreviation ?? ''));
        if (in_array($unit, ['l', 'lt', 'ltr', 'liter', 'litre'], true)) {
            return __('Bottle');
        }

        if (in_array($unit, ['kg', 'g'], true)) {
            return __('Packet');
        }

        return __('Piece');
    }

    public function cartonToBaseFactor(): float
    {
        return max(1, (int) $this->pieces_per_carton) * max(0.001, (float) $this->base_qty_per_piece);
    }

    public function packSummary(): string
    {
        $unit = $this->unit?->abbreviation ?: __('unit');
        $pieces = max(1, (int) $this->pieces_per_carton);
        $perPiece = number_format((float) $this->base_qty_per_piece, 3);
        $perPack = number_format($this->cartonToBaseFactor(), 3);
        $pack = $this->packName();

        if ($pieces === 1) {
            return __('1 :pack = :total :unit', [
                'pack' => $pack,
                'total' => $perPack,
                'unit' => $unit,
            ]);
        }

        return __('1 :pack = :count :inner × :qty :unit = :total :unit', [
            'pack' => $pack,
            'count' => $pieces,
            'inner' => $this->pieceName(),
            'qty' => $perPiece,
            'unit' => $unit,
            'total' => $perPack,
        ]);
    }

    public function inventories(): HasMany
    {
        return $this->hasMany(LocationInventory::class);
    }

    public function locationPrices(): HasMany
    {
        return $this->hasMany(LocationProductPrice::class);
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(PriceHistory::class);
    }

    public function shipmentItems(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function inventoryTransactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }
}
