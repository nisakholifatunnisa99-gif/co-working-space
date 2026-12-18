<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\MutasiPoin;
use App\Models\TahanPoin;
use App\Services\AvailabilityService;
use App\Services\CustomerContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PointHistoryController extends Controller
{
    public function __construct(private readonly CustomerContext $context) {}

    public function index(Request $request): View
    {
        $pelanggan = $request->user();
        $aturan = $this->context->activeAturanPoin();
        $poin = $this->context->currentPoin($pelanggan);
        $tz = AvailabilityService::OPERATIONAL_TZ;

        // Poin yang sedang ditahan pada transaksi menunggu_pembayaran yang masih aktif
        $activeHoldRecords = TahanPoin::query()
            ->where('id_poin', $poin->id_poin)
            ->where('status_tahan', 'ditahan')
            ->where('waktu_kedaluwarsa', '>', now())
            ->with(['transaksi.ruangan'])
            ->orderBy('waktu_kedaluwarsa')
            ->get();

        $heldPoints = (int) $activeHoldRecords->sum('jumlah_poin');
        $currentBalance = (int) $poin->total_poin;
        $availableBalance = max(0, $currentBalance - $heldPoints);
        $pointDebt = (int) $poin->poin_hutang;
        $rupiahPerPoint = max(1, (int) $aturan->nilai_rupiah_per_poin);

        // Ringkasan agregat dari seluruh mutasi poin milik pelanggan ini
        $totalEarned = (int) MutasiPoin::query()
            ->where('id_poin', $poin->id_poin)
            ->where('perubahan_poin', '>', 0)
            ->sum('perubahan_poin');

        $totalRedeemed = (int) abs((int) MutasiPoin::query()
            ->where('id_poin', $poin->id_poin)
            ->where('perubahan_poin', '<', 0)
            ->sum('perubahan_poin'));

        $totalMutations = (int) MutasiPoin::query()
            ->where('id_poin', $poin->id_poin)
            ->count();

        $pointSummary = (object) [
            'current_balance' => $currentBalance,
            'available_balance' => $availableBalance,
            'held_points' => $heldPoints,
            'point_debt' => $pointDebt,
            'balance_value' => $currentBalance * $rupiahPerPoint,
            'available_value' => $availableBalance * $rupiahPerPoint,
            'total_earned' => $totalEarned,
            'total_redeemed' => $totalRedeemed,
            'total_mutations' => $totalMutations,
        ];

        $pointRule = (object) [
            'versi' => (int) $aturan->versi,
            'nominal_per_poin' => (int) $aturan->nominal_per_poin,
            'poin_diperoleh' => (int) $aturan->poin_diperoleh,
            'nilai_rupiah_per_poin' => $rupiahPerPoint,
            'minimal_tukar_poin' => (int) $aturan->minimal_tukar_poin,
            'maksimal_persen_potong' => (int) $aturan->maksimal_persen_potong,
        ];

        $activeHolds = $activeHoldRecords->map(function (TahanPoin $hold) use ($tz, $rupiahPerPoint): object {
            $trx = $hold->transaksi;
            $expWib = $hold->waktu_kedaluwarsa?->copy()->timezone($tz)->locale('id');

            return (object) [
                'id' => $hold->id_tahan_poin,
                'points' => (int) $hold->jumlah_poin,
                'discount_value' => (int) $hold->jumlah_poin * $rupiahPerPoint,
                'code' => $trx?->kode_transaksi ?? '-',
                'room' => $trx?->ruangan?->nama_ruangan ?? 'Booking Ruangan',
                'expires_at' => $expWib ? $expWib->translatedFormat('j M Y, H:i').' WIB' : '-',
                'pay_url' => $trx ? route('customer.bookings.pay', $trx) : null,
            ];
        })->values();

        // Filter periode, bulan, tipe & pencarian mutasi poin langsung ke database
        $nowWib = Carbon::now($tz)->locale('id');
        $allowedPeriods = ['all', 'hari', 'minggu', 'bulan', 'tahun'];
        $selectedPeriod = (string) $request->query('period', 'all');
        if (! in_array($selectedPeriod, $allowedPeriods, true)) {
            $selectedPeriod = 'all';
        }

        $selectedMonth = (string) $request->query('month', '');
        if ($selectedMonth !== '' && ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $selectedMonth)) {
            $selectedMonth = '';
        }

        $monthOptions = [];
        for ($i = 0; $i < 12; $i++) {
            $m = $nowWib->copy()->startOfMonth()->subMonths($i)->locale('id');
            $monthOptions[] = [
                'value' => $m->format('Y-m'),
                'label' => ucfirst($m->translatedFormat('F Y')),
            ];
        }

        $allowedTypes = ['all', 'dapat', 'tukar', 'kembalikan_refund', 'tarik_refund', 'penyesuaian'];
        $selectedType = (string) $request->query('type', 'all');
        if (! in_array($selectedType, $allowedTypes, true)) {
            $selectedType = 'all';
        }
        $search = trim((string) $request->query('search', ''));

        $mutasiQuery = MutasiPoin::query()
            ->where('id_poin', $poin->id_poin)
            ->with(['transaksi.ruangan', 'transaksi.detailMenu'])
            ->orderByDesc('waktu_kejadian')
            ->orderByDesc('id_mutasi');

        $periodDisplayLabel = '1 Tahun Terakhir';
        if ($selectedMonth !== '') {
            $monthCarbon = Carbon::createFromFormat('Y-m', $selectedMonth, $tz)->locale('id');
            $mutasiQuery->whereBetween('waktu_kejadian', [
                $monthCarbon->copy()->startOfMonth(),
                $monthCarbon->copy()->endOfMonth(),
            ]);
            $periodDisplayLabel = ucfirst($monthCarbon->translatedFormat('F Y'));
            $selectedPeriod = 'bulan';
        } elseif ($selectedPeriod === 'hari') {
            $mutasiQuery->whereBetween('waktu_kejadian', [
                $nowWib->copy()->startOfDay(),
                $nowWib->copy()->endOfDay(),
            ]);
            $periodDisplayLabel = 'Hari Ini (' . $nowWib->translatedFormat('d M Y') . ')';
        } elseif ($selectedPeriod === 'minggu') {
            $mutasiQuery->whereBetween('waktu_kejadian', [
                $nowWib->copy()->startOfWeek(),
                $nowWib->copy()->endOfWeek(),
            ]);
            $periodDisplayLabel = 'Minggu Ini';
        } elseif ($selectedPeriod === 'bulan') {
            $mutasiQuery->whereBetween('waktu_kejadian', [
                $nowWib->copy()->startOfMonth(),
                $nowWib->copy()->endOfMonth(),
            ]);
            $periodDisplayLabel = ucfirst($nowWib->translatedFormat('F Y'));
        } elseif ($selectedPeriod === 'tahun') {
            $mutasiQuery->whereBetween('waktu_kejadian', [
                $nowWib->copy()->startOfYear(),
                $nowWib->copy()->endOfYear(),
            ]);
            $periodDisplayLabel = 'Tahun ' . $nowWib->format('Y');
        }

        if ($selectedType !== 'all') {
            $mutasiQuery->where('jenis_mutasi', $selectedType);
        }

        if ($search !== '') {
            $like = '%'.Str::lower($search).'%';
            $mutasiQuery->where(function ($q) use ($like): void {
                $q->whereRaw('LOWER(COALESCE(keterangan, \'\')) LIKE ?', [$like])
                    ->orWhereHas('transaksi', function ($txQ) use ($like): void {
                        $txQ->whereRaw('LOWER(kode_transaksi) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(COALESCE(nomor_invoice, \'\')) LIKE ?', [$like])
                            ->orWhereHas('ruangan', fn ($rQ) => $rQ->whereRaw('LOWER(nama_ruangan) LIKE ?', [$like]));
                    });
            });
        }

        $pointLogs = $mutasiQuery
            ->paginate(10)
            ->withQueryString()
            ->through(function (MutasiPoin $mutasi) use ($tz): object {
                $trx = $mutasi->transaksi;
                $waktu = $mutasi->waktu_kejadian?->copy()->timezone($tz)->locale('id');

                $title = filled($mutasi->keterangan) ? $mutasi->keterangan : 'Aktivitas Poin';
                $reference = $mutasi->kunci_kejadian ? 'Ref: '.$mutasi->kunci_kejadian : 'Mutasi Sistem';

                if ($trx !== null) {
                    $isMenuOnly = $this->context->isMenuOnly($trx);
                    if ($isMenuOnly) {
                        $menuSummary = $trx->detailMenu
                            ->map(fn ($dm) => "{$dm->jumlah}x {$dm->nama_item_saat_pesan}")
                            ->implode(', ');
                        $title = $menuSummary !== ''
                            ? 'Pesanan Menu ('.$menuSummary.')'
                            : 'Pesanan Menu F&B';
                    } else {
                        $roomName = $trx->ruangan?->nama_ruangan ?? 'Ruangan Coworking';
                        $title = match ($mutasi->jenis_mutasi) {
                            'tukar' => "Penukaran Poin · Booking {$roomName}",
                            'kembalikan_refund' => "Pengembalian Poin · Refund {$roomName}",
                            'tarik_refund' => "Penarikan Poin · Refund {$roomName}",
                            default => "Booking {$roomName}",
                        };
                    }

                    $invoiceText = $trx->nomor_invoice ? " · {$trx->nomor_invoice}" : '';
                    $reference = "Ref: {$trx->kode_transaksi}{$invoiceText} (Total Rp".number_format((int) $trx->total_bayar, 0, ',', '.').')';
                }

                $typeLabel = match ($mutasi->jenis_mutasi) {
                    'dapat' => 'Perolehan',
                    'tukar' => 'Penukaran',
                    'kembalikan_refund' => 'Pengembalian Refund',
                    'tarik_refund' => 'Penarikan Refund',
                    'penyesuaian' => 'Penyesuaian',
                    default => ucfirst(str_replace('_', ' ', (string) $mutasi->jenis_mutasi)),
                };

                return (object) [
                    'id' => $mutasi->id_mutasi,
                    'date' => $waktu ? $waktu->translatedFormat('j M Y, H:i').' WIB' : '-',
                    'title' => $title,
                    'reference' => $reference,
                    'type_raw' => $mutasi->jenis_mutasi,
                    'type' => $typeLabel,
                    'points' => (int) $mutasi->perubahan_poin,
                    'versi_aturan' => $mutasi->versi_aturan,
                ];
            });

        return view('customer.point-history', [
            'customer' => $this->context->sidebarCustomer(),
            'pointSummary' => $pointSummary,
            'pointRule' => $pointRule,
            'activeHolds' => $activeHolds,
            'pointLogs' => $pointLogs,
            'monthOptions' => $monthOptions,
            'periodDisplayLabel' => $periodDisplayLabel,
            'filters' => [
                'type' => $selectedType,
                'search' => $search,
                'period' => $selectedPeriod,
                'month' => $selectedMonth,
            ],
        ]);
    }
}
