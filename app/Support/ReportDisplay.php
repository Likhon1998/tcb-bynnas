<?php

namespace App\Support;

use Carbon\Carbon;

class ReportDisplay
{
    public static function cell(mixed $cell, ?string $column = null): string
    {
        if ($cell === null || $cell === '') {
            return '—';
        }

        $value = is_scalar($cell) ? (string) $cell : '';

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            return Carbon::parse($value)->translatedFormat('d M Y');
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $value) === 1) {
            return Carbon::parse($value)->translatedFormat('d M Y, H:i');
        }

        if ($column === 'Month' && preg_match('/^\d{4}-\d{2}$/', $value) === 1) {
            return Carbon::createFromFormat('Y-m-d', $value.'-01')->startOfDay()->translatedFormat('M Y');
        }

        return $value !== '' ? $value : '—';
    }

    public static function chartLabel(mixed $label): string
    {
        $value = (string) $label;

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            return Carbon::parse($value)->translatedFormat('d M');
        }

        if (preg_match('/^\d{4}-\d{2}$/', $value) === 1) {
            return Carbon::createFromFormat('Y-m-d', $value.'-01')->startOfDay()->translatedFormat('M Y');
        }

        if (in_array($value, ['Unknown', 'Unassigned', 'n/a'], true)) {
            return __($value);
        }

        return $value;
    }

    /**
     * @param  array{labels?: list<mixed>, datasets?: list<array<string, mixed>>}|null  $chart
     * @return array{labels?: list<mixed>, datasets?: list<array<string, mixed>>}|null
     */
    public static function chart(?array $chart): ?array
    {
        if ($chart === null) {
            return null;
        }

        $chart['labels'] = array_map(
            fn ($label) => self::chartLabel($label),
            array_values($chart['labels'] ?? [])
        );

        foreach ($chart['datasets'] ?? [] as $index => $dataset) {
            if (! empty($dataset['label']) && is_string($dataset['label'])) {
                $chart['datasets'][$index]['label'] = __($dataset['label']);
            }
        }

        return $chart;
    }
}
