<?php

namespace Tests\Feature;

use App\Enums\InventoryTransactionType;
use App\Enums\WastageReason;
use App\Models\Location;
use App\Models\Product;
use App\Models\User;
use App\Services\InventoryLedgerService;
use App\Services\InventoryService;
use App\Services\StockAdjustmentService;
use App\Services\WastageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class WastageManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_recording_wastage_deducts_inventory_and_posts_ledger(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $product = Product::factory()->create();

        app(StockAdjustmentService::class)->recordOpeningStock($location->id, [
            ['product_id' => $product->id, 'quantity' => 100],
        ], $user);

        $wastage = app(WastageService::class)->record(
            locationId: $location->id,
            lines: [
                ['product_id' => $product->id, 'quantity' => 12.5, 'notes' => 'Spoiled bag'],
            ],
            actor: $user,
            reason: WastageReason::Spoilage,
            notes: 'Morning check',
        );

        $this->assertSame('87.500', app(InventoryService::class)->quantityOnHand($location->id, $product->id));
        $this->assertDatabaseHas('wastages', [
            'id' => $wastage->id,
            'location_id' => $location->id,
            'reason' => WastageReason::Spoilage->value,
        ]);
        $this->assertDatabaseHas('inventory_transactions', [
            'location_id' => $location->id,
            'product_id' => $product->id,
            'type' => InventoryTransactionType::WastageOut->value,
            'source_type' => $wastage->getMorphClass(),
            'source_id' => $wastage->id,
        ]);

        $summary = app(InventoryLedgerService::class)->periodSummary($location->id, $product->id);
        $this->assertSame('12.500', $summary['wastage']);
        $this->assertSame('87.500', $summary['closing_calculated']);
        $this->assertTrue($summary['matches_on_hand']);
    }

    public function test_wastage_blocks_negative_stock_unless_authorized(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $product = Product::factory()->create();
        $service = app(WastageService::class);

        app(StockAdjustmentService::class)->recordOpeningStock($location->id, [
            ['product_id' => $product->id, 'quantity' => 5],
        ], $user);

        try {
            $service->record($location->id, [
                ['product_id' => $product->id, 'quantity' => 10],
            ], $user, WastageReason::Spillage);
            $this->fail('Expected negative stock to be blocked.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Insufficient stock', $exception->getMessage());
        }

        $this->assertSame('5.000', app(InventoryService::class)->quantityOnHand($location->id, $product->id));

        $service->record(
            locationId: $location->id,
            lines: [['product_id' => $product->id, 'quantity' => 10]],
            actor: $user,
            reason: WastageReason::Spillage,
            allowNegative: true,
        );

        $this->assertSame('-5.000', app(InventoryService::class)->quantityOnHand($location->id, $product->id));
    }

    public function test_authorized_user_can_post_wastage_via_http(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $product = Product::factory()->create();

        app(StockAdjustmentService::class)->recordOpeningStock($location->id, [
            ['product_id' => $product->id, 'quantity' => 40],
        ], $user);

        $response = $this->actingAs($user)->post(route('wastages.store'), [
            'location_id' => $location->id,
            'wastage_date' => now()->toDateString(),
            'reason' => WastageReason::Expired->value,
            'notes' => 'Cold room loss',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 7, 'notes' => 'Expired carton'],
            ],
        ]);

        $response->assertRedirect();
        $this->assertSame('33.000', app(InventoryService::class)->quantityOnHand($location->id, $product->id));
        $this->assertDatabaseHas('wastage_items', [
            'product_id' => $product->id,
            'quantity' => '7.000',
        ]);
    }
}
