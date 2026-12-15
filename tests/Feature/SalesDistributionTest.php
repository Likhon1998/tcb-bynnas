<?php

namespace Tests\Feature;

use App\Enums\InventoryTransactionType;
use App\Enums\SaleStatus;
use App\Enums\SaleTransactionType;
use App\Models\Location;
use App\Models\LocationInventory;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\PricingService;
use App\Services\SaleService;
use App\Services\StockAdjustmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SalesDistributionTest extends TestCase
{
    use RefreshDatabase;

    public function test_sale_confirm_reduces_stock_and_blocks_insufficient_qty(): void
    {
        [$user, $location, $product] = $this->seedSaleDeps(stock: 10, price: 25);

        $sale = app(SaleService::class)->create(
            [
                'location_id' => $location->id,
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Sale->value,
                'responsible_employee' => 'Karim',
            ],
            [['product_id' => $product->id, 'quantity' => 4]],
            $user,
        );

        $this->assertSame(SaleStatus::Draft, $sale->status);
        $this->assertSame('25.00', (string) $sale->items->first()->unit_price);
        $this->assertSame('10.000', $this->onHand($location->id, $product->id));

        app(SaleService::class)->confirm($sale, $user);

        $this->assertSame('6.000', $this->onHand($location->id, $product->id));
        $this->assertDatabaseHas('inventory_transactions', [
            'source_id' => $sale->id,
            'type' => InventoryTransactionType::SaleOut->value,
        ]);

        $oversell = app(SaleService::class)->create(
            [
                'location_id' => $location->id,
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Sale->value,
            ],
            [['product_id' => $product->id, 'quantity' => 20]],
            $user,
        );

        $this->expectException(RuntimeException::class);
        app(SaleService::class)->confirm($oversell, $user);
    }

    public function test_distribution_reduces_stock_but_not_sales_revenue(): void
    {
        [$user, $location, $product] = $this->seedSaleDeps(stock: 50, price: 40);

        $distribution = app(SaleService::class)->create(
            [
                'location_id' => $location->id,
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Distribution->value,
                'responsible_employee' => 'Distributor',
            ],
            [['product_id' => $product->id, 'quantity' => 8]],
            $user,
            confirm: true,
        );

        $this->assertTrue($distribution->reference_number !== null);
        $this->assertStringStartsWith('DST', $distribution->reference_number);
        $this->assertSame(SaleStatus::Completed, $distribution->status);
        $this->assertSame('0.00', $distribution->revenueAmount());
        $this->assertSame('42.000', $this->onHand($location->id, $product->id));
        $this->assertDatabaseHas('inventory_transactions', [
            'source_id' => $distribution->id,
            'type' => InventoryTransactionType::DistributionOut->value,
        ]);
    }

    public function test_cancel_restores_stock_and_prevents_duplicate_posting(): void
    {
        [$user, $location, $product] = $this->seedSaleDeps(stock: 20, price: 15);
        $service = app(SaleService::class);

        $sale = $service->create(
            [
                'location_id' => $location->id,
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Sale->value,
            ],
            [['product_id' => $product->id, 'quantity' => 5]],
            $user,
            confirm: true,
        );

        $this->assertSame('15.000', $this->onHand($location->id, $product->id));

        $this->expectException(RuntimeException::class);
        try {
            $service->confirm($sale->fresh(), $user);
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('already been posted', $e->getMessage());

            $service->cancel($sale->fresh(), $user);
            $this->assertSame('20.000', $this->onHand($location->id, $product->id));
            $this->assertSame(SaleStatus::Cancelled, $sale->fresh()->status);
            $this->assertDatabaseHas('inventory_transactions', [
                'source_id' => $sale->id,
                'type' => InventoryTransactionType::SaleReturn->value,
            ]);

            throw $e;
        }
    }

    public function test_editing_posted_sale_reverses_then_reposts_corrected_qty(): void
    {
        [$user, $location, $product] = $this->seedSaleDeps(stock: 30, price: 10);
        $service = app(SaleService::class);

        $sale = $service->create(
            [
                'location_id' => $location->id,
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Sale->value,
                'responsible_employee' => 'Amina',
            ],
            [['product_id' => $product->id, 'quantity' => 6]],
            $user,
            confirm: true,
        );

        $this->assertSame('24.000', $this->onHand($location->id, $product->id));
        $originalPrice = (string) $sale->items->first()->unit_price;

        // Change location price — historical line must keep old price unless explicitly changed.
        app(PricingService::class)->setLocationPrice($location->id, $product->id, 99, actor: $user);

        $updated = $service->update(
            $sale,
            [
                'location_id' => $location->id,
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Sale->value,
                'responsible_employee' => 'Amina',
                'confirm' => true,
            ],
            [[
                'product_id' => $product->id,
                'quantity' => 3,
                'unit_price' => $originalPrice,
            ]],
            $user,
        );

        $this->assertSame(SaleStatus::Completed, $updated->status);
        $this->assertSame('27.000', $this->onHand($location->id, $product->id)); // 30 - 3
        $this->assertSame($originalPrice, number_format((float) $updated->items->first()->unit_price, 2, '.', ''));
        $this->assertTrue(
            $updated->inventoryTransactions()->where('type', InventoryTransactionType::SaleReturn)->exists()
        );
        $this->assertSame(
            2,
            $updated->inventoryTransactions()->where('type', InventoryTransactionType::SaleOut)->count()
        );
    }

    public function test_http_sales_list_print_excel_and_product_report(): void
    {
        [$user, $location, $product] = $this->seedSaleDeps(stock: 40, price: 12);

        $this->actingAs($user)->post(route('sales.store'), [
            'location_id' => $location->id,
            'sale_date' => now()->toDateString(),
            'transaction_type' => SaleTransactionType::Sale->value,
            'responsible_employee' => 'Rafi',
            'confirm' => '1',
            'items' => [
                [
                    'product_id' => $product->id,
                    'entry_unit' => 'kg',
                    'entry_qty' => 2,
                    'quantity' => 2,
                    'unit_price' => 12,
                ],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $sale = Sale::query()->firstOrFail();

        $this->actingAs($user)->get(route('sales.index', ['location_id' => $location->id]))
            ->assertOk()
            ->assertSee($sale->reference_number);

        $this->actingAs($user)->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee('12.00');

        $this->actingAs($user)->get(route('sales.print', $sale))->assertOk()->assertSee($sale->reference_number);
        $this->actingAs($user)->get(route('sales.export.pdf', $sale))
            ->assertOk()
            ->assertSee($sale->reference_number)
            ->assertSee('bynnas-tcb-logo.png', false);
        $this->actingAs($user)->get(route('sales.export.excel'))->assertOk();
        $this->actingAs($user)->get(route('sales.by-product'))->assertOk()->assertSee($product->name);
    }

    /**
     * @return array{0:User,1:Location,2:Product}
     */
    private function seedSaleDeps(float $stock, float $price): array
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $product = Product::factory()->create(['name' => 'TCB Oil']);

        app(PricingService::class)->setLocationPrice($location->id, $product->id, $price, actor: $user);
        app(StockAdjustmentService::class)->recordOpeningStock($location->id, [
            ['product_id' => $product->id, 'quantity' => $stock],
        ], $user);

        return [$user, $location, $product];
    }

    private function onHand(int $locationId, int $productId): string
    {
        return number_format((float) (LocationInventory::query()
            ->where('location_id', $locationId)
            ->where('product_id', $productId)
            ->value('quantity_on_hand') ?? 0), 3, '.', '');
    }
}
