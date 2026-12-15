<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Refund;
use App\Models\Transaksi;
use App\Services\AuditLogService;
use App\Services\AvailabilityService;
use App\Services\OwnerFinancialReportExportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class FinancialReportController extends Controller
{
    private const APPROVED_REFUND_STATUSES = ['disetujui', 'diproses', 'berhasil'];

    public function __construct(
        private readonly OwnerFinancialReportExportService $reportExport,
        private readonly AuditLogService $auditLog,
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->parseViewFilters($request);

        // Muat seluruh transaksi & refund agar filter tanggal/pencarian di UI berjalan instan & akurat
        $allData = $this->buildReportData(
            exportedBy: (string) ($request->user()?->nama ?? 'Owner')
        );

        return view('owner.financial', [
            'periodLabel' => $allData['periodLabel'],
            'summary' => $allData['summary'],
            'transactions' => $allData['transactions'],
            'refunds' => $allData['refunds'],
            'initialFilters' => $filters,
            'exportPdfUrl' => route('owner.financial.export.pdf'),
            'exportExcelUrl' => route('owner.financial.export.excel'),
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        $filters = $this->validateReportFilters($request);

        $reportData = $this->buildReportData(
            search: $filters['search'],
            dateStart: $filters['date_start'],
            dateEnd: $filters['date_end'],
            exportedBy: (string) ($request->user()?->nama ?? 'Owner')
        );

        $binary = $this->reportExport->buildPdfBinary($reportData);
        $dateSuffix = Carbon::now(AvailabilityService::OPERATIONAL_TZ)->format('Y-m-d');
        $filename = "laporan-keuangan-owner-{$dateSuffix}.pdf";

        $this->auditLog->record(
            aksi: 'ekspor_laporan_keuangan_owner_pdf',
            modul: 'laporan_keuangan',
            pelaku: $request->user(),
            tabelTarget: 'transaksi',
            nilaiBaru: [
                'format' => 'pdf',
                'search' => $filters['search'],
                'date_start' => $filters['date_start'],
                'date_end' => $filters['date_end'],
                'jumlah_transaksi' => count($reportData['transactions']),
                'jumlah_refund' => count($reportData['refunds']),
                'total_pemasukan' => $reportData['summary']['total_income'],
                'total_refund_disetujui' => $reportData['summary']['approved_refund_total'],
                'pendapatan_bersih' => $reportData['summary']['net_income'],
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

        $reportData = $this->buildReportData(
            search: $filters['search'],
            dateStart: $filters['date_start'],
            dateEnd: $filters['date_end'],
            exportedBy: (string) ($request->user()?->nama ?? 'Owner')
        );

        $binary = $this->reportExport->buildExcelBinary($reportData);
        $dateSuffix = Carbon::now(AvailabilityService::OPERATIONAL_TZ)->format('Y-m-d');
        $filename = "laporan-keuangan-owner-{$dateSuffix}.xlsx";

        $this->auditLog->record(
            aksi: 'ekspor_laporan_keuangan_owner_excel',
            modul: 'laporan_keuangan',
            pelaku: $request->user(),
            tabelTarget: 'transaksi',
            nilaiBaru: [
                'format' => 'xlsx',
                'search' => $filters['search'],
                'date_start' => $filters['date_start'],
                'date_end' => $filters['date_end'],
                'jumlah_transaksi' => count($reportData['transactions']),
                'jumlah_refund' => count($reportData['refunds']),
                'total_pemasukan' => $reportData['summary']['total_income'],
                'total_refund_disetujui' => $reportData['summary']['approved_refund_total'],
                'pendapatan_bersih' => $reportData['summary']['net_income'],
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
            'date_end.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal mulai.',
        ]);

        return [
            'search' => trim((string) ($validated['search'] ?? '')),
            'date_start' => $validated['date_start'] ?? null,
            'date_end' => $validated['date_end'] ?? null,
        ];
    }

    /**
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
        string $exportedBy = 'Owner'
    ): array {
        $tz = AvailabilityService::OPERATIONAL_TZ;
        $now = Carbon::now($tz)->locale('id');
        $searchLower = mb_strtolower($search);

        // 1. Transaksi Pembayaran (Lunas / Refund Sebagian / Terkonfirmasi / Check-in / Selesai)
        $paidTransaksis = Transaksi::query()
            ->with(['pelanggan', 'ruangan' => fn ($q) => $q->withTrashed(), 'detailKursi.kursi', 'detailMenu', 'pembayaran'])
            ->where(function ($q): void {
                $q->whereHas('pembayaran', fn ($pq) => $pq->whereIn('status_pembayaran', ['lunas', 'refund_sebagian']))
                    ->orWhereIn('status_transaksi', ['terkonfirmasi', 'checkin', 'selesai']);
            })
            ->latest('tanggal_dibuat')
            ->get();

        $totalIncome = 0;
        $transactions = [];

        foreach ($paidTransaksis as $trx) {
            $paidPayment = $trx->pembayaran
                ->whereIn('status_pembayaran', ['lunas', 'refund_sebagian'])
                ->sortByDesc('id_pembayaran')
                ->first()
                ?? $trx->pembayaran->sortByDesc('id_pembayaran')->first();

            $amount = $paidPayment && in_array($paidPayment->status_pembayaran, ['lunas', 'refund_sebagian'], true)
                ? (int) $paidPayment->jumlah_dibayar
                : (int) $trx->total_bayar;

            $paidAt = ($paidPayment?->waktu_bayar ?? $trx->tanggal_dibuat)?->copy()->timezone($tz)->locale('id');
            $dateStr = $paidAt ? $paidAt->format('Y-m-d') : '';

            $code = (string) $trx->kode_transaksi;
            $room = $this->formatTransactionItem($trx);
            $buyer = (string) ($trx->nama_tamu ?: ($trx->pelanggan?->nama ?? 'Tamu'));
            $method = $this->formatPaymentMethod($paidPayment, $trx);

            if ($searchLower !== '') {
                $haystack = mb_strtolower("{$code} {$room} {$buyer} {$method}");
                if (! str_contains($haystack, $searchLower)) {
                    continue;
                }
            }

            if ($dateStart !== null && ($dateStr === '' || $dateStr < $dateStart)) {
                continue;
            }

            if ($dateEnd !== null && ($dateStr === '' || $dateStr > $dateEnd)) {
                continue;
            }

            $totalIncome += $amount;

            $transactions[] = [
                'code' => $code,
                'room' => $room,
                'buyer' => $buyer,
                'method' => $method,
                'paid_at' => $paidAt ? $paidAt->translatedFormat('j M Y · H:i').' WIB' : '-',
                'date' => $dateStr,
                'amount' => $amount,
            ];
        }

        // 2. Rincian Refund dari tabel refund
        $refundRows = Refund::query()
            ->with([
                'transaksi.ruangan' => fn ($q) => $q->withTrashed(),
                'transaksi.detailKursi.kursi',
                'transaksi.detailMenu',
                'transaksi.pelanggan',
                'pengaju',
            ])
            ->latest('waktu_diajukan')
            ->latest('id_refund')
            ->get();

        $approvedRefundTotal = 0;
        $allRefundTotal = 0;
        $pendingRefundCount = 0;
        $refunds = [];

        foreach ($refundRows as $ref) {
            $trx = $ref->transaksi;
            $submitted = ($ref->waktu_diajukan ?? $ref->tanggal_dibuat)?->copy()->timezone($tz)->locale('id');
            $dateStr = $submitted ? $submitted->format('Y-m-d') : '';

            $refundCode = (string) $ref->kode_refund;
            $txCode = (string) ($trx?->kode_transaksi ?? '-');
            $room = $this->formatTransactionItem($trx);
            $customer = (string) ($trx?->nama_tamu ?: ($ref->pengaju?->nama ?: ($trx?->pelanggan?->nama ?? 'Pelanggan')));
            $statusKey = (string) $ref->status_refund;
            $statusLabel = match ($statusKey) {
                'diajukan' => 'Menunggu',
                'disetujui' => 'Disetujui',
                'diproses' => 'Diproses',
                'berhasil' => 'Berhasil',
                'ditolak' => 'Ditolak',
                'gagal' => 'Gagal',
                default => ucfirst($statusKey),
            };

            if ($searchLower !== '') {
                $haystack = mb_strtolower("{$refundCode} {$txCode} {$room} {$customer} {$statusLabel}");
                if (! str_contains($haystack, $searchLower)) {
                    continue;
                }
            }

            if ($dateStart !== null && ($dateStr === '' || $dateStr < $dateStart)) {
                continue;
            }

            if ($dateEnd !== null && ($dateStr === '' || $dateStr > $dateEnd)) {
                continue;
            }

            $refundAmount = (int) $ref->total_dana_refund;
            $allRefundTotal += $refundAmount;

            $countsAsApproved = in_array($statusKey, self::APPROVED_REFUND_STATUSES, true);
            if ($countsAsApproved) {
                $approvedRefundTotal += $refundAmount;
            }
            if ($statusKey === 'diajukan') {
                $pendingRefundCount++;
            }

            $refunds[] = [
                'id' => (int) $ref->id_refund,
                'refund_code' => $refundCode,
                'code' => $txCode,
                'room' => $room,
                'customer' => $customer,
                'date' => $dateStr,
                'date_label' => $submitted ? $submitted->translatedFormat('j M Y') : '-',
                'amount' => $refundAmount,
                'status' => $statusLabel,
                'status_key' => $statusKey,
                'is_approved' => $countsAsApproved,
            ];
        }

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
        if ($dateStart !== null || $dateEnd !== null) {
            $filterParts[] = 'Tanggal: '.($dateStart ?? '...').' s/d '.($dateEnd ?? '...');
        }
        if ($search !== '') {
            $filterParts[] = "Pencarian: \"{$search}\"";
        }

        return [
            'periodLabel' => $periodLabel,
            'filterSummary' => $filterParts === [] ? 'Semua Data Keuangan' : implode(' | ', $filterParts),
            'exportedAt' => $now->translatedFormat('d M Y, H:i').' WIB',
            'exportedBy' => $exportedBy,
            'summary' => [
                'total_income' => $totalIncome,
                'approved_refund_total' => $approvedRefundTotal,
                'all_refund_total' => $allRefundTotal,
                'net_income' => $totalIncome - $approvedRefundTotal,
                'transaction_count' => count($transactions),
                'refund_count' => count($refunds),
                'pending_refund_count' => $pendingRefundCount,
            ],
            'transactions' => $transactions,
            'refunds' => $refunds,
        ];
    }

    private function formatTransactionItem(?Transaksi $trx): string
    {
        if (! $trx) {
            return '-';
        }

        $snapshot = is_array($trx->snapshot_harga) ? $trx->snapshot_harga : [];
        $isMenuOnly = ($snapshot['tipe_pesanan'] ?? null) === 'menu'
            || ((int) $trx->subtotal_ruangan === 0 && (int) $trx->subtotal_menu > 0);

        $seatCodes = $trx->detailKursi
            ->map(fn ($dk) => $dk->kursi?->kode_kursi)
            ->filter()
            ->values()
            ->all();

        if (empty($seatCodes) && ! empty($snapshot['kode_kursi'])) {
            $seatCodes = (array) $snapshot['kode_kursi'];
        }

        $seatSuffix = ! empty($seatCodes) ? ' (Kursi '.implode(', ', $seatCodes).')' : '';
        $roomName = $trx->ruangan?->nama_ruangan ?? ($isMenuOnly ? 'Area Cafe' : 'Ruangan Coworking');

        if ($isMenuOnly) {
            $isOffline = in_array((string) $trx->sumber_transaksi, ['walkin', 'offline_kasir'], true);
            $channelTag = $isOffline ? 'Menu Offline' : 'Pesanan Menu';
            $menuSummary = $trx->detailMenu
                ->map(fn ($dm) => $dm->jumlah.'x '.$dm->nama_item_saat_pesan)
                ->implode(', ');

            return $menuSummary !== ''
                ? "{$channelTag} — {$roomName}{$seatSuffix} ({$menuSummary})"
                : "{$channelTag} — {$roomName}{$seatSuffix}";
        }

        return "{$roomName}{$seatSuffix}";
    }

    private function formatPaymentMethod(?Pembayaran $pay, ?Transaksi $trx): string
    {
        if (! $pay) {
            return 'Belum Dibayar';
        }

        $rawMethod = (string) ($pay->metode_pembayaran ?? '');
        $methodLabel = match ($rawMethod) {
            'kartu_bank' => 'Kartu Bank',
            'e_wallet' => 'E-Wallet',
            'qris' => 'QRIS',
            'tunai' => 'Tunai',
            '' => ucfirst((string) $pay->penyedia_pembayaran),
            default => strtoupper(str_replace('_', ' ', $rawMethod)),
        };

        $snapshot = is_array($trx?->snapshot_harga) ? $trx->snapshot_harga : [];
        $channel = $snapshot['channel_pembayaran'] ?? null;

        return $channel ? "{$methodLabel} ({$channel})" : $methodLabel;
    }
}
