<?php

namespace App\Http\Controllers;

use App\Http\Requests\Location\StoreLocationRequest;
use App\Http\Requests\Location\UpdateLocationRequest;
use App\Models\Location;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    public function index(Request $request): View
    {
        $locations = Location::query()
            ->withCount(['workers', 'inventories', 'shipments', 'sales', 'users'])
            ->search($request->string('search')->trim()->toString())
            ->status($request->string('status')->toString())
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('locations.index', [
            'locations' => $locations,
            'filters' => [
                'search' => $request->string('search')->toString(),
                'status' => $request->string('status')->toString(),
            ],
            'summary' => [
                'total' => Location::query()->count(),
                'active' => Location::query()->where('is_active', true)->count(),
                'inactive' => Location::query()->where('is_active', false)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('locations.create');
    }

    public function store(StoreLocationRequest $request): RedirectResponse|JsonResponse
    {
        $location = Location::query()->create($request->locationAttributes());

        $this->activityLogger->log(
            action: 'location.created',
            description: "Created location {$location->name}",
            subject: $location,
            user: $request->user(),
            locationId: $location->id,
            properties: $location->only(['name', 'code', 'is_active']),
            request: $request,
        );

        $wantsJson = $request->expectsJson()
            || $request->wantsJson()
            || $request->ajax()
            || $request->boolean('_wants_json');

        if ($wantsJson) {
            return response()->json([
                'message' => __('Location created successfully.'),
                'location' => [
                    'id' => $location->id,
                    'name' => $location->name,
                    'code' => $location->code,
                ],
            ], 201);
        }

        return redirect()
            ->route('locations.show', $location)
            ->with('status', __('Location created successfully.'));
    }

    public function show(Request $request, Location $location): View
    {
        $location->loadCount([
            'workers',
            'inventories',
            'productPrices',
            'shipments',
            'sales',
            'stockAdjustments',
            'attendances',
            'users',
        ]);

        $location->load(['users.role']);

        $workers = $location->workers()
            ->latest()
            ->limit(8)
            ->get();

        if ($request->boolean('modal')) {
            return view('locations._detail-modal', [
                'location' => $location,
                'workers' => $workers,
            ]);
        }

        $recentShipments = $location->shipments()
            ->latest('shipment_date')
            ->limit(5)
            ->get();

        $recentSales = $location->sales()
            ->latest('sale_date')
            ->limit(5)
            ->get();

        return view('locations.show', [
            'location' => $location,
            'recentShipments' => $recentShipments,
            'recentSales' => $recentSales,
            'workers' => $workers,
        ]);
    }

    public function edit(Location $location): View
    {
        return view('locations.edit', [
            'location' => $location,
        ]);
    }

    public function update(UpdateLocationRequest $request, Location $location): RedirectResponse
    {
        $location->update($request->locationAttributes());

        $this->activityLogger->log(
            action: 'location.updated',
            description: "Updated location {$location->name}",
            subject: $location,
            user: $request->user(),
            locationId: $location->id,
            properties: $location->only(['name', 'code', 'is_active']),
            request: $request,
        );

        return redirect()
            ->route('locations.show', $location)
            ->with('status', __('Location updated successfully.'));
    }

    public function toggleStatus(Request $request, Location $location): RedirectResponse
    {
        $location->update([
            'is_active' => ! $location->is_active,
        ]);

        $state = $location->is_active ? 'activated' : 'deactivated';

        $this->activityLogger->log(
            action: 'location.status_toggled',
            description: "Location {$location->name} was {$state}",
            subject: $location,
            user: $request->user(),
            locationId: $location->id,
            properties: ['is_active' => $location->is_active],
            request: $request,
        );

        return back()->with('status', __('Location :state successfully.', ['state' => __($state)]));
    }

}
