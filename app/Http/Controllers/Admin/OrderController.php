<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');

        $transaksis = Transaksi::query()
            ->with(['pelanggan', 'ruangan', 'detailKursi.kursi', 'detailMenu'])
            ->latest('tanggal_dibuat')
            ->get();

        $orders = $transaksis->map(function (Transaksi $trx) use ($tz): array {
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
                $menuList = $trx->detailMenu
                    ->map(fn ($dm) => $dm->jumlah . 'x ' . $dm->nama_item_saat_pesan)
                    ->implode(', ');
                $roomDisplay = 'Pesanan Menu — ' . $roomName . $seatSuffix;
                $detailSub = $menuList;
            } else {
                $roomDisplay = $roomName . $seatSuffix;
                $detailSub = $trx->detailMenu->isNotEmpty()
                    ? 'Add-on: ' . $trx->detailMenu->map(fn ($dm) => $dm->jumlah . 'x ' . $dm->nama_item_saat_pesan)->implode(', ')
                    : '';
            }

            $start = ($trx->waktu_mulai ?? $trx->tanggal_dibuat)?->copy()->timezone($tz)->locale('id');
            $end = $trx->waktu_selesai?->copy()->timezone($tz);

            if ($start) {
                $dateYmd = $start->format('Y-m-d');
                $schedule = $isMenuOnly
                    ? $start->translatedFormat('j M Y') . ' · ' . $start->format('H:i') . ' WIB'
                    : $start->translatedFormat('j M Y') . ' · ' . $start->format('H:i') . '-' . ($end ? $end->format('H:i') : $start->copy()->addHour()->format('H:i'));
            } else {
                $dateYmd = '';
                $schedule = '-';
            }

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
                'room'     => $roomDisplay,
                'detail'   => $detailSub,
                'date'     => $dateYmd,
                'schedule' => $schedule,
                'total'    => (int) $trx->total_bayar,
                'status'   => $statusLabel,
            ];
        })->values()->all();

        $pendingOrdersBadge = $transaksis
            ->whereIn('status_transaksi', ['menunggu_pembayaran', 'terkonfirmasi', 'checkin'])
            ->count();

        return view('admin.orders', [
            'orders'             => $orders,
            'pendingOrdersBadge' => $pendingOrdersBadge,
        ]);
    }
}
