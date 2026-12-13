<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['name' => 'ড্যাশবোর্ড দেখা', 'slug' => 'dashboard.view', 'group' => 'dashboard'],
            ['name' => 'লোকেশন ব্যবস্থাপনা', 'slug' => 'locations.manage', 'group' => 'locations'],
            ['name' => 'পণ্য দেখা', 'slug' => 'products.view', 'group' => 'products'],
            ['name' => 'পণ্য ব্যবস্থাপনা', 'slug' => 'products.manage', 'group' => 'products'],
            ['name' => 'চালান ব্যবস্থাপনা', 'slug' => 'shipments.manage', 'group' => 'shipments'],
            ['name' => 'ইনভেন্টরি ব্যবস্থাপনা', 'slug' => 'inventory.manage', 'group' => 'inventory'],
            ['name' => 'কর্মী ব্যবস্থাপনা', 'slug' => 'workers.manage', 'group' => 'workers'],
            ['name' => 'বিক্রয় ব্যবস্থাপনা', 'slug' => 'sales.manage', 'group' => 'sales'],
            ['name' => 'দৈনিক খরচ ব্যবস্থাপনা', 'slug' => 'expenses.manage', 'group' => 'sales'],
            ['name' => 'ফ্লিট ব্যবস্থাপনা', 'slug' => 'fleet.manage', 'group' => 'fleet'],
            ['name' => 'স্টক সমন্বয় ব্যবস্থাপনা', 'slug' => 'stock-adjustments.manage', 'group' => 'inventory'],
            ['name' => 'অপচয় ব্যবস্থাপনা', 'slug' => 'wastage.manage', 'group' => 'inventory'],
            ['name' => 'স্টক স্থানান্তর ব্যবস্থাপনা', 'slug' => 'stock-transfers.manage', 'group' => 'inventory'],
            ['name' => 'রিপোর্ট দেখা', 'slug' => 'reports.view', 'group' => 'reports'],
            ['name' => 'ব্যবহারকারী ব্যবস্থাপনা', 'slug' => 'users.manage', 'group' => 'users'],
            ['name' => 'সেটিংস ব্যবস্থাপনা', 'slug' => 'settings.manage', 'group' => 'settings'],
        ];

        foreach ($permissions as $permission) {
            Permission::query()->updateOrCreate(
                ['slug' => $permission['slug']],
                $permission
            );
        }

        $all = collect($permissions)->pluck('slug')->all();

        $roles = [
            [
                'name' => 'সুপার অ্যাডমিন / মালিক',
                'slug' => 'super-admin',
                'description' => 'সব লোকেশন ও কনফিগারেশনে সম্পূর্ণ অ্যাক্সেস',
                'permissions' => $all,
            ],
            [
                'name' => 'লোকেশন ম্যানেজার',
                'slug' => 'location-manager',
                'description' => 'নির্ধারিত লোকেশন পরিচালনা: ইনভেন্টরি, চালান, বিক্রয়, কর্মী ও রিপোর্ট',
                'permissions' => [
                    'dashboard.view',
                    'products.view',
                    'shipments.manage',
                    'inventory.manage',
                    'workers.manage',
                    'sales.manage',
                    'expenses.manage',
                    'fleet.manage',
                    'stock-adjustments.manage',
                    'wastage.manage',
                    'stock-transfers.manage',
                    'reports.view',
                ],
            ],
            [
                'name' => 'ডেটা এন্ট্রি অপারেটর',
                'slug' => 'data-entry-operator',
                'description' => 'নির্ধারিত লোকেশনে চালান, ইনভেন্টরি, কর্মী ও পণ্য/মূল্য ডেটা তৈরি',
                'permissions' => [
                    'dashboard.view',
                    'products.view',
                    'shipments.manage',
                    'inventory.manage',
                    'workers.manage',
                    'fleet.manage',
                    'stock-adjustments.manage',
                    'wastage.manage',
                ],
            ],
            [
                'name' => 'বিক্রয় অপারেটর',
                'slug' => 'sales-operator',
                'description' => 'নির্ধারিত লোকেশনে বিক্রয় ও বিতরণ রেকর্ড করা',
                'permissions' => [
                    'dashboard.view',
                    'sales.manage',
                    'expenses.manage',
                    'inventory.manage',
                    'reports.view',
                ],
            ],
        ];

        foreach ($roles as $roleData) {
            $permissionSlugs = $roleData['permissions'];
            unset($roleData['permissions']);

            $role = Role::query()->updateOrCreate(
                ['slug' => $roleData['slug']],
                $roleData + ['is_active' => true]
            );

            $permissionIds = Permission::query()
                ->whereIn('slug', $permissionSlugs)
                ->pluck('id');

            $role->permissions()->sync($permissionIds);
        }

        // Retire legacy staff role mapping if present.
        $legacy = Role::query()->where('slug', 'staff')->first();
        if ($legacy) {
            $dataEntry = Role::query()->where('slug', 'data-entry-operator')->first();
            if ($dataEntry) {
                \App\Models\User::query()
                    ->where('role_id', $legacy->id)
                    ->update(['role_id' => $dataEntry->id]);
            }
            $legacy->permissions()->detach();
            $legacy->update(['is_active' => false, 'name' => 'Staff (legacy)']);
        }
    }
}
