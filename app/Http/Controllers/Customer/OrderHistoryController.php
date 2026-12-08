<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $transactions = Transaksi::query()
            ->with([
                'ruangan.fasilitas',
                'detailKursi.kursi',
                'detailMenu',
                'pembayaran',
            ])
            ->where('id_pelanggan', $request->user()->id_pengguna)
            ->orderByDesc('id_transaksi')
            ->get();

        $orders = $transactions->map(function (Transaksi $tx, int $index): object {
            $mulaiWib = $tx->waktu_mulai?->copy()->timezone(AvailabilityService::OPERATIONAL_TZ);
            $selesaiWib = $tx->waktu_selesai?->copy()->timezone(AvailabilityService::OPERATIONAL_TZ);
            $pembayaran = $tx->pembayaran->sortByDesc('id_pembayaran')->first();

            $isHoldExpired = $tx->status_transaksi === 'menunggu_pembayaran'
                && $tx->batas_waktu_bayar !== null
                && $tx->batas_waktu_bayar->lte(now());

            $effectiveStatus = $isHoldExpired ? 'kedaluwarsa' : $tx->status_transaksi;

            [$statusLabel, $statusColor] = match ($effectiveStatus) {
                'menunggu_pembayaran' => ['Menunggu Bayar', 'text-amber-700'],
                'terkonfirmasi' => ['Terkonfirmasi', 'text-emerald-700'],
                'checkin' => ['Sedang Check-in', 'text-blue-700'],
                'selesai' => ['Selesai', 'text-emerald-700'],
                'dibatalkan' => ['Dibatalkan', 'text-red-600'],
                'kedaluwarsa' => ['Kedaluwarsa', 'text-slate-500'],
                'no_show' => ['No Show', 'text-red-600'],
                default => [ucfirst($effectiveStatus), 'text-slate-700'],
            };

            $seatCodes = $tx->detailKursi->map(fn ($dk) => $dk->kursi?->kode_kursi)->filter()->implode(', ');
            $bonusItems = $tx->detailMenu->where('jumlah_gratis', '>', 0)
                ->map(fn ($m): string => "{$m->jumlah}x {$m->nama_item_saat_pesan}")
                ->implode(', ');
            $paidItems = $tx->detailMenu->where('subtotal', '>', 0)
                ->map(fn ($m): string => "{$m->jumlah}x {$m->nama_item_saat_pesan} (Rp".number_format((int) $m->subtotal, 0, ',', '.').')')
                ->implode(', ');

            $details = [];
            if ($seatCodes !== '') {
                $details['Kursi'] = $seatCodes;
            } else {
                $details['Ruangan'] = ($tx->ruangan?->nama_ruangan ?? '-')." ({$tx->jumlah_orang} Orang)";
            }

            if ($tx->ruangan && $tx->ruangan->fasilitas->isNotEmpty()) {
                $details['Fasilitas'] = $tx->ruangan->fasilitas->pluck('nama_fasilitas')->implode(', ');
            }

            if ($bonusItems !== '') {
                $details['Bonus F&B Gratis'] = $bonusItems;
            }

            if ($paidItems !== '') {
                $details['Paket F&B / Add-on'] = $paidItems;
            }

            if ($tx->poin_digunakan > 0) {
                $details['Diskon Poin'] = "{$tx->poin_digunakan} poin (-Rp".number_format((int) $tx->nilai_diskon_poin, 0, ',', '.').')';
            }

            if ($effectiveStatus === 'menunggu_pembayaran') {
                $batasWib = $tx->batas_waktu_bayar?->copy()->timezone(AvailabilityService::OPERATIONAL_TZ)->format('H:i');
                $details['Batas Hold 15 Menit'] = "Bayar sebelum pukul {$batasWib} WIB";
            } elseif ($tx->nomor_invoice) {
                $metode = $pembayaran?->metode_pembayaran ? strtoupper($pembayaran->metode_pembayaran) : 'ONLINE';
                $details['Invoice & Pembayaran'] = "{$tx->nomor_invoice} (Lunas via {$metode})";
            }

            $hoursUntilStart = $mulaiWib ? now(AvailabilityService::OPERATIONAL_TZ)->diffInHours($mulaiWib, false) : -1;

            return (object) [
                'id' => $tx->id_transaksi,
                'type' => 'ruangan',
                'type_label' => 'Pesanan Ruangan',
                'code' => $tx->kode_transaksi,
                'date' => $mulaiWib?->toDateString() ?? '',
                'date_label' => $mulaiWib?->locale('id')->translatedFormat('d M Y') ?? '-',
                'time_label' => ($mulaiWib?->format('H:i') ?? '--:--').'-'.($selesaiWib?->format('H:i') ?? '--:--').' WIB',
                'title' => $tx->ruangan?->nama_ruangan ?? 'Ruangan Coworking',
                'total' => (int) $tx->total_bayar,
                'status' => $statusLabel,
                'status_raw' => $effectiveStatus,
                'status_color' => $statusColor,
                'expanded' => $index === 0,
                'can_reschedule' => $effectiveStatus === 'terkonfirmasi' && $hoursUntilStart >= 24 && (int) $tx->jumlah_reschedule < 2,
                'can_refund' => $effectiveStatus === 'terkonfirmasi' && $hoursUntilStart >= 24 && (int) $tx->jumlah_reschedule === 0,
                'can_pay_qris' => $effectiveStatus === 'menunggu_pembayaran',
                'can_view_receipt' => in_array($effectiveStatus, ['terkonfirmasi', 'checkin', 'selesai'], true),
                'pay_url' => route('customer.bookings.pay', $tx),
                'cancel_url' => route('customer.spaces.cancel-hold', $tx),
                'receipt_url' => route('customer.bookings.receipt', $tx),
                'details' => $details,
            ];
        })->values();

        return view('customer.order-history', [
            'orders' => $orders,
        ]);
    }
}
