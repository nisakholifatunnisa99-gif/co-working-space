<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use App\Services\AutoCheckoutService;
use App\Services\AvailabilityService;
use App\Services\CustomerContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderHistoryController extends Controller
{
    public function __construct(private readonly CustomerContext $context) {}

    public function index(Request $request): View
    {
        app(AutoCheckoutService::class)->syncIfDue();

        $tz = AvailabilityService::OPERATIONAL_TZ;

        $transactions = Transaksi::query()
            ->with([
                'ruangan.fasilitas',
                'detailKursi.kursi',
                'detailMenu',
                'pembayaran',
                'tahanPoin',
                'refund',
            ])
            ->where('id_pelanggan', $request->user()->id_pengguna)
            ->orderByDesc('tanggal_dibuat')
            ->orderByDesc('id_transaksi')
            ->get();

        $waitingCount = 0;
        $activeCount = 0;
        $completedCount = 0;
        $canceledCount = 0;
        $totalSpent = 0;

        $orders = $transactions->values()->map(function (Transaksi $tx, int $index) use (
            $tz,
            &$waitingCount,
            &$activeCount,
            &$completedCount,
            &$canceledCount,
            &$totalSpent
        ): object {
            $isMenuOnly = $this->context->isMenuOnly($tx);
            $mulaiWib = ($tx->waktu_mulai ?? $tx->tanggal_dibuat)?->copy()->timezone($tz);
            $selesaiWib = $tx->waktu_selesai?->copy()->timezone($tz);
            $pembayaran = $tx->pembayaran->sortByDesc('id_pembayaran')->first();
            $latestRefund = $tx->refund->sortByDesc('id_refund')->first();

            $isHoldExpired = $tx->status_transaksi === 'menunggu_pembayaran'
                && $tx->batas_waktu_bayar !== null
                && $tx->batas_waktu_bayar->lte(now());

            $effectiveStatus = $isHoldExpired ? 'kedaluwarsa' : $tx->status_transaksi;

            if ($effectiveStatus === 'menunggu_pembayaran') {
                $waitingCount++;
            } elseif (in_array($effectiveStatus, ['terkonfirmasi', 'checkin'], true)) {
                $activeCount++;
                $totalSpent += (int) $tx->total_bayar;
            } elseif ($effectiveStatus === 'selesai') {
                $completedCount++;
                $totalSpent += (int) $tx->total_bayar;
            } else {
                $canceledCount++;
            }

            [$statusLabel, $statusColor, $statusBg] = match ($effectiveStatus) {
                'menunggu_pembayaran' => ['Menunggu Bayar', 'text-amber-800', 'bg-amber-100'],
                'terkonfirmasi' => $isMenuOnly
                    ? ['Sedang Disiapkan', 'text-amber-800', 'bg-amber-100']
                    : ['Terkonfirmasi', 'text-emerald-800', 'bg-emerald-100'],
                'checkin' => ['Sedang Check-in', 'text-blue-800', 'bg-blue-100'],
                'selesai' => $isMenuOnly
                    ? ['Telah Disajikan', 'text-emerald-800', 'bg-emerald-100']
                    : ['Selesai', 'text-emerald-800', 'bg-emerald-100'],
                'dibatalkan' => ['Dibatalkan', 'text-red-700', 'bg-red-100'],
                'kedaluwarsa' => ['Kedaluwarsa', 'text-slate-600', 'bg-slate-100'],
                'no_show' => ['No Show', 'text-red-700', 'bg-red-100'],
                default => [ucfirst((string) $effectiveStatus), 'text-slate-700', 'bg-slate-100'],
            };

            $seatCodesList = $tx->detailKursi
                ->map(fn ($dk) => $dk->kursi?->kode_kursi)
                ->filter()
                ->values()
                ->all();

            if (empty($seatCodesList) && ! empty($tx->snapshot_harga['kode_kursi'])) {
                $seatCodesList = (array) $tx->snapshot_harga['kode_kursi'];
            }
            $seatCodes = implode(', ', $seatCodesList);

            $bonusItems = $tx->detailMenu->where('jumlah_gratis', '>', 0)
                ->map(fn ($m): string => "{$m->jumlah}x {$m->nama_item_saat_pesan}")
                ->implode(', ');
            $paidItems = $tx->detailMenu->where('subtotal', '>', 0)
                ->map(fn ($m): string => "{$m->jumlah}x {$m->nama_item_saat_pesan} (Rp".number_format((int) $m->subtotal, 0, ',', '.').')')
                ->implode(', ');
            $menuTitle = $tx->detailMenu
                ->map(fn ($m): string => "{$m->jumlah}x {$m->nama_item_saat_pesan}")
                ->implode(' + ');

            $details = [
                'Nomor Pesanan' => $tx->orderNumber(),
                'Kode Transaksi' => $tx->kode_transaksi,
            ];
            if ($isMenuOnly) {
                $lokasi = $tx->snapshot_harga['lokasi_antar'] ?? ($tx->ruangan?->nama_ruangan ?? 'Area Cafe');
                $details['Lokasi Antar'] = $seatCodes !== '' ? "{$lokasi} · Kursi {$seatCodes}" : $lokasi;

                if ($paidItems !== '') {
                    $details['Item Pesanan'] = $paidItems;
                }

                if ($tx->poin_digunakan > 0) {
                    $details['Diskon Poin'] = "{$tx->poin_digunakan} poin (-Rp".number_format((int) $tx->nilai_diskon_poin, 0, ',', '.').')';
                }

                if ($tx->pajak > 0) {
                    $details['Pajak'] = 'Rp'.number_format((int) $tx->pajak, 0, ',', '.');
                }

                if ($pembayaran !== null) {
                    $methodLabel = match ((string) $pembayaran->metode_pembayaran) {
                        'kartu_bank' => 'Kartu Bank',
                        'e_wallet' => 'E-Wallet',
                        'qris' => 'QRIS',
                        default => strtoupper((string) ($pembayaran->metode_pembayaran ?? 'ONLINE')),
                    };
                    $channel = $tx->snapshot_harga['channel_pembayaran'] ?? null;
                    $paidAt = $pembayaran->waktu_bayar?->copy()->timezone($tz)->locale('id')->translatedFormat('d M Y, H:i').' WIB';
                    $invoicePrefix = $tx->nomor_invoice ? "{$tx->nomor_invoice} · " : '';
                    $details['Pembayaran'] = $invoicePrefix
                        .ucfirst((string) $pembayaran->status_pembayaran)
                        .' via '.$methodLabel
                        .($channel ? " ({$channel})" : '')
                        .($pembayaran->waktu_bayar ? " · {$paidAt}" : '');
                }

                if ((int) $tx->poin_didapatkan > 0) {
                    $details['Poin Diperoleh'] = '+'.number_format((int) $tx->poin_didapatkan).' Poin';
                }
            } else {
                $details['Ruangan'] = ($tx->ruangan?->nama_ruangan ?? 'Ruangan Coworking')." ({$tx->jumlah_orang} Orang)";

                if ($seatCodes !== '') {
                    $details['Kursi'] = $seatCodes;
                }

                if ($tx->ruangan && $tx->ruangan->fasilitas->isNotEmpty()) {
                    $details['Fasilitas'] = $tx->ruangan->fasilitas->pluck('nama_fasilitas')->implode(', ');
                }

                if ((int) $tx->subtotal_ruangan > 0) {
                    $details['Subtotal Ruangan'] = 'Rp'.number_format((int) $tx->subtotal_ruangan, 0, ',', '.');
                }

                if ($bonusItems !== '') {
                    $details['Bonus F&B Gratis'] = $bonusItems;
                }

                if ($paidItems !== '') {
                    $details['Paket F&B / Add-on'] = $paidItems;
                }

                if ($tx->poin_digunakan > 0) {
                    $holdNote = $tx->tahanPoin?->status_tahan === 'ditahan' ? ' (sedang ditahan)' : '';
                    $details['Diskon Poin'] = "{$tx->poin_digunakan} poin (-Rp".number_format((int) $tx->nilai_diskon_poin, 0, ',', '.')."){$holdNote}";
                }

                if ($tx->pajak > 0) {
                    $details['Pajak'] = 'Rp'.number_format((int) $tx->pajak, 0, ',', '.');
                }

                if ((int) $tx->poin_didapatkan > 0) {
                    $details['Poin Diperoleh'] = '+'.number_format((int) $tx->poin_didapatkan).' Poin';
                }

                if ($effectiveStatus === 'menunggu_pembayaran') {
                    $batasWib = $tx->batas_waktu_bayar?->copy()->timezone($tz)->format('H:i');
                    $details['Batas Hold 15 Menit'] = $batasWib
                        ? "Selesaikan pembayaran sebelum pukul {$batasWib} WIB"
                        : 'Menunggu penyelesaian pembayaran';
                } elseif ($tx->nomor_invoice || $pembayaran !== null) {
                    $metode = $pembayaran?->metode_pembayaran
                        ? strtoupper((string) $pembayaran->metode_pembayaran)
                        : 'ONLINE';
                    $statusBayar = $pembayaran?->status_pembayaran
                        ? ucfirst((string) $pembayaran->status_pembayaran)
                        : 'Lunas';
                    $paidAt = $pembayaran?->waktu_bayar
                        ? ' · '.$pembayaran->waktu_bayar->copy()->timezone($tz)->locale('id')->translatedFormat('d M Y, H:i').' WIB'
                        : '';
                    $invoiceText = $tx->nomor_invoice ? "{$tx->nomor_invoice} " : '';
                    $details['Invoice & Pembayaran'] = "{$invoiceText}({$statusBayar} via {$metode}){$paidAt}";
                }

                if ((int) $tx->jumlah_reschedule > 0) {
                    $details['Riwayat Reschedule'] = "{$tx->jumlah_reschedule}x perubahan jadwal";
                }
            }

            if ($latestRefund !== null) {
                $refundStatus = ucfirst(str_replace('_', ' ', (string) $latestRefund->status_refund));
                $details['Status Refund'] = "{$latestRefund->kode_refund} · {$refundStatus} (Rp".number_format((int) $latestRefund->total_dana_refund, 0, ',', '.').')';
            }

            return (object) [
                'id' => $tx->id_transaksi,
                'type' => $isMenuOnly ? 'menu' : 'ruangan',
                'type_label' => $isMenuOnly ? 'Pesanan Menu' : 'Pesanan Ruangan',
                'order_number' => $tx->orderNumber(),
                'code' => $tx->kode_transaksi,
                'invoice' => $tx->nomor_invoice,
                'date' => $mulaiWib?->toDateString() ?? '',
                'date_label' => $mulaiWib?->locale('id')->translatedFormat('d M Y') ?? '-',
                'time_label' => $isMenuOnly
                    ? ($mulaiWib ? $mulaiWib->format('H:i').' WIB' : '-')
                    : (($mulaiWib?->format('H:i') ?? '--:--').'-'.($selesaiWib?->format('H:i') ?? '--:--').' WIB'),
                'title' => $isMenuOnly
                    ? ($menuTitle !== '' ? $menuTitle : 'Pesanan Menu')
                    : ($tx->ruangan?->nama_ruangan ?? 'Ruangan Coworking'),
                'search_blob' => strtolower(implode(' ', array_filter([
                    $tx->orderNumber(),
                    $tx->kode_transaksi,
                    $tx->nomor_invoice,
                    $tx->ruangan?->nama_ruangan,
                    $menuTitle,
                    $seatCodes,
                    $statusLabel,
                ]))),
                'total' => (int) $tx->total_bayar,
                'points_earned' => (int) $tx->poin_didapatkan,
                'points_used' => (int) $tx->poin_digunakan,
                'status' => $statusLabel,
                'status_raw' => $effectiveStatus,
                'status_color' => $statusColor,
                'status_bg' => $statusBg,
                'expanded' => $index === 0,
                'can_pay_qris' => ! $isMenuOnly && $effectiveStatus === 'menunggu_pembayaran',
                'can_view_receipt' => ! $isMenuOnly && in_array($effectiveStatus, ['terkonfirmasi', 'checkin', 'selesai'], true),
                'pay_url' => route('customer.bookings.pay', $tx),
                'cancel_url' => route('customer.spaces.cancel-hold', $tx),
                'receipt_url' => route('customer.bookings.receipt', $tx),
                'details' => $details,
            ];
        })->values();

        $orderSummary = (object) [
            'total' => $orders->count(),
            'waiting' => $waitingCount,
            'active' => $activeCount,
            'completed' => $completedCount,
            'canceled' => $canceledCount,
            'total_spent' => $totalSpent,
        ];

        return view('customer.order-history', [
            'customer' => $this->context->sidebarCustomer(),
            'orderSummary' => $orderSummary,
            'orders' => $orders,
        ]);
    }
}
