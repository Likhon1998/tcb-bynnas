<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class InventoryLot extends Model
{
    public const NEAR_DAYS = 30;

    protected $fillable = [
        'location_id',
        'product_id',
        'expires_on',
        'quantity',
        'source_type',
        'source_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expires_on' => 'date',
            'quantity' => 'decimal:3',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeExpired(Builder $query, ?Carbon $on = null): Builder
    {
        $day = ($on ?? now())->toDateString();

        return $query->whereDate('expires_on', '<', $day);
    }

    public function scopeExpiringSoon(Builder $query, int $withinDays = self::NEAR_DAYS, ?Carbon $on = null): Builder
    {
        $today = ($on ?? now())->toDateString();
        $until = ($on ?? now())->copy()->addDays($withinDays)->toDateString();

        return $query
            ->whereDate('expires_on', '>=', $today)
            ->whereDate('expires_on', '<=', $until);
    }

    public function scopeActiveQty(Builder $query): Builder
    {
        return $query->where('quantity', '>', 0);
    }

    public function statusLabel(): string
    {
        $today = now()->startOfDay();
        $expires = $this->expires_on?->copy()->startOfDay();

        if (! $expires) {
            return __('Unknown');
        }

        if ($expires->lt($today)) {
            return __('Expired');
        }

        if ($expires->lte($today->copy()->addDays(self::NEAR_DAYS))) {
            return __('Expiring soon');
        }

        return __('OK');
    }

    public function isExpired(): bool
    {
        return $this->expires_on !== null
            && $this->expires_on->copy()->startOfDay()->lt(now()->startOfDay());
    }

    public function isExpiringSoon(): bool
    {
        if ($this->isExpired() || ! $this->expires_on) {
            return false;
        }

        return $this->expires_on->copy()->startOfDay()
            ->lte(now()->startOfDay()->addDays(self::NEAR_DAYS));
    }
}
