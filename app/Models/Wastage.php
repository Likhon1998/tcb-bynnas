<?php

namespace App\Models;

use App\Enums\WastageReason;
use App\Models\Concerns\HasReferenceNumber;
use App\Models\Concerns\PreventsDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Wastage extends Model
{
    use HasReferenceNumber;
    use PreventsDeletion;

    protected string $referencePrefix = 'WST';

    protected $fillable = [
        'reference_number',
        'location_id',
        'wastage_date',
        'reason',
        'created_by',
        'notes',
        'evidence_note',
    ];

    protected function casts(): array
    {
        return [
            'wastage_date' => 'date',
            'reason' => WastageReason::class,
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
        return $this->hasMany(WastageItem::class);
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(WastageEvidence::class);
    }

    public function hasEvidence(): bool
    {
        return filled($this->evidence_note) || $this->evidences()->exists();
    }

    public function inventoryTransactions(): MorphMany
    {
        return $this->morphMany(InventoryTransaction::class, 'source');
    }
}
