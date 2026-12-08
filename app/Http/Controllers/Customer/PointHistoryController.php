<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\MutasiPoin;
use App\Models\Transaksi;
use App\Services\CustomerContext;
use Carbon\Carbon;
use Illuminate\View\View;

class PointHistoryController extends Controller
{
    public function __construct(private readonly CustomerContext $context) {}

    public function index(): View
    {
        $pelanggan = $this->context->currentPelanggan();
        $aturan = $this->context->activeAturanPoin();
        $poin = $this->context->currentPoin($pelanggan);

        // Pastikan transaksi lunas/terkonfirmasi yang belum tercatat mutasinya ikut dihitung sementara
        $paidTransactions = Transaksi::query()
            ->where('id_pelanggan', $pelanggan->id_pengguna)
            ->whereIn('status_transaksi', ['terkonfirmasi', 'checkin', 'selesai'])
            ->with('ruangan')
            ->get();

        foreach ($paidTransactions as $trx) {
            $this->context->awardPointsForTransaction($trx, $pelanggan, $aturan);
        }

        $poin->refresh();

        $mutasi = MutasiPoin::query()
            ->where('id_poin', $poin->id_poin)
            ->with('transaksi')
            ->orderByDesc('waktu_kejadian')
            ->orderByDesc('id_mutasi_poin')
            ->get();

        $totalEarned = (int) $mutasi->where('perubahan_poin', '>', 0)->sum('perubahan_poin');
        $totalRedeemed = (int) abs((int) $mutasi->where('perubahan_poin', '<', 0)->sum('perubahan_poin'));

        $pointSummary = (object) [
            'current_balance' => (int) $poin->total_poin,
            'balance_value'   => (int) $poin->total_poin * (int) $aturan->nilai_rupiah_per_poin,
            'total_earned'    => $totalEarned,
            'total_redeemed'  => $totalRedeemed,
        ];

        $pointLogs = $mutasi->map(function (MutasiPoin $log) {
            $trx = $log->transaksi;
            $refText = $trx
                ? 'Ref: ' . $trx->kode_transaksi . ' (Rp' . number_format((int) $trx->total_bayar, 0, ',', '.') . ')'
                : 'Ref: ' . $log->kunci_kejadian;

            return (object) [
                'date'      => $log->waktu_kejadian
                    ? Carbon::parse($log->waktu_kejadian)->locale('id')->translatedFormat('j M Y')
                    : '-',
                'title'     => $log->keterangan,
                'reference' => $refText,
                'type'      => $log->perubahan_poin >= 0 ? 'Perolehan' : 'Penukaran',
                'points'    => (int) $log->perubahan_poin,
            ];
        })->values();

        return view('customer.point-history', [
            'pointSummary' => $pointSummary,
            'pointLogs'    => $pointLogs,
        ]);
    }
}
