<?php

namespace App\Services;

use App\Models\AturanPoin;
use App\Models\LogWebhookPembayaran;
use App\Models\MutasiPoin;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Poin;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CustomerContext
{
    public function __construct(
        private readonly ?OrderNumberService $orderNumberService = null,
    ) {}

    public function currentPelanggan(): Pengguna
    {
        $user = auth()->user();

        if ($user instanceof Pengguna) {
            return $user;
        }

        $pelanggan = Pengguna::query()
            ->where('peran', Pengguna::PERAN_PELANGGAN)
            ->where('status_aktif', true)
            ->orderBy('id_pengguna')
            ->first();

        if ($pelanggan) {
            return $pelanggan;
        }

        return Pengguna::create([
            'nama' => 'Dina Aulia',
            'email' => 'dina.aulia@pangrangospace.id',
            'no_hp' => '081234567890',
            'kata_sandi' => 'pangrango123',
            'peran' => Pengguna::PERAN_PELANGGAN,
            'status_aktif' => true,
            'status_persetujuan' => Pengguna::PERSETUJUAN_DISETUJUI,
        ]);
    }

    public function activeAturanPoin(): AturanPoin
    {
        $aturan = AturanPoin::query()
            ->where('status_aktif', true)
            ->latest('versi')
            ->first();

        if ($aturan) {
            return $aturan;
        }

        return AturanPoin::create([
            'versi' => 1,
            'nominal_per_poin' => 10000,
            'poin_diperoleh' => 1,
            'nilai_rupiah_per_poin' => 100,
            'minimal_tukar_poin' => 0,
            'maksimal_persen_potong' => 100,
            'status_aktif' => true,
        ]);
    }

    public function currentPoin(Pengguna $pelanggan): Poin
    {
        return Poin::firstOrCreate(
            ['id_pengguna' => $pelanggan->id_pengguna],
            ['total_poin' => 0, 'poin_hutang' => 0]
        );
    }

    public function calculateEarnedPoints(int $totalBayar, AturanPoin $aturan): int
    {
        $nominal = max(1, (int) $aturan->nominal_per_poin);
        if ($totalBayar < $nominal) {
            return 0;
        }

        $perStep = max(1, (int) $aturan->poin_diperoleh);

        return intdiv($totalBayar, $nominal) * $perStep;
    }

    public function isMenuOnly(Transaksi $transaksi): bool
    {
        $snapshot = is_array($transaksi->snapshot_harga) ? $transaksi->snapshot_harga : [];

        return ($snapshot['tipe_pesanan'] ?? null) === 'menu'
            || ((int) $transaksi->subtotal_ruangan === 0 && (int) $transaksi->subtotal_menu > 0);
    }

    public function resolveImage(?string $path, string $fallback = 'images/latte.jpg'): string
    {
        if (blank($path)) {
            return asset($fallback);
        }

        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        if (Str::startsWith($path, 'images/')) {
            return asset($path);
        }

        return asset('storage/'.ltrim($path, '/'));
    }

    public function awardPointsForTransaction(
        Transaksi $transaksi,
        Pengguna $pelanggan,
        ?AturanPoin $aturan = null,
        ?string $midtransTransactionStatus = null,
        ?string $midtransFraudStatus = null
    ): int {
        if (! $this->isEligibleForPointAward($transaksi, $midtransTransactionStatus, $midtransFraudStatus)) {
            return 0;
        }

        $aturan = $aturan ?? $this->activeAturanPoin();
        $poinRecord = $this->currentPoin($pelanggan);

        $kunci = 'earn_'.$transaksi->kode_transaksi;

        if (MutasiPoin::where('kunci_kejadian', $kunci)->exists()) {
            return (int) $transaksi->poin_didapatkan;
        }

        // Transaksi online wajib sudah berstatus berhasil dibayar melalui Midtrans
        if ($transaksi->sumber_transaksi === 'online') {
            if (! in_array($transaksi->status_transaksi, ['terkonfirmasi', 'checkin', 'selesai'], true)) {
                return 0;
            }

            $hasPaidMidtrans = $transaksi->pembayaran()
                ->where('penyedia_pembayaran', 'midtrans')
                ->where('status_pembayaran', 'lunas')
                ->whereHas('logWebhook', fn ($q) => $q->where('tanda_tangan_valid', true))
                ->exists();

            if (! $hasPaidMidtrans) {
                return 0;
            }
        }

        $earned = $this->calculateEarnedPoints((int) $transaksi->total_bayar, $aturan);

        if ($earned <= 0) {
            return 0;
        }

        $label = $this->isMenuOnly($transaksi)
            ? 'Pesanan Menu F&B ('.$transaksi->kode_transaksi.')'
            : 'Booking '.($transaksi->ruangan?->nama_ruangan ?? 'Ruangan').' ('.$transaksi->kode_transaksi.')';

        MutasiPoin::create([
            'id_poin' => $poinRecord->id_poin,
            'id_transaksi' => $transaksi->id_transaksi,
            'kunci_kejadian' => $kunci,
            'perubahan_poin' => $earned,
            'jenis_mutasi' => 'dapat',
            'versi_aturan' => (int) $aturan->versi,
            'keterangan' => $label,
            'id_pelaku' => $pelanggan->id_pengguna,
            'waktu_kejadian' => now(AvailabilityService::OPERATIONAL_TZ),
        ]);

        $poinRecord->increment('total_poin', $earned);
        $transaksi->update(['poin_didapatkan' => $earned]);

        return $earned;
    }

    /**
     * Memastikan penambahan poin pada transaksi online hanya terjadi jika status pembayaran Midtrans benar-benar berhasil.
     */
    public function isEligibleForPointAward(
        Transaksi $transaksi,
        ?string $midtransTransactionStatus = null,
        ?string $midtransFraudStatus = null
    ): bool {
        if (! in_array((string) $transaksi->status_transaksi, ['terkonfirmasi', 'checkin', 'selesai'], true)) {
            return false;
        }

        $pembayaran = Pembayaran::query()
            ->where('id_transaksi', $transaksi->id_transaksi)
            ->orderByDesc('id_pembayaran')
            ->first();

        if ($pembayaran === null || (string) $pembayaran->status_pembayaran !== 'lunas') {
            return false;
        }

        $provider = strtolower((string) $pembayaran->penyedia_pembayaran);

        // Transaksi kasir offline tidak menggunakan gateway Midtrans
        if ($provider === 'offline' && (string) $transaksi->sumber_transaksi !== 'online') {
            return true;
        }

        // Untuk transaksi online / Midtrans, wajib status pembayaran Midtrans berhasil (settlement atau capture+accept)
        if ($provider !== 'midtrans') {
            return false;
        }

        if ($midtransTransactionStatus !== null) {
            return MidtransPaymentService::isMidtransSuccessStatus($midtransTransactionStatus, (string) ($midtransFraudStatus ?? ''));
        }

        $verifiedWebhook = LogWebhookPembayaran::query()
            ->where('id_pembayaran', $pembayaran->id_pembayaran)
            ->where('tanda_tangan_valid', true)
            ->where('status_proses', 'diproses')
            ->orderByDesc('id_log_webhook')
            ->first();

        if ($verifiedWebhook === null || ! is_array($verifiedWebhook->isi_payload_tersaring)) {
            return false;
        }

        $txStatus = (string) ($verifiedWebhook->isi_payload_tersaring['transaction_status'] ?? '');
        $fraudStatus = (string) ($verifiedWebhook->isi_payload_tersaring['fraud_status'] ?? '');

        return MidtransPaymentService::isMidtransSuccessStatus($txStatus, $fraudStatus);
    }

    public function sidebarCustomer(): object
    {
        $pelanggan = $this->currentPelanggan();
        $poin = $this->currentPoin($pelanggan);

        return (object) [
            'id' => $pelanggan->id_pengguna,
            'name' => $pelanggan->nama,
            'email' => $pelanggan->email,
            'membership' => 'Member Dedicated · Bogor',
            'points' => (int) $poin->total_poin,
        ];
    }

    public function generateUniqueCode(string $prefix): string
    {
        return ($this->orderNumberService ?? app(OrderNumberService::class))->generateOrderCode($prefix);
    }

    public function armOneTimeCustomerReceiptAlert(Request $request, Transaksi $transaksi): void
    {
        $shownKey = 'customer_receipt_alert_shown_'.$transaksi->id_transaksi;
        if (! $request->session()->has($shownKey)) {
            $request->session()->put('customer_receipt_alert_pending_'.$transaksi->id_transaksi, true);
        }
    }

    public function consumeOneTimeCustomerReceiptAlert(Request $request, Transaksi $transaksi): bool
    {
        $pendingKey = 'customer_receipt_alert_pending_'.$transaksi->id_transaksi;
        $shownKey = 'customer_receipt_alert_shown_'.$transaksi->id_transaksi;

        $pending = (bool) $request->session()->pull($pendingKey, false);
        if (! $pending || $request->session()->has($shownKey)) {
            return false;
        }

        $request->session()->put($shownKey, true);

        return true;
    }
}
