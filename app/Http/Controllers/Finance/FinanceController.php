<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Refund;
use App\Models\RiwayatStatusTransaksi;
use App\Models\Transaksi;
use App\Services\AuditLogService;
use App\Services\FinanceReportExportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FinanceController extends Controller
{
    private const APPROVED_REFUND_STATUSES = ['disetujui', 'diproses', 'berhasil'];

    public function __construct(
        private readonly AuditLogService $auditLog,
        private readonly FinanceReportExportService $reportExport
    ) {}

    public function dashboard(): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz)->locale('id');

        $paidPayments = Pembayaran::query()
            ->whereIn('status_pembayaran', ['lunas', 'refund_sebagian'])
            ->get();

        $cashIn = (int) $paidPayments->sum('jumlah_dibayar');
        $totalTransactions = (int) Transaksi::query()->count();

        $allRefunds = Refund::query()->get();
        $refundCount = $allRefunds->count();
        $pendingRefunds = $allRefunds->where('status_refund', 'diajukan')->count();
        $refundTotalAmount = (int) $allRefunds
            ->whereNotIn('status_refund', ['ditolak', 'gagal'])
            ->sum('total_dana_refund');

        // 6 bulan terakhir (berakhir di bulan berjalan)
        $startMonth = $now->copy()->startOfMonth()->subMonths(5);
        $monthBuckets = [];
        for ($i = 0; $i < 6; $i++) {
            $m = $startMonth->copy()->addMonths($i)->locale('id');
            $key = $m->format('Y-m');
            $monthBuckets[$key] = [
                'month' => $m->translatedFormat('M'),
                'year' => $m->format('Y'),
                'amount_rp' => 0,
                'is_latest' => $i === 5,
                'index' => $i,
            ];
        }

        foreach ($paidPayments as $pay) {
            $paidAt = ($pay->waktu_bayar ?? $pay->tanggal_dibuat)?->copy()->timezone($tz);
            if (! $paidAt) {
                continue;
            }
            $key = $paidAt->format('Y-m');
            if (isset($monthBuckets[$key])) {
                $monthBuckets[$key]['amount_rp'] += (int) $pay->jumlah_dibayar;
            }
        }

        $monthlyRevenue = [];
        foreach ($monthBuckets as $bucket) {
            $amount = (int) $bucket['amount_rp'];
            $color = match (true) {
                $bucket['is_latest'] => 'bg-[#94DD22]',
                $bucket['index'] >= 3 => 'bg-[#1B3800]',
                default => 'bg-[#D7F59E]',
            };

            $monthlyRevenue[] = [
                'month' => $bucket['month'],
                'label' => $this->formatShortRupiah($amount),
                'value' => $amount,
                'color' => $color,
                'is_latest' => $bucket['is_latest'],
            ];
        }

        // Proporsi Menu F&B vs Ruangan Coworking dari transaksi yang sudah dibayar
        $paidTransactions = Transaksi::query()
            ->where(function ($q): void {
                $q->whereIn('status_transaksi', ['terkonfirmasi', 'checkin', 'selesai'])
                    ->orWhereHas('pembayaran', fn ($pq) => $pq->whereIn('status_pembayaran', ['lunas', 'refund_sebagian']));
            })
            ->get(['subtotal_menu', 'subtotal_ruangan']);

        $totalMenuSubtotal = (int) $paidTransactions->sum('subtotal_menu');
        $totalRoomSubtotal = (int) $paidTransactions->sum('subtotal_ruangan');
        $combinedSubtotal = $totalMenuSubtotal + $totalRoomSubtotal;

        $menuSharePct = $combinedSubtotal > 0 ? round(($totalMenuSubtotal / $combinedSubtotal) * 100, 1) : 0.0;
        $roomSharePct = $combinedSubtotal > 0 ? round(100 - $menuSharePct, 1) : 0.0;

        $avgMonthlyRp = (int) round(array_sum(array_column($monthlyRevenue, 'value')) / max(1, count($monthlyRevenue)));

        $prevMonthRp = $monthlyRevenue[4]['value'] ?? 0;
        $currMonthRp = $monthlyRevenue[5]['value'] ?? 0;
        if ($prevMonthRp > 0) {
            $growthPct = round((($currMonthRp - $prevMonthRp) / $prevMonthRp) * 100, 1);
            $growthLabel = ($growthPct >= 0 ? '+' : '').number_format($growthPct, 1, ',', '.').'% MoM';
        } elseif ($currMonthRp > 0) {
            $growthLabel = 'Aktif Bulan Ini';
        } else {
            $growthLabel = 'Belum Ada Omset';
        }

        $firstMonthLabel = $startMonth->copy()->locale('id')->translatedFormat('M');
        $lastMonthLabel = $now->translatedFormat('M Y');
        $chartSubtitle = "Total pendapatan Menu & Ruangan ({$firstMonthLabel} – {$lastMonthLabel})";

        return view('finance.dashboard', [
            'periodLabel' => $now->translatedFormat('F Y'),
            'pendingRefundBadge' => $pendingRefunds,
            'summary' => [
                'cash_in' => $cashIn,
                'total_transactions' => $totalTransactions,
                'refund_count' => $refundCount,
                'pending_refunds' => $pendingRefunds,
                'refund_total_amount' => $refundTotalAmount,
            ],
            'monthlyRevenue' => $monthlyRevenue,
            'chartSubtitle' => $chartSubtitle,
            'growthLabel' => $growthLabel,
            'menuSharePct' => $menuSharePct,
            'roomSharePct' => $roomSharePct,
            'avgMonthlyLabel' => $this->formatAverageRupiah($avgMonthlyRp),
        ]);
    }

    public function refunds(): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');

        $refundModels = Refund::query()
            ->with([
                'transaksi.ruangan',
                'transaksi.detailKursi.kursi',
                'transaksi.detailMenu',
                'transaksi.pelanggan',
                'pembayaran',
                'pengaju',
                'pemeriksa',
            ])
            ->orderByDesc('waktu_diajukan')
            ->orderByDesc('id_refund')
            ->get();

        $pendingRefunds = $refundModels->where('status_refund', 'diajukan')->count();

        $refunds = $refundModels
            ->map(fn (Refund $refund): array => $this->formatRefundItem($refund, $tz))
            ->values()
            ->all();

        return view('finance.refunds', [
            'refunds' => $refunds,
            'pendingRefundBadge' => $pendingRefunds,
        ]);
    }

    public function approveRefund(Request $request, Refund $refund): JsonResponse|RedirectResponse
    {
        $actor = $request->user();

        if ((int) $refund->id_pengaju === (int) $actor->id_pengguna) {
            return $this->refundErrorResponse(
                $request,
                'Anda tidak dapat menyetujui pengajuan refund yang diajukan oleh akun Anda sendiri.',
                403
            );
        }

        $validated = $request->validate([
            'catatan_keputusan' => ['nullable', 'string', 'max:255'],
        ], [
            'catatan_keputusan.max' => 'Catatan keputusan maksimal 255 karakter.',
        ]);

        $note = trim((string) ($validated['catatan_keputusan'] ?? ''));

        $result = DB::transaction(function () use ($refund, $actor, $note, $request): array {
            /** @var Refund $locked */
            $locked = Refund::query()
                ->where('id_refund', $refund->id_refund)
                ->lockForUpdate()
                ->firstOrFail();

            if ((string) $locked->status_refund !== 'diajukan') {
                return ['ok' => false, 'status' => 422, 'message' => 'Pengajuan refund ini sudah diproses sebelumnya.'];
            }

            $oldValues = [
                'status_refund' => $locked->status_refund,
                'id_pemeriksa' => $locked->id_pemeriksa,
                'alasan_ditolak' => $locked->alasan_ditolak,
                'catatan_keputusan' => $locked->catatan_keputusan,
            ];

            $locked->update([
                'status_refund' => 'disetujui',
                'id_pemeriksa' => $actor->id_pengguna,
                'alasan_ditolak' => null,
                'catatan_keputusan' => $note !== '' ? $note : null,
                'waktu_diputuskan' => now(),
            ]);

            $this->auditLog->record(
                aksi: 'setujui_refund',
                modul: 'refund',
                pelaku: $actor,
                tabelTarget: 'refund',
                idTarget: (int) $locked->id_refund,
                nilaiLama: $oldValues,
                nilaiBaru: [
                    'kode_refund' => $locked->kode_refund,
                    'status_refund' => $locked->status_refund,
                    'id_pemeriksa' => $locked->id_pemeriksa,
                    'catatan_keputusan' => $locked->catatan_keputusan,
                ],
                alamatIp: $request->ip()
            );

            return ['ok' => true, 'refund' => $locked];
        });

        if (! $result['ok']) {
            return $this->refundErrorResponse($request, $result['message'], $result['status']);
        }

        /** @var Refund $updated */
        $updated = $result['refund']->load([
            'transaksi.ruangan',
            'transaksi.detailKursi.kursi',
            'transaksi.detailMenu',
            'transaksi.pelanggan',
            'pembayaran',
            'pengaju',
            'pemeriksa',
        ]);

        $tz = config('app.timezone', 'Asia/Jakarta');
        $formatted = $this->formatRefundItem($updated, $tz);
        $pendingCount = Refund::query()->where('status_refund', 'diajukan')->count();
        $message = "Refund {$updated->kode_refund} berhasil disetujui.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'refund' => $formatted,
                'pending_count' => $pendingCount,
            ]);
        }

        return redirect()->route('finance.refunds')->with('success', $message);
    }

    public function rejectRefund(Request $request, Refund $refund): JsonResponse|RedirectResponse
    {
        $actor = $request->user();

        if ((int) $refund->id_pengaju === (int) $actor->id_pengguna) {
            return $this->refundErrorResponse(
                $request,
                'Anda tidak dapat menolak pengajuan refund yang diajukan oleh akun Anda sendiri.',
                403
            );
        }

        $rawReason = $request->input('alasan_ditolak');
        if (is_string($rawReason)) {
            $request->merge([
                'alasan_ditolak' => trim($rawReason),
            ]);
        }

        $validated = $request->validate([
            'alasan_ditolak' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'alasan_ditolak.required' => 'Alasan penolakan refund wajib diisi.',
            'alasan_ditolak.min' => 'Alasan penolakan minimal 3 karakter.',
            'alasan_ditolak.max' => 'Alasan penolakan maksimal 255 karakter.',
        ]);

        $reason = $validated['alasan_ditolak'];

        $result = DB::transaction(function () use ($refund, $actor, $reason, $request): array {
            /** @var Refund $locked */
            $locked = Refund::query()
                ->where('id_refund', $refund->id_refund)
                ->lockForUpdate()
                ->firstOrFail();

            if ((string) $locked->status_refund !== 'diajukan') {
                return ['ok' => false, 'status' => 422, 'message' => 'Pengajuan refund ini sudah diproses sebelumnya.'];
            }

            $oldValues = [
                'status_refund' => $locked->status_refund,
                'id_pemeriksa' => $locked->id_pemeriksa,
                'alasan_ditolak' => $locked->alasan_ditolak,
                'catatan_keputusan' => $locked->catatan_keputusan,
            ];

            $locked->update([
                'status_refund' => 'ditolak',
                'id_pemeriksa' => $actor->id_pengguna,
                'alasan_ditolak' => $reason,
                'catatan_keputusan' => $reason,
                'waktu_diputuskan' => now(),
            ]);

            $this->auditLog->record(
                aksi: 'tolak_refund',
                modul: 'refund',
                pelaku: $actor,
                tabelTarget: 'refund',
                idTarget: (int) $locked->id_refund,
                nilaiLama: $oldValues,
                nilaiBaru: [
                    'kode_refund' => $locked->kode_refund,
                    'status_refund' => $locked->status_refund,
                    'id_pemeriksa' => $locked->id_pemeriksa,
                    'alasan_ditolak' => $locked->alasan_ditolak,
                    'catatan_keputusan' => $locked->catatan_keputusan,
                ],
                alamatIp: $request->ip()
            );

            return ['ok' => true, 'refund' => $locked];
        });

        if (! $result['ok']) {
            return $this->refundErrorResponse($request, $result['message'], $result['status']);
        }

        /** @var Refund $updated */
        $updated = $result['refund']->load([
            'transaksi.ruangan',
            'transaksi.detailKursi.kursi',
            'transaksi.detailMenu',
            'transaksi.pelanggan',
            'pembayaran',
            'pengaju',
            'pemeriksa',
        ]);

        $tz = config('app.timezone', 'Asia/Jakarta');
        $formatted = $this->formatRefundItem($updated, $tz);
        $pendingCount = Refund::query()->where('status_refund', 'diajukan')->count();
        $message = "Refund {$updated->kode_refund} telah ditolak dengan alasan tercatat.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'refund' => $formatted,
                'pending_count' => $pendingCount,
            ]);
        }

        return redirect()->route('finance.refunds')->with('success', $message);
    }

    public function transactions(Request $request): View
    {
        $pendingRefunds = Refund::query()
            ->where('status_refund', 'diajukan')
            ->count();

        $txData = $this->buildTransactionsData(
            exportedBy: (string) ($request->user()?->nama ?? 'Finance')
        );

        return view('finance.transactions', [
            'periodLabel' => $txData['periodLabel'],
            'summary' => $txData['summary'],
            'transactions' => $txData['transactions'],
            'pendingRefundBadge' => $pendingRefunds,
            'exportPdfUrl' => route('finance.transactions.export.pdf'),
            'exportExcelUrl' => route('finance.transactions.export.excel'),
        ]);
    }

    public function exportTransactionsPdf(Request $request): Response
    {
        $filters = $this->validateTransactionFilters($request);
        $txData = $this->buildTransactionsData(
            search: $filters['search'],
            status: $filters['status'],
            dateStart: $filters['date_start'],
            dateEnd: $filters['date_end'],
            exportedBy: (string) ($request->user()?->nama ?? 'Finance')
        );

        $binary = $this->reportExport->buildTransactionsPdfBinary($txData);
        $dateSuffix = Carbon::now(config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d');
        $filename = "riwayat-transaksi-finance-{$dateSuffix}.pdf";

        $this->auditLog->record(
            aksi: 'ekspor_riwayat_transaksi_pdf',
            modul: 'riwayat_transaksi',
            pelaku: $request->user(),
            tabelTarget: 'transaksi',
            nilaiBaru: [
                'format' => 'pdf',
                'search' => $filters['search'],
                'status' => $filters['status'],
                'date_start' => $filters['date_start'],
                'date_end' => $filters['date_end'],
                'jumlah_row' => count($txData['transactions']),
                'total' => $txData['summary']['total_amount'],
            ],
            alamatIp: $request->ip()
        );

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportTransactionsExcel(Request $request): Response
    {
        $filters = $this->validateTransactionFilters($request);
        $txData = $this->buildTransactionsData(
            search: $filters['search'],
            status: $filters['status'],
            dateStart: $filters['date_start'],
            dateEnd: $filters['date_end'],
            exportedBy: (string) ($request->user()?->nama ?? 'Finance')
        );

        $binary = $this->reportExport->buildTransactionsExcelBinary($txData);
        $dateSuffix = Carbon::now(config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d');
        $filename = "riwayat-transaksi-finance-{$dateSuffix}.xlsx";

        $this->auditLog->record(
            aksi: 'ekspor_riwayat_transaksi_excel',
            modul: 'riwayat_transaksi',
            pelaku: $request->user(),
            tabelTarget: 'transaksi',
            nilaiBaru: [
                'format' => 'xlsx',
                'search' => $filters['search'],
                'status' => $filters['status'],
                'date_start' => $filters['date_start'],
                'date_end' => $filters['date_end'],
                'jumlah_row' => count($txData['transactions']),
                'total' => $txData['summary']['total_amount'],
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
     * @return array{search: string, status: string, date_start: ?string, date_end: ?string}
     */
    private function validateTransactionFilters(Request $request): array
    {
        $rawSearch = $request->query('search');
        if (is_string($rawSearch)) {
            $request->merge(['search' => trim($rawSearch)]);
        }

        $rawStatus = $request->query('status');
        if (is_string($rawStatus)) {
            $request->merge(['status' => trim($rawStatus)]);
        }

        $rules = [
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'string', 'in:semua,terkonfirmasi,checkin,selesai,menunggu_pembayaran,dibatalkan,kedaluwarsa,no_show'],
            'date_start' => ['nullable', 'date_format:Y-m-d'],
            'date_end' => ['nullable', 'date_format:Y-m-d'],
        ];

        if ($request->filled('date_start') && $request->filled('date_end')) {
            $rules['date_end'][] = 'after_or_equal:date_start';
        }

        $validated = $request->validate($rules, [
            'status.in' => 'Filter status transaksi tidak valid.',
            'date_start.date_format' => 'Format tanggal mulai tidak valid (YYYY-MM-DD).',
            'date_end.date_format' => 'Format tanggal akhir tidak valid (YYYY-MM-DD).',
            'date_end.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal mulai.',
        ]);

        return [
            'search' => trim((string) ($validated['search'] ?? '')),
            'status' => (string) ($validated['status'] ?? 'semua'),
            'date_start' => $validated['date_start'] ?? null,
            'date_end' => $validated['date_end'] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildTransactionsData(
        string $search = '',
        string $status = 'semua',
        ?string $dateStart = null,
        ?string $dateEnd = null,
        string $exportedBy = 'Finance'
    ): array {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz)->locale('id');
        $searchLower = mb_strtolower($search);
        $statusFilter = $status !== '' ? $status : 'semua';

        $transaksis = Transaksi::query()
            ->with([
                'pelanggan',
                'kasirPencatat',
                'ruangan' => fn ($q) => $q->withTrashed(),
                'detailKursi.kursi',
                'detailMenu',
                'pembayaran',
                'riwayatStatus.pelaku',
            ])
            ->latest('tanggal_dibuat')
            ->get();

        $paidCount = 0;
        $paidAmount = 0;
        $pendingCount = 0;
        $pendingAmount = 0;
        $cancelledCount = 0;
        $totalAmount = 0;
        $omzetMenu = 0;
        $omzetRuangan = 0;
        $qrisCount = 0;
        $tunaiCount = 0;

        $transactions = [];

        foreach ($transaksis as $trx) {
            $latestPayment = $trx->pembayaran->sortByDesc('id_pembayaran')->first();
            $created = ($latestPayment?->waktu_bayar ?? $trx->tanggal_dibuat)?->copy()->timezone($tz)->locale('id');
            $dateStr = $created ? $created->format('Y-m-d') : '';
            $dateLabel = $created ? $created->translatedFormat('j M Y · H:i').' WIB' : '-';

            $statusKey = (string) $trx->status_transaksi;
            $statusLabel = match ($statusKey) {
                'menunggu_pembayaran' => 'Menunggu Bayar',
                'terkonfirmasi' => 'Booked',
                'checkin' => 'Check-in',
                'checkout' => 'Check-out',
                'disiapkan' => 'Disiapkan',
                'telah_disajikan' => 'Telah disajikan',
                'selesai' => 'Selesai',
                'dibatalkan' => 'Dibatalkan',
                'kedaluwarsa' => 'Kedaluwarsa',
                'no_show' => 'No Show',
                default => ucfirst(str_replace('_', ' ', $statusKey)),
            };

            $code = (string) $trx->kode_transaksi;
            $customer = (string) ($trx->nama_tamu ?: ($trx->pelanggan?->nama ?? 'Tamu'));
            $room = $this->formatTransactionItem($trx);
            $method = $this->formatPaymentMethod($latestPayment, $trx);
            $total = (int) $trx->total_bayar;

            $snapshot = is_array($trx->snapshot_harga) ? $trx->snapshot_harga : [];
            $isMenuOnly = ($snapshot['tipe_pesanan'] ?? null) === 'menu'
                || ((int) $trx->subtotal_ruangan === 0 && (int) $trx->subtotal_menu > 0);

            $omzetMenu += (int) $trx->subtotal_menu;
            $omzetRuangan += (int) $trx->subtotal_ruangan;
            if (str_contains(mb_strtolower($method), 'qris')) {
                $qrisCount++;
            } elseif (str_contains(mb_strtolower($method), 'tunai')) {
                $tunaiCount++;
            }

            if ($statusFilter !== 'semua' && $statusKey !== $statusFilter) {
                continue;
            }

            if ($searchLower !== '') {
                $haystack = mb_strtolower("{$code} {$customer} {$room} {$method} {$statusLabel}");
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

            $isPaid = in_array($statusKey, ['terkonfirmasi', 'checkin', 'selesai'], true);
            $totalAmount += $total;

            if ($isPaid) {
                $paidCount++;
                $paidAmount += $total;
            } elseif ($statusKey === 'menunggu_pembayaran') {
                $pendingCount++;
                $pendingAmount += $total;
            } else {
                $cancelledCount++;
            }

            $createdLabel = $created ? $created->translatedFormat('d M Y, H:i').' WIB' : '-';
            $history = $trx->riwayatStatus->sortByDesc('waktu_kejadian')->values();
            $statusHistory = $history->map(fn (RiwayatStatusTransaksi $row): array => [
                'label' => trim(
                    ($row->status_sebelumnya ? $this->formatStatusHistoryLabel($row->status_sebelumnya).' → ' : '')
                    .$this->formatStatusHistoryLabel((string) $row->status_sesudahnya)
                ),
                'actor' => (string) ($row->pelaku?->nama ?? 'Sistem'),
                'time' => $row->waktu_kejadian
                    ? $row->waktu_kejadian->copy()->timezone($tz)->locale('id')->translatedFormat('d M Y · H:i').' WIB'
                    : '-',
                'reason' => (string) ($row->alasan ?? ''),
            ])->all();

            if ($statusHistory === []) {
                $statusHistory[] = [
                    'label' => 'Membuat Pesanan ('.$statusLabel.')',
                    'actor' => (string) ($trx->kasirPencatat?->nama ?? 'Kasir'),
                    'time' => $createdLabel,
                    'reason' => '',
                ];
            }

            $itemLines = [];
            $breakdown = [];
            if (! $isMenuOnly) {
                $hours = ($trx->waktu_mulai && $trx->waktu_selesai)
                    ? (int) round($trx->waktu_mulai->diffInMinutes($trx->waktu_selesai) / 60)
                    : 0;
                $roomName = $trx->ruangan?->nama_ruangan ?? 'Ruangan Coworking';
                $itemLines[] = 'Booking '.$roomName.($hours > 0 ? " ({$hours} Jam)" : '');
                if ((int) $trx->subtotal_ruangan > 0) {
                    $breakdown[] = (int) $trx->subtotal_ruangan;
                }
                if ((int) $trx->subtotal_menu > 0) {
                    $breakdown[] = (int) $trx->subtotal_menu;
                }
            }
            foreach ($trx->detailMenu as $detailMenu) {
                $itemLines[] = $detailMenu->jumlah.'x '.$detailMenu->nama_item_saat_pesan;
                if ($isMenuOnly && (int) $detailMenu->subtotal > 0) {
                    $breakdown[] = (int) $detailMenu->subtotal;
                }
            }
            if ($breakdown === []) {
                $breakdown[] = $isMenuOnly ? (int) $trx->subtotal_menu : (int) $trx->subtotal_ruangan;
            }

            $seatCodes = $trx->detailKursi
                ->map(fn ($dk) => $dk->kursi?->kode_kursi)
                ->filter()
                ->values()
                ->all();
            if (empty($seatCodes) && ! empty($snapshot['kode_kursi'])) {
                $seatCodes = (array) $snapshot['kode_kursi'];
            }

            $location = $this->formatTransactionLocation($trx, $isMenuOnly, $snapshot, $seatCodes);
            $orderLabel = $trx->orderNumber();

            $transactions[] = [
                'code' => $code,
                'customer' => $customer,
                'room' => $room,
                'method' => $method,
                'date' => $dateStr,
                'date_label' => $dateLabel,
                'total' => $total,
                'status' => $statusLabel,
                'status_key' => $statusKey,
                'is_paid' => $isPaid,
                'receipt_url' => route('admin.orders.receipt', $trx),
                'order_label' => $orderLabel,
                'order_type' => $isMenuOnly ? 'Makanan' : 'Ruangan',
                'created_by' => (string) ($trx->kasirPencatat?->nama ?? 'Kasir / Sistem'),
                'created_label' => $createdLabel,
                'location' => $location,
                'customer_location' => $customer.' · '.$location,
                'item_lines' => $itemLines,
                'items_summary' => implode(' + ', $itemLines),
                'amount_lines' => $breakdown,
                'status_history' => $statusHistory,
                'notes_count' => count($statusHistory),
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

        $statusLabelMap = [
            'terkonfirmasi' => 'Booked',
            'checkin' => 'Check-in',
            'selesai' => 'Selesai',
            'menunggu_pembayaran' => 'Menunggu Bayar',
            'dibatalkan' => 'Dibatalkan',
            'kedaluwarsa' => 'Kedaluwarsa',
            'no_show' => 'No Show',
        ];

        $filterParts = [];
        if ($dateStart !== null || $dateEnd !== null) {
            $startLabel = $dateStart ? Carbon::createFromFormat('Y-m-d', $dateStart, $tz)->locale('id')->translatedFormat('d M Y') : 'Awal';
            $endLabel = $dateEnd ? Carbon::createFromFormat('Y-m-d', $dateEnd, $tz)->locale('id')->translatedFormat('d M Y') : 'Sekarang';
            $filterParts[] = "Tanggal: {$startLabel} s/d {$endLabel}";
        }
        if ($statusFilter !== 'semua') {
            $filterParts[] = 'Status: '.($statusLabelMap[$statusFilter] ?? ucfirst($statusFilter));
        }
        if ($search !== '') {
            $filterParts[] = "Pencarian: \"{$search}\"";
        }

        return [
            'periodLabel' => $periodLabel,
            'exportedAt' => $now->translatedFormat('d M Y, H:i').' WIB',
            'exportedBy' => $exportedBy,
            'filterSummary' => $filterParts !== [] ? implode(' · ', $filterParts) : 'Semua Transaksi',
            'summary' => [
                'total_count' => count($transactions),
                'paid_count' => $paidCount,
                'paid_amount' => $paidAmount,
                'pending_count' => $pendingCount,
                'pending_amount' => $pendingAmount,
                'cancelled_count' => $cancelledCount,
                'total_amount' => $totalAmount,
                'omzet_menu' => $omzetMenu,
                'omzet_ruangan' => $omzetRuangan,
                'omzet_ruangan_menu' => $omzetMenu + $omzetRuangan,
                'qris_count' => $qrisCount,
                'tunai_count' => $tunaiCount,
            ],
            'transactions' => $transactions,
        ];
    }

    public function reports(Request $request): View
    {
        $pendingRefunds = Refund::query()
            ->where('status_refund', 'diajukan')
            ->count();

        $viewData = $this->buildFinancialViewData();

        return view('finance.reports', [
            'periodLabel' => $viewData['periodLabel'],
            'pendingRefundBadge' => $pendingRefunds,
            'summary' => $viewData['summary'],
            'transactions' => $viewData['transactions'],
            'refunds' => $viewData['refunds'],
            'initialFilters' => $this->parseViewFilters($request),
            'exportPdfUrl' => route('finance.reports.export.pdf'),
            'exportExcelUrl' => route('finance.reports.export.excel'),
        ]);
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
    private function buildFinancialViewData(): array
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz)->locale('id');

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
            $totalIncome += $amount;

            $transactions[] = [
                'code' => (string) $trx->kode_transaksi,
                'room' => $this->formatTransactionItem($trx),
                'buyer' => (string) ($trx->nama_tamu ?: ($trx->pelanggan?->nama ?? 'Tamu')),
                'method' => $this->formatPaymentMethod($paidPayment, $trx),
                'paid_at' => $paidAt ? $paidAt->translatedFormat('j M Y · H:i').' WIB' : '-',
                'date' => $paidAt ? $paidAt->format('Y-m-d') : '',
                'amount' => $amount,
            ];
        }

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
                'refund_code' => (string) $ref->kode_refund,
                'code' => (string) ($trx?->kode_transaksi ?? '-'),
                'room' => $this->formatTransactionItem($trx),
                'customer' => (string) ($trx?->nama_tamu ?: ($ref->pengaju?->nama ?: ($trx?->pelanggan?->nama ?? 'Pelanggan'))),
                'date' => $submitted ? $submitted->format('Y-m-d') : '',
                'date_label' => $submitted ? $submitted->translatedFormat('j M Y') : '-',
                'amount' => $refundAmount,
                'status' => $statusLabel,
                'status_key' => $statusKey,
                'is_approved' => $countsAsApproved,
            ];
        }

        return [
            'periodLabel' => 'Periode '.$now->translatedFormat('F Y'),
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

    public function exportReportsPdf(Request $request): Response
    {
        $filters = $this->validateReportFilters($request);
        $reportData = $this->buildReportData(
            search: $filters['search'],
            dateStart: $filters['date_start'],
            dateEnd: $filters['date_end'],
            exportedBy: (string) ($request->user()?->nama ?? 'Finance')
        );

        $binary = $this->reportExport->buildPdfBinary($reportData);
        $dateSuffix = Carbon::now(config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d');
        $filename = "laporan-keuangan-finance-{$dateSuffix}.pdf";

        $this->auditLog->record(
            aksi: 'ekspor_laporan_pdf',
            modul: 'laporan_keuangan',
            pelaku: $request->user(),
            tabelTarget: 'transaksi',
            nilaiBaru: [
                'format' => 'pdf',
                'search' => $filters['search'],
                'date_start' => $filters['date_start'],
                'date_end' => $filters['date_end'],
                'jumlah_row' => count($reportData['incomes']),
                'total' => $reportData['incomeSummary']['total'],
            ],
            alamatIp: $request->ip()
        );

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportReportsExcel(Request $request): Response
    {
        $filters = $this->validateReportFilters($request);
        $reportData = $this->buildReportData(
            search: $filters['search'],
            dateStart: $filters['date_start'],
            dateEnd: $filters['date_end'],
            exportedBy: (string) ($request->user()?->nama ?? 'Finance')
        );

        $binary = $this->reportExport->buildExcelBinary($reportData);
        $dateSuffix = Carbon::now(config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d');
        $filename = "laporan-keuangan-finance-{$dateSuffix}.xlsx";

        $this->auditLog->record(
            aksi: 'ekspor_laporan_excel',
            modul: 'laporan_keuangan',
            pelaku: $request->user(),
            tabelTarget: 'transaksi',
            nilaiBaru: [
                'format' => 'xlsx',
                'search' => $filters['search'],
                'date_start' => $filters['date_start'],
                'date_end' => $filters['date_end'],
                'jumlah_row' => count($reportData['incomes']),
                'total' => $reportData['incomeSummary']['total'],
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
        $rules = [
            'search' => ['nullable', 'string', 'max:150'],
            'date_start' => ['nullable', 'date_format:Y-m-d'],
            'date_end' => ['nullable', 'date_format:Y-m-d'],
        ];

        if ($request->filled('date_start') && $request->filled('date_end')) {
            $rules['date_end'][] = 'after_or_equal:date_start';
        }

        $validated = $request->validate($rules, [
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
     * @return array<string, mixed>
     */
    private function buildReportData(
        string $search = '',
        ?string $dateStart = null,
        ?string $dateEnd = null,
        string $exportedBy = 'Finance'
    ): array {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz)->locale('id');

        $paidTransaksis = Transaksi::query()
            ->with(['pelanggan', 'ruangan', 'detailKursi.kursi', 'detailMenu', 'pembayaran'])
            ->where(function ($q): void {
                $q->whereHas('pembayaran', fn ($pq) => $pq->whereIn('status_pembayaran', ['lunas', 'refund_sebagian']))
                    ->orWhereIn('status_transaksi', ['terkonfirmasi', 'checkin', 'selesai']);
            })
            ->latest('tanggal_dibuat')
            ->get();

        $searchLower = mb_strtolower($search);

        $bookingIncome = 0;
        $foodOnlineIncome = 0;
        $foodOfflineIncome = 0;
        $totalIncome = 0;

        $incomes = [];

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

            $isOffline = in_array((string) $trx->sumber_transaksi, ['walkin', 'offline_kasir'], true);
            $rowBooking = (int) $trx->subtotal_ruangan;
            $rowFoodOffline = $isOffline ? (int) $trx->subtotal_menu : 0;
            $rowFoodOnline = $isOffline ? 0 : (int) $trx->subtotal_menu;

            $bookingIncome += $rowBooking;
            $foodOfflineIncome += $rowFoodOffline;
            $foodOnlineIncome += $rowFoodOnline;
            $totalIncome += $amount;

            $incomes[] = [
                'code' => $code,
                'room' => $room,
                'buyer' => $buyer,
                'method' => $method,
                'date' => $dateStr,
                'date_label' => $paidAt ? $paidAt->translatedFormat('j M Y') : '-',
                'amount' => $amount,
                'booking_amount' => $rowBooking,
                'food_online_amount' => $rowFoodOnline,
                'food_offline_amount' => $rowFoodOffline,
            ];
        }

        $filterParts = [];
        if ($dateStart !== null || $dateEnd !== null) {
            $startLabel = $dateStart ? Carbon::createFromFormat('Y-m-d', $dateStart, $tz)->locale('id')->translatedFormat('d M Y') : 'Awal';
            $endLabel = $dateEnd ? Carbon::createFromFormat('Y-m-d', $dateEnd, $tz)->locale('id')->translatedFormat('d M Y') : 'Sekarang';
            $filterParts[] = "Tanggal: {$startLabel} s/d {$endLabel}";
        }
        if ($search !== '') {
            $filterParts[] = "Pencarian: \"{$search}\"";
        }

        return [
            'periodLabel' => 'Periode '.$now->translatedFormat('F Y'),
            'exportedAt' => $now->translatedFormat('d M Y, H:i').' WIB',
            'exportedBy' => $exportedBy,
            'filterSummary' => $filterParts !== [] ? implode(' · ', $filterParts) : 'Semua Data',
            'incomeSummary' => [
                'booking' => $bookingIncome,
                'food_online' => $foodOnlineIncome,
                'food_offline' => $foodOfflineIncome,
                'total' => $totalIncome,
            ],
            'incomes' => $incomes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatRefundItem(Refund $refund, string $tz): array
    {
        $trx = $refund->transaksi;
        $pay = $refund->pembayaran;
        $pengaju = $refund->pengaju;
        $pemeriksa = $refund->pemeriksa;

        $customerName = (string) ($trx?->nama_tamu ?: ($pengaju?->nama ?: ($trx?->pelanggan?->nama ?? 'Pelanggan')));
        $customerEmail = (string) ($trx?->email_tamu ?: ($pengaju?->email ?: ($trx?->pelanggan?->email ?? '-')));
        $customerPhone = (string) ($trx?->no_hp_tamu ?: ($pengaju?->no_hp ?: ($trx?->pelanggan?->no_hp ?? '-')));

        $itemName = $this->formatTransactionItem($trx);
        $schedule = $this->formatSchedule($trx, $tz);
        $paymentMethod = $this->formatPaymentMethod($pay, $trx);

        $refundMethodLabel = match ((string) $refund->metode_refund) {
            'midtrans_api' => 'Midtrans',
            'tunai' => 'Tunai',
            default => 'Transfer Bank',
        };
        $refundBank = filled($refund->no_rekening_tujuan)
            ? "{$refundMethodLabel} · {$refund->no_rekening_tujuan}"
            : $refundMethodLabel;

        $submitted = ($refund->waktu_diajukan ?? $refund->tanggal_dibuat)?->copy()->timezone($tz)->locale('id');
        $decided = $refund->waktu_diputuskan?->copy()->timezone($tz)->locale('id');

        $statusLabel = match ((string) $refund->status_refund) {
            'diajukan' => 'Menunggu',
            'disetujui' => 'Disetujui',
            'diproses' => 'Diproses',
            'berhasil' => 'Berhasil',
            'ditolak' => 'Ditolak',
            'gagal' => 'Gagal',
            default => ucfirst((string) $refund->status_refund),
        };

        return [
            'refund_id' => (int) $refund->id_refund,
            'id' => (string) $refund->kode_refund,
            'status' => $statusLabel,
            'status_key' => (string) $refund->status_refund,
            'tx' => (string) ($trx?->kode_transaksi ?? '-'),
            'customer' => $customerName,
            'email' => $customerEmail,
            'phone' => $customerPhone,
            'item_name' => $itemName,
            'schedule' => $schedule,
            'payment_method' => $paymentMethod,
            'refund_bank' => $refundBank,
            'refund_holder' => 'a.n. '.$customerName,
            'original_amount' => (int) $refund->nominal_kotor,
            'admin_fee' => (int) $refund->potongan_admin,
            'amount' => (int) $refund->total_dana_refund,
            'reason' => (string) $refund->alasan_refund,
            'reason_detail' => (string) $refund->alasan_refund,
            'submitted_at' => $submitted ? $submitted->translatedFormat('d M Y, H:i').' WIB' : '-',
            'date' => $submitted ? $submitted->format('Y-m-d') : '',
            'reject_note' => (string) ($refund->alasan_ditolak ?: ($refund->catatan_keputusan ?? '')),
            'decision_note' => (string) ($refund->catatan_keputusan ?? ''),
            'reviewer' => (string) ($pemeriksa?->nama ?? ''),
            'decided_at' => $decided ? $decided->translatedFormat('d M Y, H:i').' WIB' : '',
            'approve_url' => route('finance.refunds.approve', ['refund' => $refund->id_refund]),
            'reject_url' => route('finance.refunds.reject', ['refund' => $refund->id_refund]),
        ];
    }

    private function refundErrorResponse(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => false,
                'message' => $message,
            ], $status);
        }

        return redirect()->route('finance.refunds')->with('error', $message);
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

    private function formatStatusHistoryLabel(?string $status): string
    {
        return match ($status) {
            'menunggu_pembayaran' => 'Menunggu pembayaran',
            'terkonfirmasi' => 'Booked',
            'checkin' => 'Check-in',
            'checkout' => 'Check-out',
            'selesai' => 'Selesai',
            'disiapkan' => 'Disiapkan',
            'telah_disajikan' => 'Telah disajikan',
            'dibatalkan' => 'Dibatalkan',
            'kedaluwarsa' => 'Kedaluwarsa',
            'no_show' => 'No Show',
            null, '' => 'Dibuat',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @param  list<string>  $seatCodes
     */
    private function formatTransactionLocation(Transaksi $trx, bool $isMenuOnly, array $snapshot, array $seatCodes): string
    {
        if ($isMenuOnly) {
            $table = $snapshot['nomor_meja'] ?? $snapshot['meja'] ?? null;
            $area = $snapshot['lokasi_antar'] ?? $snapshot['lokasi_layanan'] ?? $snapshot['area_layanan'] ?? null;
            $parts = array_filter([filled($table) ? (string) $table : null, filled($area) ? (string) $area : null]);

            return $parts !== []
                ? implode(' · ', $parts).($trx->pelanggan ? ' (Member)' : '')
                : 'Area Cafe'.($trx->pelanggan ? ' (Member)' : '');
        }

        $roomName = $trx->ruangan?->nama_ruangan ?? 'Ruangan Coworking';
        $suffix = [];
        if ((int) $trx->jumlah_orang > 0) {
            $suffix[] = ((int) $trx->jumlah_orang).' tamu';
        }
        if ($seatCodes !== []) {
            $suffix[] = 'Kursi '.implode(', ', $seatCodes);
        }

        return $suffix !== [] ? $roomName.' ('.implode(', ', $suffix).')' : $roomName;
    }

    private function formatSchedule(?Transaksi $trx, string $tz): string
    {
        if (! $trx) {
            return '-';
        }

        $start = ($trx->waktu_mulai ?? $trx->tanggal_dibuat)?->copy()->timezone($tz)->locale('id');
        $end = $trx->waktu_selesai?->copy()->timezone($tz);

        if (! $start) {
            return '-';
        }

        $snapshot = is_array($trx->snapshot_harga) ? $trx->snapshot_harga : [];
        $isMenuOnly = ($snapshot['tipe_pesanan'] ?? null) === 'menu'
            || ((int) $trx->subtotal_ruangan === 0 && (int) $trx->subtotal_menu > 0);

        if ($isMenuOnly) {
            return $start->translatedFormat('d M Y, H:i').' WIB';
        }

        $endText = $end ? $end->format('H:i') : $start->copy()->addHour()->format('H:i');

        return $start->translatedFormat('d M Y, H:i').'–'.$endText.' WIB';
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

    private function formatShortRupiah(int $amount): string
    {
        if ($amount <= 0) {
            return 'Rp 0';
        }
        if ($amount >= 1_000_000) {
            return number_format($amount / 1_000_000, 1, ',', '.').' jt';
        }
        if ($amount >= 1_000) {
            return number_format($amount / 1_000, 0, ',', '.').' rb';
        }

        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    private function formatAverageRupiah(int $amount): string
    {
        if ($amount >= 1_000_000) {
            return 'Rp '.number_format($amount / 1_000_000, 1, ',', '.').' jt/bln';
        }

        return 'Rp '.number_format($amount, 0, ',', '.').'/bln';
    }
}
