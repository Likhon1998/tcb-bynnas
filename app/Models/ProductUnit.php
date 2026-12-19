<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductUnit extends Model
{
    /** @use HasFactory<\Database\Factories\ProductUnitFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'abbreviation',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ProductUnit $unit): void {
            $unit->abbreviation = Str::lower(trim($unit->abbreviation));
        });
    }

    /**
     * Pack presets (bosta → kg, bottle → L, piece → pc) need these units to exist and be active.
     */
    public static function ensureBaseUnits(): void
    {
        $baseUnits = [
            ['name' => 'কিলোগ্রাম', 'abbreviation' => 'kg', 'aliases' => ['kg']],
            ['name' => 'লিটার', 'abbreviation' => 'l', 'aliases' => ['l', 'lt', 'ltr']],
            ['name' => 'পিস', 'abbreviation' => 'pc', 'aliases' => ['pc', 'pcs', 'pis', 'piece', 'pieces']],
        ];

        foreach ($baseUnits as $base) {
            $unit = static::withTrashed()
                ->whereIn(DB::raw('LOWER(abbreviation)'), $base['aliases'])
                ->orderByRaw('deleted_at IS NOT NULL')
                ->orderByDesc('is_active')
                ->first();

            if (! $unit) {
                static::query()->create([
                    'name' => $base['name'],
                    'abbreviation' => $base['abbreviation'],
                    'is_active' => true,
                ]);

                continue;
            }

            if ($unit->trashed()) {
                $unit->restore();
            }

            if (! $unit->is_active) {
                $unit->update(['is_active' => true]);
            }
        }
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
