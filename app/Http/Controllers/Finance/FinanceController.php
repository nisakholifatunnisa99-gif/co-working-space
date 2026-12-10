<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Refund;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\View\View;

class FinanceController extends Controller
{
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
                'month'     => $m->translatedFormat('M'),
                'year'      => $m->format('Y'),
                'amount_rp' => 0,
                'is_latest' => $i === 5,
                'index'     => $i,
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
                'month'     => $bucket['month'],
                'label'     => $this->formatShortRupiah($amount),
                'value'     => $amount,
                'color'     => $color,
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
            $growthLabel = ($growthPct >= 0 ? '+' : '') . number_format($growthPct, 1, ',', '.') . '% MoM';
        } elseif ($currMonthRp > 0) {
            $growthLabel = 'Aktif Bulan Ini';
        } else {
            $growthLabel = 'Belum Ada Omset';
        }

        $firstMonthLabel = $startMonth->copy()->locale('id')->translatedFormat('M');
        $lastMonthLabel = $now->translatedFormat('M Y');
        $chartSubtitle = "Total pendapatan Menu & Ruangan ({$firstMonthLabel} – {$lastMonthLabel})";

        return view('finance.dashboard', [
            'periodLabel'        => $now->translatedFormat('F Y'),
            'pendingRefundBadge' => $pendingRefunds,
            'summary'            => [
                'cash_in'             => $cashIn,
                'total_transactions'  => $totalTransactions,
                'refund_count'        => $refundCount,
                'pending_refunds'     => $pendingRefunds,
                'refund_total_amount' => $refundTotalAmount,
            ],
            'monthlyRevenue'     => $monthlyRevenue,
            'chartSubtitle'      => $chartSubtitle,
            'growthLabel'        => $growthLabel,
            'menuSharePct'       => $menuSharePct,
            'roomSharePct'       => $roomSharePct,
            'avgMonthlyLabel'    => $this->formatAverageRupiah($avgMonthlyRp),
        ]);
    }

    public function refunds(): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');

        $refundModels = Refund::query()
            ->with([
                'transaksi.ruangan',
                'transaksi.detailMenu',
                'transaksi.pelanggan',
                'pembayaran',
                'pengaju',
            ])
            ->orderByDesc('waktu_diajukan')
            ->orderByDesc('id_refund')
            ->get();

        $pendingRefunds = $refundModels->where('status_refund', 'diajukan')->count();

        $refunds = $refundModels->map(function (Refund $refund) use ($tz): array {
            $trx = $refund->transaksi;
            $pay = $refund->pembayaran;
            $pengaju = $refund->pengaju;

            $customerName = (string) ($trx?->nama_tamu ?: ($pengaju?->nama ?: ($trx?->pelanggan?->nama ?? 'Pelanggan')));
            $customerEmail = (string) ($trx?->email_tamu ?: ($pengaju?->email ?: ($trx?->pelanggan?->email ?? '-')));
            $customerPhone = (string) ($trx?->no_hp_tamu ?: ($pengaju?->no_hp ?: ($trx?->pelanggan?->no_hp ?? '-')));

            $itemName = $this->formatTransactionItem($trx);
            $schedule = $this->formatSchedule($trx, $tz);
            $paymentMethod = $this->formatPaymentMethod($pay, $trx);

            $refundMethodLabel = match ((string) $refund->metode_refund) {
                'midtrans_api' => 'Midtrans',
                'tunai'        => 'Tunai',
                default        => 'Transfer Bank',
            };
            $refundBank = filled($refund->no_rekening_tujuan)
                ? "{$refundMethodLabel} · {$refund->no_rekening_tujuan}"
                : $refundMethodLabel;

            $submitted = ($refund->waktu_diajukan ?? $refund->tanggal_dibuat)?->copy()->timezone($tz)->locale('id');

            $statusLabel = match ((string) $refund->status_refund) {
                'diajukan'  => 'Menunggu',
                'disetujui' => 'Disetujui',
                'diproses'  => 'Diproses',
                'berhasil'  => 'Berhasil',
                'ditolak'   => 'Ditolak',
                'gagal'     => 'Gagal',
                default     => ucfirst((string) $refund->status_refund),
            };

            return [
                'id'              => (string) $refund->kode_refund,
                'status'          => $statusLabel,
                'tx'              => (string) ($trx?->kode_transaksi ?? '-'),
                'customer'        => $customerName,
                'email'           => $customerEmail,
                'phone'           => $customerPhone,
                'item_name'       => $itemName,
                'schedule'        => $schedule,
                'payment_method'  => $paymentMethod,
                'refund_bank'     => $refundBank,
                'refund_holder'   => 'a.n. ' . $customerName,
                'original_amount' => (int) $refund->nominal_kotor,
                'admin_fee'       => (int) $refund->potongan_admin,
                'amount'          => (int) $refund->total_dana_refund,
                'reason'          => (string) $refund->alasan_refund,
                'reason_detail'   => (string) $refund->alasan_refund,
                'submitted_at'    => $submitted ? $submitted->translatedFormat('d M Y, H:i') . ' WIB' : '-',
                'date'            => $submitted ? $submitted->format('Y-m-d') : '',
                'reject_note'     => (string) ($refund->alasan_ditolak ?: ($refund->catatan_keputusan ?? '')),
            ];
        })->values()->all();

        return view('finance.refunds', [
            'refunds'            => $refunds,
            'pendingRefundBadge' => $pendingRefunds,
        ]);
    }

    public function transactions(): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');

        $pendingRefunds = Refund::query()
            ->where('status_refund', 'diajukan')
            ->count();

        $transaksis = Transaksi::query()
            ->with(['pelanggan', 'ruangan', 'detailKursi.kursi', 'detailMenu', 'pembayaran'])
            ->latest('tanggal_dibuat')
            ->get();

        $transactions = $transaksis->map(function (Transaksi $trx) use ($tz): array {
            $latestPayment = $trx->pembayaran->sortByDesc('id_pembayaran')->first();
            $created = ($latestPayment?->waktu_bayar ?? $trx->tanggal_dibuat)?->copy()->timezone($tz);

            $statusLabel = match ((string) $trx->status_transaksi) {
                'menunggu_pembayaran' => 'Menunggu Bayar',
                'terkonfirmasi'       => 'Booked',
                'checkin'             => 'Check-in',
                'selesai'             => 'Selesai',
                'dibatalkan'          => 'Dibatalkan',
                'kedaluwarsa'         => 'Kedaluwarsa',
                'no_show'             => 'No Show',
                default               => ucfirst((string) $trx->status_transaksi),
            };

            return [
                'code'     => (string) $trx->kode_transaksi,
                'customer' => (string) ($trx->nama_tamu ?: ($trx->pelanggan?->nama ?? 'Tamu')),
                'room'     => $this->formatTransactionItem($trx),
                'method'   => $this->formatPaymentMethod($latestPayment, $trx),
                'date'     => $created ? $created->format('Y-m-d') : '',
                'total'    => (int) $trx->total_bayar,
                'status'   => $statusLabel,
            ];
        })->values()->all();

        return view('finance.transactions', [
            'transactions'       => $transactions,
            'pendingRefundBadge' => $pendingRefunds,
        ]);
    }

    public function reports(): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz)->locale('id');

        $pendingRefunds = Refund::query()
            ->where('status_refund', 'diajukan')
            ->count();

        $paidTransaksis = Transaksi::query()
            ->with(['pelanggan', 'ruangan', 'detailKursi.kursi', 'detailMenu', 'pembayaran'])
            ->where(function ($q): void {
                $q->whereHas('pembayaran', fn ($pq) => $pq->whereIn('status_pembayaran', ['lunas', 'refund_sebagian']))
                    ->orWhereIn('status_transaksi', ['terkonfirmasi', 'checkin', 'selesai']);
            })
            ->latest('tanggal_dibuat')
            ->get();

        $bookingIncome = 0;
        $foodOnlineIncome = 0;
        $foodOfflineIncome = 0;
        $totalIncome = 0;

        $incomes = $paidTransaksis->map(function (Transaksi $trx) use (
            $tz,
            &$bookingIncome,
            &$foodOnlineIncome,
            &$foodOfflineIncome,
            &$totalIncome
        ): array {
            $paidPayment = $trx->pembayaran
                ->whereIn('status_pembayaran', ['lunas', 'refund_sebagian'])
                ->sortByDesc('id_pembayaran')
                ->first()
                ?? $trx->pembayaran->sortByDesc('id_pembayaran')->first();

            $amount = $paidPayment && in_array($paidPayment->status_pembayaran, ['lunas', 'refund_sebagian'], true)
                ? (int) $paidPayment->jumlah_dibayar
                : (int) $trx->total_bayar;

            $bookingIncome += (int) $trx->subtotal_ruangan;
            if ((string) $trx->sumber_transaksi === 'offline_kasir') {
                $foodOfflineIncome += (int) $trx->subtotal_menu;
            } else {
                $foodOnlineIncome += (int) $trx->subtotal_menu;
            }
            $totalIncome += $amount;

            $paidAt = ($paidPayment?->waktu_bayar ?? $trx->tanggal_dibuat)?->copy()->timezone($tz)->locale('id');

            return [
                'code'       => (string) $trx->kode_transaksi,
                'room'       => $this->formatTransactionItem($trx),
                'buyer'      => (string) ($trx->nama_tamu ?: ($trx->pelanggan?->nama ?? 'Tamu')),
                'method'     => $this->formatPaymentMethod($paidPayment, $trx),
                'date'       => $paidAt ? $paidAt->format('Y-m-d') : '',
                'date_label' => $paidAt ? $paidAt->translatedFormat('j M Y') : '-',
                'amount'     => $amount,
            ];
        })->values()->all();

        return view('finance.reports', [
            'periodLabel'        => 'Periode ' . $now->translatedFormat('F Y'),
            'pendingRefundBadge' => $pendingRefunds,
            'incomeSummary'      => [
                'booking'      => $bookingIncome,
                'food_online'  => $foodOnlineIncome,
                'food_offline' => $foodOfflineIncome,
                'total'        => $totalIncome,
            ],
            'incomes'            => $incomes,
        ]);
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

        $seatSuffix = ! empty($seatCodes) ? ' (Kursi ' . implode(', ', $seatCodes) . ')' : '';
        $roomName = $trx->ruangan?->nama_ruangan ?? ($isMenuOnly ? 'Area Cafe' : 'Ruangan Coworking');

        if ($isMenuOnly) {
            $channelTag = (string) $trx->sumber_transaksi === 'offline_kasir' ? 'Menu Offline' : 'Pesanan Menu';
            $menuSummary = $trx->detailMenu
                ->map(fn ($dm) => $dm->jumlah . 'x ' . $dm->nama_item_saat_pesan)
                ->implode(', ');

            return $menuSummary !== ''
                ? "{$channelTag} — {$roomName}{$seatSuffix} ({$menuSummary})"
                : "{$channelTag} — {$roomName}{$seatSuffix}";
        }

        return "{$roomName}{$seatSuffix}";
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
            return $start->translatedFormat('d M Y, H:i') . ' WIB';
        }

        $endText = $end ? $end->format('H:i') : $start->copy()->addHour()->format('H:i');

        return $start->translatedFormat('d M Y, H:i') . '–' . $endText . ' WIB';
    }

    private function formatPaymentMethod(?Pembayaran $pay, ?Transaksi $trx): string
    {
        if (! $pay) {
            return 'Belum Dibayar';
        }

        $rawMethod = (string) ($pay->metode_pembayaran ?? '');
        $methodLabel = match ($rawMethod) {
            'kartu_bank' => 'Kartu Bank',
            'e_wallet'   => 'E-Wallet',
            'qris'       => 'QRIS',
            'tunai'      => 'Tunai',
            ''           => ucfirst((string) $pay->penyedia_pembayaran),
            default      => strtoupper(str_replace('_', ' ', $rawMethod)),
        };

        $snapshot = is_array($trx?->snapshot_harga) ? $trx->snapshot_harga : [];
        $channel = $snapshot['channel_pembayaran'] ?? null;

        return $channel ? "{$methodLabel} ({$channel})" : $methodLabel;
    }

    private function formatShortRupiah(int $amount): string
    {
        if ($amount <= 0) {
            return 'Rp0';
        }
        if ($amount >= 1_000_000) {
            return number_format($amount / 1_000_000, 1, ',', '.') . ' jt';
        }
        if ($amount >= 1_000) {
            return number_format($amount / 1_000, 0, ',', '.') . ' rb';
        }

        return 'Rp' . number_format($amount, 0, ',', '.');
    }

    private function formatAverageRupiah(int $amount): string
    {
        if ($amount >= 1_000_000) {
            return 'Rp' . number_format($amount / 1_000_000, 1, ',', '.') . ' jt/bln';
        }

        return 'Rp' . number_format($amount, 0, ',', '.') . '/bln';
    }
}
