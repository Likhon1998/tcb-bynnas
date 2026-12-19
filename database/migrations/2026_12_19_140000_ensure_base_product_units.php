<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** @var list<array{name: string, abbreviation: string, aliases: list<string>}> */
    private array $units = [
        ['name' => 'কিলোগ্রাম', 'abbreviation' => 'kg', 'aliases' => ['kg']],
        ['name' => 'লিটার', 'abbreviation' => 'L', 'aliases' => ['l', 'lt', 'ltr']],
        ['name' => 'পিস', 'abbreviation' => 'pc', 'aliases' => ['pc', 'pcs', 'pis', 'piece', 'pieces']],
    ];

    public function up(): void
    {
        // Feature tests create their own units with these abbreviations (unique column).
        if (app()->runningUnitTests()) {
            return;
        }

        foreach ($this->units as $unit) {
            $exists = DB::table('product_units')
                ->whereIn(DB::raw('LOWER(abbreviation)'), $unit['aliases'])
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('product_units')->insert([
                'name' => $unit['name'],
                'abbreviation' => $unit['abbreviation'],
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        //
    }
};
