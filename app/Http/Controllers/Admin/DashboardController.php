<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailTransaksiMenu;
use App\Models\Menu;
use App\Models\PaketMenu;
use App\Models\PermintaanPersetujuan;
use App\Models\Refund;
use App\Models\Ruangan;
use App\Models\Transaksi;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const VALID_ORDER_STATUSES = ['terkonfirmasi', 'checkin', 'selesai'];

    public function index(Request $request): View
    {
        $tz = AvailabilityService::OPERATIONAL_TZ;
        $nowWib = Carbon::now($tz);
        $todayStart = $nowWib->copy()->startOfDay();
        $todayEnd = $nowWib->copy()->endOfDay();
        $monthStart = $nowWib->copy()->startOfMonth();
        $monthEnd = $nowWib->copy()->endOfMonth();

        // 1. 6 Kartu Metrik Utama langsung dari PostgreSQL
        $bookingToday = Transaksi::query()
            ->where('subtotal_ruangan', '>', 0)
            ->whereBetween('waktu_mulai', [$todayStart, $todayEnd])
            ->where(function ($q): void {
                $q->whereIn('status_transaksi', self::VALID_ORDER_STATUSES)
                    ->orWhere(function ($holdQ): void {
                        $holdQ->where('status_transaksi', 'menunggu_pembayaran')
                            ->where('batas_waktu_bayar', '>', now());
                    });
            })
            ->count();

        $monthlyRevenueRaw = (int) Transaksi::query()
            ->whereIn('status_transaksi', self::VALID_ORDER_STATUSES)
            ->whereRaw('COALESCE(waktu_mulai, tanggal_dibuat) BETWEEN ? AND ?', [$monthStart, $monthEnd])
            ->sum('total_bayar');

        $menuPackageOrders = Transaksi::query()
            ->whereIn('status_transaksi', self::VALID_ORDER_STATUSES)
            ->where('subtotal_menu', '>', 0)
            ->count();

        $refundPending = Refund::query()
            ->where('status_refund', 'diajukan')
            ->count();

        $menuAvailable = Menu::query()
            ->where('status_tersedia', true)
            ->where('status_persetujuan', 'disetujui')
            ->count();

        $packageAvailable = PaketMenu::query()
            ->where('status_tersedia', true)
            ->where('status_persetujuan', 'disetujui')
            ->count();

        $spacesAvailable = Ruangan::query()
            ->where('status_aktif', true)
            ->where('status_persetujuan', 'disetujui')
            ->count();

        $pendingOrdersBadge = Transaksi::query()
            ->where(function ($q): void {
                $q->where('status_transaksi', 'terkonfirmasi')
                    ->orWhere(function ($holdQ): void {
                        $holdQ->where('status_transaksi', 'menunggu_pembayaran')
                            ->where('batas_waktu_bayar', '>', now());
                    });
            })
            ->count();

        $stats = [
            'booking_today' => $bookingToday,
            'monthly_revenue_raw' => $monthlyRevenueRaw,
            'monthly_revenue' => $this->formatShortRupiah($monthlyRevenueRaw),
            'current_month_short' => $nowWib->copy()->locale('id')->translatedFormat('M'),
            'menu_package_orders' => $menuPackageOrders,
            'refund_pending' => $refundPending,
            'menu_available' => $menuAvailable,
            'package_available' => $packageAvailable,
            'spaces_available' => $spacesAvailable,
        ];

        // 2. Grafik Penjualan & Omset + Statistik Booking 6 Bulan Terakhir
        $sixMonthStart = $nowWib->copy()->startOfMonth()->subMonths(5);
        $sixMonthEnd = $monthEnd->copy();

        $sixMonthTransactions = Transaksi::query()
            ->whereIn('status_transaksi', self::VALID_ORDER_STATUSES)
            ->whereRaw('COALESCE(waktu_mulai, tanggal_dibuat) BETWEEN ? AND ?', [$sixMonthStart, $sixMonthEnd])
            ->get([
                'id_transaksi',
                'waktu_mulai',
                'tanggal_dibuat',
                'subtotal_ruangan',
                'subtotal_menu',
                'total_bayar',
            ]);

        $buckets = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = $nowWib->copy()->startOfMonth()->subMonths($i);
            $key = $m->format('Y-m');
            $buckets[$key] = [
                'month' => $m->copy()->locale('id')->translatedFormat('M'),
                'year' => $m->format('Y'),
                'is_current' => $i === 0,
                'revenue' => 0,
                'menu_revenue' => 0,
                'room_revenue' => 0,
                'bookings' => 0,
            ];
        }

        foreach ($sixMonthTransactions as $trx) {
            $refTime = ($trx->waktu_mulai ?? $trx->tanggal_dibuat)?->copy()->timezone($tz);
            if ($refTime === null) {
                continue;
            }
            $key = $refTime->format('Y-m');
            if (! isset($buckets[$key])) {
                continue;
            }

            $buckets[$key]['revenue'] += (int) $trx->total_bayar;
            $buckets[$key]['menu_revenue'] += (int) $trx->subtotal_menu;
            $buckets[$key]['room_revenue'] += (int) $trx->subtotal_ruangan;
            if ((int) $trx->subtotal_ruangan > 0) {
                $buckets[$key]['bookings']++;
            }
        }

        $barColors = ['bg-[#D7F59E]', 'bg-[#D7F59E]', 'bg-[#D7F59E]', 'bg-[#1B3800]', 'bg-[#1B3800]', 'bg-[#94DD22]'];
        $bucketValues = array_values($buckets);

        $monthlyRevenue = [];
        $monthlyBookings = [];
        $totalSixMonthRevenue = 0;
        $totalSixMonthMenuRev = 0;
        $totalSixMonthRoomRev = 0;
        $totalSixMonthBookings = 0;

        foreach ($bucketValues as $idx => $b) {
            $color = $barColors[$idx] ?? 'bg-[#1B3800]';
            $totalSixMonthRevenue += $b['revenue'];
            $totalSixMonthMenuRev += $b['menu_revenue'];
            $totalSixMonthRoomRev += $b['room_revenue'];
            $totalSixMonthBookings += $b['bookings'];

            $monthlyRevenue[] = [
                'month' => $b['month'],
                'is_current' => $b['is_current'],
                'label' => $this->formatCompactNumber($b['revenue']),
                'value' => $b['revenue'],
                'color' => $color,
            ];

            $monthlyBookings[] = [
                'month' => $b['month'],
                'is_current' => $b['is_current'],
                'total' => $b['bookings'],
                'color' => $color,
            ];
        }

        $firstBucket = $bucketValues[0];
        $lastBucket = $bucketValues[count($bucketValues) - 1];
        $prevBucket = $bucketValues[count($bucketValues) - 2];

        $periodLabel = $firstBucket['year'] === $lastBucket['year']
            ? "{$firstBucket['month']} – {$lastBucket['month']} {$lastBucket['year']}"
            : "{$firstBucket['month']} {$firstBucket['year']} – {$lastBucket['month']} {$lastBucket['year']}";

        if ($prevBucket['revenue'] > 0) {
            $growthPct = (($lastBucket['revenue'] - $prevBucket['revenue']) / $prevBucket['revenue']) * 100;
            $growthBadge = ($growthPct >= 0 ? '+' : '').number_format($growthPct, 1, ',', '.').'% MoM';
        } elseif ($lastBucket['revenue'] > 0) {
            $growthBadge = 'Aktif Bulan Ini';
        } else {
            $growthBadge = '0% MoM';
        }

        $grossSplit = $totalSixMonthMenuRev + $totalSixMonthRoomRev;
        $menuPct = $grossSplit > 0 ? round(($totalSixMonthMenuRev / $grossSplit) * 100, 1) : 0.0;
        $roomPct = $grossSplit > 0 ? round(100 - $menuPct, 1) : 0.0;
        $avgMonthlyRevenue = (int) round($totalSixMonthRevenue / 6);
        $avgMonthlyBookings = round($totalSixMonthBookings / 6, 1);

        $chartMeta = [
            'period_label' => $periodLabel,
            'growth_badge' => $growthBadge,
            'menu_pct' => number_format($menuPct, 1, ',', '.'),
            'room_pct' => number_format($roomPct, 1, ',', '.'),
            'avg_monthly_revenue' => $this->formatShortRupiah($avgMonthlyRevenue),
            'avg_monthly_bookings' => number_format($avgMonthlyBookings, 1, ',', '.'),
            'total_six_month_bookings' => $totalSixMonthBookings,
        ];

        // 3. Pengajuan Perubahan Terbaru dari tabel permintaan_persetujuan
        $recentSubmissions = PermintaanPersetujuan::query()
            ->orderByDesc('tanggal_dibuat')
            ->orderByDesc('id_persetujuan')
            ->take(5)
            ->get()
            ->map(function (PermintaanPersetujuan $row) use ($tz): array {
                $usulan = is_array($row->data_usulan) ? $row->data_usulan : [];
                $itemName = $usulan['nama_ruangan']
                    ?? $usulan['nama_menu']
                    ?? $usulan['nama_paket']
                    ?? $usulan['nama']
                    ?? null;

                $actionPrefix = match ($row->jenis_aksi) {
                    'ruangan_baru' => 'Tambah Ruangan',
                    'menu_baru' => 'Tambah Menu',
                    'paket_menu_baru' => 'Tambah Paket',
                    'ubah_tarif' => 'Ubah Tarif Ruangan',
                    'ubah_harga_menu' => 'Ubah Harga Menu',
                    'ubah_harga_paket' => 'Ubah Harga Paket',
                    'akun_baru' => 'Akun Baru',
                    'refund' => 'Pengajuan Refund',
                    default => ucfirst(str_replace('_', ' ', (string) $row->jenis_aksi)),
                };

                $summary = filled($itemName)
                    ? "{$actionPrefix}: {$itemName}"
                    : ($row->alasan_pengajuan ?: $actionPrefix);

                $statusLabel = match ($row->status_persetujuan) {
                    'disetujui' => 'Disetujui',
                    'ditolak' => 'Ditolak',
                    default => 'Menunggu Owner',
                };

                return [
                    'id' => 'CHG-'.str_pad((string) $row->id_persetujuan, 3, '0', STR_PAD_LEFT),
                    'summary' => $summary,
                    'date' => $row->tanggal_dibuat?->copy()->timezone($tz)->locale('id')->translatedFormat('d M Y') ?? '-',
                    'status' => $statusLabel,
                    'status_raw' => $row->status_persetujuan,
                ];
            })
            ->values()
            ->all();

        // 4. Performa Produk Teratas (Menu/Paket & Ruangan) bulan ini dari DB
        $topProducts = $this->resolveTopProducts($monthStart, $monthEnd);

        return view('admin.dashboard', [
            'stats' => $stats,
            'monthlyRevenue' => $monthlyRevenue,
            'monthlyBookings' => $monthlyBookings,
            'chartMeta' => $chartMeta,
            'recentSubmissions' => $recentSubmissions,
            'topProducts' => $topProducts,
            'pendingOrdersBadge' => $pendingOrdersBadge,
        ]);
    }

    /**
     * @return array<int, array{name:string, meta:string, revenue:int}>
     */
    private function resolveTopProducts(Carbon $monthStart, Carbon $monthEnd): array
    {
        $topMenus = DetailTransaksiMenu::query()
            ->join('transaksi', 'transaksi.id_transaksi', '=', 'detail_transaksi_menu.id_transaksi')
            ->whereIn('transaksi.status_transaksi', self::VALID_ORDER_STATUSES)
            ->whereRaw('COALESCE(transaksi.waktu_mulai, transaksi.tanggal_dibuat) BETWEEN ? AND ?', [$monthStart, $monthEnd])
            ->where('detail_transaksi_menu.subtotal', '>', 0)
            ->groupBy('detail_transaksi_menu.nama_item_saat_pesan')
            ->select([
                'detail_transaksi_menu.nama_item_saat_pesan as name',
                DB::raw('SUM(detail_transaksi_menu.jumlah) as total_qty'),
                DB::raw('SUM(detail_transaksi_menu.subtotal) as total_revenue'),
            ])
            ->orderByDesc('total_revenue')
            ->limit(5)
            ->get()
            ->map(fn ($row): array => [
                'name' => (string) $row->name,
                'meta' => number_format((int) $row->total_qty, 0, ',', '.').' item terjual',
                'revenue' => (int) $row->total_revenue,
            ]);

        $topRooms = Transaksi::query()
            ->join('ruangan', 'ruangan.id_ruangan', '=', 'transaksi.id_ruangan')
            ->whereIn('transaksi.status_transaksi', self::VALID_ORDER_STATUSES)
            ->whereRaw('COALESCE(transaksi.waktu_mulai, transaksi.tanggal_dibuat) BETWEEN ? AND ?', [$monthStart, $monthEnd])
            ->where('transaksi.subtotal_ruangan', '>', 0)
            ->groupBy('ruangan.id_ruangan', 'ruangan.nama_ruangan')
            ->select([
                'ruangan.nama_ruangan as name',
                DB::raw('COUNT(transaksi.id_transaksi) as total_sessions'),
                DB::raw('SUM(transaksi.subtotal_ruangan) as total_revenue'),
            ])
            ->orderByDesc('total_revenue')
            ->limit(5)
            ->get()
            ->map(fn ($row): array => [
                'name' => (string) $row->name,
                'meta' => number_format((int) $row->total_sessions, 0, ',', '.').' sesi booking',
                'revenue' => (int) $row->total_revenue,
            ]);

        return $topMenus
            ->concat($topRooms)
            ->sortByDesc('revenue')
            ->take(4)
            ->values()
            ->all();
    }

    private function formatShortRupiah(int $amount): string
    {
        if ($amount >= 1_000_000_000) {
            return 'Rp '.number_format($amount / 1_000_000_000, 1, ',', '.').' M';
        }

        if ($amount >= 1_000_000) {
            return 'Rp '.number_format($amount / 1_000_000, 1, ',', '.').' Jt';
        }

        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    private function formatCompactNumber(int $amount): string
    {
        if ($amount <= 0) {
            return '0';
        }

        if ($amount >= 1_000_000_000) {
            return number_format($amount / 1_000_000_000, 1, ',', '.').' M';
        }

        if ($amount >= 1_000_000) {
            return number_format($amount / 1_000_000, 1, ',', '.').' jt';
        }

        if ($amount >= 1_000) {
            return number_format($amount / 1_000, 0, ',', '.').' rb';
        }

        return (string) $amount;
    }
}
