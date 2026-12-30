<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailTransaksiMenu;
use App\Models\Pembayaran;
use App\Models\Transaksi;
use App\Services\AutoCheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly AutoCheckoutService $autoCheckout
    ) {}

    public function index(): View
    {
        $this->autoCheckout->syncIfDue();

        $tz = config('app.timezone', 'Asia/Jakarta');

        $transaksis = Transaksi::query()
            ->with([
                'pelanggan',
                'ruangan' => fn ($q) => $q->withTrashed(),
                'detailKursi.kursi',
                'detailMenu',
                'pembayaran',
                'checkInOut',
            ])
            ->orderByDesc('tanggal_dibuat')
            ->orderByDesc('id_transaksi')
            ->get();

        $totalTransactions = $transaksis->count();
        $paidTransactions = $transaksis->filter(
            fn (Transaksi $trx) => ! in_array((string) $trx->status_transaksi, ['dibatalkan', 'kedaluwarsa', 'menunggu_pembayaran'], true)
        );

        $fnbRevenue = (int) $paidTransactions->sum('subtotal_menu');
        $roomRevenue = (int) $paidTransactions->sum('subtotal_ruangan');
        $combinedRevenue = $fnbRevenue + $roomRevenue;

        $paidPayments = Pembayaran::query()
            ->whereIn('status_pembayaran', ['lunas', 'refund_sebagian'])
            ->get(['metode_pembayaran']);

        $qrisCount = $paidPayments->filter(fn (Pembayaran $p) => Str::lower((string) $p->metode_pembayaran) === 'qris')->count();
        $tunaiCount = $paidPayments->filter(fn (Pembayaran $p) => Str::lower((string) $p->metode_pembayaran) === 'tunai')->count();

        $orders = $transaksis->map(function (Transaksi $trx) use ($tz): array {
            $dt = $trx->tanggal_dibuat?->copy()->timezone($tz)->locale('id');
            $payment = $trx->pembayaran
                ->sortByDesc(fn (Pembayaran $p) => ($p->waktu_bayar ?? $p->tanggal_dibuat)?->timestamp ?? 0)
                ->first();

            return [
                'id' => (int) $trx->id_transaksi,
                'code' => (string) $trx->kode_transaksi,
                'time' => $dt ? $dt->translatedFormat('d M Y · H:i').' WIB' : '-',
                'date' => $dt ? $dt->format('Y-m-d') : '',
                'customer' => (string) ($trx->nama_tamu ?: ($trx->pelanggan?->nama ?? 'Walk-in Tamu')),
                'location' => $this->formatLocation($trx),
                'detail' => $this->formatOrderItems($trx),
                'method' => $this->formatPaymentMethod($payment, $trx),
                'total' => (int) $trx->total_bayar,
                'status' => $this->resolveTransactionStatus($trx),
                'receipt_url' => route('admin.orders.receipt', $trx),
            ];
        })->values()->all();

        $pendingOrdersBadge = $transaksis
            ->whereIn('status_transaksi', ['menunggu_pembayaran', 'terkonfirmasi', 'checkin'])
            ->count();

        return view('admin.orders', [
            'summary' => [
                'total_transactions' => $totalTransactions,
                'fnb_revenue' => $fnbRevenue,
                'room_revenue' => $roomRevenue,
                'combined_revenue' => $combinedRevenue,
                'qris_count' => $qrisCount,
                'tunai_count' => $tunaiCount,
            ],
            'orders' => $orders,
            'pendingOrdersBadge' => $pendingOrdersBadge,
        ]);
    }

    public function receipt(Request $request, Transaksi $transaksi): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $autoPrint = $request->boolean('autoprint');

        $transaksi->load([
            'pelanggan',
            'kasirPencatat',
            'ruangan' => fn ($q) => $q->withTrashed(),
            'detailKursi.kursi',
            'detailMenu',
            'pembayaran',
            'checkInOut',
        ]);

        $payment = $transaksi->pembayaran
            ->sortByDesc(fn (Pembayaran $p) => ($p->waktu_bayar ?? $p->tanggal_dibuat)?->timestamp ?? 0)
            ->first();

        $snapshot = is_array($transaksi->snapshot_harga) ? $transaksi->snapshot_harga : [];
        $seatCodes = $this->extractSeatCodes($transaksi);
        $mulai = $transaksi->waktu_mulai?->copy()->timezone($tz)->locale('id');
        $selesai = $transaksi->waktu_selesai?->copy()->timezone($tz)->locale('id');
        $dibuat = $transaksi->tanggal_dibuat?->copy()->timezone($tz)->locale('id');

        $pendingOrdersBadge = Transaksi::query()
            ->whereIn('status_transaksi', ['menunggu_pembayaran', 'terkonfirmasi', 'checkin'])
            ->count();

        return view('kasir.receipt', [
            'layoutName' => 'layouts.admin',
            'backUrl' => route('finance.transactions'),
            'showPosActions' => false,
            'pendingOrdersBadge' => $pendingOrdersBadge,
            'transaksi' => $transaksi,
            'payment' => $payment,
            'paymentMethodLabel' => $this->formatPaymentMethod($payment, $transaksi),
            'locationLabel' => $this->formatLocation($transaksi),
            'statusLabel' => $this->resolveTransactionStatus($transaksi),
            'seatCodes' => $seatCodes,
            'isRoomOrder' => (int) $transaksi->subtotal_ruangan > 0,
            'scheduleLabel' => ($mulai && $selesai)
                ? $mulai->translatedFormat('d M Y').', '.$mulai->format('H:i').' – '.$selesai->format('H:i').' WIB'
                : '-',
            'createdLabel' => $dibuat ? $dibuat->translatedFormat('d M Y, H:i').' WIB' : '-',
            'cashReceived' => isset($snapshot['uang_diterima']) ? (int) $snapshot['uang_diterima'] : null,
            'cashChange' => isset($snapshot['kembalian']) ? (int) $snapshot['kembalian'] : 0,
            'notes' => $snapshot['catatan'] ?? null,
            'autoPrint' => $autoPrint,
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function extractSeatCodes(Transaksi $trx): array
    {
        $seatCodes = $trx->detailKursi
            ->map(fn ($dk) => $dk->kursi?->kode_kursi)
            ->filter()
            ->values()
            ->all();

        if (empty($seatCodes)) {
            $snapshot = is_array($trx->snapshot_harga) ? $trx->snapshot_harga : [];
            if (! empty($snapshot['kode_kursi'])) {
                $seatCodes = array_values(array_filter((array) $snapshot['kode_kursi']));
            }
        }

        return $seatCodes;
    }

    private function formatLocation(Transaksi $trx): string
    {
        $snapshot = is_array($trx->snapshot_harga) ? $trx->snapshot_harga : [];
        $seatCodes = $this->extractSeatCodes($trx);
        $isMenuOnly = ($snapshot['tipe_pesanan'] ?? null) === 'menu'
            || ((int) $trx->subtotal_ruangan === 0 && (int) $trx->subtotal_menu > 0);

        if ($isMenuOnly) {
            $lokasiAntar = $snapshot['lokasi_antar'] ?? $snapshot['lokasi_layanan'] ?? $snapshot['area_layanan'] ?? null;
            $table = $snapshot['nomor_meja'] ?? $snapshot['meja'] ?? null;
            if (filled($lokasiAntar)) {
                $label = (string) $lokasiAntar;
                if (! empty($seatCodes) && ! Str::contains($label, 'Kursi')) {
                    $label .= ' · Kursi '.implode(', ', $seatCodes);
                }

                return $label;
            }
            if (filled($table)) {
                return "Area Cafe · Meja {$table}";
            }

            return (string) $trx->sumber_transaksi === 'walkin'
                ? 'Walk-in Kasir'
                : 'Area Cafe / Takeaway';
        }

        if ($trx->ruangan !== null) {
            $base = (string) $trx->ruangan->nama_ruangan;
            if (! empty($seatCodes)) {
                return "{$base} (Kursi ".implode(', ', $seatCodes).')';
            }
            if ((int) $trx->jumlah_orang > 0 && (int) $trx->subtotal_ruangan > 0) {
                return "{$base} · {$trx->jumlah_orang} tamu";
            }

            return $base;
        }

        return (string) $trx->sumber_transaksi === 'walkin'
            ? 'Walk-in Kasir'
            : 'Area Cafe / Takeaway';
    }

    private function formatOrderItems(Transaksi $trx): string
    {
        $parts = [];

        if ((int) $trx->subtotal_ruangan > 0 && $trx->ruangan !== null) {
            $durationPart = '';
            if ($trx->waktu_mulai && $trx->waktu_selesai) {
                $hours = max(1, (int) round($trx->waktu_mulai->diffInMinutes($trx->waktu_selesai) / 60));
                $durationPart = " ({$hours} Jam)";
            }
            $parts[] = 'Sewa '.$trx->ruangan->nama_ruangan.$durationPart;
        }

        if ($trx->detailMenu->isNotEmpty()) {
            $parts[] = $trx->detailMenu
                ->map(fn (DetailTransaksiMenu $dm) => "{$dm->jumlah}x {$dm->nama_item_saat_pesan}")
                ->implode(', ');
        }

        return ! empty($parts) ? implode(' + ', $parts) : 'Transaksi Pangrango Space';
    }

    private function formatPaymentMethod(?Pembayaran $pay, Transaksi $trx): string
    {
        $methodLabel = 'Belum Dibayar';
        if ($pay !== null) {
            $raw = Str::lower((string) ($pay->metode_pembayaran ?? ''));
            $methodLabel = match ($raw) {
                'qris' => 'QRIS',
                'tunai' => 'Tunai',
                'e_wallet' => 'E-Wallet',
                'kartu_bank' => 'Kartu Bank',
                'transfer' => 'Transfer',
                'internal_zero' => 'Poin (Rp0)',
                '' => ucfirst((string) ($pay->penyedia_pembayaran ?: 'Midtrans')),
                default => strtoupper(str_replace('_', ' ', $raw)),
            };

            $snapshot = is_array($trx->snapshot_harga) ? $trx->snapshot_harga : [];
            if (! empty($snapshot['channel_pembayaran']) && in_array($raw, ['e_wallet', 'kartu_bank'], true)) {
                $methodLabel .= ' ('.$snapshot['channel_pembayaran'].')';
            }
        }

        if ((int) $trx->poin_digunakan > 0 && $methodLabel !== 'Poin (Rp0)') {
            $methodLabel .= '/Poin';
        }

        return $methodLabel;
    }

    private function resolveTransactionStatus(Transaksi $trx): string
    {
        if ($trx->status_transaksi === 'menunggu_pembayaran') {
            return 'Menunggu Bayar';
        }
        if ($trx->status_transaksi === 'dibatalkan') {
            return 'Dibatalkan';
        }
        if ($trx->status_transaksi === 'kedaluwarsa') {
            return 'Kedaluwarsa';
        }
        if ($trx->status_transaksi === 'no_show') {
            return 'No Show';
        }

        if ((int) $trx->subtotal_ruangan > 0) {
            if ($trx->checkInOut?->waktu_check_out !== null || $trx->status_transaksi === 'selesai') {
                return 'Selesai';
            }
            if ($trx->checkInOut?->waktu_check_in !== null || $trx->status_transaksi === 'checkin') {
                return 'Check-in';
            }

            return 'Booked';
        }

        if ($trx->detailMenu->isNotEmpty()) {
            $hasPreparing = $trx->detailMenu->contains(
                fn (DetailTransaksiMenu $dm) => in_array((string) $dm->status_penyajian, ['menunggu', 'diproses'], true)
            );

            return $hasPreparing ? 'Disiapkan' : 'Telah disajikan';
        }

        return $trx->status_transaksi === 'selesai' ? 'Selesai' : 'Terkonfirmasi';
    }
}
