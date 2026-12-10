<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\AturanPoin;
use App\Models\Pembayaran;
use App\Models\PengaturanSistem;
use App\Models\Poin;
use App\Models\RiwayatStatusTransaksi;
use App\Models\TahanPoin;
use App\Models\Transaksi;
use App\Services\MidtransPaymentService;
use App\Services\PricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingPaymentController extends Controller
{
    public function __construct(
        private readonly MidtransPaymentService $midtransService,
        private readonly PricingService $pricingService,
    ) {}

    public function pay(Request $request, Transaksi $transaksi): View
    {
        Gate::authorize('view', $transaksi);

        $transaksi->load(['ruangan', 'detailKursi.kursi', 'detailMenu', 'pembayaran', 'tahanPoin']);

        // Defense-in-depth: jika hold 15 menit sudah lewat saat halaman dibuka, tandai kedaluwarsa & lepas tahan_poin
        if (
            $transaksi->status_transaksi === 'menunggu_pembayaran'
            && $transaksi->batas_waktu_bayar !== null
            && $transaksi->batas_waktu_bayar->lte(now())
        ) {
            DB::transaction(function () use ($transaksi): void {
                $locked = Transaksi::query()
                    ->where('id_transaksi', $transaksi->id_transaksi)
                    ->lockForUpdate()
                    ->first();

                if ($locked !== null && $locked->status_transaksi === 'menunggu_pembayaran') {
                    $locked->forceFill(['status_transaksi' => 'kedaluwarsa'])->save();

                    TahanPoin::query()
                        ->where('id_transaksi', $locked->id_transaksi)
                        ->where('status_tahan', 'ditahan')
                        ->update(['status_tahan' => 'dilepas']);

                    Pembayaran::query()
                        ->where('id_transaksi', $locked->id_transaksi)
                        ->where('status_pembayaran', 'menunggu')
                        ->update(['status_pembayaran' => 'kedaluwarsa']);

                    RiwayatStatusTransaksi::query()->create([
                        'id_transaksi' => $locked->id_transaksi,
                        'status_sebelumnya' => 'menunggu_pembayaran',
                        'status_sesudahnya' => 'kedaluwarsa',
                        'id_pelaku' => $locked->id_pelanggan,
                        'alasan' => 'Batas waktu pembayaran 15 menit telah berakhir',
                        'waktu_kejadian' => now(),
                    ]);
                }
            });

            $transaksi->refresh()->load(['ruangan', 'detailKursi.kursi', 'detailMenu', 'pembayaran', 'tahanPoin']);
        }

        $pembayaran = $transaksi->pembayaran->sortByDesc('id_pembayaran')->first();

        $snap = null;
        if ($transaksi->status_transaksi === 'menunggu_pembayaran' && $pembayaran !== null) {
            // Request Snap Token dilakukan di luar DB lock
            $snap = $this->midtransService->ensureSnapToken($pembayaran, $transaksi);
        }

        $aturanPoin = AturanPoin::query()->where('status_aktif', true)->latest('versi')->first();
        $currentHeldOnTx = ($transaksi->tahanPoin && $transaksi->tahanPoin->status_tahan === 'ditahan')
            ? (int) $transaksi->tahanPoin->jumlah_poin
            : 0;
        $availablePointsForTx = $this->pricingService->availablePointsFor($request->user()) + $currentHeldOnTx;

        $grossSubtotal = (int) $transaksi->subtotal_ruangan + (int) $transaksi->subtotal_menu;
        $maxRedeemablePoints = 0;
        if ($aturanPoin !== null && $grossSubtotal > 0) {
            $rupiahPerPoint = max(1, (int) $aturanPoin->nilai_rupiah_per_poin);
            $maxDiscountAmount = (int) floor($grossSubtotal * ((int) $aturanPoin->maksimal_persen_potong) / 100);
            $maxByPct = (int) floor($maxDiscountAmount / $rupiahPerPoint);
            $candidateMax = min($availablePointsForTx, $maxByPct);
            $maxRedeemablePoints = $candidateMax >= (int) $aturanPoin->minimal_tukar_poin ? $candidateMax : 0;
        }

        return view('customer.booking-pay', [
            'transaksi' => $transaksi,
            'pembayaran' => $pembayaran,
            'snap' => $snap,
            'isSimulatorMode' => $this->midtransService->isSimulatorMode(),
            'aturanPoin' => $aturanPoin,
            'availablePointsForTx' => $availablePointsForTx,
            'maxRedeemablePoints' => $maxRedeemablePoints,
        ]);
    }

    /**
     * Terapkan atau ubah jumlah poin yang ditukar di halaman pembayaran (selama hold 15 menit masih aktif).
     */
    public function applyPoints(Request $request, Transaksi $transaksi): RedirectResponse
    {
        Gate::authorize('view', $transaksi);

        $validated = $request->validate([
            'poin_digunakan' => ['required', 'integer', 'min:0'],
        ], [
            'poin_digunakan.required' => 'Masukkan jumlah poin yang ingin digunakan.',
            'poin_digunakan.integer' => 'Jumlah poin harus berupa angka bulat.',
            'poin_digunakan.min' => 'Jumlah poin tidak boleh negatif.',
        ]);

        $requestedPoints = (int) $validated['poin_digunakan'];
        $pelanggan = $request->user();

        try {
            $summary = DB::transaction(function () use ($transaksi, $pelanggan, $requestedPoints): array {
                /** @var Transaksi $locked */
                $locked = Transaksi::query()
                    ->where('id_transaksi', $transaksi->id_transaksi)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    $locked->status_transaksi !== 'menunggu_pembayaran'
                    || ($locked->batas_waktu_bayar !== null && $locked->batas_waktu_bayar->lte(now()))
                ) {
                    throw ValidationException::withMessages([
                        'poin_digunakan' => 'Poin hanya dapat diubah pada pesanan yang masih menunggu pembayaran dan belum kedaluwarsa.',
                    ]);
                }

                $aturanPoin = AturanPoin::query()->where('status_aktif', true)->latest('versi')->first();
                $poinRecord = Poin::query()
                    ->where('id_pengguna', $pelanggan->id_pengguna)
                    ->lockForUpdate()
                    ->first();

                $existingHold = TahanPoin::query()
                    ->where('id_transaksi', $locked->id_transaksi)
                    ->lockForUpdate()
                    ->first();

                $currentlyHeldOnThisTx = ($existingHold !== null && $existingHold->status_tahan === 'ditahan')
                    ? (int) $existingHold->jumlah_poin
                    : 0;

                $grossSubtotal = (int) $locked->subtotal_ruangan + (int) $locked->subtotal_menu;
                $appliedPoints = 0;
                $nilaiDiskonPoin = 0;

                if ($requestedPoints > 0) {
                    if ($aturanPoin === null || $poinRecord === null) {
                        throw ValidationException::withMessages([
                            'poin_digunakan' => 'Aturan atau saldo poin tidak tersedia.',
                        ]);
                    }

                    if ($requestedPoints < (int) $aturanPoin->minimal_tukar_poin) {
                        throw ValidationException::withMessages([
                            'poin_digunakan' => "Minimal penukaran adalah {$aturanPoin->minimal_tukar_poin} poin.",
                        ]);
                    }

                    $availableForThisTx = $this->pricingService->availablePointsFor($pelanggan) + $currentlyHeldOnThisTx;
                    if ($requestedPoints > $availableForThisTx) {
                        throw ValidationException::withMessages([
                            'poin_digunakan' => "Saldo poin tersedia Anda hanya {$availableForThisTx} poin.",
                        ]);
                    }

                    $rupiahPerPoint = max(1, (int) $aturanPoin->nilai_rupiah_per_poin);
                    $maxDiscountAmount = (int) floor($grossSubtotal * ((int) $aturanPoin->maksimal_persen_potong) / 100);
                    $requestedDiscount = $requestedPoints * $rupiahPerPoint;

                    if ($requestedDiscount > $maxDiscountAmount) {
                        $maxAllowedPoints = (int) floor($maxDiscountAmount / $rupiahPerPoint);
                        throw ValidationException::withMessages([
                            'poin_digunakan' => "Maksimal potongan poin adalah {$aturanPoin->maksimal_persen_potong}% dari subtotal (maks {$maxAllowedPoints} poin).",
                        ]);
                    }

                    $appliedPoints = $requestedPoints;
                    $nilaiDiskonPoin = $requestedDiscount;

                    TahanPoin::query()->updateOrCreate(
                        ['id_transaksi' => $locked->id_transaksi],
                        [
                            'id_poin' => $poinRecord->id_poin,
                            'jumlah_poin' => $appliedPoints,
                            'status_tahan' => 'ditahan',
                            'waktu_kedaluwarsa' => $locked->batas_waktu_bayar ?? now()->addMinutes(15),
                        ]
                    );
                } elseif ($existingHold !== null && $existingHold->status_tahan === 'ditahan') {
                    $existingHold->update(['status_tahan' => 'dilepas']);
                }

                $snapshot = is_array($locked->snapshot_harga) ? $locked->snapshot_harga : [];
                $pajakConfig = PengaturanSistem::nilai('persen_pajak', ['nilai' => 0]);
                $persenPajak = isset($snapshot['persen_pajak'])
                    ? max(0, (float) $snapshot['persen_pajak'])
                    : max(0, (float) ($pajakConfig['nilai'] ?? 0));

                $taxableBase = max(0, $grossSubtotal - $nilaiDiskonPoin);
                $pajak = (int) round($taxableBase * ($persenPajak / 100));
                $totalBayar = max(0, $taxableBase + $pajak);

                $snapshot['poin'] = [
                    'versi_aturan' => $aturanPoin?->versi,
                    'poin_digunakan' => $appliedPoints,
                    'nilai_rupiah_per_poin' => $aturanPoin?->nilai_rupiah_per_poin,
                    'nilai_diskon_poin' => $nilaiDiskonPoin,
                ];
                $snapshot['pajak'] = $pajak;
                $snapshot['total_bayar'] = $totalBayar;

                $locked->forceFill([
                    'id_aturan_poin' => $aturanPoin?->id_aturan_poin ?? $locked->id_aturan_poin,
                    'poin_digunakan' => $appliedPoints,
                    'nilai_diskon_poin' => $nilaiDiskonPoin,
                    'pajak' => $pajak,
                    'total_bayar' => $totalBayar,
                    'snapshot_harga' => $snapshot,
                ])->save();

                // Update nominal pembayaran & reset Snap Token agar token baru memakai nominal diskon terbaru
                $pembayaran = Pembayaran::query()
                    ->where('id_transaksi', $locked->id_transaksi)
                    ->where('status_pembayaran', 'menunggu')
                    ->orderByDesc('id_pembayaran')
                    ->lockForUpdate()
                    ->first();

                if ($pembayaran !== null) {
                    $pembayaran->forceFill([
                        'jumlah_dibayar' => $totalBayar,
                        'token_snap' => null,
                    ])->save();
                }

                return [
                    'applied_points' => $appliedPoints,
                    'discount' => $nilaiDiskonPoin,
                    'total_bayar' => $totalBayar,
                ];
            });
        } catch (ValidationException $e) {
            return redirect()
                ->route('customer.bookings.pay', $transaksi)
                ->withErrors($e->errors())
                ->withInput();
        }

        $msg = $summary['applied_points'] > 0
            ? "Berhasil menerapkan {$summary['applied_points']} poin (potongan Rp".number_format($summary['discount'], 0, ',', '.').'). Total bayar kini Rp'.number_format($summary['total_bayar'], 0, ',', '.').'.'
            : 'Penukaran poin dilepas. Total bayar kembali ke Rp'.number_format($summary['total_bayar'], 0, ',', '.').'.';

        return redirect()
            ->route('customer.bookings.pay', $transaksi)
            ->with('success', $msg);
    }

    public function simulate(Request $request, Transaksi $transaksi): RedirectResponse
    {
        Gate::authorize('view', $transaksi);

        if (! $this->midtransService->isSimulatorMode() && ! app()->environment(['local', 'testing'])) {
            abort(403, 'Mode Sandbox Simulator tidak aktif pada lingkungan produksi.');
        }

        $validated = $request->validate([
            'scenario' => ['required', 'in:settlement,capture_challenge,deny,expire'],
            'payment_type' => ['nullable', 'in:qris,gopay,bank_transfer,credit_card'],
        ]);

        $pembayaran = $transaksi->pembayaran()->orderByDesc('id_pembayaran')->firstOrFail();

        $scenario = $validated['scenario'];
        $paymentType = $validated['payment_type'] ?? match ($scenario) {
            'capture_challenge' => 'credit_card',
            default => 'qris',
        };

        $grossAmount = number_format((float) $pembayaran->jumlah_dibayar, 2, '.', '');
        $statusCode = match ($scenario) {
            'settlement', 'capture_challenge' => '200',
            'expire' => '202',
            default => '202',
        };

        $transactionStatus = match ($scenario) {
            'settlement' => 'settlement',
            'capture_challenge' => 'capture',
            'deny' => 'deny',
            'expire' => 'expire',
        };

        $fraudStatus = match ($scenario) {
            'capture_challenge' => 'challenge',
            'settlement' => 'accept',
            default => 'deny',
        };

        $signature = $this->midtransService->generateSignature(
            $pembayaran->kode_order,
            $statusCode,
            $grossAmount
        );

        $result = $this->midtransService->handleWebhook([
            'order_id' => $pembayaran->kode_order,
            'transaction_id' => 'SIM-TX-'.strtoupper(Str::random(10)),
            'transaction_status' => $transactionStatus,
            'fraud_status' => $fraudStatus,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'payment_type' => $paymentType,
            'currency' => 'IDR',
            'settlement_time' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'signature_key' => $signature,
        ]);

        $flashType = ($result['code'] ?? '') === 'CONFIRMED' ? 'success' : 'warning';

        return redirect()
            ->route('customer.bookings.pay', $transaksi)
            ->with($flashType, $result['message'] ?? 'Simulasi webhook diproses.');
    }

    public function receipt(Transaksi $transaksi): View
    {
        Gate::authorize('viewReceipt', $transaksi);

        $transaksi->load(['ruangan', 'pelanggan', 'detailKursi.kursi', 'detailMenu', 'pembayaran']);

        return view('customer.booking-receipt', [
            'transaksi' => $transaksi,
            'pembayaran' => $transaksi->pembayaran->sortByDesc('id_pembayaran')->first(),
        ]);
    }
}
