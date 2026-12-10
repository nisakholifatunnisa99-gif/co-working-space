<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\MutasiPoin;
use App\Models\Transaksi;
use App\Services\CustomerContext;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly CustomerContext $context) {}

    public function index(): View
    {
        $pelanggan = $this->context->currentPelanggan();
        $aturan = $this->context->activeAturanPoin();
        $poin = $this->context->currentPoin($pelanggan);

        $allTransaksi = Transaksi::query()
            ->where('id_pelanggan', $pelanggan->id_pengguna)
            ->with(['ruangan', 'detailKursi.kursi', 'detailMenu'])
            ->latest('tanggal_dibuat')
            ->get();

        $waitingList = $allTransaksi->where('status_transaksi', 'menunggu_pembayaran');
        $completedList = $allTransaksi->whereIn('status_transaksi', ['terkonfirmasi', 'checkin', 'selesai']);
        $canceledList = $allTransaksi->whereIn('status_transaksi', ['dibatalkan', 'kedaluwarsa', 'no_show']);

        $stats = [
            'waiting_count'   => $waitingList->count(),
            'waiting_code'    => $waitingList->first()?->kode_transaksi,
            'completed_count' => $completedList->count(),
            'canceled_count'  => $canceledList->count(),
            'reward_points'   => (int) $poin->total_poin,
            'reward_value'    => (int) $poin->total_poin * (int) $aturan->nilai_rupiah_per_poin,
        ];

        $bookings = $allTransaksi->take(6)->map(function (Transaksi $trx) {
            $isMenuOnly = $this->context->isMenuOnly($trx);
            $seatCodes = $trx->detailKursi
                ->map(fn ($dk) => $dk->kursi?->kode_kursi)
                ->filter()
                ->values()
                ->all();

            if (empty($seatCodes) && ! empty($trx->snapshot_harga['kode_kursi'])) {
                $seatCodes = (array) $trx->snapshot_harga['kode_kursi'];
            }

            $seatText = ! empty($seatCodes) ? ' (Kursi ' . implode(', ', $seatCodes) . ')' : '';

            $roomTitle = $isMenuOnly
                ? 'Pesanan Menu — ' . ($trx->ruangan?->nama_ruangan ?? 'Cafe') . $seatText
                : ($trx->ruangan?->nama_ruangan ?? 'Ruangan Coworking') . $seatText;

            $menuSummary = $trx->detailMenu
                ->map(fn ($dm) => $dm->jumlah . 'x ' . $dm->nama_item_saat_pesan)
                ->implode(', ');

            $addonText = $menuSummary !== '' ? 'Menu/Add-on: ' . $menuSummary : 'Tanpa add-on F&B';

            $start = $trx->waktu_mulai?->copy()->timezone(config('app.timezone', 'Asia/Jakarta'))->locale('id');
            $end = $trx->waktu_selesai?->copy()->timezone(config('app.timezone', 'Asia/Jakarta'));

            if ($start) {
                $dateStr = $start->isToday() ? 'Hari ini' : $start->translatedFormat('j M Y');
                $schedule = $isMenuOnly
                    ? $dateStr . ', ' . $start->format('H:i')
                    : $dateStr . ', ' . $start->format('H:i') . '-' . ($end ? $end->format('H:i') : $start->copy()->addHour()->format('H:i'));
            } else {
                $schedule = '-';
            }

            [$statusLabel, $badge] = match ($trx->status_transaksi) {
                'menunggu_pembayaran' => ['Menunggu Bayar', 'active'],
                'terkonfirmasi'       => ['Terkonfirmasi', 'active'],
                'checkin'             => ['Sedang Aktif', 'active'],
                'selesai'             => ['Selesai', 'done'],
                'dibatalkan'          => ['Dibatalkan', 'canceled'],
                'kedaluwarsa'         => ['Kedaluwarsa', 'canceled'],
                default               => ['No Show', 'canceled'],
            };

            return (object) [
                'code'     => $trx->kode_transaksi,
                'room'     => $roomTitle,
                'addon'    => $addonText,
                'schedule' => $schedule,
                'status'   => $statusLabel,
                'badge'    => $badge,
            ];
        })->values();

        $activeQrCode = $allTransaksi
            ->first(fn (Transaksi $t) => in_array($t->status_transaksi, ['terkonfirmasi', 'checkin', 'menunggu_pembayaran'], true))
            ?->kode_transaksi;

        return view('customer.dashboard', [
            'customer'     => $this->context->sidebarCustomer(),
            'stats'        => $stats,
            'bookings'     => $bookings,
            'activeQrCode' => $activeQrCode,
        ]);
    }

    public function history(): View
    {
        $pelanggan = $this->context->currentPelanggan();

        $transaksis = Transaksi::query()
            ->where('id_pelanggan', $pelanggan->id_pengguna)
            ->with(['ruangan', 'detailKursi.kursi', 'detailMenu', 'pembayaran'])
            ->latest('tanggal_dibuat')
            ->get();

        $orders = $transaksis->values()->map(function (Transaksi $trx, int $index) {
            $isMenuOnly = $this->context->isMenuOnly($trx);
            $tz = config('app.timezone', 'Asia/Jakarta');
            $start = ($trx->waktu_mulai ?? $trx->tanggal_dibuat)?->copy()->timezone($tz)->locale('id');
            $end = $trx->waktu_selesai?->copy()->timezone($tz);

            $seatCodes = $trx->detailKursi
                ->map(fn ($dk) => $dk->kursi?->kode_kursi)
                ->filter()
                ->values()
                ->all();

            if (empty($seatCodes) && ! empty($trx->snapshot_harga['kode_kursi'])) {
                $seatCodes = (array) $trx->snapshot_harga['kode_kursi'];
            }

            $menuItemsText = $trx->detailMenu
                ->map(fn ($dm) => $dm->jumlah . 'x ' . $dm->nama_item_saat_pesan . ' (Rp' . number_format((int) $dm->subtotal, 0, ',', '.') . ')')
                ->implode(', ');

            $menuTitle = $trx->detailMenu
                ->map(fn ($dm) => $dm->jumlah . 'x ' . $dm->nama_item_saat_pesan)
                ->implode(' + ');

            $latestPayment = $trx->pembayaran->sortByDesc('id_pembayaran')->first();

            [$statusLabel, $statusColor] = match ($trx->status_transaksi) {
                'menunggu_pembayaran' => ['Menunggu Bayar', 'text-amber-700'],
                'terkonfirmasi'       => [$isMenuOnly ? 'Sedang Disiapkan' : 'Confirmed', $isMenuOnly ? 'text-amber-700' : 'text-emerald-700'],
                'checkin'             => ['Sedang Aktif', 'text-emerald-700'],
                'selesai'             => [$isMenuOnly ? 'Telah Disajikan' : 'Selesai', 'text-emerald-700'],
                'dibatalkan'          => ['Dibatalkan', 'text-red-600'],
                'kedaluwarsa'         => ['Kedaluwarsa', 'text-slate-500'],
                default               => ['No Show', 'text-slate-500'],
            };

            $details = [];
            if ($isMenuOnly) {
                $lokasi = $trx->snapshot_harga['lokasi_antar'] ?? ($trx->ruangan?->nama_ruangan ?? 'Area Cafe');
                $details['Lokasi Antar'] = ! empty($seatCodes)
                    ? $lokasi . ' · Kursi ' . implode(', ', $seatCodes)
                    : $lokasi;
                if ($menuItemsText !== '') {
                    $details['Item Pesanan'] = $menuItemsText;
                }
                if ($latestPayment) {
                    $methodLabel = match ((string) $latestPayment->metode_pembayaran) {
                        'kartu_bank' => 'Kartu Bank',
                        'e_wallet'   => 'E-Wallet',
                        default      => strtoupper((string) $latestPayment->metode_pembayaran),
                    };
                    $channel = $trx->snapshot_harga['channel_pembayaran'] ?? null;
                    $channelSuffix = $channel ? ' (' . $channel . ')' : '';
                    $details['Pembayaran'] = ucfirst((string) $latestPayment->status_pembayaran) . ' via ' . $methodLabel . $channelSuffix;
                }
                if ((int) $trx->poin_didapatkan > 0) {
                    $details['Poin Diperoleh'] = '+' . (int) $trx->poin_didapatkan . ' Poin';
                }
            } else {
                $details['Ruangan'] = $trx->ruangan?->nama_ruangan ?? 'Ruangan Coworking';
                if (! empty($seatCodes)) {
                    $details['Kursi'] = implode(', ', $seatCodes);
                }
                if ($menuItemsText !== '') {
                    $details['Add-on'] = $menuItemsText;
                }
                $details['Transaksi'] = $trx->kode_transaksi . ($latestPayment ? ' via ' . strtoupper((string) $latestPayment->metode_pembayaran) : '');
            }

            return (object) [
                'id'             => $trx->id_transaksi,
                'type'           => $isMenuOnly ? 'menu' : 'ruangan',
                'type_label'     => $isMenuOnly ? 'Pesanan Menu' : 'Pesanan Ruangan',
                'code'           => $trx->kode_transaksi,
                'date'           => $start ? $start->format('Y-m-d') : '',
                'date_label'     => $start ? $start->translatedFormat('d M Y') : '-',
                'time_label'     => $start
                    ? ($isMenuOnly ? $start->format('H:i') : $start->format('H:i') . '-' . ($end ? $end->format('H:i') : $start->copy()->addHour()->format('H:i')))
                    : '-',
                'title'          => $isMenuOnly ? ($menuTitle !== '' ? $menuTitle : 'Pesanan Menu') : ($trx->ruangan?->nama_ruangan ?? 'Ruangan Coworking'),
                'total'          => (int) $trx->total_bayar,
                'status'         => $statusLabel,
                'status_color'   => $statusColor,
                'expanded'       => $index === 0,
                'can_reschedule' => false,
                'can_refund'     => false,
                'can_pay_qris'   => $trx->status_transaksi === 'menunggu_pembayaran',
                'details'        => $details,
            ];
        })->all();

        return view('customer.order-history', [
            'customer' => $this->context->sidebarCustomer(),
            'orders'   => $orders,
        ]);
    }

    public function points(): View
    {
        $pelanggan = $this->context->currentPelanggan();
        $aturan = $this->context->activeAturanPoin();
        $poin = $this->context->currentPoin($pelanggan);

        $mutasiList = MutasiPoin::query()
            ->where('id_poin', $poin->id_poin)
            ->whereNotNull('id_transaksi')
            ->with(['transaksi.ruangan', 'transaksi.detailMenu'])
            ->orderByDesc('waktu_kejadian')
            ->orderByDesc('id_mutasi')
            ->get();

        $totalEarned = (int) $mutasiList
            ->where('perubahan_poin', '>', 0)
            ->sum('perubahan_poin');

        $totalRedeemed = (int) abs(
            $mutasiList
                ->where('perubahan_poin', '<', 0)
                ->sum('perubahan_poin')
        );

        $currentBalance = (int) $poin->total_poin;

        $pointSummary = (object) [
            'current_balance' => $currentBalance,
            'balance_value'   => $currentBalance * (int) $aturan->nilai_rupiah_per_poin,
            'total_earned'    => $totalEarned,
            'total_redeemed'  => $totalRedeemed,
        ];

        $tz = config('app.timezone', 'Asia/Jakarta');

        $pointLogs = $mutasiList->map(function (MutasiPoin $mutasi) use ($tz) {
            $trx = $mutasi->transaksi;
            $waktu = $mutasi->waktu_kejadian?->copy()->timezone($tz)->locale('id');

            $title = $mutasi->keterangan ?: 'Aktivitas Poin';
            $reference = '-';

            if ($trx) {
                $isMenuOnly = $this->context->isMenuOnly($trx);
                if ($isMenuOnly) {
                    $menuSummary = $trx->detailMenu
                        ->map(fn ($dm) => $dm->jumlah . 'x ' . $dm->nama_item_saat_pesan)
                        ->implode(', ');
                    $title = $menuSummary !== ''
                        ? 'Pesanan Menu (' . $menuSummary . ')'
                        : 'Pesanan Menu F&B';
                } else {
                    $title = 'Booking ' . ($trx->ruangan?->nama_ruangan ?? 'Ruangan Coworking');
                }

                $reference = 'Ref: ' . $trx->kode_transaksi . ' (Rp' . number_format((int) $trx->total_bayar, 0, ',', '.') . ')';
            }

            $typeLabel = match ($mutasi->jenis_mutasi) {
                'dapat'             => 'Perolehan',
                'tukar'             => 'Penukaran',
                'kembalikan_refund' => 'Pengembalian',
                'tarik_refund'      => 'Penarikan Refund',
                default             => ucfirst(str_replace('_', ' ', (string) $mutasi->jenis_mutasi)),
            };

            return (object) [
                'date'      => $waktu ? $waktu->translatedFormat('j M Y, H:i') : '-',
                'title'     => $title,
                'reference' => $reference,
                'type'      => $typeLabel,
                'points'    => (int) $mutasi->perubahan_poin,
            ];
        })->values()->all();

        return view('customer.point-history', [
            'customer'     => $this->context->sidebarCustomer(),
            'pointSummary' => $pointSummary,
            'pointLogs'    => $pointLogs,
        ]);
    }
}
