<?php

namespace App\Models;

use App\Enums\AdjustmentType;
use App\Models\Concerns\HasReferenceNumber;
use App\Models\Concerns\PreventsDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class StockAdjustment extends Model
{
    use HasReferenceNumber;
    use PreventsDeletion;

    protected string $referencePrefix = 'ADJ';

    protected $fillable = [
        'reference_number',
        'location_id',
        'adjustment_date',
        'type',
        'reason',
        'created_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'adjustment_date' => 'date',
            'type' => AdjustmentType::class,
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockAdjustmentItem::class);
    }

    public function inventoryTransactions(): MorphMany
    {
        return $this->morphMany(InventoryTransaction::class, 'source');
    }
}
