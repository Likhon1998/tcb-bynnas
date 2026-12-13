<?php

namespace App\Http\Controllers;

use App\Http\Requests\Vehicle\StoreVehicleRequest;
use App\Http\Requests\Vehicle\UpdateVehicleRequest;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    public function index(Request $request): View
    {
        $vehicles = Vehicle::query()
            ->with('defaultDriver')
            ->withCount('shipments')
            ->search($request->string('search')->trim()->toString())
            ->status($request->string('status')->toString())
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $vehicles->getCollection()->each(function (Vehicle $vehicle) {
            $vehicle->shipments_count = $vehicle->shipmentHistoryQuery()->count();
        });

        return view('vehicles.index', [
            'vehicles' => $vehicles,
            'filters' => [
                'search' => $request->string('search')->toString(),
                'status' => $request->string('status')->toString(),
            ],
            'summary' => [
                'total' => Vehicle::query()->count(),
                'active' => Vehicle::query()->where('is_active', true)->count(),
                'inactive' => Vehicle::query()->where('is_active', false)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('vehicles.create', [
            'drivers' => Driver::query()->active()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreVehicleRequest $request): RedirectResponse
    {
        $vehicle = Vehicle::query()->create($request->validated());

        $this->activityLogger->log(
            action: 'vehicle.created',
            description: "Created vehicle {$vehicle->plate_number}",
            subject: $vehicle,
            user: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('vehicles.show', $vehicle)
            ->with('status', __('Vehicle created successfully.'));
    }

    public function show(Request $request, Vehicle $vehicle): View
    {
        $vehicle->load('defaultDriver')->loadCount(['shipments', 'stockTransfers']);
        $vehicle->shipments_count = $vehicle->shipmentHistoryQuery()->count();

        $shipmentsQuery = $vehicle->shipmentHistoryQuery()
            ->with(['location', 'driver'])
            ->latest('shipment_date');

        if ($request->boolean('modal')) {
            return view('vehicles._detail-modal', [
                'vehicle' => $vehicle,
                'shipments' => $shipmentsQuery->limit(8)->get(),
            ]);
        }

        return view('vehicles.show', [
            'vehicle' => $vehicle,
            'shipments' => $shipmentsQuery->paginate(10),
        ]);
    }

    public function edit(Vehicle $vehicle): View
    {
        return view('vehicles.edit', [
            'vehicle' => $vehicle,
            'drivers' => Driver::query()->active()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateVehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $vehicle->update($request->validated());

        $this->activityLogger->log(
            action: 'vehicle.updated',
            description: "Updated vehicle {$vehicle->plate_number}",
            subject: $vehicle,
            user: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('vehicles.show', $vehicle)
            ->with('status', __('Vehicle updated successfully.'));
    }

    public function destroy(Request $request, Vehicle $vehicle): RedirectResponse
    {
        if ($vehicle->shipmentHistoryQuery()->exists()) {
            $vehicle->update(['is_active' => false]);

            return redirect()
                ->route('vehicles.index')
                ->with('status', __('Vehicle has shipment history, so it was deactivated instead of deleted.'));
        }

        $vehicle->delete();

        $this->activityLogger->log(
            action: 'vehicle.deleted',
            description: "Deleted vehicle {$vehicle->plate_number}",
            subject: $vehicle,
            user: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('vehicles.index')
            ->with('status', __('Vehicle deleted successfully.'));
    }

    public function toggleStatus(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $vehicle->update(['is_active' => ! $vehicle->is_active]);
        $state = $vehicle->is_active ? 'activated' : 'deactivated';

        $this->activityLogger->log(
            action: 'vehicle.status_toggled',
            description: "Vehicle {$vehicle->plate_number} was {$state}",
            subject: $vehicle,
            user: $request->user(),
            request: $request,
        );

        return back()->with('status', __('Vehicle :state successfully.', ['state' => __($state)]));
    }
}
