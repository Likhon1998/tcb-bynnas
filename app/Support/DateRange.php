<?php

namespace App\Support;

use Carbon\Carbon;
use InvalidArgumentException;

final class DateRange
{
    public function __construct(
        public readonly string $from,
        public readonly string $to,
        public readonly string $preset,
        public readonly string $label,
    ) {
    }

    /**
     * @param  array{period?:string|null, date_from?:string|null, date_to?:string|null}  $input
     */
    public static function fromRequest(array $input, string $defaultPreset = 'today'): self
    {
        $preset = $input['period'] ?? $defaultPreset;
        $preset = filled($preset) ? (string) $preset : $defaultPreset;

        $today = Carbon::today();

        return match ($preset) {
            'today' => new self(
                $today->toDateString(),
                $today->toDateString(),
                'today',
                'Today ('.$today->translatedFormat('d M Y').')',
            ),
            'yesterday' => new self(
                $today->copy()->subDay()->toDateString(),
                $today->copy()->subDay()->toDateString(),
                'yesterday',
                'Yesterday ('.$today->copy()->subDay()->translatedFormat('d M Y').')',
            ),
            'last_7_days' => new self(
                $today->copy()->subDays(6)->toDateString(),
                $today->toDateString(),
                'last_7_days',
                'Last 7 days',
            ),
            'this_month' => new self(
                $today->copy()->startOfMonth()->toDateString(),
                $today->toDateString(),
                'this_month',
                'This month ('.$today->translatedFormat('F Y').')',
            ),
            'previous_month' => new self(
                $today->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(),
                $today->copy()->subMonthNoOverflow()->endOfMonth()->toDateString(),
                'previous_month',
                'Previous month ('.$today->copy()->subMonthNoOverflow()->translatedFormat('F Y').')',
            ),
            'custom' => self::custom($input['date_from'] ?? null, $input['date_to'] ?? null),
            default => throw new InvalidArgumentException('Unknown date period.'),
        };
    }

    public static function forDate(string $date): self
    {
        $day = Carbon::parse($date)->toDateString();

        return new self($day, $day, 'custom', Carbon::parse($day)->translatedFormat('d M Y'));
    }

    public static function lastDays(int $daysIncludingToday = 14): self
    {
        $today = Carbon::today();
        $from = $today->copy()->subDays(max(0, $daysIncludingToday - 1));

        return new self(
            $from->toDateString(),
            $today->toDateString(),
            'custom',
            "Last {$daysIncludingToday} days",
        );
    }

    /**
     * @return list<array{value:string,label:string}>
     */
    public static function presetOptions(): array
    {
        return [
            ['value' => 'today', 'label' => 'Today'],
            ['value' => 'yesterday', 'label' => 'Yesterday'],
            ['value' => 'last_7_days', 'label' => 'Last 7 Days'],
            ['value' => 'this_month', 'label' => 'This Month'],
            ['value' => 'previous_month', 'label' => 'Previous Month'],
            ['value' => 'custom', 'label' => 'Custom Date Range'],
        ];
    }

    private static function custom(?string $from, ?string $to): self
    {
        $today = Carbon::today()->toDateString();
        $resolvedFrom = filled($from) ? Carbon::parse($from)->toDateString() : $today;
        $resolvedTo = filled($to) ? Carbon::parse($to)->toDateString() : $resolvedFrom;

        if ($resolvedFrom > $resolvedTo) {
            [$resolvedFrom, $resolvedTo] = [$resolvedTo, $resolvedFrom];
        }

        $label = $resolvedFrom === $resolvedTo
            ? Carbon::parse($resolvedFrom)->translatedFormat('d M Y')
            : Carbon::parse($resolvedFrom)->translatedFormat('d M Y').' – '.Carbon::parse($resolvedTo)->translatedFormat('d M Y');

        return new self($resolvedFrom, $resolvedTo, 'custom', $label);
    }
}
