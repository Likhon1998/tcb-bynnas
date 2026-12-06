<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Location;
use App\Support\LocationAccess;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $logs = ActivityLog::query()
            ->with(['user', 'location'])
            ->when(! $user->isSuperAdmin(), fn ($q) => LocationAccess::constrain($q, $user))
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->input('action')))
            ->when($request->filled('module'), fn ($q) => $q->where('module', $request->input('module')))
            ->when($request->filled('location_id'), function ($q) use ($request, $user) {
                $locationId = (int) $request->input('location_id');
                LocationAccess::assertCanAccess($user, $locationId);
                $q->where('location_id', $locationId);
            })
            ->when($request->filled('search'), function ($q) use ($request) {
                $like = '%'.$request->string('search').'%';
                $q->where(function ($builder) use ($like) {
                    $builder->where('description', 'like', $like)
                        ->orWhere('action', 'like', $like)
                        ->orWhere('reference', 'like', $like)
                        ->orWhere('module', 'like', $like);
                });
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('activity-logs.index', [
            'logs' => $logs,
            'locations' => LocationAccess::accessibleLocations($user),
            'modules' => ActivityLog::query()->whereNotNull('module')->distinct()->orderBy('module')->pluck('module'),
            'filters' => [
                'search' => $request->string('search')->toString(),
                'action' => $request->string('action')->toString(),
                'module' => $request->string('module')->toString(),
                'location_id' => $request->string('location_id')->toString(),
            ],
        ]);
    }

    public function show(Request $request, ActivityLog $activityLog): View
    {
        if ($activityLog->location_id) {
            LocationAccess::assertCanAccess($request->user(), $activityLog->location_id);
        } elseif (! $request->user()->isSuperAdmin()) {
            abort(403);
        }

        $activityLog->load(['user', 'location', 'subject']);

        if ($request->boolean('modal')) {
            return view('activity-logs._detail-modal', ['log' => $activityLog]);
        }

        return view('activity-logs.show', ['log' => $activityLog]);
    }
}
