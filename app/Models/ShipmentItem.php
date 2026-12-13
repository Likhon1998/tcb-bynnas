<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentItem extends Model
{
    protected $fillable = [
        'shipment_id',
        'product_id',
        'expected_quantity',
        'received_quantity',
        'quantity',
        'unit_name',
        'unit_cost',
        'line_total',
        'notes',
        'expires_on',
    ];

    protected function casts(): array
    {
        return [
            'expected_quantity' => 'decimal:3',
            'received_quantity' => 'decimal:3',
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'line_total' => 'decimal:2',
            'expires_on' => 'date',
        ];
    }

    public function shortage(): ?string
    {
        if ($this->expected_quantity === null) {
            return null;
        }

        return bcsub((string) $this->expected_quantity, (string) $this->received_quantity, 3);
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
