<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Product;
use App\Models\StockTransfer;
use App\Services\StockTransferService;
use App\Support\LocationAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class StockTransferController extends Controller
{
    public function __construct(private readonly StockTransferService $transferService)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', StockTransfer::class);

        $user = $request->user();
        $transfers = StockTransfer::query()
            ->with(['fromLocation', 'toLocation', 'creator'])
            ->when(! $user->isSuperAdmin(), function ($query) use ($user) {
                $query->where(function ($q) use ($user) {
                    $q->where('from_location_id', $user->location_id)
                        ->orWhere('to_location_id', $user->location_id);
                });
            })
            ->latest('transfer_date')
            ->latest('id')
            ->paginate(15);

        return view('stock-transfers.index', ['transfers' => $transfers]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', StockTransfer::class);

        return view('stock-transfers.create', [
            'locations' => LocationAccess::accessibleLocations($request->user()),
            'allLocations' => $request->user()->isSuperAdmin()
                ? Location::query()->orderBy('name')->get()
                : Location::query()->orderBy('name')->get(),
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
            'selectedFrom' => LocationAccess::forceLocationId($request->user(), $request->input('from_location_id')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', StockTransfer::class);

        $data = $request->validate([
            'from_location_id' => ['required', 'exists:locations,id', 'different:to_location_id'],
            'to_location_id' => ['required', 'exists:locations,id'],
            'transfer_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
        ]);

        LocationAccess::assertCanAccessOrFailValidation($request->user(), $data['from_location_id']);

        try {
            $transfer = $this->transferService->create($data, $data['items'], $request->user());
        } catch (Throwable $exception) {
            return back()->withInput()->withErrors(['items' => $exception->getMessage()]);
        }

        return redirect()
            ->route('stock-transfers.show', $transfer)
            ->with('status', __(':ref created. Stock removed from source location.', ['ref' => $transfer->reference_number]));
    }

    public function show(Request $request, StockTransfer $stock_transfer): View
    {
        $this->authorize('view', $stock_transfer);
        $stock_transfer->load(['fromLocation', 'toLocation', 'items.product', 'creator', 'inventoryTransactions']);

        if ($request->boolean('modal')) {
            return view('stock-transfers._detail-modal', ['transfer' => $stock_transfer]);
        }

        return view('stock-transfers.show', ['transfer' => $stock_transfer]);
    }

    public function receive(Request $request, StockTransfer $stock_transfer): RedirectResponse
    {
        $this->authorize('receive', $stock_transfer);

        try {
            $transfer = $this->transferService->receive($stock_transfer, $request->user());
        } catch (RuntimeException|Throwable $exception) {
            return back()->withErrors(['receive' => $exception->getMessage()]);
        }

        return redirect()
            ->route('stock-transfers.show', $transfer)
            ->with('status', __(':ref received. Destination inventory updated.', ['ref' => $transfer->reference_number]));
    }
}
