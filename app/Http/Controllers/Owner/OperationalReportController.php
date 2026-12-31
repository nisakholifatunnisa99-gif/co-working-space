<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\DetailTransaksiMenu;
use App\Models\Ruangan;
use App\Models\Transaksi;
use App\Services\AuditLogService;
use App\Services\AutoCheckoutService;
use App\Services\AvailabilityService;
use App\Services\OperationalReportExportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OperationalReportController extends Controller
{
    private const OPERATIONAL_STATUSES = ['terkonfirmasi', 'checkin', 'selesai', 'no_show'];

    public function __construct(
        private readonly OperationalReportExportService $reportExport,
        private readonly AuditLogService $auditLog,
    ) {}

    public function index(Request $request): View
    {
        app(AutoCheckoutService::class)->syncIfDue();

        $filters = $this->parseViewFilters($request);

        $reportData = $this->buildReportData(
            search: $filters['search'],
            dateStart: $filters['date_start'],
            dateEnd: $filters['date_end'],
            exportedBy: (string) ($request->user()?->nama ?? 'Owner'),
            includeEvents: true
        );

        return view('owner.operational', [
            'periodLabel' => $reportData['periodLabel'],
            'summary' => $reportData['summary'],
            'roomReports' => $reportData['roomReports'],
            'masterRooms' => $reportData['masterRooms'],
            'bookingEvents' => $reportData['bookingEvents'],
            'menuEvents' => $reportData['menuEvents'] ?? [],
            'visitorEvents' => $reportData['visitorEvents'] ?? [],
            'visitorFirstDates' => $reportData['visitorFirstDates'] ?? [],
            'visitorAllCounts' => $reportData['visitorAllCounts'] ?? [],
            'initialFilters' => $filters,
            'exportPdfUrl' => route('owner.operational.export.pdf'),
            'exportExcelUrl' => route('owner.operational.export.excel'),
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        app(AutoCheckoutService::class)->syncIfDue();

        $filters = $this->validateReportFilters($request);

        $reportData = $this->buildReportData(
            search: $filters['search'],
            dateStart: $filters['date_start'],
            dateEnd: $filters['date_end'],
            exportedBy: (string) ($request->user()?->nama ?? 'Owner')
        );

        $binary = $this->reportExport->buildPdfBinary($reportData);
        $dateSuffix = Carbon::now(AvailabilityService::OPERATIONAL_TZ)->format('Y-m-d');
        $filename = "laporan-operasional-owner-{$dateSuffix}.pdf";

        $this->auditLog->record(
            aksi: 'ekspor_laporan_operasional_pdf',
            modul: 'laporan_operasional',
            pelaku: $request->user(),
            tabelTarget: 'transaksi',
            nilaiBaru: [
                'format' => 'pdf',
                'search' => $filters['search'],
                'date_start' => $filters['date_start'],
                'date_end' => $filters['date_end'],
                'jumlah_ruangan' => count($reportData['roomReports']),
                'total_booking' => $reportData['summary']['booking'],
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
        app(AutoCheckoutService::class)->syncIfDue();

        $filters = $this->validateReportFilters($request);

        $reportData = $this->buildReportData(
            search: $filters['search'],
            dateStart: $filters['date_start'],
            dateEnd: $filters['date_end'],
            exportedBy: (string) ($request->user()?->nama ?? 'Owner')
        );

        $binary = $this->reportExport->buildExcelBinary($reportData);
        $dateSuffix = Carbon::now(AvailabilityService::OPERATIONAL_TZ)->format('Y-m-d');
        $filename = "laporan-operasional-owner-{$dateSuffix}.xlsx";

        $this->auditLog->record(
            aksi: 'ekspor_laporan_operasional_excel',
            modul: 'laporan_operasional',
            pelaku: $request->user(),
            tabelTarget: 'transaksi',
            nilaiBaru: [
                'format' => 'xlsx',
                'search' => $filters['search'],
                'date_start' => $filters['date_start'],
                'date_end' => $filters['date_end'],
                'jumlah_ruangan' => count($reportData['roomReports']),
                'total_booking' => $reportData['summary']['booking'],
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
     * @return array{search: string, date_start: ?string, date_end: ?string}
     */
    private function validateReportFilters(Request $request): array
    {
        $rawSearch = $request->query('search');
        if (is_string($rawSearch)) {
            $request->merge(['search' => trim($rawSearch)]);
        }

        $rules = [
            'search' => ['nullable', 'string', 'max:150'],
            'date_start' => ['nullable', 'date_format:Y-m-d'],
            'date_end' => ['nullable', 'date_format:Y-m-d'],
        ];

        if ($request->filled('date_start') && $request->filled('date_end')) {
            $rules['date_end'][] = 'after_or_equal:date_start';
        }

        $validated = $request->validate($rules, [
            'search.string' => 'Kata kunci pencarian harus berupa teks.',
            'search.max' => 'Kata kunci pencarian maksimal 150 karakter.',
            'date_start.date_format' => 'Format tanggal mulai tidak valid (YYYY-MM-DD).',
            'date_end.date_format' => 'Format tanggal akhir tidak valid (YYYY-MM-DD).',
            'date_end.after_or_equal' => 'Tanggal berakhir harus sama atau setelah tanggal mulai.',
        ]);

        return [
            'search' => trim((string) ($validated['search'] ?? '')),
            'date_start' => $validated['date_start'] ?? null,
            'date_end' => $validated['date_end'] ?? null,
        ];
    }

    /**
     * Parsing filter opsional untuk halaman HTML tanpa memblokir tampilan awal jika query kosong.
     *
     * @return array{search: string, date_start: ?string, date_end: ?string}
     */
    private function parseViewFilters(Request $request): array
    {
        $rawSearch = $request->query('search');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';

        $rawStart = $request->query('date_start');
        $dateStart = is_string($rawStart) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawStart) === 1 ? $rawStart : null;

        $rawEnd = $request->query('date_end');
        $dateEnd = is_string($rawEnd) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawEnd) === 1 ? $rawEnd : null;

        if ($dateStart !== null && $dateEnd !== null && $dateEnd < $dateStart) {
            $dateEnd = null;
        }

        return [
            'search' => $search,
            'date_start' => $dateStart,
            'date_end' => $dateEnd,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReportData(
        string $search = '',
        ?string $dateStart = null,
        ?string $dateEnd = null,
        string $exportedBy = 'Owner',
        bool $includeEvents = false
    ): array {
        $tz = AvailabilityService::OPERATIONAL_TZ;
        $now = Carbon::now($tz)->locale('id');

        $approvedRooms = Ruangan::query()
            ->where('status_persetujuan', 'disetujui')
            ->orderBy('nama_ruangan')
            ->get();

        $allTransaksis = Transaksi::query()
            ->with(['ruangan' => fn ($q) => $q->withTrashed(), 'checkInOut'])
            ->whereNotNull('id_ruangan')
            ->whereIn('status_transaksi', self::OPERATIONAL_STATUSES)
            ->orderByDesc('waktu_mulai')
            ->orderByDesc('id_transaksi')
            ->get();

        // Kumpulkan master ruangan (approved + ruangan historis yang punya transaksi)
        $roomsById = [];
        foreach ($approvedRooms as $room) {
            $roomsById[(int) $room->id_ruangan] = $this->formatMasterRoom($room);
        }

        $allEvents = [];
        foreach ($allTransaksis as $trx) {
            $snapshot = is_array($trx->snapshot_harga) ? $trx->snapshot_harga : [];
            $isMenuOnlyOrder = (($snapshot['tipe_pesanan'] ?? null) === 'menu')
                || ((int) $trx->subtotal_ruangan <= 0 && (int) $trx->subtotal_menu > 0);
            if ($isMenuOnlyOrder) {
                continue;
            }

            $roomId = (int) $trx->id_ruangan;
            if (! isset($roomsById[$roomId]) && $trx->ruangan !== null) {
                $roomsById[$roomId] = $this->formatMasterRoom($trx->ruangan);
            }

            if (! isset($roomsById[$roomId])) {
                continue;
            }

            $eventDateObj = ($trx->waktu_mulai ?? $trx->tanggal_dibuat)?->copy()->timezone($tz);
            $eventDate = $eventDateObj ? $eventDateObj->format('Y-m-d') : '';

            $status = (string) $trx->status_transaksi;
            $hasCheckin = $trx->checkInOut?->waktu_check_in !== null
                || in_array($status, ['checkin', 'selesai'], true);
            $hasCheckout = $trx->checkInOut?->waktu_check_out !== null
                || $status === 'selesai';
            $isNoShow = $status === 'no_show';

            $allEvents[] = [
                'room_id' => $roomId,
                'date' => $eventDate,
                'checkin' => $hasCheckin ? 1 : 0,
                'checkout' => $hasCheckout ? 1 : 0,
                'no_show' => $isNoShow ? 1 : 0,
            ];
        }

        // Agregasi sesuai filter aktif (search + date_start + date_end)
        $searchLower = Str::lower($search);
        $agg = [];
        foreach ($roomsById as $roomId => $roomMeta) {
            if ($searchLower !== '') {
                $haystack = Str::lower($roomMeta['room'].' '.$roomMeta['type_label']);
                if (! str_contains($haystack, $searchLower)) {
                    continue;
                }
            }

            $agg[$roomId] = [
                'room_id' => $roomId,
                'room' => $roomMeta['room'],
                'type_label' => $roomMeta['type_label'],
                'booking' => 0,
                'checkin' => 0,
                'checkout' => 0,
                'no_show' => 0,
                'attendance_rate' => 0.0,
            ];
        }

        foreach ($allEvents as $ev) {
            $roomId = $ev['room_id'];
            if (! isset($agg[$roomId])) {
                continue;
            }

            if ($dateStart !== null && ($ev['date'] === '' || $ev['date'] < $dateStart)) {
                continue;
            }

            if ($dateEnd !== null && ($ev['date'] === '' || $ev['date'] > $dateEnd)) {
                continue;
            }

            $agg[$roomId]['booking']++;
            $agg[$roomId]['checkin'] += $ev['checkin'];
            $agg[$roomId]['checkout'] += $ev['checkout'];
            $agg[$roomId]['no_show'] += $ev['no_show'];
        }

        $summary = [
            'booking' => 0,
            'checkin' => 0,
            'checkout' => 0,
            'no_show' => 0,
            'attendance_rate' => 0.0,
        ];

        $roomReports = array_values($agg);
        foreach ($roomReports as &$row) {
            $row['attendance_rate'] = $row['booking'] > 0
                ? round(($row['checkin'] / $row['booking']) * 100, 1)
                : 0.0;

            $summary['booking'] += $row['booking'];
            $summary['checkin'] += $row['checkin'];
            $summary['checkout'] += $row['checkout'];
            $summary['no_show'] += $row['no_show'];
        }
        unset($row);

        $summary['attendance_rate'] = $summary['booking'] > 0
            ? round(($summary['checkin'] / $summary['booking']) * 100, 1)
            : 0.0;

        usort($roomReports, static function (array $a, array $b): int {
            if ($a['booking'] !== $b['booking']) {
                return $b['booking'] <=> $a['booking'];
            }

            return strcasecmp($a['room'], $b['room']);
        });

        $periodLabel = 'Periode '.$now->translatedFormat('F Y');
        if ($dateStart !== null && $dateEnd !== null) {
            $startLbl = Carbon::createFromFormat('Y-m-d', $dateStart, $tz)->locale('id')->translatedFormat('d M Y');
            $endLbl = Carbon::createFromFormat('Y-m-d', $dateEnd, $tz)->locale('id')->translatedFormat('d M Y');
            $periodLabel = "{$startLbl} – {$endLbl}";
        } elseif ($dateStart !== null) {
            $startLbl = Carbon::createFromFormat('Y-m-d', $dateStart, $tz)->locale('id')->translatedFormat('d M Y');
            $periodLabel = "Mulai {$startLbl}";
        } elseif ($dateEnd !== null) {
            $endLbl = Carbon::createFromFormat('Y-m-d', $dateEnd, $tz)->locale('id')->translatedFormat('d M Y');
            $periodLabel = "Sampai {$endLbl}";
        }

        $filterParts = [];
        if ($search !== '') {
            $filterParts[] = "Pencarian: \"{$search}\"";
        }
        if ($dateStart !== null || $dateEnd !== null) {
            $filterParts[] = 'Tanggal: '.($dateStart ?? '...').' s/d '.($dateEnd ?? '...');
        }

        $data = [
            'periodLabel' => $periodLabel,
            'filterSummary' => $filterParts === [] ? 'Semua Data Ruangan' : implode(' | ', $filterParts),
            'exportedAt' => $now->translatedFormat('d M Y, H:i').' WIB',
            'exportedBy' => $exportedBy,
            'summary' => $summary,
            'roomReports' => $roomReports,
        ];

        if ($includeEvents) {
            $data['masterRooms'] = array_values($roomsById);
            $data['bookingEvents'] = $allEvents;
            $data['menuEvents'] = $this->buildMenuTelemetry($tz);
            $visitorBundle = $this->buildVisitorTelemetry($tz);
            $data['visitorEvents'] = $visitorBundle['events'];
            $data['visitorFirstDates'] = $visitorBundle['firstDates'];
            $data['visitorAllCounts'] = $visitorBundle['allCounts'];
        }

        return $data;
    }

    /**
     * Kumpulkan detail pemesanan menu F&B per saluran (Dine-In/Cafe, Add-On Ruangan, Takeaway).
     *
     * @return list<array<string, mixed>>
     */
    private function buildMenuTelemetry(string $tz): array
    {
        $details = DetailTransaksiMenu::query()
            ->with([
                'transaksi',
                'menu.kategori',
                'paketMenu',
            ])
            ->whereHas('transaksi', function ($q) {
                $q->whereIn('status_transaksi', ['terkonfirmasi', 'checkin', 'selesai']);
            })
            ->orderByDesc('id_detail_menu')
            ->get();

        $events = [];
        foreach ($details as $detail) {
            $trx = $detail->transaksi;
            if ($trx === null) {
                continue;
            }

            $snapshot = is_array($trx->snapshot_harga) ? $trx->snapshot_harga : [];
            $serviceType = Str::lower((string) ($snapshot['service_type'] ?? ''));
            $lokasiAntar = Str::lower((string) ($snapshot['lokasi_antar'] ?? $snapshot['lokasi_layanan'] ?? $snapshot['area_layanan'] ?? ''));

            if (
                ($trx->id_ruangan !== null && (int) $trx->subtotal_ruangan > 0)
                || $serviceType === 'cowork'
                || str_contains($lokasiAntar, 'cowork')
                || str_contains($lokasiAntar, 'ruang')
            ) {
                $channel = 'room_addon';
            } elseif ($serviceType === 'takeaway' || str_contains($lokasiAntar, 'takeaway')) {
                $channel = 'takeaway';
            } else {
                $channel = 'dine_in';
            }

            $name = (string) ($detail->menu?->nama_menu ?? $detail->paketMenu?->nama_paket ?? $detail->nama_item_saat_pesan ?? 'Menu');
            $category = (string) ($detail->menu?->kategori?->nama_kategori ?? ($detail->id_paket_menu ? 'Paket Menu' : 'Lainnya'));

            if ($detail->id_menu) {
                $itemKey = 'menu-'.(int) $detail->id_menu;
            } elseif ($detail->id_paket_menu) {
                $itemKey = 'paket-'.(int) $detail->id_paket_menu;
            } else {
                $itemKey = 'name-'.Str::slug($name);
            }

            $dt = ($trx->tanggal_dibuat ?? $trx->waktu_mulai)?->copy()->timezone($tz);
            $dateYmd = $dt ? $dt->format('Y-m-d') : '';

            $events[] = [
                'item_key' => $itemKey,
                'name' => $name,
                'category' => $category,
                'date' => $dateYmd,
                'channel' => $channel,
                'qty' => (int) $detail->jumlah,
                'revenue' => (int) $detail->subtotal,
            ];
        }

        return $events;
    }

    /**
     * Kumpulkan aktivitas pengunjung nyata dari seluruh transaksi valid (ruangan + cafe).
     *
     * @return array{
     *     events: list<array<string, mixed>>,
     *     firstDates: array<string, string>,
     *     allCounts: array<string, int>
     * }
     */
    private function buildVisitorTelemetry(string $tz): array
    {
        $visitRows = Transaksi::query()
            ->with(['pelanggan', 'detailMenu'])
            ->whereIn('status_transaksi', ['terkonfirmasi', 'checkin', 'selesai'])
            ->orderByDesc('tanggal_dibuat')
            ->orderByDesc('id_transaksi')
            ->get();

        $events = [];
        $firstDates = [];
        $allCounts = [];

        foreach ($visitRows as $trx) {
            $user = $trx->pelanggan;
            $guestName = trim((string) ($trx->nama_tamu ?? ''));

            if ($user !== null && ! $user->isWalkinSystemAccount()) {
                $visitorKey = 'user-' . (int) $user->id_pengguna;
                $visitorName = (string) $user->nama;
            } elseif ($guestName !== '') {
                $visitorKey = 'guest-' . Str::lower($guestName);
                $visitorName = $guestName;
            } else {
                $visitorKey = 'walkin-' . (int) $trx->id_transaksi;
                $visitorName = 'Tamu Walk-in';
            }

            $dt = ($trx->tanggal_dibuat ?? $trx->waktu_mulai)?->copy()->timezone($tz)->locale('id');
            $dateYmd = $dt ? $dt->format('Y-m-d') : '';
            $timeLabel = $dt ? $dt->translatedFormat('d M Y, H:i') : '-';
            $timestamp = $dt ? $dt->timestamp : 0;

            $hasRoom = (int) $trx->subtotal_ruangan > 0;
            $hasMenu = (int) $trx->subtotal_menu > 0 || $trx->detailMenu->isNotEmpty();

            if (! isset($firstDates[$visitorKey]) || ($dateYmd !== '' && $dateYmd < $firstDates[$visitorKey])) {
                if ($dateYmd !== '') {
                    $firstDates[$visitorKey] = $dateYmd;
                }
            }
            $allCounts[$visitorKey] = ($allCounts[$visitorKey] ?? 0) + 1;

            $events[] = [
                'visitor_key' => $visitorKey,
                'name' => $visitorName,
                'date' => $dateYmd,
                'time_label' => $timeLabel,
                'ts' => $timestamp,
                'has_room' => $hasRoom,
                'has_menu' => $hasMenu,
            ];
        }

        return [
            'events' => $events,
            'firstDates' => $firstDates,
            'allCounts' => $allCounts,
        ];
    }

    /**
     * @return array{room_id: int, room: string, type_label: string}
     */
    private function formatMasterRoom(Ruangan $room): array
    {
        $typeLabel = (string) $room->jenis_ruangan === 'shared'
            ? 'Shared Workspace'
            : 'Private Room';

        return [
            'room_id' => (int) $room->id_ruangan,
            'room' => (string) $room->nama_ruangan,
            'type_label' => $typeLabel,
        ];
    }
}
