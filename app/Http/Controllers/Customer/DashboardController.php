<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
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
}
