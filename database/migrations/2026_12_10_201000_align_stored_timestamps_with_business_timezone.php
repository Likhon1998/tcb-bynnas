<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $alreadyAligned = DB::table('settings')->where('key', 'timestamps_stored_in')->value('value');
        if ($alreadyAligned) {
            return;
        }

        $timezone = DB::table('settings')->where('key', 'timezone')->value('value') ?: 'Asia/Dhaka';
        if (! in_array($timezone, timezone_identifiers_list(), true)) {
            $timezone = 'Asia/Dhaka';
        }

        $offsetMinutes = (new DateTimeImmutable('now', new DateTimeZone($timezone)))->getOffset() / 60;

        if ((int) $offsetMinutes !== 0) {
            foreach ($this->datetimeColumns() as [$table, $column]) {
                $this->shiftColumn($table, $column, (int) $offsetMinutes);
            }
        }

        $now = now();
        DB::table('settings')->updateOrInsert(
            ['key' => 'timestamps_stored_in'],
            ['value' => $timezone, 'created_at' => $now, 'updated_at' => $now]
        );
    }

    public function down(): void
    {
        // Timestamp alignment is not reversed automatically.
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private function datetimeColumns(): array
    {
        $skipTables = [
            'migrations',
            'password_reset_tokens',
            'sessions',
            'cache',
            'cache_locks',
            'jobs',
            'job_batches',
            'failed_jobs',
        ];

        $columns = [];

        foreach (Schema::getTableListing() as $table) {
            $table = str_contains((string) $table, '.')
                ? substr((string) $table, strrpos((string) $table, '.') + 1)
                : (string) $table;

            if (in_array($table, $skipTables, true) || ! Schema::hasTable($table)) {
                continue;
            }

            foreach (Schema::getColumns($table) as $column) {
                $type = strtolower((string) ($column['type_name'] ?? $column['type'] ?? ''));
                $name = (string) $column['name'];

                if ($type === 'date' || $type === 'time' || str_contains($type, 'date') && ! str_contains($type, 'time') && ! str_contains($type, 'datetime')) {
                    continue;
                }

                if (! str_contains($type, 'datetime') && ! str_contains($type, 'timestamp')) {
                    continue;
                }

                $columns[] = [$table, $name];
            }
        }

        return $columns;
    }

    private function shiftColumn(string $table, string $column, int $offsetMinutes): void
    {
        $driver = Schema::getConnection()->getDriverName();
        $sign = $offsetMinutes >= 0 ? '+' : '-';
        $minutes = abs($offsetMinutes);

        if ($driver === 'sqlite') {
            DB::update("update {$table} set {$column} = datetime({$column}, '{$sign}{$minutes} minutes') where {$column} is not null");

            return;
        }

        DB::update("update {$table} set {$column} = DATE_ADD({$column}, INTERVAL {$offsetMinutes} MINUTE) where {$column} is not null");
    }
};
