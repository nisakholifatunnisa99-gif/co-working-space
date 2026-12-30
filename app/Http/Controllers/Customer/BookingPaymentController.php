<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\AturanPoin;
use App\Models\MutasiPoin;
use App\Models\Pembayaran;
use App\Models\PengaturanSistem;
use App\Models\Poin;
use App\Models\RiwayatStatusTransaksi;
use App\Models\TahanPoin;
use App\Models\Transaksi;
use App\Services\AvailabilityService;
use App\Services\CustomerContext;
use App\Services\MidtransPaymentService;
use App\Services\PricingService;
use App\Services\TableQrService;
use Illuminate\Http\JsonResponse;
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
        private readonly TableQrService $tableQrService,
    ) {}

    public function pay(Request $request, Transaksi $transaksi): View|RedirectResponse
    {
        Gate::authorize('view', $transaksi);

        $transaksi->load(['ruangan', 'detailKursi.kursi', 'detailMenu', 'pembayaran', 'tahanPoin']);

        // Defense-in-depth: jika hold 15 menit sudah lewat saat halaman dibuka, tandai kedaluwarsa & lepas tahan_poin
        if (
            $transaksi->status_transaksi === 'menunggu_pembayaran'
            && $transaksi->batas_waktu_bayar !== null
            && $transaksi->batas_waktu_bayar->lte(now(AvailabilityService::OPERATIONAL_TZ))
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
                        'waktu_kejadian' => now(AvailabilityService::OPERATIONAL_TZ),
                    ]);
                }
            });

            $transaksi->refresh()->load(['ruangan', 'detailKursi.kursi', 'detailMenu', 'pembayaran', 'tahanPoin']);
        }

        $pembayaran = $transaksi->pembayaran->sortByDesc('id_pembayaran')->first();

        // Otomatis sinkronkan status dari Midtrans jika token Snap sudah pernah dibuat (mis. redirect finish / kembali dari simulator)
        if (
            $transaksi->status_transaksi === 'menunggu_pembayaran'
            && $pembayaran !== null
            && filled($pembayaran->token_snap)
            && ! $this->midtransService->isSimulatorMode()
        ) {
            $syncRes = $this->midtransService->syncStatusFromMidtrans($pembayaran, $transaksi);
            if (in_array($syncRes['code'] ?? '', ['CONFIRMED', 'ALREADY_FINAL', 'KEDALUWARSA', 'DIBATALKAN'], true)) {
                $transaksi->refresh()->load(['ruangan', 'detailKursi.kursi', 'detailMenu', 'pembayaran', 'tahanPoin']);
                $pembayaran = $transaksi->pembayaran->sortByDesc('id_pembayaran')->first();
            }
        }

        if (in_array($transaksi->status_transaksi, ['terkonfirmasi', 'checkin', 'selesai'], true)) {
            $this->tableQrService->clearLock($request);
            app(CustomerContext::class)->armOneTimeCustomerReceiptAlert($request, $transaksi);

            return redirect()
                ->route('customer.bookings.receipt', $transaksi);
        }

        $snap = null;
        if ($transaksi->status_transaksi === 'menunggu_pembayaran' && $pembayaran !== null && (int) $transaksi->total_bayar > 0) {
            // Request Snap Token dilakukan di luar DB lock (hanya jika nominal bayar > Rp0)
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
            $maxPct = max(0, min(100, (int) $aturanPoin->maksimal_persen_potong));
            $maxByPct = $maxPct >= 100
                ? (int) ceil($grossSubtotal / $rupiahPerPoint)
                : (int) floor(((int) floor($grossSubtotal * $maxPct / 100)) / $rupiahPerPoint);
            $maxRedeemablePoints = min($availablePointsForTx, $maxByPct);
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

                    $availableForThisTx = $this->pricingService->availablePointsFor($pelanggan) + $currentlyHeldOnThisTx;
                    if ($requestedPoints > $availableForThisTx) {
                        throw ValidationException::withMessages([
                            'poin_digunakan' => "Saldo poin tersedia Anda hanya {$availableForThisTx} poin.",
                        ]);
                    }

                    $rupiahPerPoint = max(1, (int) $aturanPoin->nilai_rupiah_per_poin);
                    $maxPct = max(0, min(100, (int) $aturanPoin->maksimal_persen_potong));
                    if ($maxPct >= 100) {
                        $maxDiscountAmount = $grossSubtotal;
                        $maxAllowedPoints = $grossSubtotal > 0 ? (int) ceil($grossSubtotal / $rupiahPerPoint) : 0;
                    } else {
                        $maxDiscountAmount = (int) floor($grossSubtotal * $maxPct / 100);
                        $maxAllowedPoints = (int) floor($maxDiscountAmount / $rupiahPerPoint);
                    }

                    if ($requestedPoints > $maxAllowedPoints) {
                        throw ValidationException::withMessages([
                            'poin_digunakan' => $maxPct >= 100
                                ? "Maksimal penukaran poin untuk transaksi ini adalah {$maxAllowedPoints} poin."
                                : "Maksimal potongan poin adalah {$maxPct}% dari subtotal (maks {$maxAllowedPoints} poin).",
                        ]);
                    }

                    $appliedPoints = $requestedPoints;
                    $nilaiDiskonPoin = min($maxDiscountAmount, $requestedPoints * $rupiahPerPoint);
                }

                $snapshot = is_array($locked->snapshot_harga) ? $locked->snapshot_harga : [];
                $pajakConfig = PengaturanSistem::nilai('persen_pajak', ['nilai' => 0]);
                $persenPajak = isset($snapshot['persen_pajak'])
                    ? max(0, (float) $snapshot['persen_pajak'])
                    : max(0, (float) ($pajakConfig['nilai'] ?? 0));

                $taxableBase = max(0, $grossSubtotal - $nilaiDiskonPoin);
                $pajak = (int) round($taxableBase * ($persenPajak / 100));
                $totalBayar = max(0, $taxableBase + $pajak);
                $isZeroTotal = $totalBayar === 0;

                if ($appliedPoints > 0 && $poinRecord !== null) {
                    TahanPoin::query()->updateOrCreate(
                        ['id_transaksi' => $locked->id_transaksi],
                        [
                            'id_poin' => $poinRecord->id_poin,
                            'jumlah_poin' => $appliedPoints,
                            'status_tahan' => $isZeroTotal ? 'terpakai' : 'ditahan',
                            'waktu_kedaluwarsa' => $locked->batas_waktu_bayar ?? now()->addMinutes(15),
                        ]
                    );

                    if ($isZeroTotal) {
                        $poinRecord->decrement('total_poin', $appliedPoints);

                        MutasiPoin::query()->firstOrCreate(
                            ['kunci_kejadian' => "TUKAR-{$locked->id_transaksi}"],
                            [
                                'id_poin' => $poinRecord->id_poin,
                                'id_transaksi' => $locked->id_transaksi,
                                'perubahan_poin' => -1 * $appliedPoints,
                                'jenis_mutasi' => 'tukar',
                                'versi_aturan' => (int) ($aturanPoin?->versi ?? 1),
                                'keterangan' => "Penukaran poin untuk transaksi {$locked->kode_transaksi} (Gratis Rp0)",
                                'id_pelaku' => $pelanggan->id_pengguna,
                                'waktu_kejadian' => now(),
                            ]
                        );
                    }
                } elseif ($existingHold !== null && $existingHold->status_tahan === 'ditahan') {
                    $existingHold->update(['status_tahan' => 'dilepas']);
                }

                $snapshot['poin'] = [
                    'versi_aturan' => $aturanPoin?->versi,
                    'poin_digunakan' => $appliedPoints,
                    'nilai_rupiah_per_poin' => $aturanPoin?->nilai_rupiah_per_poin,
                    'nilai_diskon_poin' => $nilaiDiskonPoin,
                ];
                $snapshot['pajak'] = $pajak;
                $snapshot['total_bayar'] = $totalBayar;

                $txUpdates = [
                    'id_aturan_poin' => $aturanPoin?->id_aturan_poin ?? $locked->id_aturan_poin,
                    'poin_digunakan' => $appliedPoints,
                    'nilai_diskon_poin' => $nilaiDiskonPoin,
                    'pajak' => $pajak,
                    'total_bayar' => $totalBayar,
                    'snapshot_harga' => $snapshot,
                ];

                if ($isZeroTotal) {
                    $txUpdates['status_transaksi'] = 'terkonfirmasi';
                    $txUpdates['batas_waktu_bayar'] = null;
                    if (blank($locked->nomor_invoice)) {
                        $txUpdates['nomor_invoice'] = 'INV-'.now('Asia/Jakarta')->format('Ymd').'-'.strtoupper(Str::random(5));
                    }
                }

                $locked->forceFill($txUpdates)->save();

                // Update nominal pembayaran; jika gratis (Rp0) langsung lunas internal tanpa Midtrans
                $pembayaran = Pembayaran::query()
                    ->where('id_transaksi', $locked->id_transaksi)
                    ->where('status_pembayaran', 'menunggu')
                    ->orderByDesc('id_pembayaran')
                    ->lockForUpdate()
                    ->first();

                if ($pembayaran !== null) {
                    if ($isZeroTotal) {
                        $pembayaran->forceFill([
                            'penyedia_pembayaran' => 'internal',
                            'metode_pembayaran' => 'internal_zero',
                            'jumlah_dibayar' => 0,
                            'status_pembayaran' => 'lunas',
                            'waktu_bayar' => now(),
                            'batas_waktu_bayar' => null,
                            'token_snap' => null,
                        ])->save();
                    } else {
                        // Midtrans menolak reuse order_id dengan nominal berbeda -> rotasi kode_order saat nominal berubah
                        $newOrderCode = (int) $pembayaran->jumlah_dibayar !== $totalBayar
                            ? 'ORD-'.$locked->kode_transaksi.'-'.strtoupper(Str::random(4))
                            : $pembayaran->kode_order;

                        $pembayaran->forceFill([
                            'kode_order' => $newOrderCode,
                            'jumlah_dibayar' => $totalBayar,
                            'token_snap' => null,
                        ])->save();
                    }
                }

                if ($isZeroTotal) {
                    RiwayatStatusTransaksi::query()->create([
                        'id_transaksi' => $locked->id_transaksi,
                        'status_sebelumnya' => 'menunggu_pembayaran',
                        'status_sesudahnya' => 'terkonfirmasi',
                        'id_pelaku' => $pelanggan->id_pengguna,
                        'alasan' => 'Pemesanan terkonfirmasi otomatis (total Rp0 dari potongan poin tanpa Midtrans)',
                        'waktu_kejadian' => now(),
                    ]);

                    $confirmedId = (int) $locked->id_transaksi;
                    DB::afterCommit(function () use ($confirmedId): void {
                        $this->midtransService->sendConfirmationEmailSafely($confirmedId);
                    });
                }

                return [
                    'applied_points' => $appliedPoints,
                    'discount' => $nilaiDiskonPoin,
                    'total_bayar' => $totalBayar,
                    'is_zero_confirmed' => $isZeroTotal,
                ];
            });
        } catch (ValidationException $e) {
            return redirect()
                ->route('customer.bookings.pay', $transaksi)
                ->withErrors($e->errors())
                ->withInput();
        }

        if (! empty($summary['is_zero_confirmed'])) {
            $this->tableQrService->clearLock($request);
            $msg = "Selamat! {$summary['applied_points']} poin berhasil melunasi pesanan Anda (Total Rp0 / Gratis). Booking langsung terkonfirmasi tanpa pembayaran Midtrans.";

            return redirect()
                ->route('customer.bookings.receipt', $transaksi)
                ->with('success', $msg);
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

        if (! app()->environment(['local', 'testing'])) {
            abort(403, 'Mode Sandbox Simulator tidak aktif pada lingkungan produksi.');
        }

        if (MidtransPaymentService::isBlockedPaymentMethod($request->input('payment_type'))) {
            throw ValidationException::withMessages([
                'payment_type' => 'Pembayaran melalui DANA tidak diperbolehkan oleh sistem.',
            ]);
        }

        $validated = $request->validate([
            'scenario' => ['required', 'in:settlement,capture_challenge,deny,expire'],
            'payment_type' => ['nullable', 'in:qris,gopay,bank_transfer,credit_card'],
        ], [
            'payment_type.in' => 'Metode pembayaran tidak didukung. Pembayaran melalui DANA tidak diperbolehkan.',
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

        $isConfirmed = in_array($result['code'] ?? '', ['CONFIRMED', 'ALREADY_FINAL'], true)
            || in_array($transaksi->fresh()?->status_transaksi, ['terkonfirmasi', 'checkin', 'selesai'], true);

        if ($isConfirmed) {
            $this->tableQrService->clearLock($request);
            app(CustomerContext::class)->armOneTimeCustomerReceiptAlert($request, $transaksi);

            return redirect()
                ->route('customer.bookings.receipt', $transaksi)
                ->with('success', $result['message'] ?? 'Pembayaran terkonfirmasi.');
        }

        $flashType = ($result['code'] ?? '') === 'CONFIRMED' ? 'success' : 'warning';

        return redirect()
            ->route('customer.bookings.pay', $transaksi)
            ->with('warning', $result['message'] ?? 'Simulasi webhook diproses.');
    }

    /**
     * Sinkronisasi status pembayaran langsung ke Midtrans Status API (berguna di localhost/Sandbox setelah pop-up Snap selesai).
     */
    public function syncStatus(Request $request, Transaksi $transaksi): JsonResponse|RedirectResponse
    {
        Gate::authorize('view', $transaksi);

        $pembayaran = $transaksi->pembayaran()->orderByDesc('id_pembayaran')->first();
        if ($pembayaran === null) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Data pembayaran tidak ditemukan.'], 404);
            }

            return redirect()->route('customer.bookings.pay', $transaksi)->with('warning', 'Data pembayaran tidak ditemukan.');
        }

        $result = $this->midtransService->syncStatusFromMidtrans($pembayaran, $transaksi);
        $freshStatus = $transaksi->fresh()?->status_transaksi;
        $isConfirmed = in_array($result['code'] ?? '', ['CONFIRMED', 'ALREADY_FINAL'], true)
            || in_array($freshStatus, ['terkonfirmasi', 'checkin', 'selesai'], true);

        if ($isConfirmed) {
            $this->tableQrService->clearLock($request);
            app(CustomerContext::class)->armOneTimeCustomerReceiptAlert($request, $transaksi);
            $result['receipt_url'] = route('customer.bookings.receipt', $transaksi);
            $result['auto_print'] = false;
        }

        if ($request->expectsJson()) {
            return response()->json($result, ($result['ok'] ?? false) ? 200 : 422);
        }

        if ($isConfirmed) {
            $this->tableQrService->clearLock($request);

            return redirect()
                ->route('customer.bookings.receipt', $transaksi)
                ->with('success', $result['message'] ?? 'Pembayaran terkonfirmasi.');
        }

        return redirect()
            ->route('customer.bookings.pay', $transaksi)
            ->with('warning', $result['message'] ?? 'Status pembayaran telah diperiksa.');
    }

    public function receipt(Request $request, Transaksi $transaksi): View
    {
        Gate::authorize('viewReceipt', $transaksi);

        if (in_array($transaksi->status_transaksi, ['terkonfirmasi', 'checkin', 'selesai'], true)) {
            $this->tableQrService->clearLock($request);
        }

        $transaksi->load(['ruangan', 'pelanggan', 'detailKursi.kursi', 'detailMenu', 'pembayaran']);
        $request->session()->forget('auto_print_receipt');
        $showPrintedAlert = app(CustomerContext::class)->consumeOneTimeCustomerReceiptAlert($request, $transaksi);

        return view('customer.booking-receipt', [
            'transaksi' => $transaksi,
            'pembayaran' => $transaksi->pembayaran->sortByDesc('id_pembayaran')->first(),
            'showPrintedAlert' => $showPrintedAlert,
        ]);
    }
}
