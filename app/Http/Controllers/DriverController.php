<?php

namespace App\Http\Controllers;

use App\Http\Requests\Driver\StoreDriverRequest;
use App\Http\Requests\Driver\UpdateDriverRequest;
use App\Models\Driver;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DriverController extends Controller
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    public function index(Request $request): View
    {
        $drivers = Driver::query()
            ->withCount(['shipments', 'defaultVehicles'])
            ->search($request->string('search')->trim()->toString())
            ->status($request->string('status')->toString())
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $drivers->getCollection()->each(function (Driver $driver) {
            $driver->shipments_count = $driver->shipmentHistoryQuery()->count();
        });

        return view('drivers.index', [
            'drivers' => $drivers,
            'filters' => [
                'search' => $request->string('search')->toString(),
                'status' => $request->string('status')->toString(),
            ],
            'summary' => [
                'total' => Driver::query()->count(),
                'active' => Driver::query()->where('is_active', true)->count(),
                'inactive' => Driver::query()->where('is_active', false)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('drivers.create');
    }

    public function store(StoreDriverRequest $request): RedirectResponse
    {
        $driver = Driver::query()->create($request->validated());

        $this->activityLogger->log(
            action: 'driver.created',
            description: "Created driver {$driver->name}",
            subject: $driver,
            user: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('drivers.show', $driver)
            ->with('status', __('Driver created successfully.'));
    }

    public function show(Request $request, Driver $driver): View
    {
        $driver->loadCount(['shipments', 'defaultVehicles', 'stockTransfers']);
        $driver->shipments_count = $driver->shipmentHistoryQuery()->count();

        $shipmentsQuery = $driver->shipmentHistoryQuery()
            ->with(['location', 'vehicle'])
            ->latest('shipment_date');

        if ($request->boolean('modal')) {
            return view('drivers._detail-modal', [
                'driver' => $driver,
                'shipments' => $shipmentsQuery->limit(8)->get(),
            ]);
        }

        return view('drivers.show', [
            'driver' => $driver,
            'shipments' => $shipmentsQuery->paginate(10),
            'defaultVehicles' => $driver->defaultVehicles()->latest()->get(),
        ]);
    }

    public function edit(Driver $driver): View
    {
        return view('drivers.edit', ['driver' => $driver]);
    }

    public function update(UpdateDriverRequest $request, Driver $driver): RedirectResponse
    {
        $driver->update($request->validated());

        $this->activityLogger->log(
            action: 'driver.updated',
            description: "Updated driver {$driver->name}",
            subject: $driver,
            user: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('drivers.show', $driver)
            ->with('status', __('Driver updated successfully.'));
    }

    public function destroy(Request $request, Driver $driver): RedirectResponse
    {
        if ($driver->shipmentHistoryQuery()->exists()) {
            $driver->update(['is_active' => false]);

            return redirect()
                ->route('drivers.index')
                ->with('status', __('Driver has shipment history, so it was deactivated instead of deleted.'));
        }

        $driver->delete();

        $this->activityLogger->log(
            action: 'driver.deleted',
            description: "Deleted driver {$driver->name}",
            subject: $driver,
            user: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('drivers.index')
            ->with('status', __('Driver deleted successfully.'));
    }

    public function toggleStatus(Request $request, Driver $driver): RedirectResponse
    {
        $driver->update(['is_active' => ! $driver->is_active]);
        $state = $driver->is_active ? 'activated' : 'deactivated';

        $this->activityLogger->log(
            action: 'driver.status_toggled',
            description: "Driver {$driver->name} was {$state}",
            subject: $driver,
            user: $request->user(),
            request: $request,
        );

        return back()->with('status', __('Driver :state successfully.', ['state' => __($state)]));
    }
}
