<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\ReportType;
use App\Enums\SaleTransactionType;
use App\Enums\WorkType;
use App\Models\Location;
use App\Models\Product;
use App\Models\User;
use App\Models\Worker;
use App\Models\WorkerAttendance;
use App\Services\DailySummaryService;
use App\Services\DashboardService;
use App\Services\PricingService;
use App\Services\ReportService;
use App\Services\SaleService;
use App\Services\StockAdjustmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_uses_live_stock_and_sales_without_hardcoded_totals(): void
    {
        [$user, $locations, $product] = $this->seedOps(stock: 40, price: 20, saleQty: 5);

        $dashboard = app(DashboardService::class)->build();

        $this->assertSame(5, $dashboard['cards']['total_locations']);
        $this->assertSame(1, $dashboard['cards']['total_products']);
        $this->assertSame('175.000', $dashboard['cards']['total_available_stock']); // 5 locations * (40-5)
        $this->assertSame('500.00', $dashboard['cards']['todays_sales']); // 5 locations * 5 qty * 20
        $this->assertSame('25.000', $dashboard['cards']['todays_sold_quantity']);
        $this->assertCount(5, $dashboard['locations']);
        $this->assertNotEmpty($dashboard['charts']['sales_trend']['labels']);
        $this->assertSame(5, count($dashboard['charts']['location_sales']['labels']));
        $this->assertGreaterThan(0, array_sum($dashboard['charts']['sales_trend']['datasets'][0]['data']));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(__('Sales overview'))
            ->assertSee($locations[0]->name)
            ->assertSee(__('Locations'));
    }

    public function test_dashboard_can_switch_to_a_past_date(): void
    {
        [$user] = $this->seedOps(stock: 40, price: 20, saleQty: 5);
        $yesterday = now()->subDay()->toDateString();

        $this->actingAs($user)
            ->get(route('dashboard', ['date' => $yesterday]))
            ->assertOk()
            ->assertSee('value="'.$yesterday.'"', false)
            ->assertSee(__('Selected day'));

        $this->assertSame('0.00', (string) app(DashboardService::class)->build($user, $yesterday)['cards']['todays_sales']);

        $this->actingAs($user)
            ->get(route('dashboard', ['date' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors('date');
    }

    public function test_daily_summary_aggregates_all_locations_for_selected_date(): void
    {
        [$user, $locations, $product] = $this->seedOps(stock: 30, price: 10, saleQty: 2);

        WorkerAttendance::query()->create([
            'worker_id' => Worker::factory()->create(['location_id' => $locations[0]->id])->id,
            'location_id' => $locations[0]->id,
            'attendance_date' => now()->toDateString(),
            'shift_code' => 'A',
            'status' => AttendanceStatus::Present,
            'work_type' => WorkType::SalesOperations,
            'working_hours' => 8,
            'wage_amount' => 500,
            'recorded_by' => $user->id,
        ]);

        $summary = app(DailySummaryService::class)->forDate(now()->toDateString());

        $this->assertSame(5, count($summary['sales_by_location']));
        $this->assertSame('100.00', $summary['totals']['sales_amount']); // 5 locations * 2 * 10
        $this->assertSame('10.000', $summary['totals']['quantity_sold']);
        $this->assertGreaterThanOrEqual(1, $summary['totals']['active_workers']);
        $this->assertSame(5, $summary['remaining_inventory']->count());

        $this->actingAs($user)
            ->get(route('daily-summary.index', ['date' => now()->toDateString()]))
            ->assertOk()
            ->assertSee(__('Daily Business Summary'))
            ->assertSee(__('Location-wise sales'));

        $this->actingAs($user)
            ->get(route('daily-summary.export.excel', ['date' => now()->toDateString()]))
            ->assertOk();
    }

    public function test_shipment_report_counts_received_quantity_only_after_approval(): void
    {
        $user = User::factory()->create();
        $location = Location::factory()->create();
        $shipment = \App\Models\Shipment::query()->create([
            'location_id' => $location->id,
            'shipment_date' => now()->toDateString(),
            'status' => \App\Enums\ShipmentStatus::Pending,
            'created_by' => $user->id,
            'total_quantity' => 40,
            'total_cost' => 0,
        ]);
        $shipment->items()->create([
            'product_id' => Product::factory()->create()->id,
            'expected_quantity' => 40,
            'received_quantity' => 40,
            'quantity' => 40,
            'unit_cost' => 0,
            'line_total' => 0,
        ]);

        $report = app(ReportService::class)->build(ReportType::DailyShipments, [
            'period' => 'today',
        ]);

        $this->assertSame('0.000', $report['summary']['received_quantity']);
        $this->assertSame('0.000', $report['rows'][0][7]);
    }

    public function test_reports_support_filters_and_exports_with_real_aggregates(): void
    {
        [$user, $locations, $product] = $this->seedOps(stock: 25, price: 15, saleQty: 3);

        $reportService = app(ReportService::class);

        $comparison = $reportService->build(ReportType::LocationComparison, [
            'period' => 'today',
        ]);

        $this->assertCount(5, $comparison['rows']);
        $this->assertSame('225.00', $comparison['summary']['total_sales']); // 5 * 3 * 15

        $sales = $reportService->build(ReportType::DailySales, [
            'period' => 'today',
            'location_id' => $locations[0]->id,
            'product_id' => $product->id,
        ]);

        $this->assertNotEmpty($sales['rows']);
        $this->assertSame('45.00', $sales['summary']['sales_amount']);

        $inventory = $reportService->build(ReportType::LocationInventory, [
            'location_id' => $locations[0]->id,
        ]);
        $this->assertSame('22.000', $inventory['summary']['total_on_hand']); // 25 - 3

        $this->actingAs($user)->get(route('reports.index'))->assertOk()->assertViewIs('reports.index');
        $this->actingAs($user)
            ->get(route('reports.show', ReportType::LocationComparison->value))
            ->assertOk()
            ->assertViewIs('reports.show');
        $this->actingAs($user)
            ->get(route('reports.export.excel', [
                ReportType::DailySales->value,
                'period' => 'today',
            ]))
            ->assertOk();
        $this->actingAs($user)
            ->get(route('reports.print', ReportType::ProductWise->value))
            ->assertOk()
            ->assertViewIs('reports.print');
        $this->actingAs($user)
            ->get(route('reports.export.pdf', [
                ReportType::DailySales->value,
                'period' => 'today',
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    /**
     * @return array{0:User,1:\Illuminate\Support\Collection<int,Location>,2:Product}
     */
    private function seedOps(float $stock, float $price, float $saleQty): array
    {
        $user = User::factory()->create();
        $locations = Location::factory()->count(5)->create(['is_active' => true]);
        $product = Product::factory()->create(['name' => 'Rice', 'is_active' => true, 'reorder_level' => 5]);
        $pricing = app(PricingService::class);
        $stockService = app(StockAdjustmentService::class);
        $sales = app(SaleService::class);

        foreach ($locations as $location) {
            $pricing->setLocationPrice($location->id, $product->id, $price, actor: $user);
            $stockService->recordOpeningStock($location->id, [
                ['product_id' => $product->id, 'quantity' => $stock],
            ], $user);

            $sales->create(
                [
                    'location_id' => $location->id,
                    'sale_date' => now()->toDateString(),
                    'transaction_type' => SaleTransactionType::Sale->value,
                    'responsible_employee' => 'Cashier',
                ],
                [['product_id' => $product->id, 'quantity' => $saleQty]],
                $user,
                confirm: true,
            );
        }

        return [$user, $locations, $product];
    }
}
