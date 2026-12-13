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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
            $this->assertTrue(
                str_contains($exception->getMessage(), 'Insufficient stock')
                || str_contains($exception->getMessage(), 'পর্যাপ্ত স্টক'),
                $exception->getMessage()
            );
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

    public function test_wastage_can_store_evidence_photo_and_note(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $location = Location::factory()->create();
        $product = Product::factory()->create();

        app(StockAdjustmentService::class)->recordOpeningStock($location->id, [
            ['product_id' => $product->id, 'quantity' => 20],
        ], $user);

        $response = $this->actingAs($user)->post(route('wastages.store'), [
            'location_id' => $location->id,
            'wastage_date' => now()->toDateString(),
            'reason' => WastageReason::Spoilage->value,
            'evidence_note' => 'Wet bags photographed beside the scale',
            'evidence_photos' => [
                UploadedFile::fake()->image('spoiled-bags.jpg'),
            ],
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('wastages', [
            'location_id' => $location->id,
            'evidence_note' => 'Wet bags photographed beside the scale',
        ]);

        $this->assertDatabaseCount('wastage_evidences', 1);

        $path = \App\Models\WastageEvidence::query()->value('image_path');
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);

        $wastageId = \App\Models\Wastage::query()->latest('id')->value('id');

        $this->actingAs($user)
            ->get(route('wastages.show', $wastageId))
            ->assertOk()
            ->assertSee('Wet bags photographed beside the scale')
            ->assertSee(__('Wastage evidence'));
    }

    public function test_wastage_can_store_evidence_note_without_photo(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $product = Product::factory()->create();

        app(StockAdjustmentService::class)->recordOpeningStock($location->id, [
            ['product_id' => $product->id, 'quantity' => 15],
        ], $user);

        $this->actingAs($user)->post(route('wastages.store'), [
            'location_id' => $location->id,
            'wastage_date' => now()->toDateString(),
            'reason' => WastageReason::Expired->value,
            'evidence_note' => 'Expiry stamp checked by supervisor',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('wastages', [
            'evidence_note' => 'Expiry stamp checked by supervisor',
        ]);
        $this->assertDatabaseCount('wastage_evidences', 0);
    }

    public function test_evidence_can_be_added_after_wastage_is_posted(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $location = Location::factory()->create();
        $product = Product::factory()->create();

        app(StockAdjustmentService::class)->recordOpeningStock($location->id, [
            ['product_id' => $product->id, 'quantity' => 10],
        ], $user);

        $this->actingAs($user)->post(route('wastages.store'), [
            'location_id' => $location->id,
            'wastage_date' => now()->toDateString(),
            'reason' => WastageReason::Spillage->value,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $wastage = \App\Models\Wastage::query()->latest('id')->first();

        $this->actingAs($user)->post(route('wastages.evidence.store', $wastage), [
            'evidence_note' => 'Floor spill noted after posting',
            'evidence_photos' => [
                UploadedFile::fake()->image('spill.png'),
            ],
        ])->assertRedirect(route('wastages.show', $wastage));

        $this->assertDatabaseHas('wastages', [
            'id' => $wastage->id,
            'evidence_note' => 'Floor spill noted after posting',
        ]);
        $this->assertDatabaseCount('wastage_evidences', 1);
    }

    public function test_later_evidence_requires_photo_or_note(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $product = Product::factory()->create();

        app(StockAdjustmentService::class)->recordOpeningStock($location->id, [
            ['product_id' => $product->id, 'quantity' => 10],
        ], $user);

        $this->actingAs($user)->post(route('wastages.store'), [
            'location_id' => $location->id,
            'wastage_date' => now()->toDateString(),
            'reason' => WastageReason::Other->value,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $wastage = \App\Models\Wastage::query()->latest('id')->first();

        $this->actingAs($user)
            ->from(route('wastages.show', $wastage))
            ->post(route('wastages.evidence.store', $wastage), [])
            ->assertRedirect(route('wastages.show', $wastage))
            ->assertSessionHasErrors('evidence_photos');
    }

    public function test_create_wastage_form_shows_evidence_upload(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('wastages.create'))
            ->assertOk()
            ->assertSee(__('Wastage evidence'))
            ->assertSee(__('Upload evidence photos'))
            ->assertSee(__('Evidence note'));
    }
}
