<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('settings')->where('key', 'sales_require_approval')->exists();

        if ($exists) {
            DB::table('settings')
                ->where('key', 'sales_require_approval')
                ->update(['value' => '1', 'updated_at' => now()]);
        } else {
            DB::table('settings')->insert([
                'key' => 'sales_require_approval',
                'value' => '1',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Cache::forget('app.settings');
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'sales_require_approval')->delete();
        Cache::forget('app.settings');
    }
};
