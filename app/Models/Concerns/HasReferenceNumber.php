<?php

namespace App\Models\Concerns;

use App\Support\ReferenceNumberGenerator;
use Illuminate\Database\Eloquent\Model;

trait HasReferenceNumber
{
    protected static function bootHasReferenceNumber(): void
    {
        static::creating(function (Model $model): void {
            /** @var Model&object{getReferenceColumn(): string, getReferencePrefix(): string} $model */
            $column = $model->getReferenceColumn();

            if (blank($model->{$column})) {
                $model->{$column} = ReferenceNumberGenerator::make($model->getReferencePrefix());
            }
        });
    }

    public function getReferenceColumn(): string
    {
        return 'reference_number';
    }

    public function getReferencePrefix(): string
    {
        return property_exists($this, 'referencePrefix')
            ? $this->referencePrefix
            : 'TXN';
    }
}
