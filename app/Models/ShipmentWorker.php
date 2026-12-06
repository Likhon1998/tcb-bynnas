<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentWorker extends Model
{
    protected $fillable = [
        'shipment_id',
        'worker_id',
        'worker_name',
        'role',
        'location_name',
        'wage_amount',
    ];

    protected function casts(): array
    {
        return [
            'wage_amount' => 'decimal:2',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }
}
