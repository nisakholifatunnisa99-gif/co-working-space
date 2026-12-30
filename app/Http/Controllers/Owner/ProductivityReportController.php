<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\AvailabilityService;
use App\Services\ProductivityReportExportService;
use App\Services\ProductivityReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ProductivityReportController extends Controller
{
    public function __construct(
        private readonly ProductivityReportService $report,
        private readonly ProductivityReportExportService $reportExport,
        private readonly AuditLogService $auditLog,
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->parseViewFilters($request);
        $reportData = $this->report->build(
            $filters,
            (string) ($request->user()?->nama ?? 'Owner')
        );

        return view('owner.productivity', $reportData);
    }

    public function exportPdf(Request $request): Response
    {
        $filters = $this->validateReportFilters($request);
        $reportData = $this->report->build($filters, (string) ($request->user()?->nama ?? 'Owner'));

        $binary = $this->reportExport->buildPdfBinary($reportData);
        $dateSuffix = Carbon::now(AvailabilityService::OPERATIONAL_TZ)->format('Y-m-d');
        $filename = "laporan-produktivitas-owner-{$dateSuffix}.pdf";

        $this->auditLog->record(
            aksi: 'ekspor_laporan_produktivitas_pdf',
            modul: 'laporan_produktivitas',
            pelaku: $request->user(),
            tabelTarget: 'log_audit',
            nilaiBaru: [
                'format' => 'pdf',
                'filters' => $filters,
                'jumlah_akun' => $reportData['summary']['total_accounts'],
                'total_aktivitas' => $reportData['summary']['total_activities'],
            ],
            alamatIp: $request->ip()
        );

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportExcel(Request $request): Response
    {
        $filters = $this->validateReportFilters($request);
        $reportData = $this->report->build($filters, (string) ($request->user()?->nama ?? 'Owner'));

        $binary = $this->reportExport->buildExcelBinary($reportData);
        $dateSuffix = Carbon::now(AvailabilityService::OPERATIONAL_TZ)->format('Y-m-d');
        $filename = "laporan-produktivitas-owner-{$dateSuffix}.xlsx";

        $this->auditLog->record(
            aksi: 'ekspor_laporan_produktivitas_excel',
            modul: 'laporan_produktivitas',
            pelaku: $request->user(),
            tabelTarget: 'log_audit',
            nilaiBaru: [
                'format' => 'xlsx',
                'filters' => $filters,
                'jumlah_akun' => $reportData['summary']['total_accounts'],
                'total_aktivitas' => $reportData['summary']['total_activities'],
            ],
            alamatIp: $request->ip()
        );

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * @return array{search: string, role: ?string, date_start: ?string, date_end: ?string}
     */
    private function validateReportFilters(Request $request): array
    {
        if (is_string($request->query('search'))) {
            $request->merge(['search' => trim((string) $request->query('search'))]);
        }

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'role' => ['nullable', 'string', 'max:30'],
            'date_start' => ['nullable', 'date_format:Y-m-d'],
            'date_end' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_start'],
        ], [
            'search.string' => 'Kata kunci pencarian harus berupa teks.',
            'search.max' => 'Kata kunci pencarian maksimal 150 karakter.',
            'date_start.date_format' => 'Format tanggal mulai tidak valid (YYYY-MM-DD).',
            'date_end.date_format' => 'Format tanggal akhir tidak valid (YYYY-MM-DD).',
            'date_end.after_or_equal' => 'Tanggal berakhir harus sama atau setelah tanggal mulai.',
        ]);

        return [
            'search' => trim((string) ($validated['search'] ?? '')),
            'role' => $validated['role'] ?? null,
            'date_start' => $validated['date_start'] ?? null,
            'date_end' => $validated['date_end'] ?? null,
        ];
    }

    /**
     * @return array{search: string, role: ?string, date_start: ?string, date_end: ?string}
     */
    private function parseViewFilters(Request $request): array
    {
        $rawSearch = $request->query('search');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';

        $rawRole = $request->query('role');
        $role = is_string($rawRole) && in_array($rawRole, ProductivityReportService::STAFF_ROLES, true) ? $rawRole : null;

        $rawStart = $request->query('date_start');
        $dateStart = is_string($rawStart) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawStart) === 1 ? $rawStart : null;

        $rawEnd = $request->query('date_end');
        $dateEnd = is_string($rawEnd) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawEnd) === 1 ? $rawEnd : null;

        if ($dateStart !== null && $dateEnd !== null && $dateEnd < $dateStart) {
            $dateEnd = null;
        }

        return [
            'search' => $search,
            'role' => $role,
            'date_start' => $dateStart,
            'date_end' => $dateEnd,
        ];
    }
}
