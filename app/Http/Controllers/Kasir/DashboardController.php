<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\DetailTransaksiMenu;
use App\Models\Pembayaran;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz)->locale('id');

        $startOfDay = $now->copy()->startOfDay();
        $endOfDay = $now->copy()->endOfDay();

        $loginAtRaw = session('kasir_login_at');
        $loginAt = $loginAtRaw
            ? Carbon::parse($loginAtRaw)->timezone($tz)
            : $now;
        if (! $loginAtRaw) {
            session(['kasir_login_at' => $loginAt->toIso8601String()]);
        }

        $user = auth()->user();
        $assignedShifts = $user?->assignedKasirShifts() ?? collect();

        $isMorningShift = (int) $loginAt->format('H') < 16;
        if ($assignedShifts->isNotEmpty()) {
            $firstShift = $assignedShifts->first();
            $shiftNames = $assignedShifts->pluck('nama_shift')->unique()->implode(' & ');
            $shiftSchedules = $assignedShifts->map(fn ($s) => $s->jamMulaiRingkas().'–'.$s->jamAkhirRingkas())->implode(', ');
            $shiftBanner = strtoupper($shiftNames).' · '.$shiftSchedules.' WIB';
            $shiftLabel = $shiftNames.' · Login '.$loginAt->format('H:i').' WIB';
        } else {
            $shiftBanner = $isMorningShift
                ? 'SHIFT PAGI · 08:00 – 16:00 WIB'
                : 'SHIFT SORE · 16:00 – 21:00 WIB';
            $shiftLabel = ($isMorningShift ? 'Shift Pagi' : 'Shift Sore')
                .' · Login '.$loginAt->format('H:i').' WIB';
        }

        $transactionsCount = (int) Transaksi::query()
            ->whereBetween('tanggal_dibuat', [$startOfDay, $endOfDay])
            ->count();

        $shiftRevenue = (int) Pembayaran::query()
            ->whereIn('status_pembayaran', ['lunas', 'refund_sebagian'])
            ->where(function ($q) use ($startOfDay, $endOfDay): void {
                $q->whereBetween('waktu_bayar', [$startOfDay, $endOfDay])
                    ->orWhere(function ($q2) use ($startOfDay, $endOfDay): void {
                        $q2->whereNull('waktu_bayar')
                            ->whereBetween('tanggal_dibuat', [$startOfDay, $endOfDay]);
                    });
            })
            ->sum('jumlah_dibayar');

        $preparingMenus = (int) DetailTransaksiMenu::query()
            ->whereIn('status_penyajian', ['menunggu', 'diproses'])
            ->whereHas('transaksi', fn ($q) => $q->whereNotIn('status_transaksi', ['dibatalkan', 'kedaluwarsa', 'no_show', 'menunggu_pembayaran']))
            ->distinct('id_transaksi')
            ->count('id_transaksi');

        $waitingCheckin = (int) Transaksi::query()
            ->where('subtotal_ruangan', '>', 0)
            ->where('status_transaksi', 'terkonfirmasi')
            ->whereDoesntHave('checkInOut', fn ($q) => $q->whereNotNull('waktu_check_in'))
            ->count();

        return view('kasir.dashboard', [
            'kasir' => (object) [
                'name' => $user?->nama ?? 'Kasir',
                'shift' => $shiftBanner,
                'shift_label' => $shiftLabel,
                'date' => $now->translatedFormat('l, j F Y'),
            ],
            'pendingStatusBadge' => $preparingMenus + $waitingCheckin,
            'summary' => [
                'transactions_count' => $transactionsCount,
                'shift_revenue' => $shiftRevenue,
                'preparing_menus' => $preparingMenus,
                'waiting_checkin' => $waitingCheckin,
            ],
        ]);
    }
}
