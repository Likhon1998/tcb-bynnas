<?php

namespace Tests\Feature;

use App\Models\InventoryLot;
use App\Models\Location;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Support\AppAlerts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryExpiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_only_sees_own_location_expiry_lots(): void
    {
        $adminRole = Role::query()->where('slug', 'super-admin')->first()
            ?? Role::factory()->create(['slug' => 'super-admin', 'name' => 'Super Admin']);
        $managerRole = Role::query()->where('slug', 'location-manager')->first()
            ?? Role::factory()->create(['slug' => 'location-manager', 'name' => 'Location Manager']);

        $uttara = Location::factory()->create(['name' => 'Uttara']);
        $dhanmondi = Location::factory()->create(['name' => 'Dhanmondi']);

        $product = Product::factory()->withExpiry()->create();

        InventoryLot::query()->create([
            'location_id' => $uttara->id,
            'product_id' => $product->id,
            'expires_on' => now()->addDays(10)->toDateString(),
            'quantity' => 50,
        ]);
        InventoryLot::query()->create([
            'location_id' => $dhanmondi->id,
            'product_id' => $product->id,
            'expires_on' => now()->addDays(5)->toDateString(),
            'quantity' => 20,
        ]);

        $admin = User::factory()->create(['role_id' => $adminRole->id, 'location_id' => null]);
        $manager = User::factory()->create(['role_id' => $managerRole->id, 'location_id' => $uttara->id]);

        $this->actingAs($admin)
            ->get(route('inventory.expiry'))
            ->assertOk()
            ->assertSee('Uttara')
            ->assertSee('Dhanmondi');

        $this->actingAs($manager)
            ->get(route('inventory.expiry'))
            ->assertOk()
            ->assertSee('Uttara')
            ->assertDontSee('Dhanmondi');

        $managerAlerts = collect(AppAlerts::for($manager))->pluck('key');
        $this->assertTrue($managerAlerts->contains('expiring_lots'));
    }

    public function test_product_can_enable_tracks_expiry(): void
    {
        $adminRole = Role::query()->where('slug', 'super-admin')->first()
            ?? Role::factory()->create(['slug' => 'super-admin', 'name' => 'Super Admin']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $product = Product::factory()->create(['tracks_expiry' => false]);

        $categoryId = $product->product_category_id;
        $unitId = $product->product_unit_id;

        $this->actingAs($admin)
            ->put(route('products.update', $product), [
                'name' => $product->name,
                'sku' => $product->sku,
                'product_category_id' => $categoryId,
                'product_unit_id' => $unitId,
                'pack_name' => 'Bosta',
                'pieces_per_carton' => 1,
                'base_qty_per_piece' => 50,
                'default_selling_price' => 100,
                'reorder_level' => 10,
                'tracks_expiry' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertTrue($product->fresh()->tracks_expiry);
    }
}
