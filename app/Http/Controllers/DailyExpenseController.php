<?php

namespace App\Http\Controllers;

use App\Http\Requests\Expense\StoreDailyExpenseRequest;
use App\Models\DailyExpense;
use App\Services\DailyExpenseService;
use App\Support\LocationAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DailyExpenseController extends Controller
{
    public function __construct(
        private readonly DailyExpenseService $expenseService,
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $forcedLocationId = LocationAccess::forceLocationId($user, $request->integer('location_id') ?: null);
        $day = $request->string('date')->toString() ?: now()->toDateString();

        $expenses = LocationAccess::constrain(DailyExpense::query()->with(['location', 'creator']), $user)
            ->when($forcedLocationId, fn ($q) => $q->where('location_id', $forcedLocationId))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('expense_date', $day), fn ($q) => $q->whereDate('expense_date', $day))
            ->latest('expense_date')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $total = $this->expenseService->totalForDate($day, $user, $forcedLocationId);

        return view('expenses.index', [
            'expenses' => $expenses,
            'locations' => LocationAccess::accessibleLocations($user),
            'total' => $total,
            'filters' => [
                'location_id' => $forcedLocationId ? (string) $forcedLocationId : $request->string('location_id')->toString(),
                'date' => $day,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        return view('expenses.create', [
            'locations' => LocationAccess::accessibleLocations($request->user()),
            'selectedLocation' => LocationAccess::forceLocationId(
                $request->user(),
                $request->integer('location_id') ?: null
            ),
        ]);
    }

    public function store(StoreDailyExpenseRequest $request): RedirectResponse
    {
        $payload = $request->payload();
        $created = $this->expenseService->createMany($payload, $request->user());
        $first = $created->first();

        return redirect()
            ->route('expenses.index', [
                'date' => $first?->expense_date?->toDateString() ?: $payload['expense_date'],
                'location_id' => $payload['location_id'],
            ])
            ->with('status', __(':count expense(s) recorded. They are deducted from today’s sales net.', [
                'count' => $created->count(),
            ]));
    }

    public function destroy(Request $request, DailyExpense $expense): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('expenses.manage'), 403);
        LocationAccess::assertCanAccess($request->user(), (int) $expense->location_id);

        $date = $expense->expense_date->toDateString();
        $locationId = $expense->location_id;
        $this->expenseService->delete($expense, $request->user());

        return redirect()
            ->route('expenses.index', ['date' => $date, 'location_id' => $locationId])
            ->with('status', __('Expense deleted.'));
    }
}
