<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inventory_transactions') || ! Schema::hasTable('wastages')) {
            return;
        }

        $timezone = Schema::hasTable('settings')
            ? (DB::table('settings')->where('key', 'timezone')->value('value') ?: 'Asia/Dhaka')
            : 'Asia/Dhaka';

        if (! in_array($timezone, timezone_identifiers_list(), true)) {
            $timezone = 'Asia/Dhaka';
        }

        $offsetMinutes = (int) ((new DateTimeImmutable('now', new DateTimeZone($timezone)))->getOffset() / 60);
        $markers = ['00:00:00'];

        if ($offsetMinutes !== 0) {
            $markers[] = sprintf('%02d:%02d:00', intdiv(abs($offsetMinutes), 60), abs($offsetMinutes) % 60);
        }

        $rows = DB::table('inventory_transactions')
            ->where('type', 'wastage_out')
            ->where('source_type', (new \App\Models\Wastage)->getMorphClass())
            ->get(['id', 'source_id', 'occurred_at', 'created_at']);

        foreach ($rows as $row) {
            $time = substr((string) $row->occurred_at, 11, 8);
            if (! in_array($time, $markers, true)) {
                continue;
            }

            $wastage = DB::table('wastages')->where('id', $row->source_id)->first(['wastage_date', 'created_at']);
            if (! $wastage) {
                continue;
            }

            $wastageDate = substr((string) $wastage->wastage_date, 0, 10);
            $recordedAt = (string) ($row->created_at ?: $wastage->created_at);
            $recordedDate = substr($recordedAt, 0, 10);

            DB::table('inventory_transactions')->where('id', $row->id)->update([
                'occurred_at' => $recordedDate === $wastageDate ? $recordedAt : $wastageDate.' 00:00:00',
            ]);
        }
    }

    public function down(): void
    {
        // Corrected ledger times are not reversed automatically.
    }
};
