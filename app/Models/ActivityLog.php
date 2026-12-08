<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'location_id',
        'action',
        'module',
        'reference',
        'subject_type',
        'subject_id',
        'description',
        'properties',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function actionLabel(): string
    {
        $translated = __($this->action);

        if ($translated !== $this->action) {
            return $translated;
        }

        return (string) Str::of($this->action)
            ->replace(['.', '_'], ' ')
            ->title();
    }

    public static function labelForKey(string $key): string
    {
        $translated = __($key);

        if ($translated !== $key) {
            return $translated;
        }

        $spaced = str_replace('_', ' ', $key);
        $translatedSpaced = __($spaced);

        if ($translatedSpaced !== $spaced) {
            return $translatedSpaced;
        }

        return (string) Str::of($key)->replace('_', ' ')->title();
    }

    public static function formatValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? __('Yes') : __('No');
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        if (is_array($value)) {
            $flat = collect($value)
                ->map(fn ($item, $key) => is_int($key)
                    ? self::formatValue($item)
                    : self::labelForKey((string) $key).': '.self::formatValue($item))
                ->filter()
                ->implode(', ');

            return $flat !== '' ? $flat : '—';
        }

        return (string) json_encode($value, JSON_UNESCAPED_UNICODE);
    }
}
