<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\TahanPoin;
use App\Models\Transaksi;
use App\Services\AutoCheckoutService;
use App\Services\AvailabilityService;
use App\Services\CustomerContext;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly CustomerContext $context) {}

    public function index(): View
    {
        app(AutoCheckoutService::class)->syncIfDue();

        $pelanggan = $this->context->currentPelanggan();
        $aturan = $this->context->activeAturanPoin();
        $poin = $this->context->currentPoin($pelanggan);
        $tz = AvailabilityService::OPERATIONAL_TZ;

        $allTransaksi = Transaksi::query()
            ->where('id_pelanggan', $pelanggan->id_pengguna)
            ->with(['ruangan', 'detailKursi.kursi', 'detailMenu'])
            ->orderByDesc('tanggal_dibuat')
            ->orderByDesc('id_transaksi')
            ->get();

        $effectiveStatusOf = static function (Transaksi $trx): string {
            $isHoldExpired = $trx->status_transaksi === 'menunggu_pembayaran'
                && $trx->batas_waktu_bayar !== null
                && $trx->batas_waktu_bayar->lte(now());

            return $isHoldExpired ? 'kedaluwarsa' : (string) $trx->status_transaksi;
        };

        $waitingList = $allTransaksi->filter(fn (Transaksi $t) => $effectiveStatusOf($t) === 'menunggu_pembayaran');
        $completedList = $allTransaksi->filter(fn (Transaksi $t) => in_array($effectiveStatusOf($t), ['terkonfirmasi', 'checkin', 'selesai'], true));
        $canceledList = $allTransaksi->filter(fn (Transaksi $t) => in_array($effectiveStatusOf($t), ['dibatalkan', 'kedaluwarsa', 'no_show'], true));

        $heldPoints = (int) TahanPoin::query()
            ->where('id_poin', $poin->id_poin)
            ->where('status_tahan', 'ditahan')
            ->where('waktu_kedaluwarsa', '>', now())
            ->sum('jumlah_poin');

        $stats = [
            'waiting_count' => $waitingList->count(),
            'waiting_code' => $waitingList->first()?->kode_transaksi,
            'completed_count' => $completedList->count(),
            'canceled_count' => $canceledList->count(),
            'reward_points' => (int) $poin->total_poin,
            'held_points' => $heldPoints,
            'reward_value' => (int) $poin->total_poin * (int) $aturan->nilai_rupiah_per_poin,
        ];

        $bookings = $allTransaksi->take(6)->map(function (Transaksi $trx) use ($tz, $effectiveStatusOf) {
            $isMenuOnly = $this->context->isMenuOnly($trx);
            $effectiveStatus = $effectiveStatusOf($trx);

            $seatCodes = $trx->detailKursi
                ->map(fn ($dk) => $dk->kursi?->kode_kursi)
                ->filter()
                ->values()
                ->all();

            if (empty($seatCodes) && ! empty($trx->snapshot_harga['kode_kursi'])) {
                $seatCodes = (array) $trx->snapshot_harga['kode_kursi'];
            }

            $seatText = ! empty($seatCodes) ? ' (Kursi '.implode(', ', $seatCodes).')' : '';

            $roomTitle = $isMenuOnly
                ? 'Pesanan Menu — '.($trx->ruangan?->nama_ruangan ?? 'Cafe').$seatText
                : ($trx->ruangan?->nama_ruangan ?? 'Ruangan Coworking').$seatText;

            $menuSummary = $trx->detailMenu
                ->map(fn ($dm) => $dm->jumlah.'x '.$dm->nama_item_saat_pesan)
                ->implode(', ');

            $addonText = $menuSummary !== '' ? 'Menu/Add-on: '.$menuSummary : 'Tanpa add-on F&B';

            $start = ($trx->waktu_mulai ?? $trx->tanggal_dibuat)?->copy()->timezone($tz)->locale('id');
            $end = $trx->waktu_selesai?->copy()->timezone($tz);

            if ($start) {
                $dateStr = $start->isToday() ? 'Hari ini' : $start->translatedFormat('j M Y');
                $schedule = $isMenuOnly
                    ? $dateStr.', '.$start->format('H:i')
                    : $dateStr.', '.$start->format('H:i').'-'.($end ? $end->format('H:i') : $start->copy()->addHour()->format('H:i'));
            } else {
                $schedule = '-';
            }

            [$statusLabel, $badge] = match ($effectiveStatus) {
                'menunggu_pembayaran' => ['Menunggu Bayar', 'active'],
                'terkonfirmasi' => [$isMenuOnly ? 'Sedang Disiapkan' : 'Terkonfirmasi', 'active'],
                'checkin' => ['Sedang Check-in', 'active'],
                'selesai' => [$isMenuOnly ? 'Telah Disajikan' : 'Selesai', 'done'],
                'dibatalkan' => ['Dibatalkan', 'canceled'],
                'kedaluwarsa' => ['Kedaluwarsa', 'canceled'],
                default => ['No Show', 'canceled'],
            };

            return (object) [
                'code' => $trx->kode_transaksi,
                'room' => $roomTitle,
                'addon' => $addonText,
                'schedule' => $schedule,
                'status' => $statusLabel,
                'badge' => $badge,
            ];
        })->values();

        $activeQrCode = $allTransaksi
            ->first(fn (Transaksi $t) => in_array($effectiveStatusOf($t), ['terkonfirmasi', 'checkin', 'menunggu_pembayaran'], true))
            ?->kode_transaksi;

        return view('customer.dashboard', [
            'customer' => $this->context->sidebarCustomer(),
            'stats' => $stats,
            'bookings' => $bookings,
            'activeQrCode' => $activeQrCode,
        ]);
    }
}
