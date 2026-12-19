<?php

namespace Database\Seeders;

use App\Models\ProductUnit;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $adminRole = Role::query()->where('slug', 'super-admin')->firstOrFail();

        User::query()->updateOrCreate(
            ['email' => 'admin@eyasin.com'],
            [
                'role_id' => $adminRole->id,
                'location_id' => null,
                'name' => 'TCB Admin',
                'password' => Hash::make('12345678'),
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );

        foreach ([
            ['name' => 'কিলোগ্রাম', 'abbreviation' => 'kg', 'aliases' => ['kg']],
            ['name' => 'লিটার', 'abbreviation' => 'L', 'aliases' => ['l', 'lt', 'ltr']],
            ['name' => 'পিস', 'abbreviation' => 'pc', 'aliases' => ['pc', 'pcs', 'pis', 'piece', 'pieces']],
        ] as $unit) {
            $exists = ProductUnit::query()
                ->whereIn(DB::raw('LOWER(abbreviation)'), $unit['aliases'])
                ->exists();

            if (! $exists) {
                ProductUnit::query()->create([
                    'name' => $unit['name'],
                    'abbreviation' => $unit['abbreviation'],
                    'is_active' => true,
                ]);
            }
        }

        Setting::putMany([
            'company_name' => 'TCB Inventory',
            'company_tagline' => 'Business Management by BYNNAS',
            'currency_code' => 'BDT',
            'currency_symbol' => '৳',
            'timezone' => 'Asia/Dhaka',
            'low_stock_alert_enabled' => true,
        ]);
    }
}
