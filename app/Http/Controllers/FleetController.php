<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\Vehicle;
use Illuminate\View\View;

class FleetController extends Controller
{
    public function __invoke(): View
    {
        return view('fleet.index', [
            'summary' => [
                'drivers' => Driver::query()->count(),
                'active_drivers' => Driver::query()->where('is_active', true)->count(),
                'vehicles' => Vehicle::query()->count(),
                'active_vehicles' => Vehicle::query()->where('is_active', true)->count(),
            ],
            'recentDrivers' => Driver::query()->latest()->limit(5)->get(),
            'recentVehicles' => Vehicle::query()->with('defaultDriver')->latest()->limit(5)->get(),
        ]);
    }
}
