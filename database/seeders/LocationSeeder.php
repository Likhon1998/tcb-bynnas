<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [
            [
                'name' => 'TCB Central Depot',
                'code' => 'LOC-CENTRAL',
                'address' => '12 Warehouse Road',
                'city' => 'Dhaka',
                'contact_number' => '01711000001',
                'contact_person' => 'Karim Hossain',
            ],
            [
                'name' => 'TCB North Branch',
                'code' => 'LOC-NORTH',
                'address' => '88 Station Avenue',
                'city' => 'Gazipur',
                'contact_number' => '01711000002',
                'contact_person' => 'Nusrat Jahan',
            ],
            [
                'name' => 'TCB South Branch',
                'code' => 'LOC-SOUTH',
                'address' => '45 Port Link Road',
                'city' => 'Narayanganj',
                'contact_number' => '01711000003',
                'contact_person' => 'Rafiqul Islam',
            ],
            [
                'name' => 'TCB East Branch',
                'code' => 'LOC-EAST',
                'address' => '9 Market Square',
                'city' => 'Cumilla',
                'contact_number' => '01711000004',
                'contact_person' => 'Shila Akter',
            ],
            [
                'name' => 'TCB West Branch',
                'code' => 'LOC-WEST',
                'address' => '21 Industrial Zone',
                'city' => 'Savar',
                'contact_number' => '01711000005',
                'contact_person' => 'Imran Kabir',
            ],
        ];

        foreach ($locations as $location) {
            Location::query()->updateOrCreate(
                ['code' => $location['code']],
                $location + [
                    'is_active' => true,
                    'description' => 'Independent TCB sales location with local inventory, pricing and staff.',
                ]
            );
        }
    }
}
