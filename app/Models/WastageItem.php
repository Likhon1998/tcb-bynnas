<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WastageItem extends Model
{
    protected $fillable = [
        'wastage_id',
        'product_id',
        'quantity_before',
        'quantity',
        'quantity_after',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity_before' => 'decimal:3',
            'quantity' => 'decimal:3',
            'quantity_after' => 'decimal:3',
        ];
    }

    public function wastage(): BelongsTo
    {
        return $this->belongsTo(Wastage::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
