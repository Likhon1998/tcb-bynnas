<?php

namespace App\Http\Controllers;

use App\Services\DailySummaryService;
use App\Services\PdfDocumentService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DailySummaryController extends Controller
{
    public function __construct(
        private readonly DailySummaryService $summaryService,
        private readonly PdfDocumentService $pdfDocumentService,
    ) {
    }

    public function index(Request $request): View
    {
        $date = $request->string('date')->toString() ?: now()->toDateString();
        $summary = $this->summaryService->forDate($date, $request->user());

        return view('daily-summary.index', [
            'summary' => $summary,
            'date' => $date,
        ]);
    }

    public function print(Request $request): View
    {
        $date = $request->string('date')->toString() ?: now()->toDateString();

        return view('daily-summary.print', [
            'summary' => $this->summaryService->forDate($date, $request->user()),
            'mode' => 'print',
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        $date = $request->string('date')->toString() ?: now()->toDateString();
        $summary = $this->summaryService->forDate($date, $request->user());
        $filename = 'daily-summary-'.Carbon::parse($date)->format('Ymd').'.pdf';

        return $this->pdfDocumentService->download(
            'daily-summary.pdf',
            ['summary' => $summary],
            $filename,
        );
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $date = $request->string('date')->toString() ?: now()->toDateString();
        $summary = $this->summaryService->forDate($date, $request->user());
        $filename = 'daily-summary-'.Carbon::parse($date)->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($summary) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($out, ['Daily Business Summary', $summary['label']]);
            fputcsv($out, []);
            fputcsv($out, ['Metric', 'Value']);
            foreach ($summary['totals'] as $key => $value) {
                fputcsv($out, [str_replace('_', ' ', ucfirst($key)), $value]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Drivers']);
            foreach ($summary['drivers'] as $driver) {
                fputcsv($out, [$driver]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Vehicles']);
            foreach ($summary['vehicles'] as $vehicle) {
                fputcsv($out, [$vehicle]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Workers']);
            foreach ($summary['workers'] as $worker) {
                fputcsv($out, [$worker]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Location-wise Receiving', 'Quantity', 'Shipments']);
            foreach ($summary['receiving_by_location'] as $row) {
                fputcsv($out, [$row['location'], $row['quantity'], $row['shipments']]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Location-wise Sales', 'Amount', 'Quantity', 'Transactions']);
            foreach ($summary['sales_by_location'] as $row) {
                fputcsv($out, [$row['location'], $row['amount'], $row['quantity'], $row['transactions']]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Remaining Inventory', 'Stock']);
            foreach ($summary['remaining_inventory'] as $row) {
                fputcsv($out, [$row->location, $row->stock]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Operational Notes']);
            foreach ($summary['notes'] as $note) {
                fputcsv($out, [$note]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
