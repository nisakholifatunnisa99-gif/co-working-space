<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Refund;
use App\Models\RiwayatStatusTransaksi;
use App\Models\Transaksi;
use App\Services\CustomerContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderHistoryController extends Controller
{
    public function __construct(private readonly CustomerContext $context) {}

    public function index(): View
    {
        $pelanggan = $this->context->currentPelanggan();

        $transaksis = Transaksi::query()
            ->where('id_pelanggan', $pelanggan->id_pengguna)
            ->with([
                'ruangan.fasilitas',
                'detailKursi.kursi',
                'detailMenu',
                'pembayaranTerbaru',
                'refundTerbaru',
            ])
            ->latest('tanggal_dibuat')
            ->get();

        $orders = $transaksis->values()->map(function (Transaksi $trx, int $idx) {
            $isMenuOnly = $trx->isMenuOnly();
            $dateObj = $trx->tanggal_booking ? Carbon::parse($trx->tanggal_booking)->locale('id') : now()->locale('id');
            $jamMulai = substr((string) $trx->jam_mulai, 0, 5);
            $jamSelesai = substr((string) $trx->jam_selesai, 0, 5);

            $seatCodes = $trx->detailKursi
                ->map(fn ($dk) => $dk->kursi?->kode_kursi)
                ->filter()
                ->values()
                ->all();

            if (empty($seatCodes) && ! empty($trx->snapshot_harga['kode_kursi'])) {
                $seatCodes = (array) $trx->snapshot_harga['kode_kursi'];
            }

            $refund = $trx->refundTerbaru;

            if ($refund) {
                [$statusLabel, $statusColor] = match ($refund->status_refund) {
                    'berhasil', 'disetujui' => ['Refund Disetujui', 'text-emerald-700'],
                    'ditolak'               => ['Refund Ditolak', 'text-red-600'],
                    default                 => ['Refund Diajukan', 'text-amber-700'],
                };
            } elseif ($isMenuOnly) {
                $penyajian = $trx->detailMenu->first()?->status_penyajian ?? 'diproses';
                [$statusLabel, $statusColor] = match ($penyajian) {
                    'disajikan'  => ['Telah Disajikan', 'text-emerald-700'],
                    'dibatalkan' => ['Dibatalkan', 'text-red-600'],
                    default      => ['Sedang Disiapkan', 'text-amber-700'],
                };
            } else {
                [$statusLabel, $statusColor] = match ($trx->status_transaksi) {
                    'menunggu_pembayaran' => ['Menunggu Bayar', 'text-amber-700'],
                    'terkonfirmasi'       => ['Confirmed', 'text-emerald-700'],
                    'checkin'             => ['Sedang Aktif', 'text-emerald-700'],
                    'selesai'             => ['Selesai', 'text-emerald-700'],
                    default               => ['Dibatalkan', 'text-red-600'],
                };
            }

            if ($isMenuOnly) {
                $title = $trx->detailMenu
                    ->map(fn ($dm) => $dm->jumlah . 'x ' . $dm->nama_item_saat_pesan)
                    ->implode(' + ') ?: 'Pesanan Menu Cafe';

                $lokasi = $trx->snapshot_harga['lokasi_antar'] ?? ($trx->ruangan?->nama_ruangan ?? 'Area Cafe');
                $kursiStr = ! empty($seatCodes) ? ' · Kursi ' . implode(', ', $seatCodes) : '';

                $details = [
                    'Lokasi Antar' => $lokasi . $kursiStr,
                    'Item Pesanan' => $trx->detailMenu
                        ->map(fn ($dm) => $dm->jumlah . 'x ' . $dm->nama_item_saat_pesan . ' (Rp' . number_format((int) $dm->subtotal, 0, ',', '.') . ')')
                        ->implode(', ') ?: '-',
                    'Pembayaran'   => ($trx->pembayaranTerbaru?->status_pembayaran === 'lunas' ? 'Lunas' : 'Menunggu') . ' via QRIS',
                ];

                if ((int) $trx->poin_didapatkan > 0) {
                    $details['Poin Diperoleh'] = '+' . $trx->poin_didapatkan . ' Poin';
                }
            } else {
                $title = $trx->ruangan?->nama_ruangan ?? 'Ruangan Coworking';
                $bonusItems = $trx->detailMenu->where('jumlah_gratis', '>', 0);
                $paidItems = $trx->detailMenu->where('jumlah_gratis', 0);

                $details = [
                    'Kursi'     => ! empty($seatCodes) ? implode(', ', $seatCodes) : '-',
                    'Peserta'   => $trx->jumlah_orang . ' Pax',
                    'Fasilitas' => $trx->ruangan?->fasilitas?->pluck('nama_fasilitas')->implode(', ') ?: 'Wi-Fi, AC',
                ];

                $bonusText = $bonusItems->pluck('nama_item_saat_pesan')->implode(', ')
                    ?: ($trx->snapshot_harga['bonus_minuman'] ?? '');
                if ($bonusText !== '') {
                    $details['Bonus F&B Gratis'] = $bonusText;
                }

                if ($paidItems->isNotEmpty()) {
                    $details['Paket / Add-on'] = $paidItems
                        ->map(fn ($dm) => $dm->nama_item_saat_pesan . ' (' . $dm->jumlah . ')')
                        ->implode(', ');
                }

                $payStatus = $trx->pembayaranTerbaru?->status_pembayaran === 'lunas'
                    ? ($trx->pembayaranTerbaru->kode_order . ' · Lunas via QRIS')
                    : 'Menunggu pembayaran via QRIS';
                $details['Transaksi'] = $payStatus;

                if ((int) $trx->poin_didapatkan > 0) {
                    $details['Poin Diperoleh'] = '+' . $trx->poin_didapatkan . ' Poin';
                }
            }

            $canPayQris = ! $isMenuOnly && $trx->status_transaksi === 'menunggu_pembayaran';
            $canReschedule = ! $isMenuOnly
                && $trx->status_transaksi === 'terkonfirmasi'
                && (int) $trx->jumlah_reschedule < 2
                && ! $refund;
            $canRefund = ! $isMenuOnly
                && $trx->status_transaksi === 'terkonfirmasi'
                && ! $refund
                && (int) $trx->total_bayar > 0;

            return (object) [
                'id'             => $trx->id_transaksi,
                'type'           => $isMenuOnly ? 'menu' : 'ruangan',
                'type_label'     => $isMenuOnly ? 'Pesanan Menu' : 'Pesanan Ruangan',
                'code'           => $trx->kode_transaksi,
                'date'           => $dateObj->toDateString(),
                'date_label'     => $dateObj->translatedFormat('d M Y'),
                'time_label'     => $isMenuOnly ? $jamMulai : ($jamMulai . '-' . $jamSelesai),
                'title'          => $title,
                'total'          => (int) $trx->total_bayar,
                'status'         => $statusLabel,
                'status_color'   => $statusColor,
                'expanded'       => $idx === 0,
                'can_reschedule' => $canReschedule,
                'can_refund'     => $canRefund,
                'can_pay_qris'   => $canPayQris,
                'pay_url'        => route('customer.orders.pay', $trx->id_transaksi),
                'reschedule_url' => route('customer.orders.reschedule', $trx->id_transaksi),
                'refund_url'     => route('customer.orders.refund', $trx->id_transaksi),
                'details'        => $details,
            ];
        })->all();

        return view('customer.order-history', [
            'orders' => $orders,
        ]);
    }

    public function payQris(Transaksi $transaksi): JsonResponse
    {
        if ($transaksi->status_transaksi !== 'menunggu_pembayaran') {
            return response()->json([
                'ok'      => false,
                'message' => 'Transaksi ini tidak dalam status menunggu pembayaran.',
            ], 422);
        }

        $pointsEarned = DB::transaction(function () use ($transaksi) {
            $pelanggan = $this->context->currentPelanggan();
            $aturan = $this->context->activeAturanPoin();
            $now = now();

            $pembayaran = $transaksi->pembayaranTerbaru;
            if ($pembayaran) {
                $pembayaran->update([
                    'status_pembayaran' => 'lunas',
                    'waktu_bayar'       => $now,
                ]);
            } else {
                Pembayaran::create([
                    'id_transaksi'        => $transaksi->id_transaksi,
                    'kode_order'          => 'PAY-' . $transaksi->kode_transaksi,
                    'penyedia_pembayaran' => 'internal',
                    'metode_pembayaran'   => 'qris',
                    'jumlah_dibayar'      => (int) $transaksi->total_bayar,
                    'mata_uang'           => 'IDR',
                    'status_pembayaran'   => 'lunas',
                    'waktu_bayar'         => $now,
                    'kunci_idempoten'     => 'idem-qris-' . $transaksi->kode_transaksi . '-' . Str::random(6),
                    'id_pencatat'         => $pelanggan->id_pengguna,
                ]);
            }

            $prevStatus = $transaksi->status_transaksi;
            $transaksi->update([
                'status_transaksi' => 'terkonfirmasi',
            ]);

            RiwayatStatusTransaksi::create([
                'id_transaksi'      => $transaksi->id_transaksi,
                'status_sebelumnya' => $prevStatus,
                'status_sesudahnya' => 'terkonfirmasi',
                'id_pelaku'         => $pelanggan->id_pengguna,
                'alasan'            => 'Pembayaran QRIS dikonfirmasi pelanggan',
                'waktu_kejadian'    => $now,
            ]);

            $transaksi->load('ruangan');

            return $this->context->awardPointsForTransaction($transaksi, $pelanggan, $aturan);
        });

        $pointNote = $pointsEarned > 0 ? " (+{$pointsEarned} Poin)" : '';

        return response()->json([
            'ok'            => true,
            'status'        => 'Confirmed',
            'status_color'  => 'text-emerald-700',
            'points_earned' => $pointsEarned,
            'message'       => "Pembayaran {$transaksi->kode_transaksi} berhasil dikonfirmasi!{$pointNote}",
        ]);
    }

    public function reschedule(Request $request, Transaksi $transaksi): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date'],
            'time' => ['required', 'date_format:H:i'],
        ]);

        if ((int) $transaksi->jumlah_reschedule >= 2) {
            return response()->json([
                'ok'      => false,
                'message' => 'Batas maksimal reschedule (2x) untuk transaksi ini sudah tercapai.',
            ], 422);
        }

        $oldStart = Carbon::parse($transaksi->tanggal_booking->toDateString() . ' ' . $transaksi->jam_mulai);
        $oldEnd = Carbon::parse($transaksi->tanggal_booking->toDateString() . ' ' . $transaksi->jam_selesai);
        $durationMinutes = max(60, (int) $oldStart->diffInMinutes($oldEnd));

        $newDate = Carbon::parse($validated['date'])->toDateString();
        $newStart = Carbon::parse($newDate . ' ' . $validated['time'] . ':00');
        $newEnd = $newStart->copy()->addMinutes($durationMinutes);

        if ($newEnd->toDateString() !== $newDate) {
            $newEnd = Carbon::parse($newDate . ' 23:59:00');
        }

        if ($newEnd->lte($newStart)) {
            return response()->json([
                'ok'      => false,
                'message' => 'Jam mulai terlalu malam untuk durasi booking ini. Pilih jam lebih awal.',
            ], 422);
        }

        DB::transaction(function () use ($transaksi, $oldStart, $oldEnd, $newDate, $newStart, $newEnd) {
            $pelanggan = $this->context->currentPelanggan();

            $transaksi->update([
                'tanggal_booking'   => $newDate,
                'jam_mulai'         => $newStart->format('H:i:s'),
                'jam_selesai'       => $newEnd->format('H:i:s'),
                'waktu_mulai'       => $newStart,
                'waktu_selesai'     => $newEnd,
                'jumlah_reschedule' => (int) $transaksi->jumlah_reschedule + 1,
            ]);

            RiwayatStatusTransaksi::create([
                'id_transaksi'      => $transaksi->id_transaksi,
                'status_sebelumnya' => $transaksi->status_transaksi,
                'status_sesudahnya' => $transaksi->status_transaksi,
                'jadwal_lama'       => $oldStart->format('Y-m-d H:i') . '-' . $oldEnd->format('H:i'),
                'jadwal_baru'       => $newStart->format('Y-m-d H:i') . '-' . $newEnd->format('H:i'),
                'id_pelaku'         => $pelanggan->id_pengguna,
                'alasan'            => 'Reschedule oleh pelanggan',
                'waktu_kejadian'    => now(),
            ]);
        });

        $dateObj = Carbon::parse($newDate)->locale('id');

        return response()->json([
            'ok'             => true,
            'date'           => $newDate,
            'date_label'     => $dateObj->translatedFormat('d M Y'),
            'time_label'     => $newStart->format('H:i') . '-' . $newEnd->format('H:i'),
            'can_reschedule' => ((int) $transaksi->fresh()->jumlah_reschedule) < 2,
            'message'        => "Jadwal {$transaksi->kode_transaksi} berhasil diubah ke {$dateObj->translatedFormat('d M Y')} ({$newStart->format('H:i')}-{$newEnd->format('H:i')}).",
        ]);
    }

    public function refund(Request $request, Transaksi $transaksi): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        if ($transaksi->refundTerbaru) {
            return response()->json([
                'ok'      => false,
                'message' => 'Pengajuan refund untuk transaksi ini sudah pernah dikirim.',
            ], 422);
        }

        if ((int) $transaksi->total_bayar <= 0) {
            return response()->json([
                'ok'      => false,
                'message' => 'Transaksi dengan nominal Rp0 tidak dapat diajukan refund.',
            ], 422);
        }

        DB::transaction(function () use ($transaksi, $validated) {
            $pelanggan = $this->context->currentPelanggan();
            $now = now();

            $pembayaran = $transaksi->pembayaranTerbaru;
            if (! $pembayaran) {
                $pembayaran = Pembayaran::create([
                    'id_transaksi'        => $transaksi->id_transaksi,
                    'kode_order'          => 'PAY-' . $transaksi->kode_transaksi,
                    'penyedia_pembayaran' => 'internal',
                    'metode_pembayaran'   => 'qris',
                    'jumlah_dibayar'      => (int) $transaksi->total_bayar,
                    'mata_uang'           => 'IDR',
                    'status_pembayaran'   => 'lunas',
                    'waktu_bayar'         => $now,
                    'kunci_idempoten'     => 'idem-ref-' . $transaksi->kode_transaksi . '-' . Str::random(6),
                    'id_pencatat'         => $pelanggan->id_pengguna,
                ]);
            }

            Refund::create([
                'kode_refund'       => 'RFD-' . $now->format('ymd') . '-' . random_int(1000, 9999),
                'id_transaksi'      => $transaksi->id_transaksi,
                'id_pembayaran'     => $pembayaran->id_pembayaran,
                'id_pengaju'        => $pelanggan->id_pengguna,
                'metode_refund'     => 'transfer',
                'alasan_refund'     => $validated['reason'],
                'nominal_kotor'     => (int) $transaksi->total_bayar,
                'potongan_admin'    => 0,
                'total_dana_refund' => (int) $transaksi->total_bayar,
                'status_refund'     => 'diajukan',
                'waktu_diajukan'    => $now,
            ]);

            $prevStatus = $transaksi->status_transaksi;
            $transaksi->update([
                'status_transaksi' => 'dibatalkan',
            ]);

            RiwayatStatusTransaksi::create([
                'id_transaksi'      => $transaksi->id_transaksi,
                'status_sebelumnya' => $prevStatus,
                'status_sesudahnya' => 'dibatalkan',
                'id_pelaku'         => $pelanggan->id_pengguna,
                'alasan'            => 'Pengajuan refund: ' . $validated['reason'],
                'waktu_kejadian'    => $now,
            ]);
        });

        return response()->json([
            'ok'           => true,
            'status'       => 'Refund Diajukan',
            'status_color' => 'text-amber-700',
            'message'      => "Pengajuan refund {$transaksi->kode_transaksi} berhasil dicatat dan sedang diproses.",
        ]);
    }
}
