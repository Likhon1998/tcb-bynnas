<?php

namespace App\Http\Controllers;

use App\Enums\ShipmentStatus;
use App\Http\Requests\Shipment\ConfirmShipmentRequest;
use App\Http\Requests\Shipment\RejectShipmentRequest;
use App\Http\Requests\Shipment\StoreShipmentPhotoRequest;
use App\Http\Requests\Shipment\StoreShipmentRequest;
use App\Http\Requests\Shipment\UpdateShipmentRequest;
use App\Models\Location;
use App\Models\LocationInventory;
use App\Models\Product;
use App\Models\Shipment;
use App\Services\ShipmentService;
use App\Support\LocationAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class ShipmentController extends Controller
{
    public function __construct(private readonly ShipmentService $shipmentService)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Shipment::class);

        $locationId = LocationAccess::forceLocationId(
            $request->user(),
            $request->filled('location_id') ? $request->input('location_id') : null,
        );

        $shipments = LocationAccess::constrain(Shipment::query(), $request->user())
            ->with(['location'])
            ->withCount(['items', 'photos'])
            ->search($request->string('search')->trim()->toString())
            ->status($request->string('status')->toString())
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->dateBetween(
                $request->string('date_from')->toString() ?: null,
                $request->string('date_to')->toString() ?: null,
            )
            ->latest('shipment_date')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('shipments.index', [
            'shipments' => $shipments,
            'locations' => LocationAccess::accessibleLocations($request->user()),
            'statuses' => ShipmentStatus::cases(),
            'filters' => [
                'search' => $request->string('search')->toString(),
                'status' => $request->string('status')->toString(),
                'location_id' => $request->string('location_id')->toString(),
                'date_from' => $request->string('date_from')->toString(),
                'date_to' => $request->string('date_to')->toString(),
            ],
            'summary' => [
                'total' => LocationAccess::constrain(Shipment::query(), $request->user())->count(),
                'pending' => LocationAccess::constrain(Shipment::query(), $request->user())->where('status', ShipmentStatus::Pending)->count(),
                'rejected' => LocationAccess::constrain(Shipment::query(), $request->user())->where('status', ShipmentStatus::Rejected)->count(),
                'received' => LocationAccess::constrain(Shipment::query(), $request->user())->where('status', ShipmentStatus::Received)->count(),
                'partial' => LocationAccess::constrain(Shipment::query(), $request->user())->where('status', ShipmentStatus::PartiallyReceived)->count(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Shipment::class);

        $prefillLocationId = LocationAccess::forceLocationId(
            $request->user(),
            $request->filled('location_id') ? $request->input('location_id') : null,
        );

        return view('shipments.create', array_merge($this->formData(), [
            'prefillLocationId' => $prefillLocationId,
        ]));
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        $this->authorize('create', Shipment::class);
        $payload = $request->payload();

        try {
            $shipment = $this->shipmentService->create(
                $payload['header'],
                $payload['items'],
                $payload['workers'],
                $request->user(),
                $payload['expenses'],
                false,
                array_values(array_filter((array) $request->file('chalan_photos', []))),
            );
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['items' => $exception->getMessage()]);
        }

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('status', __('Shipment :ref saved. Stock stays unchanged until admin approval.', ['ref' => $shipment->reference_number]));
    }

    public function show(Request $request, Shipment $shipment): View
    {
        $this->authorize('view', $shipment);
        $shipment->load([
            'location',
            'driver',
            'vehicle',
            'creator',
            'confirmer',
            'rejector',
            'items.product.unit',
            'shipmentWorkers.worker',
            'expenses',
            'photos',
            'inventoryTransactions',
        ]);

        $liveStock = $this->liveStockMap($shipment);

        if ($request->boolean('modal')) {
            return view('shipments._detail-modal', [
                'shipment' => $shipment,
                'liveStock' => $liveStock,
            ]);
        }

        return view('shipments.show', [
            'shipment' => $shipment,
            'liveStock' => $liveStock,
        ]);
    }

    public function edit(Shipment $shipment): View|RedirectResponse
    {
        $this->authorize('update', $shipment);

        if (! $shipment->canBeCorrected()) {
            return redirect()
                ->route('shipments.show', $shipment)
                ->with('status', __('Only chalans waiting for approval can be edited.'));
        }

        $shipment->load(['items', 'shipmentWorkers', 'expenses', 'photos']);

        return view('shipments.edit', array_merge($this->formData(), [
            'shipment' => $shipment,
        ]));
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('update', $shipment);

        $payload = $request->payload();

        try {
            $shipment = $this->shipmentService->update(
                $shipment,
                $payload['header'],
                $payload['items'],
                $payload['workers'],
                $request->user(),
                $payload['expenses'],
                array_values(array_filter((array) $request->file('chalan_photos', []))),
            );
        } catch (RuntimeException|InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['shipment' => $exception->getMessage()]);
        }

        $message = $shipment->awaitsApproval()
            ? __('Shipment :ref updated. Stock stays unchanged until admin approval.', ['ref' => $shipment->reference_number])
            : __('Shipment :ref updated.', ['ref' => $shipment->reference_number]);

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('status', $message);
    }

    public function confirmForm(Shipment $shipment): View|RedirectResponse
    {
        $this->authorize('confirm', $shipment);

        if (! $shipment->awaitsApproval()) {
            return redirect()
                ->route('shipments.show', $shipment)
                ->with('status', __('This chalan is not waiting for approval.'));
        }

        $shipment->load(['location', 'items.product.unit', 'driver', 'vehicle', 'photos', 'creator']);

        return view('shipments.confirm', [
            'shipment' => $shipment,
            'liveStock' => $this->liveStockMap($shipment),
        ]);
    }

    public function confirm(ConfirmShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('confirm', $shipment);

        if (! $shipment->awaitsApproval()) {
            return redirect()
                ->route('shipments.show', $shipment)
                ->withErrors(['confirm' => __('This chalan is not waiting for approval.')]);
        }

        try {
            $shipment = $this->shipmentService->confirmReceiving(
                $shipment,
                $request->user(),
                $request->itemOverrides(),
            );
        } catch (Throwable $exception) {
            return redirect()
                ->route('shipments.confirm', $shipment)
                ->withInput()
                ->withErrors(['confirm' => $exception->getMessage()]);
        }

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('status', __('Chalan :ref approved. Inventory updated once.', ['ref' => $shipment->reference_number]));
    }

    public function reject(RejectShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('reject', $shipment);

        try {
            $this->shipmentService->reject($shipment, $request->user(), $request->string('rejection_reason')->toString());
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('shipments.confirm', $shipment)
                ->withInput()
                ->withErrors(['rejection_reason' => $exception->getMessage()]);
        }

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('status', __('Chalan :ref sent back. Stock was not changed.', ['ref' => $shipment->reference_number]));
    }

    public function cancel(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('cancel', $shipment);

        try {
            $this->shipmentService->cancel($shipment, $request->user());
        } catch (RuntimeException $exception) {
            return back()->withErrors(['cancel' => $exception->getMessage()]);
        }

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('status', __('Shipment :ref cancelled.', ['ref' => $shipment->reference_number]));
    }

    public function print(Shipment $shipment): View
    {
        $this->authorize('view', $shipment);
        $shipment->load([
            'location',
            'driver',
            'vehicle',
            'creator',
            'confirmer',
            'items.product.unit',
            'shipmentWorkers',
            'expenses',
            'photos',
        ]);

        return view('shipments.print', [
            'shipment' => $shipment,
        ]);
    }

    public function storePhotos(StoreShipmentPhotoRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('view', $shipment);

        $this->shipmentService->addChalanPhotos(
            $shipment,
            array_values(array_filter((array) $request->file('chalan_photos', []))),
            $request->user(),
        );

        $returnToConfirm = $request->input('from') === 'confirm'
            && $request->user()?->can('confirm', $shipment)
            && $shipment->fresh()->awaitsApproval();

        return redirect()
            ->route($returnToConfirm ? 'shipments.confirm' : 'shipments.show', $shipment)
            ->with('status', __('Chalan photo saved.'));
    }

    /**
     * @return array<int, string>
     */
    private function liveStockMap(Shipment $shipment): array
    {
        $productIds = $shipment->items->pluck('product_id')->filter()->unique()->values();

        if ($productIds->isEmpty()) {
            return [];
        }

        $quantities = LocationInventory::query()
            ->where('location_id', $shipment->location_id)
            ->whereIn('product_id', $productIds)
            ->pluck('quantity_on_hand', 'product_id');

        $live = [];

        foreach ($productIds as $productId) {
            $live[(int) $productId] = number_format((float) ($quantities[$productId] ?? 0), 3, '.', '');
        }

        return $live;
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        $user = request()->user();

        return [
            'locations' => LocationAccess::accessibleLocations($user)->where('is_active', true)->values(),
            'products' => Product::query()
                ->with('unit')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
        ];
    }
}
