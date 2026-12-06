<?php

namespace App\Models\Concerns;

use LogicException;

/**
 * Transactional records should remain immutable for audit integrity.
 */
trait PreventsDeletion
{
    public static function bootPreventsDeletion(): void
    {
        static::deleting(function (): void {
            throw new LogicException('This transactional record cannot be deleted.');
        });
    }
}
