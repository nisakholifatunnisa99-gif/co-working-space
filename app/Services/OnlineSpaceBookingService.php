<?php

namespace App\Services;

use App\Models\DetailTransaksiKursi;
use App\Models\DetailTransaksiMenu;
use App\Models\MutasiPoin;
use App\Models\Pembayaran;
use App\Models\PengaturanSistem;
use App\Models\Pengguna;
use App\Models\Poin;
use App\Models\RiwayatStatusTransaksi;
use App\Models\Ruangan;
use App\Models\TahanPoin;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class OnlineSpaceBookingService
{
    public function __construct(
        private readonly AvailabilityService $availabilityService,
        private readonly PricingService $pricingService,
        private readonly MidtransPaymentService $midtransPaymentService,
    ) {}

    /**
     * Membuat transaksi pemesanan ruang online + hold 15 menit + kunci kursi + tahan_poin.
     *
     * @param  array<int, int>  $seatIds
     * @param  array<int, array{id_menu:int, qty:int}>  $addonItems
     */
    public function createBooking(
        Pengguna $pelanggan,
        Ruangan $ruangan,
        string $dateYmd,
        int $startHour,
        int $durationHours,
        int $participants,
        array $seatIds = [],
        ?int $paketMenuId = null,
        array $addonItems = [],
        ?int $bonusId = null,
        int $poinDigunakan = 0,
        ?string $idempotencyKey = null
    ): Transaksi {
        $resolvedIdempotencyKey = filled($idempotencyKey)
            ? Str::limit(trim($idempotencyKey), 100, '')
            : 'BK-'.$pelanggan->id_pengguna.'-'.Str::uuid();

        // Cek idempotency key terlebih dahulu
        $existingPayment = Pembayaran::query()
            ->where('kunci_idempoten', $resolvedIdempotencyKey)
            ->with('transaksi')
            ->first();

        if ($existingPayment !== null && $existingPayment->transaksi !== null) {
            if ((int) $existingPayment->transaksi->id_pelanggan === (int) $pelanggan->id_pengguna) {
                return $existingPayment->transaksi;
            }
        }

        $waktuMulaiWib = Carbon::createFromFormat('Y-m-d', $dateYmd, AvailabilityService::OPERATIONAL_TZ)
            ->setTime($startHour, 0, 0);
        $waktuSelesaiWib = $waktuMulaiWib->copy()->addHours($durationHours);

        $holdMinutesCfg = PengaturanSistem::nilai('durasi_hold_menit', ['nilai' => 15]);
        $holdMinutes = max(1, (int) ($holdMinutesCfg['nilai'] ?? 15));

        return DB::transaction(function () use (
            $pelanggan,
            $ruangan,
            $waktuMulaiWib,
            $waktuSelesaiWib,
            $durationHours,
            $participants,
            $seatIds,
            $paketMenuId,
            $addonItems,
            $bonusId,
            $poinDigunakan,
            $resolvedIdempotencyKey,
            $holdMinutes
        ): Transaksi {
            // Lock pengguna untuk mencegah race condition anti hold griefing
            Pengguna::query()
                ->where('id_pengguna', $pelanggan->id_pengguna)
                ->lockForUpdate()
                ->firstOrFail();

            // Anti Hold Griefing: maks 1 transaksi menunggu_pembayaran aktif per pelanggan
            $activeHold = Transaksi::query()
                ->where('id_pelanggan', $pelanggan->id_pengguna)
                ->where('status_transaksi', 'menunggu_pembayaran')
                ->where('batas_waktu_bayar', '>', now())
                ->first();

            if ($activeHold !== null) {
                throw new ConflictHttpException(
                    "Anda masih memiliki pesanan menunggu pembayaran ({$activeHold->kode_transaksi}). Selesaikan atau batalkan pesanan sebelumnya terlebih dahulu."
                );
            }

            // Lock baris ruangan agar pengecekan slot & penyimpanan atomik
            /** @var Ruangan $lockedRuangan */
            $lockedRuangan = Ruangan::query()
                ->where('id_ruangan', $ruangan->id_ruangan)
                ->lockForUpdate()
                ->firstOrFail();

            $uniqueSeatIds = array_values(array_unique(array_map('intval', $seatIds)));
            $effectiveParticipants = $lockedRuangan->jenis_ruangan === 'shared'
                ? count($uniqueSeatIds)
                : $participants;

            // Validasi jadwal, jam buka, maintenance, & anti double-booking kursi/ruang
            $this->availabilityService->assertSlotAndSeatsAvailable(
                $lockedRuangan,
                $waktuMulaiWib,
                $waktuSelesaiWib,
                $uniqueSeatIds,
                $effectiveParticipants
            );

            // Hitung quote 100% di server (Anti Price Tampering)
            $quote = $this->pricingService->calculateQuote(
                ruangan: $lockedRuangan,
                durationHours: $durationHours,
                jumlahOrang: $effectiveParticipants,
                paketMenuId: $paketMenuId,
                addonItems: $addonItems,
                bonusId: $bonusId,
                poinDigunakan: $poinDigunakan,
                pelanggan: $pelanggan
            );

            $batasWaktuBayar = now()->addMinutes($holdMinutes);
            $isZeroTotal = (int) $quote['total_bayar'] === 0;

            $kodeTransaksi = $this->generateUniqueKodeTransaksi();
            $nomorInvoice = $isZeroTotal ? $this->generateUniqueInvoiceNumber() : null;

            $transaksi = Transaksi::query()->create([
                'kode_transaksi' => $kodeTransaksi,
                'nomor_invoice' => $nomorInvoice,
                'id_pelanggan' => $pelanggan->id_pengguna,
                'id_kasir_pencatat' => null,
                'id_ruangan' => $lockedRuangan->id_ruangan,
                'id_aturan_poin' => $quote['id_aturan_poin'],
                'sumber_transaksi' => 'online',
                'nama_tamu' => $pelanggan->nama,
                'no_hp_tamu' => $pelanggan->no_hp,
                'email_tamu' => $pelanggan->email,
                'waktu_mulai' => $waktuMulaiWib,
                'waktu_selesai' => $waktuSelesaiWib,
                'jumlah_orang' => $effectiveParticipants,
                'subtotal_ruangan' => $quote['subtotal_ruangan'],
                'subtotal_menu' => $quote['subtotal_menu'],
                'poin_digunakan' => $quote['poin_digunakan'],
                'nilai_diskon_poin' => $quote['nilai_diskon_poin'],
                'pajak' => $quote['pajak'],
                'poin_didapatkan' => 0,
                'total_bayar' => $quote['total_bayar'],
                'snapshot_harga' => $quote['snapshot_harga'],
                'status_transaksi' => $isZeroTotal ? 'terkonfirmasi' : 'menunggu_pembayaran',
                'batas_waktu_bayar' => $isZeroTotal ? null : $batasWaktuBayar,
                'jumlah_reschedule' => 0,
                'waktu_setuju_snk' => now(),
            ]);

            // Kunci kursi spesifik untuk ruang shared (composite FK anti kursi lintas ruang)
            if ($lockedRuangan->jenis_ruangan === 'shared') {
                foreach ($uniqueSeatIds as $seatId) {
                    DetailTransaksiKursi::query()->create([
                        'id_transaksi' => $transaksi->id_transaksi,
                        'id_ruangan' => $lockedRuangan->id_ruangan,
                        'id_kursi' => $seatId,
                    ]);
                }
            }

            // Simpan snapshot item F&B (bonus ruangan, paket combo, dan add-on satuan)
            foreach ($quote['detail_menu'] as $menuRow) {
                DetailTransaksiMenu::query()->create([
                    'id_transaksi' => $transaksi->id_transaksi,
                    'id_menu' => $menuRow['id_menu'],
                    'id_paket_menu' => $menuRow['id_paket_menu'],
                    'id_bonus' => $menuRow['id_bonus'],
                    'nama_item_saat_pesan' => $menuRow['nama_item_saat_pesan'],
                    'jumlah' => $menuRow['jumlah'],
                    'jumlah_gratis' => $menuRow['jumlah_gratis'],
                    'harga_satuan_saat_pesan' => $menuRow['harga_satuan_saat_pesan'],
                    'subtotal' => $menuRow['subtotal'],
                    'status_penyajian' => 'menunggu',
                ]);
            }

            // Tahan / konsumsi poin loyalitas bila dipakai
            if ($quote['poin_digunakan'] > 0) {
                $poinRecord = Poin::query()
                    ->where('id_pengguna', $pelanggan->id_pengguna)
                    ->lockForUpdate()
                    ->first();

                if ($poinRecord === null || $this->pricingService->availablePointsFor($pelanggan) < $quote['poin_digunakan']) {
                    throw ValidationException::withMessages([
                        'poin_digunakan' => 'Saldo poin tidak mencukupi untuk ditahan.',
                    ]);
                }

                TahanPoin::query()->create([
                    'id_poin' => $poinRecord->id_poin,
                    'id_transaksi' => $transaksi->id_transaksi,
                    'jumlah_poin' => $quote['poin_digunakan'],
                    'status_tahan' => $isZeroTotal ? 'terpakai' : 'ditahan',
                    'waktu_kedaluwarsa' => $batasWaktuBayar,
                ]);

                if ($isZeroTotal) {
                    $poinRecord->decrement('total_poin', $quote['poin_digunakan']);

                    MutasiPoin::query()->create([
                        'id_poin' => $poinRecord->id_poin,
                        'id_transaksi' => $transaksi->id_transaksi,
                        'kunci_kejadian' => "TUKAR-{$transaksi->id_transaksi}",
                        'perubahan_poin' => -1 * $quote['poin_digunakan'],
                        'jenis_mutasi' => 'tukar',
                        'versi_aturan' => (int) ($quote['snapshot_harga']['poin']['versi_aturan'] ?? 1),
                        'keterangan' => "Penukaran poin untuk transaksi {$transaksi->kode_transaksi}",
                        'id_pelaku' => $pelanggan->id_pengguna,
                        'waktu_kejadian' => now(),
                    ]);
                }
            }

            // Buat record pembayaran
            Pembayaran::query()->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'kode_order' => 'ORD-'.$kodeTransaksi,
                'penyedia_pembayaran' => $isZeroTotal ? 'internal' : 'midtrans',
                'metode_pembayaran' => $isZeroTotal ? 'internal_zero' : null,
                'jumlah_dibayar' => $quote['total_bayar'],
                'mata_uang' => 'IDR',
                'status_pembayaran' => $isZeroTotal ? 'lunas' : 'menunggu',
                'waktu_bayar' => $isZeroTotal ? now() : null,
                'batas_waktu_bayar' => $isZeroTotal ? null : $batasWaktuBayar,
                'kunci_idempoten' => $resolvedIdempotencyKey,
                'id_pencatat' => $pelanggan->id_pengguna,
            ]);

            // Catat riwayat status transaksi
            RiwayatStatusTransaksi::query()->create([
                'id_transaksi' => $transaksi->id_transaksi,
                'status_sebelumnya' => null,
                'status_sesudahnya' => $transaksi->status_transaksi,
                'jadwal_lama' => null,
                'jadwal_baru' => $waktuMulaiWib->format('Y-m-d H:i').' - '.$waktuSelesaiWib->format('H:i').' WIB',
                'id_pelaku' => $pelanggan->id_pengguna,
                'alasan' => $isZeroTotal
                    ? 'Pemesanan online terkonfirmasi otomatis (total Rp0)'
                    : 'Pemesanan online dibuat (hold 15 menit menunggu pembayaran)',
                'waktu_kejadian' => now(),
            ]);

            if ($isZeroTotal) {
                $confirmedId = (int) $transaksi->id_transaksi;
                DB::afterCommit(function () use ($confirmedId): void {
                    $this->midtransPaymentService->sendConfirmationEmailSafely($confirmedId);
                });
            }

            return $transaksi->load(['ruangan', 'detailKursi.kursi', 'detailMenu', 'pembayaran', 'tahanPoin']);
        });
    }

    /**
     * Pembatalan mandiri saat status masih menunggu_pembayaran (melepas kursi & tahan_poin segera).
     */
    public function cancelHold(Transaksi $transaksi, Pengguna $pelaku): Transaksi
    {
        return DB::transaction(function () use ($transaksi, $pelaku): Transaksi {
            /** @var Transaksi $locked */
            $locked = Transaksi::query()
                ->where('id_transaksi', $transaksi->id_transaksi)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status_transaksi !== 'menunggu_pembayaran') {
                throw new ConflictHttpException('Hanya transaksi berstatus menunggu pembayaran yang dapat dibatalkan langsung.');
            }

            $locked->forceFill([
                'status_transaksi' => 'dibatalkan',
            ])->save();

            TahanPoin::query()
                ->where('id_transaksi', $locked->id_transaksi)
                ->where('status_tahan', 'ditahan')
                ->update(['status_tahan' => 'dilepas']);

            Pembayaran::query()
                ->where('id_transaksi', $locked->id_transaksi)
                ->where('status_pembayaran', 'menunggu')
                ->update(['status_pembayaran' => 'dibatalkan']);

            RiwayatStatusTransaksi::query()->create([
                'id_transaksi' => $locked->id_transaksi,
                'status_sebelumnya' => 'menunggu_pembayaran',
                'status_sesudahnya' => 'dibatalkan',
                'id_pelaku' => $pelaku->id_pengguna,
                'alasan' => 'Dibatalkan mandiri oleh pelanggan sebelum pembayaran',
                'waktu_kejadian' => now(),
            ]);

            return $locked->fresh();
        });
    }

    private function generateUniqueKodeTransaksi(): string
    {
        $prefix = 'PGW-'.now(AvailabilityService::OPERATIONAL_TZ)->format('Ymd').'-';

        do {
            $kode = $prefix.strtoupper(Str::random(5));
        } while (Transaksi::query()->where('kode_transaksi', $kode)->exists());

        return $kode;
    }

    private function generateUniqueInvoiceNumber(): string
    {
        $prefix = 'INV-'.now(AvailabilityService::OPERATIONAL_TZ)->format('Ymd').'-';

        do {
            $invoice = $prefix.strtoupper(Str::random(5));
        } while (Transaksi::query()->where('nomor_invoice', $invoice)->exists());

        return $invoice;
    }
}
