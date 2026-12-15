<?php

namespace App\Http\Controllers;

use App\Enums\SaleStatus;
use App\Enums\SaleTransactionType;
use App\Http\Requests\Sale\RejectSaleRequest;
use App\Http\Requests\Sale\StoreSaleRequest;
use App\Http\Requests\Sale\UpdateSaleRequest;
use App\Models\DailyExpense;
use App\Models\Location;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Services\PricingService;
use App\Services\SaleService;
use App\Support\LocationAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SaleController extends Controller
{
    public function __construct(
        private readonly SaleService $saleService,
        private readonly PricingService $pricingService,
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Sale::class);

        $sales = $this->filteredQuery($request)
            ->with(['location', 'creator'])
            ->withCount('items')
            ->latest('sale_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $completedIds = (clone $this->filteredQuery($request))
            ->where('status', SaleStatus::Completed)
            ->select('id');

        $qtyOut = (float) \App\Models\SaleItem::query()
            ->whereIn('sale_id', $completedIds)
            ->sum('quantity');

        $salesAmount = (float) (clone $this->filteredQuery($request))
            ->where('status', SaleStatus::Completed)
            ->where('transaction_type', SaleTransactionType::Sale)
            ->sum('total_amount');

        $filters = $this->filters($request);
        $expenseQuery = LocationAccess::constrain(DailyExpense::query(), $request->user());
        if ($forced = LocationAccess::forceLocationId($request->user(), $filters['location_id'] ?: null)) {
            $expenseQuery->where('location_id', $forced);
        }
        if ($filters['date_from']) {
            $expenseQuery->whereDate('expense_date', '>=', $filters['date_from']);
        }
        if ($filters['date_to']) {
            $expenseQuery->whereDate('expense_date', '<=', $filters['date_to']);
        }
        if (! $filters['date_from'] && ! $filters['date_to']) {
            $expenseQuery->whereDate('expense_date', now()->toDateString());
        }
        $expensesAmount = (float) $expenseQuery->sum('amount');

        $dailyQuery = (clone $this->filteredQuery($request))
            ->where('status', SaleStatus::Completed)
            ->where('transaction_type', SaleTransactionType::Sale);

        if (! $request->filled('date_from') && ! $request->filled('date_to')) {
            $dailyQuery->whereDate('sale_date', '>=', now()->subDays(13)->toDateString());
        }

        $dailySales = $dailyQuery
            ->selectRaw('sale_date, count(*) as txn_count, sum(total_amount) as amount')
            ->groupBy('sale_date')
            ->orderByDesc('sale_date')
            ->get();

        return view('sales.index', [
            'sales' => $sales,
            'locations' => LocationAccess::accessibleLocations($request->user()),
            'statuses' => SaleStatus::cases(),
            'types' => SaleTransactionType::cases(),
            'filters' => $filters,
            'summary' => [
                'count' => (clone $this->filteredQuery($request))->count(),
                'qty_out' => number_format($qtyOut, 3, '.', ''),
                'completed' => (clone $this->filteredQuery($request))->where('status', SaleStatus::Completed)->count(),
                'sales_amount' => number_format($salesAmount, 2, '.', ''),
                'expenses_amount' => number_format($expensesAmount, 2, '.', ''),
                'sales_net' => number_format($salesAmount - $expensesAmount, 2, '.', ''),
            ],
            'dailySales' => $dailySales,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Sale::class);

        return view('sales.create', $this->formData($request));
    }

    public function store(StoreSaleRequest $request): RedirectResponse
    {
        $this->authorize('create', Sale::class);
        $payload = $request->payload();

        try {
            $sale = $this->saleService->create(
                $payload['header'],
                $payload['items'],
                $request->user(),
                confirm: $payload['confirm'],
            );
        } catch (Throwable $exception) {
            return back()->withInput()->withErrors(['items' => $exception->getMessage()]);
        }

        $message = match ($sale->status) {
            SaleStatus::Completed => __(':ref posted. Inventory reduced.', ['ref' => $sale->reference_number]),
            SaleStatus::Pending => __(':ref submitted for admin approval.', ['ref' => $sale->reference_number]),
            default => __(':ref saved as draft.', ['ref' => $sale->reference_number]),
        };

        return redirect()->route('sales.show', $sale)->with('status', $message);
    }

    public function show(Request $request, Sale $sale): View
    {
        $this->authorize('view', $sale);
        $sale->load(['location', 'creator', 'confirmer', 'canceller', 'rejector', 'workers', 'items.product.unit', 'inventoryTransactions']);

        if ($request->boolean('modal')) {
            return view('sales._detail-modal', ['sale' => $sale]);
        }

        return view('sales.show', ['sale' => $sale]);
    }

    public function edit(Sale $sale): View|RedirectResponse
    {
        $this->authorize('update', $sale);

        if ($sale->status === SaleStatus::Cancelled) {
            return redirect()->route('sales.show', $sale)->withErrors(['edit' => __('Cancelled transactions cannot be edited.')]);
        }

        $sale->load(['items', 'workers']);
        $request = request()->merge(['location_id' => $sale->location_id]);

        return view('sales.edit', array_merge($this->formData($request), [
            'sale' => $sale,
        ]));
    }

    public function update(UpdateSaleRequest $request, Sale $sale): RedirectResponse
    {
        $this->authorize('update', $sale);
        $payload = $request->payload();
        $payload['header']['confirm'] = $payload['confirm'] || $sale->inventoryHasBeenPosted();

        try {
            $sale = $this->saleService->update($sale, $payload['header'], $payload['items'], $request->user());
        } catch (Throwable $exception) {
            return back()->withInput()->withErrors(['items' => $exception->getMessage()]);
        }

        $message = match ($sale->status) {
            SaleStatus::Completed => __(':ref updated.', ['ref' => $sale->reference_number]).($sale->inventoryHasBeenPosted() ? ' '.__('Stock movements were reversed and reposted.') : ''),
            SaleStatus::Pending => __(':ref updated and waiting for admin approval.', ['ref' => $sale->reference_number]),
            default => __(':ref updated.', ['ref' => $sale->reference_number]),
        };

        return redirect()
            ->route('sales.show', $sale)
            ->with('status', $message);
    }

    public function confirm(Request $request, Sale $sale): RedirectResponse
    {
        $this->authorize('confirm', $sale);

        try {
            $sale = $this->saleService->confirm($sale, $request->user());
        } catch (RuntimeException|Throwable $exception) {
            return back()->withErrors(['confirm' => $exception->getMessage()]);
        }

        return redirect()
            ->route('sales.show', $sale)
            ->with('status', __(':ref approved. Inventory reduced.', ['ref' => $sale->reference_number]));
    }

    public function reject(RejectSaleRequest $request, Sale $sale): RedirectResponse
    {
        $this->authorize('reject', $sale);

        try {
            $this->saleService->reject($sale, $request->user(), $request->string('rejection_reason')->toString());
        } catch (RuntimeException|Throwable $exception) {
            return back()->withErrors(['rejection_reason' => $exception->getMessage()]);
        }

        return redirect()
            ->route('sales.show', $sale)
            ->with('status', __(':ref sent back for correction.', ['ref' => $sale->reference_number]));
    }

    public function cancel(Request $request, Sale $sale): RedirectResponse
    {
        $this->authorize('cancel', $sale);

        try {
            $sale = $this->saleService->cancel($sale, $request->user());
        } catch (RuntimeException|Throwable $exception) {
            return back()->withErrors(['cancel' => $exception->getMessage()]);
        }

        return redirect()
            ->route('sales.show', $sale)
            ->with('status', __(':ref cancelled. Stock restored where applicable.', ['ref' => $sale->reference_number]));
    }

    public function print(Sale $sale): View
    {
        $this->authorize('view', $sale);
        $sale->load(['location', 'creator', 'workers', 'items.product.unit']);

        return view('sales.print', ['sale' => $sale, 'mode' => 'print']);
    }

    public function exportPdf(Sale $sale): View
    {
        $this->authorize('view', $sale);
        $sale->load(['location', 'creator', 'workers', 'items.product.unit']);

        return view('sales.print', ['sale' => $sale, 'mode' => 'pdf']);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $filename = 'sales-export-'.now()->format('Ymd-His').'.csv';

        $query = $this->filteredQuery($request)->with(['location', 'items.product'])->latest('sale_date')->latest('id');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, [
                'Reference', 'Date', 'Location', 'Type', 'Status', 'Responsible',
                'Product', 'Unit', 'Quantity', 'Unit Price', 'Line Total', 'Transaction Total', 'Revenue?', 'Notes',
            ]);

            $query->chunk(100, function ($sales) use ($out) {
                foreach ($sales as $sale) {
                    foreach ($sale->items as $item) {
                        fputcsv($out, [
                            $sale->reference_number,
                            $sale->sale_date?->format('Y-m-d'),
                            $sale->location?->name,
                            $sale->transaction_type->label(),
                            $sale->status->label(),
                            $sale->responsible_employee,
                            $item->product?->name,
                            $item->unit_name,
                            $item->quantity,
                            $item->unit_price,
                            $item->line_total,
                            $sale->total_amount,
                            $sale->transaction_type->isRevenue() && $sale->status === SaleStatus::Completed ? 'Yes' : 'No',
                            $sale->notes,
                        ]);
                    }
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function byProduct(Request $request): View
    {
        $from = $request->string('date_from')->toString() ?: now()->startOfMonth()->toDateString();
        $to = $request->string('date_to')->toString() ?: now()->toDateString();

        $forcedLocationId = LocationAccess::forceLocationId(
            $request->user(),
            $request->filled('location_id') ? $request->input('location_id') : null
        );

        $rows = SaleItem::query()
            ->selectRaw('product_id, sum(quantity) as total_qty, sum(line_total) as total_amount')
            ->whereHas('sale', function ($query) use ($from, $to, $forcedLocationId, $request) {
                $query->where('status', SaleStatus::Completed)
                    ->whereDate('sale_date', '>=', $from)
                    ->whereDate('sale_date', '<=', $to)
                    ->when($forcedLocationId, fn ($q) => $q->where('location_id', $forcedLocationId))
                    ->when($request->filled('transaction_type'), fn ($q) => $q->where('transaction_type', $request->input('transaction_type')));
            })
            ->groupBy('product_id')
            ->with('product.unit')
            ->orderByDesc('total_amount')
            ->get();

        return view('sales.by-product', [
            'rows' => $rows,
            'locations' => LocationAccess::accessibleLocations($request->user()),
            'types' => SaleTransactionType::cases(),
            'filters' => [
                'date_from' => $from,
                'date_to' => $to,
                'location_id' => $forcedLocationId ? (string) $forcedLocationId : '',
                'transaction_type' => $request->string('transaction_type')->toString(),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request): array
    {
        $accessible = LocationAccess::accessibleLocations($request->user())->where('is_active', true)->values();
        $requestedLocationId = $request->integer('location_id') ?: null;
        $forcedLocation = LocationAccess::forceLocationId($request->user(), $requestedLocationId);

        // Branch users (or single accessible site) skip the location picker.
        if (! $forcedLocation && $accessible->count() === 1) {
            $forcedLocation = (int) $accessible->first()->id;
        }

        $products = Product::query()->with(['unit', 'brand'])->where('is_active', true)->orderBy('name')->get();
        $priceMap = [];
        $packPriceMap = [];
        $piecePriceMap = [];
        $stockMap = [];

        foreach ($products as $product) {
            if ($forcedLocation) {
                $resolved = $this->pricingService->resolvedSalePrices($forcedLocation, $product->id);
                $priceMap[$product->id] = $resolved['base'];
                $packPriceMap[$product->id] = $resolved['pack'];
                $piecePriceMap[$product->id] = $resolved['piece'];
                $stockMap[$product->id] = \App\Models\LocationInventory::query()
                    ->where('location_id', $forcedLocation)
                    ->where('product_id', $product->id)
                    ->value('quantity_on_hand') ?? '0';
            } else {
                if ((float) $product->default_selling_price > 0) {
                    $priceMap[$product->id] = number_format((float) $product->default_selling_price, 2, '.', '');
                }
                $packPriceMap[$product->id] = $product->resolvedPackSellingPrice();
                $piecePriceMap[$product->id] = $product->resolvedPieceSellingPrice();
            }
        }

        $workers = $forcedLocation
            ? \App\Models\Worker::query()
                ->where('location_id', $forcedLocation)
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
            : collect();

        return [
            'locations' => $accessible,
            'products' => $products,
            'workers' => $workers,
            'types' => SaleTransactionType::cases(),
            'selectedLocationId' => $forcedLocation,
            'selectedType' => $request->string('transaction_type')->toString() ?: SaleTransactionType::Sale->value,
            'selectedDate' => $request->string('sale_date')->toString() ?: now()->toDateString(),
            'priceMap' => $priceMap,
            'packPriceMap' => $packPriceMap,
            'piecePriceMap' => $piecePriceMap,
            'stockMap' => $stockMap,
            'measureMap' => \App\Support\QuantityMeasure::frontendMap(),
            'salesRequireApproval' => Setting::salesRequireApproval(),
            'actorMustAwaitApproval' => $this->saleService->mustAwaitApproval($request->user()),
        ];
    }

    private function filteredQuery(Request $request)
    {
        $locationId = LocationAccess::forceLocationId(
            $request->user(),
            $request->filled('location_id') ? $request->input('location_id') : null,
        );

        return LocationAccess::constrain(Sale::query(), $request->user())
            ->search($request->string('search')->trim()->toString())
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->status($request->string('status')->toString())
            ->transactionType($request->string('transaction_type')->toString())
            ->dateBetween(
                $request->string('date_from')->toString() ?: null,
                $request->string('date_to')->toString() ?: null,
            );
    }

    /**
     * @return array<string, string>
     */
    private function filters(Request $request): array
    {
        return [
            'search' => $request->string('search')->toString(),
            'location_id' => $request->string('location_id')->toString(),
            'status' => $request->string('status')->toString(),
            'transaction_type' => $request->string('transaction_type')->toString(),
            'date_from' => $request->string('date_from')->toString(),
            'date_to' => $request->string('date_to')->toString(),
        ];
    }
}
