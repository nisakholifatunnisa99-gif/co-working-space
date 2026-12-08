<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\RiwayatStatusTransaksi;
use App\Models\TahanPoin;
use App\Models\Transaksi;
use App\Services\MidtransPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BookingPaymentController extends Controller
{
    public function __construct(
        private readonly MidtransPaymentService $midtransService
    ) {}

    public function pay(Transaksi $transaksi): View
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

        return view('customer.booking-pay', [
            'transaksi' => $transaksi,
            'pembayaran' => $pembayaran,
            'snap' => $snap,
            'isSimulatorMode' => $this->midtransService->isSimulatorMode(),
        ]);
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
