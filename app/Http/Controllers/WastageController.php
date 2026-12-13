<?php

namespace App\Http\Controllers;

use App\Enums\WastageReason;
use App\Http\Requests\Wastage\StoreWastageEvidenceRequest;
use App\Http\Requests\Wastage\StoreWastageRequest;
use App\Models\Product;
use App\Models\Wastage;
use App\Services\WastageService;
use App\Support\LocationAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class WastageController extends Controller
{
    public function __construct(private readonly WastageService $wastageService)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $forcedLocationId = LocationAccess::forceLocationId($user, $request->integer('location_id') ?: null);

        $wastages = Wastage::query()
            ->with(['location', 'creator', 'items', 'evidences'])
            ->when($forcedLocationId, fn ($q) => $q->where('location_id', $forcedLocationId))
            ->when(
                ! $user->isSuperAdmin() && ! $forcedLocationId && $user->location_id,
                fn ($q) => $q->where('location_id', $user->location_id)
            )
            ->when($request->filled('reason'), fn ($q) => $q->where('reason', $request->string('reason')->toString()))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('wastage_date', '>=', $request->date('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('wastage_date', '<=', $request->date('date_to')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = '%'.$request->string('search')->toString().'%';
                $q->where(function ($inner) use ($search) {
                    $inner->where('reference_number', 'like', $search)
                        ->orWhere('notes', 'like', $search)
                        ->orWhere('evidence_note', 'like', $search);
                });
            })
            ->latest('wastage_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('wastages.index', [
            'wastages' => $wastages,
            'locations' => LocationAccess::accessibleLocations($user),
            'reasons' => WastageReason::cases(),
            'filters' => [
                'search' => $request->string('search')->toString(),
                'location_id' => $forcedLocationId ? (string) $forcedLocationId : $request->string('location_id')->toString(),
                'reason' => $request->string('reason')->toString(),
                'date_from' => $request->string('date_from')->toString(),
                'date_to' => $request->string('date_to')->toString(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        return view('wastages.create', [
            'locations' => LocationAccess::accessibleLocations($request->user()),
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
            'reasons' => WastageReason::cases(),
            'selectedLocation' => LocationAccess::forceLocationId($request->user(), $request->integer('location_id') ?: null),
        ]);
    }

    public function store(StoreWastageRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $wastage = $this->wastageService->record(
                locationId: (int) $data['location_id'],
                lines: array_values($data['items']),
                actor: $request->user(),
                reason: $data['reason'],
                notes: $data['notes'] ?? null,
                wastageDate: $data['wastage_date'],
                allowNegative: $request->boolean('allow_negative'),
                evidenceNote: $data['evidence_note'] ?? null,
                evidencePhotos: array_values(array_filter((array) $request->file('evidence_photos', []))),
            );
        } catch (Throwable $exception) {
            return back()->withInput()->withErrors(['items' => $exception->getMessage()]);
        }

        return redirect()
            ->route('wastages.show', $wastage)
            ->with('status', __('Wastage :ref recorded. Inventory deducted.', ['ref' => $wastage->reference_number]));
    }

    public function show(Request $request, Wastage $wastage): View
    {
        LocationAccess::assertCanAccess($request->user(), $wastage->location_id);
        $wastage->load(['location', 'creator', 'items.product.unit', 'inventoryTransactions', 'evidences']);

        if ($request->boolean('modal')) {
            return view('wastages._detail-modal', ['wastage' => $wastage]);
        }

        return view('wastages.show', ['wastage' => $wastage]);
    }

    public function storeEvidence(StoreWastageEvidenceRequest $request, Wastage $wastage): RedirectResponse
    {
        LocationAccess::assertCanAccess($request->user(), $wastage->location_id);

        $this->wastageService->addEvidence(
            $wastage,
            array_values(array_filter((array) $request->file('evidence_photos', []))),
            $request->user(),
            $request->filled('evidence_note') ? $request->string('evidence_note')->toString() : null,
        );

        return redirect()
            ->route('wastages.show', $wastage)
            ->with('status', __('Wastage evidence saved.'));
    }
}
