<?php

namespace Tests\Feature;

use App\Enums\SaleStatus;
use App\Enums\SaleTransactionType;
use App\Models\Location;
use App\Models\LocationInventory;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Services\PricingService;
use App\Services\SaleService;
use App\Services\StockAdjustmentService;
use App\Support\AppAlerts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_sale_awaits_admin_when_approval_required(): void
    {
        Setting::putValue('sales_require_approval', true);

        [$admin, $manager, $location, $product] = $this->seedActors(stock: 20, price: 30);

        $sale = app(SaleService::class)->create(
            [
                'location_id' => $location->id,
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Sale->value,
            ],
            [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 30]],
            $manager,
            confirm: true,
        );

        $this->assertSame(SaleStatus::Pending, $sale->status);
        $this->assertSame('20.000', $this->onHand($location->id, $product->id));

        $this->actingAs($manager)
            ->post(route('sales.confirm', $sale))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('sales.confirm', $sale))
            ->assertRedirect(route('sales.show', $sale));

        $sale->refresh();
        $this->assertSame(SaleStatus::Completed, $sale->status);
        $this->assertSame('18.000', $this->onHand($location->id, $product->id));
    }

    public function test_approval_is_on_by_default_and_admin_is_notified(): void
    {
        [$admin, $manager, $location, $product] = $this->seedActors(stock: 10, price: 40);

        $this->assertTrue(Setting::salesRequireApproval());

        $sale = app(SaleService::class)->create(
            [
                'location_id' => $location->id,
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Sale->value,
            ],
            [['product_id' => $product->id, 'quantity' => 4, 'unit_price' => 40]],
            $manager,
            confirm: true,
        );

        $this->assertSame(SaleStatus::Pending, $sale->status);
        $this->assertSame('10.000', $this->onHand($location->id, $product->id));

        $adminAlert = collect(AppAlerts::for($admin))->firstWhere('key', 'pending_sales');
        $this->assertNotNull($adminAlert);
        $this->assertSame(1, $adminAlert['count']);
        $this->assertSame(1, AppAlerts::unreadCount([$adminAlert]));

        $this->actingAs($admin)
            ->post(route('sales.confirm', $sale))
            ->assertRedirect(route('sales.show', $sale));

        $this->assertSame(SaleStatus::Completed, $sale->fresh()->status);
        $this->assertSame('6.000', $this->onHand($location->id, $product->id));
        $this->assertNull(collect(AppAlerts::for($admin))->firstWhere('key', 'pending_sales'));
    }

    public function test_admin_can_reject_pending_sale_and_manager_can_resubmit(): void
    {
        Setting::putValue('sales_require_approval', true);

        [$admin, $manager, $location, $product] = $this->seedActors(stock: 15, price: 20);

        $sale = app(SaleService::class)->create(
            [
                'location_id' => $location->id,
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Sale->value,
            ],
            [['product_id' => $product->id, 'quantity' => 3, 'unit_price' => 20]],
            $manager,
            confirm: true,
        );

        $this->assertSame(SaleStatus::Pending, $sale->status);

        $this->actingAs($admin)->post(route('sales.reject', $sale), [
            'rejection_reason' => 'Wrong quantity.',
        ])->assertRedirect(route('sales.show', $sale));

        $sale->refresh();
        $this->assertSame(SaleStatus::Rejected, $sale->status);
        $this->assertSame('Wrong quantity.', $sale->rejection_reason);
        $this->assertSame('15.000', $this->onHand($location->id, $product->id));

        $sale = app(SaleService::class)->update(
            $sale,
            [
                'location_id' => $location->id,
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Sale->value,
                'confirm' => true,
            ],
            [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 20]],
            $manager,
        );

        $this->assertSame(SaleStatus::Pending, $sale->status);
        $this->assertNull($sale->rejection_reason);
        $this->assertSame('15.000', $this->onHand($location->id, $product->id));
    }

    public function test_admin_sale_posts_immediately_even_when_approval_required(): void
    {
        Setting::putValue('sales_require_approval', true);

        [$admin, , $location, $product] = $this->seedActors(stock: 12, price: 25);

        $sale = app(SaleService::class)->create(
            [
                'location_id' => $location->id,
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Sale->value,
            ],
            [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 25]],
            $admin,
            confirm: true,
        );

        $this->assertSame(SaleStatus::Completed, $sale->status);
        $this->assertSame('11.000', $this->onHand($location->id, $product->id));
    }

    public function test_manager_sale_posts_immediately_when_approval_disabled(): void
    {
        Setting::putValue('sales_require_approval', false);

        [, $manager, $location, $product] = $this->seedActors(stock: 10, price: 18);

        $sale = app(SaleService::class)->create(
            [
                'location_id' => $location->id,
                'sale_date' => now()->toDateString(),
                'transaction_type' => SaleTransactionType::Sale->value,
            ],
            [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 18]],
            $manager,
            confirm: true,
        );

        $this->assertSame(SaleStatus::Completed, $sale->status);
        $this->assertSame('8.000', $this->onHand($location->id, $product->id));
    }

    /**
     * @return array{0:User,1:User,2:Location,3:Product}
     */
    private function seedActors(float $stock, float $price): array
    {
        $admin = User::factory()->create();
        $location = Location::factory()->create();
        $manager = User::factory()->locationManager($location->id)->create();
        $product = Product::factory()->create(['name' => 'Approval Rice']);

        app(PricingService::class)->setLocationPrice($location->id, $product->id, $price, actor: $admin);
        app(StockAdjustmentService::class)->recordOpeningStock($location->id, [
            ['product_id' => $product->id, 'quantity' => $stock],
        ], $admin);

        return [$admin, $manager, $location, $product];
    }

    private function onHand(int $locationId, int $productId): string
    {
        return number_format((float) (LocationInventory::query()
            ->where('location_id', $locationId)
            ->where('product_id', $productId)
            ->value('quantity_on_hand') ?? 0), 3, '.', '');
    }
}
