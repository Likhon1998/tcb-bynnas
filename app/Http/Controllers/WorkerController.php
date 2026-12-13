<?php

namespace App\Http\Controllers;

use App\Http\Requests\Worker\StoreWorkerRequest;
use App\Http\Requests\Worker\UpdateWorkerRequest;
use App\Models\Worker;
use App\Services\ActivityLogger;
use App\Support\LocationAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkerController extends Controller
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    public function index(Request $request): View
    {
        $locationId = LocationAccess::forceLocationId(
            $request->user(),
            $request->string('location_id')->toString() ?: null,
        );

        $workers = LocationAccess::constrain(Worker::query(), $request->user())
            ->with('location')
            ->withCount(['attendances', 'shipments'])
            ->search($request->string('search')->trim()->toString())
            ->status($request->string('status')->toString())
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $workers->getCollection()->each(function (Worker $worker) {
            $worker->shipments_count = $worker->participationQuery()->distinct()->count('shipment_id');
        });

        return view('workers.index', [
            'workers' => $workers,
            'locations' => LocationAccess::accessibleLocations($request->user()),
            'filters' => [
                'search' => $request->string('search')->toString(),
                'status' => $request->string('status')->toString(),
                'location_id' => $request->string('location_id')->toString(),
            ],
            'summary' => [
                'total' => LocationAccess::constrain(Worker::query(), $request->user())->count(),
                'active' => LocationAccess::constrain(Worker::query(), $request->user())->where('is_active', true)->count(),
                'inactive' => LocationAccess::constrain(Worker::query(), $request->user())->where('is_active', false)->count(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        return view('workers.create', [
            'locations' => LocationAccess::accessibleLocations($request->user())
                ->filter(fn ($l) => $l->is_active)
                ->values(),
        ]);
    }

    public function store(StoreWorkerRequest $request): RedirectResponse
    {
        $worker = Worker::query()->create($request->validated());

        $this->activityLogger->log(
            action: 'worker.created',
            description: "Created worker {$worker->name}",
            subject: $worker,
            user: $request->user(),
            locationId: $worker->location_id,
            request: $request,
        );

        return redirect()
            ->route('workers.show', $worker)
            ->with('status', __('Worker created successfully.'));
    }

    public function show(Request $request, Worker $worker): View
    {
        LocationAccess::assertCanAccess($request->user(), $worker->location_id);

        $worker->load('location')->loadCount(['attendances', 'shipments']);
        $worker->shipments_count = $worker->participationQuery()->distinct()->count('shipment_id');

        if ($request->boolean('modal')) {
            return view('workers._detail-modal', [
                'worker' => $worker,
                'attendances' => $worker->attendances()
                    ->with('location')
                    ->latest('attendance_date')
                    ->limit(8)
                    ->get(),
                'shipments' => $this->participationRows($worker, 8),
            ]);
        }

        $attendances = $worker->attendances()
            ->with('location')
            ->latest('attendance_date')
            ->paginate(15, ['*'], 'attendance_page');

        $shipments = $worker->participationQuery()
            ->with(['shipment.location'])
            ->latest('id')
            ->paginate(10, ['*'], 'shipment_page');

        $shipments->setCollection(
            $shipments->getCollection()
                ->map(fn ($row) => $this->participationShipment($row))
                ->filter()
                ->values()
        );

        return view('workers.show', [
            'worker' => $worker,
            'attendances' => $attendances,
            'shipments' => $shipments,
        ]);
    }

    public function edit(Request $request, Worker $worker): View
    {
        LocationAccess::assertCanAccess($request->user(), $worker->location_id);

        return view('workers.edit', [
            'worker' => $worker,
            'locations' => LocationAccess::accessibleLocations($request->user()),
        ]);
    }

    public function update(UpdateWorkerRequest $request, Worker $worker): RedirectResponse
    {
        LocationAccess::assertCanAccess($request->user(), $worker->location_id);

        $worker->update($request->validated());

        $this->activityLogger->log(
            action: 'worker.updated',
            description: "Updated worker {$worker->name}",
            subject: $worker,
            user: $request->user(),
            locationId: $worker->location_id,
            request: $request,
        );

        return redirect()
            ->route('workers.show', $worker)
            ->with('status', __('Worker updated successfully.'));
    }

    public function destroy(Request $request, Worker $worker): RedirectResponse
    {
        LocationAccess::assertCanAccess($request->user(), $worker->location_id);

        if ($worker->attendances()->exists() || $worker->participationQuery()->exists()) {
            $worker->update(['is_active' => false]);

            $this->activityLogger->log(
                action: 'worker.deactivated',
                description: "Deactivated worker {$worker->name} (history preserved)",
                subject: $worker,
                user: $request->user(),
                locationId: $worker->location_id,
                request: $request,
            );

            return redirect()
                ->route('workers.index')
                ->with('status', __('Worker has attendance/shipment history and was deactivated instead of deleted.'));
        }

        $worker->delete();

        $this->activityLogger->log(
            action: 'worker.deleted',
            description: "Soft-deleted worker {$worker->name}",
            subject: $worker,
            user: $request->user(),
            locationId: $worker->location_id,
            request: $request,
        );

        return redirect()
            ->route('workers.index')
            ->with('status', __('Worker deleted.'));
    }

    public function toggleStatus(Request $request, Worker $worker): RedirectResponse
    {
        LocationAccess::assertCanAccess($request->user(), $worker->location_id);

        $worker->update(['is_active' => ! $worker->is_active]);
        $state = $worker->is_active ? 'activated' : 'deactivated';

        $this->activityLogger->log(
            action: 'worker.status_toggled',
            description: "Worker {$worker->name} was {$state}",
            subject: $worker,
            user: $request->user(),
            locationId: $worker->location_id,
            request: $request,
        );

        return back()->with('status', __('Worker :state successfully.', ['state' => __($state)]));
    }

    private function participationRows(Worker $worker, int $limit)
    {
        return $worker->participationQuery()
            ->with(['shipment.location'])
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => $this->participationShipment($row))
            ->filter()
            ->values();
    }

    private function participationShipment(mixed $row): ?\App\Models\Shipment
    {
        $shipment = $row->shipment;

        if (! $shipment) {
            return null;
        }

        $shipment->participation_role = $row->role;

        return $shipment;
    }
}
