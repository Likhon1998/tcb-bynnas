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
        'default_selling_price',
        'default_pack_selling_price',
        'reorder_level',
        'tracks_expiry',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_cost' => 'decimal:2',
            'default_selling_price' => 'decimal:2',
            'default_pack_selling_price' => 'decimal:2',
            'reorder_level' => 'decimal:3',
            'pieces_per_carton' => 'integer',
            'base_qty_per_piece' => 'decimal:3',
            'tracks_expiry' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function inventoryLots(): HasMany
    {
        return $this->hasMany(InventoryLot::class);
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

        return $name !== '' ? __($name) : __('Pack');
    }

    public function pieceName(): string
    {
        $name = trim((string) ($this->piece_name ?? ''));
        if ($name !== '') {
            return __($name);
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

    /** Short unit label for stock UI (pis/pc → Piece / পিস). */
    public function unitLabel(): string
    {
        $abbr = trim((string) ($this->unit?->abbreviation ?? ''));
        if ($abbr === '') {
            return __('unit');
        }

        if (\App\Support\QuantityMeasure::isCountUnit($abbr)) {
            return __('Piece');
        }

        $family = \App\Support\QuantityMeasure::family($abbr);

        return match ($family) {
            'kg' => 'kg',
            'l' => 'L',
            default => $abbr,
        };
    }

    public function cartonToBaseFactor(): float
    {
        return max(1, (int) $this->pieces_per_carton) * max(0.001, (float) $this->base_qty_per_piece);
    }

    /**
     * Price for the unit people usually sell:
     * - carton with bottles/packets → price of 1 bottle/packet (stored in default_pack_selling_price)
     * - bosta/packet/bottle pack → price of 1 pack
     */
    public function resolvedPrimarySellPrice(): ?string
    {
        $pack = $this->default_pack_selling_price;
        if ($pack !== null && bccomp((string) $pack, '0', 2) > 0) {
            return number_format((float) $pack, 2, '.', '');
        }

        $base = $this->default_selling_price;
        if ($base === null || bccomp((string) $base, '0', 2) <= 0) {
            return null;
        }

        $pieces = max(1, (int) $this->pieces_per_carton);
        $factor = $pieces > 1
            ? max(0.001, (float) $this->base_qty_per_piece)
            : $this->cartonToBaseFactor();

        return number_format((float) $base * $factor, 2, '.', '');
    }

    /**
     * Whole outer pack (carton/bosta) price.
     */
    public function resolvedPackSellingPrice(): ?string
    {
        $pieces = max(1, (int) $this->pieces_per_carton);
        if ($pieces > 1) {
            $piece = $this->resolvedPieceSellingPrice();
            if ($piece === null) {
                return null;
            }

            return number_format((float) $piece * $pieces, 2, '.', '');
        }

        return $this->resolvedPrimarySellPrice();
    }

    /**
     * Price for one inner piece (bottle/packet inside carton),
     * or the primary sell pack when the product has no inner pieces.
     */
    public function resolvedPieceSellingPrice(): ?string
    {
        return $this->resolvedPrimarySellPrice();
    }

    public function primarySellUnitLabel(): string
    {
        $pieces = max(1, (int) $this->pieces_per_carton);
        $label = $pieces > 1 ? $this->pieceName() : $this->packName();

        return __($label);
    }

    /** Catalog list/detail display: pack/piece price first, never a blank 0.00 when only pack price is set. */
    public function catalogSellPriceDisplay(): string
    {
        $price = $this->resolvedPrimarySellPrice();

        return $price !== null ? number_format((float) $price, 2) : '—';
    }

    /** Soap and other counted goods: one piece is already one stock unit. */
    public function countsAsSinglePiece(): bool
    {
        if (! \App\Support\QuantityMeasure::isCountUnit($this->unit?->abbreviation)) {
            return false;
        }

        return abs((float) $this->base_qty_per_piece - 1.0) < 0.0005;
    }

    public function packSummary(): string
    {
        $unit = $this->unitLabel();
        $pieces = max(1, (int) $this->pieces_per_carton);
        $perPiece = \App\Support\QuantityMeasure::formatPlain($this->base_qty_per_piece);
        $perPack = \App\Support\QuantityMeasure::formatPlain($this->cartonToBaseFactor());
        $pack = $this->packName();
        $packKey = mb_strtolower(trim((string) ($this->pack_name ?: $pack)));

        if ($pieces === 1 && $this->countsAsSinglePiece() && in_array($packKey, ['piece', 'pc', 'pcs', 'pis', 'পিস'], true)) {
            return __('1 :pack', ['pack' => $pack]);
        }

        if ($pieces === 1) {
            return __('1 :pack = :total :unit', [
                'pack' => $pack,
                'total' => $perPack,
                'unit' => $unit,
            ]);
        }

        if ($this->countsAsSinglePiece()) {
            return __('1 :pack = :count :inner', [
                'pack' => $pack,
                'count' => $pieces,
                'inner' => $this->pieceName(),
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

    /**
     * Reverse a base qty into outer-pack count + leftover base (for chalan / opening entry).
     *
     * @return array{packs: int, portion: string, portion_raw: string}
     */
    public function packEntryFromBase(float|int|string $baseQuantity): array
    {
        $base = number_format(max(0, (float) $baseQuantity), 3, '.', '');
        $packFactor = number_format($this->cartonToBaseFactor(), 3, '.', '');
        $packs = 0;
        $portion = $base;

        if (bccomp($packFactor, '0', 3) > 0) {
            $packs = (int) floor((float) bcdiv($base, $packFactor, 3));
            $used = bcmul((string) $packs, $packFactor, 3);
            $portion = bcsub($base, $used, 3);
        }

        return [
            'packs' => $packs,
            'portion' => \App\Support\QuantityMeasure::formatPlain($portion),
            'portion_raw' => $portion,
        ];
    }

    /**
     * Break a base-unit on-hand quantity into packs, inner pieces, and leftover base.
     *
     * @return array{
     *     packs: int,
     *     pack_name: string,
     *     pieces: int,
     *     piece_name: string,
     *     leftover: string,
     *     base: string,
     *     unit: string,
     *     has_pack: bool,
     *     has_piece: bool
     * }
     */
    public function stockBreakdown(float|int|string $baseQuantity): array
    {
        $unit = $this->unitLabel();
        $base = number_format(max(0, (float) $baseQuantity), 3, '.', '');
        $piecesPerPack = max(1, (int) $this->pieces_per_carton);
        $pieceFactor = max(0.001, (float) $this->base_qty_per_piece);
        $packFactor = $piecesPerPack * $pieceFactor;
        $packName = $this->packName();
        $pieceName = $this->pieceName();

        $packs = 0;
        $pieces = 0;
        $leftover = $base;

        if (bccomp((string) $packFactor, '0', 3) > 0) {
            $packs = (int) floor((float) bcdiv($base, number_format($packFactor, 3, '.', ''), 3));
            $usedByPacks = bcmul((string) $packs, number_format($packFactor, 3, '.', ''), 3);
            $leftover = bcsub($base, $usedByPacks, 3);
        }

        $hasInnerPieces = $piecesPerPack > 1;
        if ($hasInnerPieces && bccomp((string) $pieceFactor, '0', 3) > 0) {
            $pieces = (int) floor((float) bcdiv($leftover, number_format($pieceFactor, 3, '.', ''), 3));
            $usedByPieces = bcmul((string) $pieces, number_format($pieceFactor, 3, '.', ''), 3);
            $leftover = bcsub($leftover, $usedByPieces, 3);
        }

        $packKey = mb_strtolower(trim((string) ($this->pack_name ?: $packName)));
        $meaningfulPack = abs($packFactor - 1.0) > 0.0005
            || ! in_array($packKey, ['piece', 'pc', 'pcs', 'pis', 'পিস'], true);

        return [
            'packs' => $packs,
            'pack_name' => $packName,
            'pieces' => $pieces,
            'piece_name' => $pieceName,
            'leftover' => $leftover,
            'base' => $base,
            'unit' => $unit,
            'has_pack' => $meaningfulPack,
            'has_piece' => $hasInnerPieces,
        ];
    }

    /**
     * @return array{primary: string, secondary: ?string, is_empty: bool}
     */
    public function stockDisplay(float|int|string $baseQuantity): array
    {
        $b = $this->stockBreakdown($baseQuantity);
        $baseLabel = \App\Support\QuantityMeasure::formatPlain($b['base']).' '.$b['unit'];
        $isEmpty = bccomp($b['base'], '0', 3) === 0;

        if ($isEmpty) {
            return [
                'primary' => '0 '.$b['unit'],
                'secondary' => null,
                'is_empty' => true,
            ];
        }

        $parts = [];

        if ($b['has_pack'] && $b['packs'] > 0) {
            $parts[] = $b['packs'].' '.$b['pack_name'];
        }

        if ($b['has_piece'] && $b['pieces'] > 0) {
            $parts[] = $b['pieces'].' '.$b['piece_name'];
        }

        if (bccomp($b['leftover'], '0', 3) > 0) {
            $parts[] = \App\Support\QuantityMeasure::formatPlain($b['leftover']).' '.$b['unit'];
        }

        if ($parts === []) {
            return [
                'primary' => $baseLabel,
                'secondary' => null,
                'is_empty' => false,
            ];
        }

        $primary = implode(' + ', $parts);

        return [
            'primary' => $primary,
            'secondary' => $primary === $baseLabel ? null : $baseLabel,
            'is_empty' => false,
        ];
    }

    public function formatStockBreakdown(float|int|string $baseQuantity): string
    {
        $display = $this->stockDisplay($baseQuantity);

        if ($display['secondary'] === null) {
            return $display['primary'];
        }

        return $display['primary'].' · '.$display['secondary'];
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
