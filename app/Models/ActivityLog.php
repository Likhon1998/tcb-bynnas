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

    public function displayDescription(): string
    {
        $description = trim((string) $this->description);

        if ($description === '') {
            return '—';
        }

        $exact = __($description);
        if ($exact !== $description) {
            return $exact;
        }

        $patterns = [
            '/^Recorded wastage (.+)$/' => 'Recorded wastage :ref',
            '/^Added evidence to wastage (.+)$/' => 'Added evidence to wastage :ref',
            '/^Created worker (.+)$/' => 'Created worker :name',
            '/^Updated worker (.+)$/' => 'Updated worker :name',
            '/^Deactivated worker (.+) \(history preserved\)$/' => 'Deactivated worker :name',
            '/^Soft-deleted worker (.+)$/' => 'Soft-deleted worker :name',
            '/^Worker (.+) was (.+)$/' => 'Worker :name was :state',
            '/^Created shipment (.+)$/' => 'Created shipment :ref',
            '/^Updated shipment (.+)$/' => 'Updated shipment :ref',
            '/^Approved chalan (.+) and posted inventory$/' => 'Approved chalan :ref and posted inventory',
            '/^Sent chalan (.+) back for correction$/' => 'Sent chalan :ref back for correction',
            '/^Cancelled shipment (.+)$/' => 'Cancelled shipment :ref',
            '/^Added chalan photos to shipment (.+)$/' => 'Added chalan photos to shipment :ref',
            '/^Created vehicle (.+)$/' => 'Created vehicle :name',
            '/^Updated vehicle (.+)$/' => 'Updated vehicle :name',
            '/^Deleted vehicle (.+)$/' => 'Deleted vehicle :name',
            '/^Vehicle (.+) was (.+)$/' => 'Vehicle :name was :state',
            '/^Created driver (.+)$/' => 'Created driver :name',
            '/^Updated driver (.+)$/' => 'Updated driver :name',
            '/^Deleted driver (.+)$/' => 'Deleted driver :name',
            '/^Driver (.+) was (.+)$/' => 'Driver :name was :state',
            '/^Created product (.+)$/' => 'Created product :name',
            '/^Updated product (.+)$/' => 'Updated product :name',
            '/^Soft-deleted product (.+)$/' => 'Soft-deleted product :name',
            '/^Product (.+) was (.+)$/' => 'Product :name was :state',
            '/^Activated price #(.+)$/' => 'Activated price :id',
            '/^Deactivated price #(.+)$/' => 'Deactivated price :id',
            '/^Created unit (.+)$/' => 'Created unit :name',
            '/^Updated unit (.+)$/' => 'Updated unit :name',
            '/^Deleted unit (.+)$/' => 'Deleted unit :name',
            '/^Created user (.+)$/' => 'Created user :name',
            '/^Updated user (.+)$/' => 'Updated user :name',
            '/^Activated user (.+)$/' => 'Activated user :name',
            '/^Deactivated user (.+)$/' => 'Deactivated user :name',
            '/^Created location (.+)$/' => 'Created location :name',
            '/^Updated location (.+)$/' => 'Updated location :name',
            '/^Location (.+) was (.+)$/' => 'Location :name was :state',
            '/^Created brand (.+)$/' => 'Created brand :name',
            '/^Updated brand (.+)$/' => 'Updated brand :name',
            '/^Deleted brand (.+)$/' => 'Deleted brand :name',
            '/^Created category (.+)$/' => 'Created category :name',
            '/^Updated category (.+)$/' => 'Updated category :name',
            '/^Deleted category (.+)$/' => 'Deleted category :name',
            '/^Updated permissions for role (.+)$/' => 'Updated permissions for role :name',
            '/^Created stock transfer (.+)$/' => 'Created stock transfer :ref',
            '/^Received stock transfer (.+)$/' => 'Received stock transfer :ref',
            '/^Recorded (.+) stock for (.+)$/' => 'Recorded :mode stock for :ref',
            '/^Recorded attendance for (\d+) worker\(s\) on (.+)$/' => 'Recorded attendance for :count workers on :date',
            '/^Updated attendance #(.+)$/' => 'Updated attendance :id',
            '/^Set (.+) price at location #(\d+) to (.+)$/' => 'Set :name price at location :id to :amount',
            '/^Updated (.+)$/' => 'Updated :ref',
            '/^Confirmed (.+)$/' => 'Confirmed :ref',
            '/^Cancelled (.+)$/' => 'Cancelled :ref',
            '/^Created (.+)$/' => 'Created :ref',
        ];

        foreach ($patterns as $pattern => $key) {
            if ($key === null || ! preg_match($pattern, $description, $matches)) {
                continue;
            }

            $replace = [
                'ref' => $matches[1] ?? '',
                'name' => $matches[1] ?? '',
                'state' => isset($matches[2]) ? __($matches[2]) : '',
                'id' => $matches[1] ?? '',
                'mode' => isset($matches[1]) ? __($matches[1]) : '',
                'count' => $matches[1] ?? '',
                'date' => $matches[2] ?? '',
                'amount' => $matches[3] ?? '',
            ];

            if ($key === 'Set :name price at location :id to :amount') {
                $replace['id'] = $matches[2];
            }

            if ($key === 'Updated :ref' || $key === 'Confirmed :ref' || $key === 'Cancelled :ref' || $key === 'Created :ref') {
                $replace['ref'] = $matches[1];
            }

            if ($key === 'Recorded :mode stock for :ref') {
                $replace['ref'] = $matches[2];
            }

            return __($key, $replace);
        }

        return $description;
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

        $titled = (string) Str::of($key)->replace('_', ' ')->title();
        $translatedTitle = __($titled);

        return $translatedTitle !== $titled ? $translatedTitle : $titled;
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
            if (is_int($value) || is_float($value) || (is_string($value) && is_numeric($value))) {
                return (string) $value;
            }

            $raw = (string) $value;
            $translated = __($raw);

            if ($translated !== $raw) {
                return $translated;
            }

            $status = \App\Enums\ShipmentStatus::tryFrom($raw);
            if ($status) {
                return $status->label();
            }

            return $raw;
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
