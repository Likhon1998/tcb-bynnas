<?php

namespace App\Http\Controllers;

use App\Enums\ReportType;
use App\Models\Location;
use App\Models\Product;
use App\Services\PdfDocumentService;
use App\Services\ReportService;
use App\Support\DateRange;
use App\Support\LocationAccess;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ValueError;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly PdfDocumentService $pdfDocumentService,
    ) {
    }

    public function index(Request $request): View
    {
        return view('reports.index', [
            'catalog' => $this->filteredCatalog($request),
        ]);
    }

    public function show(Request $request, string $report): View
    {
        $type = $this->resolveType($report);
        $this->authorizeReportType($type, $request);
        $filters = $this->filters($request, $type);
        $built = $this->reportService->build($type, $filters);

        return view('reports.show', [
            'report' => $built,
            'locations' => LocationAccess::accessibleLocations($request->user()),
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
            'periods' => DateRange::presetOptions(),
        ]);
    }

    public function print(Request $request, string $report): View
    {
        $type = $this->resolveType($report);
        $this->authorizeReportType($type, $request);
        $built = $this->reportService->build($type, $this->filters($request, $type));

        return view('reports.print', [
            'report' => $built,
            'mode' => 'print',
        ]);
    }

    public function exportPdf(Request $request, string $report): Response
    {
        $type = $this->resolveType($report);
        $this->authorizeReportType($type, $request);
        $filters = $this->filters($request, $type);
        $built = $this->reportService->build($type, $filters);

        $locationName = filled($filters['location_id'] ?? null)
            ? Location::query()->find($filters['location_id'])?->name
            : null;
        $productName = filled($filters['product_id'] ?? null)
            ? Product::query()->find($filters['product_id'])?->name
            : null;

        $filename = $type->value.'-'.now()->format('Ymd-His').'.pdf';
        $wide = count($built['columns']) > 7;

        return $this->pdfDocumentService->download(
            'reports.pdf',
            [
                'report' => $built,
                'locationName' => $locationName,
                'productName' => $productName,
            ],
            $filename,
            $wide ? 'L' : 'P',
        );
    }

    public function exportExcel(Request $request, string $report): StreamedResponse
    {
        $type = $this->resolveType($report);
        $this->authorizeReportType($type, $request);
        $built = $this->reportService->build($type, $this->filters($request, $type));
        $filename = $type->value.'-'.now()->format('Ymd-His').'.csv';
        $csv = $this->reportService->toCsv($built);

        return response()->streamDownload(function () use ($csv) {
            echo $csv;
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function resolveType(string $report): ReportType
    {
        try {
            return ReportType::from($report);
        } catch (ValueError) {
            abort(404);
        }
    }

    private function authorizeReportType(ReportType $type, Request $request): void
    {
        if ($type === ReportType::LocationComparison && ! $request->user()?->isSuperAdmin()) {
            abort(403, 'The Location Comparison report is only available to super-admins.');
        }
    }

    /**
     * @return list<array{type: ReportType, label: string, description: string, icon: string}>
     */
    private function filteredCatalog(Request $request): array
    {
        $catalog = $this->reportService->catalog();

        if (! $request->user()?->isSuperAdmin()) {
            $catalog = array_values(
                array_filter($catalog, fn ($item) => $item['type'] !== ReportType::LocationComparison)
            );
        }

        return $catalog;
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request, ?ReportType $type = null): array
    {
        $defaultPeriod = in_array($type, [ReportType::MonthlySales, ReportType::DailySalesAmount], true)
            ? 'this_month'
            : 'today';

        return [
            'period' => $request->string('period')->toString() ?: $defaultPeriod,
            'date_from' => $request->string('date_from')->toString() ?: null,
            'date_to' => $request->string('date_to')->toString() ?: null,
            'location_id' => LocationAccess::forceLocationId(
                $request->user(),
                $request->filled('location_id') ? $request->input('location_id') : null
            ),
            'product_id' => $request->input('product_id'),
            'search' => $request->string('search')->toString(),
        ];
    }
}
