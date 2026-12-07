<?php

namespace App\Support;

use App\Models\Product;

final class QuantityMeasure
{
    /**
     * @return list<array{key: string, label: string, factor: float}>
     */
    public static function optionsFor(?string $baseUnit): array
    {
        $family = self::family($baseUnit);

        return match ($family) {
            'kg' => [
                ['key' => 'kg', 'label' => 'kg', 'factor' => 1.0],
                ['key' => 'g', 'label' => 'g', 'factor' => 0.001],
            ],
            'l' => [
                ['key' => 'l', 'label' => 'L', 'factor' => 1.0],
                ['key' => 'ml', 'label' => 'ml', 'factor' => 0.001],
            ],
            default => [
                ['key' => self::normalize($baseUnit) ?: 'unit', 'label' => $baseUnit ?: 'unit', 'factor' => 1.0],
            ],
        };
    }

    /**
     * Base unit helpers plus product pack (piece / carton) conversions.
     *
     * @return list<array{key: string, label: string, factor: float}>
     */
    public static function optionsForProduct(?Product $product): array
    {
        $baseUnit = $product?->unit?->abbreviation;
        $options = self::optionsFor($baseUnit);

        if (! $product) {
            return $options;
        }

        $pieces = max(1, (int) $product->pieces_per_carton);
        $perPiece = max(0.001, (float) $product->base_qty_per_piece);
        $unitLabel = $baseUnit ?: 'unit';

        $qtyLabel = rtrim(rtrim(number_format($perPiece, 3, '.', ''), '0'), '.');
        $piece = $product->pieceName();
        $pack = $product->packName();
        $packFactor = $pieces * $perPiece;
        $hasInnerPieces = $pieces > 1;
        $hasPackSize = abs($packFactor - 1.0) > 0.0005
            || ! in_array(mb_strtolower($pack), ['piece', 'pc', 'পিস'], true);

        if ($hasInnerPieces) {
            $options[] = [
                'key' => 'piece',
                'label' => __(':piece (:qty :unit)', [
                    'piece' => $piece,
                    'qty' => $qtyLabel,
                    'unit' => $unitLabel,
                ]),
                'factor' => $perPiece,
            ];
            $options[] = [
                'key' => 'ctn',
                'label' => __(':pack (:count :inner × :qty :unit)', [
                    'pack' => $pack,
                    'count' => $pieces,
                    'inner' => $piece,
                    'qty' => $qtyLabel,
                    'unit' => $unitLabel,
                ]),
                'factor' => $packFactor,
            ];
        } elseif ($hasPackSize) {
            $options[] = [
                'key' => 'ctn',
                'label' => __(':pack (:qty :unit)', [
                    'pack' => $pack,
                    'qty' => rtrim(rtrim(number_format($packFactor, 3, '.', ''), '0'), '.'),
                    'unit' => $unitLabel,
                ]),
                'factor' => $packFactor,
            ];
        }

        return self::uniqueByKey($options);
    }

    public static function family(?string $baseUnit): string
    {
        $unit = self::normalize($baseUnit);

        return match (true) {
            in_array($unit, ['kg', 'kilogram', 'kilograms'], true) => 'kg',
            in_array($unit, ['l', 'lt', 'ltr', 'liter', 'litre', 'liters', 'litres'], true) => 'l',
            default => 'other',
        };
    }

    public static function factor(
        string $measureKey,
        ?string $baseUnit = null,
        ?float $piecesPerCarton = null,
        ?float $baseQtyPerPiece = null,
    ): float {
        foreach (self::optionsFor($baseUnit) as $option) {
            if ($option['key'] === $measureKey) {
                return (float) $option['factor'];
            }
        }

        $pieces = max(1.0, (float) ($piecesPerCarton ?? 1));
        $perPiece = max(0.001, (float) ($baseQtyPerPiece ?? 1));

        return match ($measureKey) {
            'g', 'ml' => 0.001,
            'kg', 'l', 'bottle_1' => 1.0,
            'bottle_0.5' => 0.5,
            'bottle_2' => 2.0,
            'bottle_2.5' => 2.5,
            'bottle_5' => 5.0,
            'piece', 'pc', 'pcs' => $perPiece,
            'ctn', 'carton' => $pieces * $perPiece,
            default => 1.0,
        };
    }

    public static function toBaseQuantity(
        float|int|string $entryQty,
        string $measureKey,
        ?string $baseUnit = null,
        ?float $piecesPerCarton = null,
        ?float $baseQtyPerPiece = null,
    ): string {
        $qty = (float) $entryQty;
        $factor = self::factor($measureKey, $baseUnit, $piecesPerCarton, $baseQtyPerPiece);
        $base = $qty * $factor;

        return number_format($base, 3, '.', '');
    }

    public static function toBaseQuantityForProduct(float|int|string $entryQty, string $measureKey, ?Product $product): string
    {
        return self::toBaseQuantity(
            $entryQty,
            $measureKey,
            $product?->unit?->abbreviation,
            $product ? (float) $product->pieces_per_carton : null,
            $product ? (float) $product->base_qty_per_piece : null,
        );
    }

    public static function normalize(?string $unit): string
    {
        return strtolower(trim((string) $unit));
    }

    /**
     * JSON map for frontend: baseUnit family => options.
     *
     * @return array<string, list<array{key: string, label: string, factor: float}>>
     */
    public static function frontendMap(): array
    {
        return [
            'kg' => self::optionsFor('kg'),
            'l' => self::optionsFor('l'),
            'other' => self::optionsFor('pc'),
        ];
    }

    /**
     * @param  list<array{key: string, label: string, factor: float}>  $options
     * @return list<array{key: string, label: string, factor: float}>
     */
    private static function uniqueByKey(array $options): array
    {
        $seen = [];
        $unique = [];

        foreach ($options as $option) {
            if (isset($seen[$option['key']])) {
                continue;
            }
            $seen[$option['key']] = true;
            $unique[] = $option;
        }

        return $unique;
    }
}
