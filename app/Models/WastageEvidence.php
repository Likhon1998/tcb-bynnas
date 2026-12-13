<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class WastageEvidence extends Model
{
    protected $table = 'wastage_evidences';

    protected $fillable = [
        'wastage_id',
        'image_path',
        'original_name',
        'uploaded_by',
    ];

    public function wastage(): BelongsTo
    {
        return $this->belongsTo(Wastage::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function imageUrl(): string
    {
        return Storage::disk('public')->url($this->image_path);
    }
}
