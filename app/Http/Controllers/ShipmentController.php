<?php

namespace App\Http\Controllers;

use App\Enums\ShipmentStatus;
use App\Http\Requests\Shipment\ConfirmShipmentRequest;
use App\Http\Requests\Shipment\StoreShipmentRequest;
use App\Http\Requests\Shipment\UpdateShipmentRequest;
use App\Models\Driver;
use App\Models\Location;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\Vehicle;
use App\Models\Worker;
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
            ->with(['location', 'driver', 'vehicle'])
            ->withCount('items')
            ->search($request->string('search')->trim()->toString())
            ->status($request->string('status')->toString())
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->driver($request->string('driver_id')->toString())
            ->vehicle($request->string('vehicle_id')->toString())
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
            'drivers' => Driver::query()->orderBy('name')->get(),
            'vehicles' => Vehicle::query()->orderBy('plate_number')->get(),
            'statuses' => ShipmentStatus::cases(),
            'filters' => [
                'search' => $request->string('search')->toString(),
                'status' => $request->string('status')->toString(),
                'location_id' => $request->string('location_id')->toString(),
                'driver_id' => $request->string('driver_id')->toString(),
                'vehicle_id' => $request->string('vehicle_id')->toString(),
                'date_from' => $request->string('date_from')->toString(),
                'date_to' => $request->string('date_to')->toString(),
            ],
            'summary' => [
                'total' => LocationAccess::constrain(Shipment::query(), $request->user())->count(),
                'pending' => LocationAccess::constrain(Shipment::query(), $request->user())->where('status', ShipmentStatus::Pending)->count(),
                'received' => LocationAccess::constrain(Shipment::query(), $request->user())->where('status', ShipmentStatus::Received)->count(),
                'partial' => LocationAccess::constrain(Shipment::query(), $request->user())->where('status', ShipmentStatus::PartiallyReceived)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Shipment::class);

        return view('shipments.create', $this->formData());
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
            );
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['items' => $exception->getMessage()]);
        }

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('status', __('Shipment :ref created. Stock was not increased yet.', ['ref' => $shipment->reference_number]));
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
            'items.product.unit',
            'shipmentWorkers.worker',
            'inventoryTransactions',
        ]);

        if ($request->boolean('modal')) {
            return view('shipments._detail-modal', ['shipment' => $shipment]);
        }

        return view('shipments.show', [
            'shipment' => $shipment,
        ]);
    }

    public function edit(Shipment $shipment): View|RedirectResponse
    {
        $this->authorize('update', $shipment);

        if (! $shipment->status->isEditable() || $shipment->inventoryHasBeenPosted()) {
            return redirect()
                ->route('shipments.show', $shipment)
                ->with('status', __('Only pending shipments that have not been posted to inventory can be edited.'));
        }

        $shipment->load(['items', 'shipmentWorkers']);

        return view('shipments.edit', array_merge($this->formData(), [
            'shipment' => $shipment,
        ]));
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        $payload = $request->payload();

        try {
            $shipment = $this->shipmentService->update(
                $shipment,
                $payload['header'],
                $payload['items'],
                $payload['workers'],
                $request->user(),
            );
        } catch (RuntimeException|InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['items' => $exception->getMessage()]);
        }

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('status', __('Shipment :ref updated.', ['ref' => $shipment->reference_number]));
    }

    public function confirmForm(Shipment $shipment): View|RedirectResponse
    {
        $this->authorize('confirm', $shipment);

        if ($shipment->inventoryHasBeenPosted() || $shipment->status === ShipmentStatus::Cancelled) {
            return redirect()
                ->route('shipments.show', $shipment)
                ->with('status', __('This shipment cannot be confirmed.'));
        }

        $shipment->load(['location', 'items.product.unit', 'driver', 'vehicle']);

        return view('shipments.confirm', [
            'shipment' => $shipment,
        ]);
    }

    public function confirm(ConfirmShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('confirm', $shipment);

        try {
            $shipment = $this->shipmentService->confirmReceiving(
                $shipment,
                $request->user(),
                $request->itemOverrides(),
            );
        } catch (Throwable $exception) {
            return redirect()
                ->route('shipments.show', $shipment)
                ->withErrors(['confirm' => $exception->getMessage()]);
        }

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('status', __('Receiving confirmed for :ref. Inventory updated once.', ['ref' => $shipment->reference_number]));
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
        ]);

        return view('shipments.print', [
            'shipment' => $shipment,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        $user = request()->user();

        return [
            'locations' => LocationAccess::accessibleLocations($user)->where('is_active', true)->values(),
            'drivers' => Driver::query()->active()->orderBy('name')->get(),
            'vehicles' => Vehicle::query()->active()->with('defaultDriver')->orderBy('plate_number')->get(),
            'products' => Product::query()
                ->with('unit')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'workers' => LocationAccess::constrain(Worker::query(), $user)
                ->with('location')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
        ];
    }
}
