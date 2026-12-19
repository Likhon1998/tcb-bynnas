<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService)
    {
    }

    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);

        $dashboard = $this->dashboardService->build($request->user(), $validated['date'] ?? null);

        return view('dashboard.index', [
            'dashboard' => $dashboard,
            'cards' => $dashboard['cards'],
            'locations' => $dashboard['locations'],
            'lowStock' => $dashboard['low_stock'],
            'charts' => $dashboard['charts'],
            'recentShipments' => $dashboard['recent_shipments'],
            'recentSales' => $dashboard['recent_sales'],
        ]);
    }
}
