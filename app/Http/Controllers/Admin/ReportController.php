<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SalesReportRequest;
use App\Services\Reports\ReportPeriod;
use App\Services\Reports\SalesReportService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly SalesReportService $reports) {}

    public function index(SalesReportRequest $request): View
    {
        $period = $request->period();
        $summary = $this->reports->summary($period);
        $expenses = $this->reports->expenses($period);

        return view('admin.reports.index', [
            'period' => $period,
            'presets' => ReportPeriod::presetLabels(),
            'summary' => $summary,
            'expenses' => $expenses,
            // Laba kotor = omzet pesanan lunas dikurangi pengeluaran, periode yang sama.
            'grossProfit' => $summary['revenue'] - $expenses['total'],
            'daily' => $this->reports->daily($period),
            'products' => $this->reports->topProducts($period),
            // Hanya dibutuhkan empty state, untuk membedakan "belum pernah ada" dan "periode ini kosong".
            'lastPaidAt' => $summary['orders_count'] === 0 ? $this->reports->lastPaidAt() : null,
        ]);
    }

    public function export(SalesReportRequest $request): StreamedResponse
    {
        $period = $request->period();
        $filename = sprintf(
            'laporan-penjualan-%s-sd-%s.csv',
            $period->start->toDateString(),
            $period->end->toDateString(),
        );

        return response()->streamDownload(function () use ($period): void {
            $output = fopen('php://output', 'w');
            // BOM supaya Excel membaca huruf dan simbol sebagai UTF-8.
            fwrite($output, "\u{FEFF}");

            foreach ($this->reports->exportRows($period) as $row) {
                fputcsv($output, $row, escape: '');
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
