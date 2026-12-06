<?php

namespace Tests\Feature;

use App\Enums\SaleStatus;
use App\Enums\SaleTransactionType;
use App\Enums\ShipmentStatus;
use App\Models\Driver;
use App\Models\Location;
use App\Models\LocationProductPrice;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DetailPreviewModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_endpoints_return_modal_partials_without_layout(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $product = Product::factory()->create();
        $worker = Worker::factory()->create(['location_id' => $location->id]);
        $driver = Driver::factory()->create();
        $vehicle = Vehicle::factory()->create();

        $sale = Sale::query()->create([
            'location_id' => $location->id,
            'sale_date' => now()->toDateString(),
            'status' => SaleStatus::Draft,
            'transaction_type' => SaleTransactionType::Sale,
            'subtotal' => 0,
            'discount_amount' => 0,
            'total_amount' => 0,
            'created_by' => $user->id,
        ]);

        $shipment = Shipment::query()->create([
            'location_id' => $location->id,
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'shipment_date' => now()->toDateString(),
            'status' => ShipmentStatus::Pending,
            'workers_count' => 0,
            'total_quantity' => 0,
            'total_cost' => 0,
            'created_by' => $user->id,
        ]);

        $price = LocationProductPrice::query()->create([
            'location_id' => $location->id,
            'product_id' => $product->id,
            'selling_price' => 10,
            'is_active' => true,
            'effective_from' => now(),
        ]);

        $cases = [
            [route('sales.show', [$sale, 'modal' => 1]), 'sales._detail-modal'],
            [route('products.show', [$product, 'modal' => 1]), 'products._detail-modal'],
            [route('locations.show', [$location, 'modal' => 1]), 'locations._detail-modal'],
            [route('inventory.show', [$location, $product, 'modal' => 1]), 'inventory._detail-modal'],
            [route('workers.show', [$worker, 'modal' => 1]), 'workers._detail-modal'],
            [route('drivers.show', [$driver, 'modal' => 1]), 'drivers._detail-modal'],
            [route('vehicles.show', [$vehicle, 'modal' => 1]), 'vehicles._detail-modal'],
            [route('shipments.show', [$shipment, 'modal' => 1]), 'shipments._detail-modal'],
            [route('pricing.show', [$price, 'modal' => 1]), 'pricing._detail-modal'],
        ];

        foreach ($cases as [$url, $view]) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertViewIs($view)
                ->assertDontSee('<html', false);
        }
    }
}
