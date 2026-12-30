<?php

namespace App\Services;

use App\Mail\BookingConfirmedMail;
use App\Models\CheckInOut;
use App\Models\DetailTransaksiMenu;
use App\Models\LogWebhookPembayaran;
use App\Models\MutasiPoin;
use App\Models\Pembayaran;
use App\Models\PengecualianPembayaran;
use App\Models\Poin;
use App\Models\RiwayatStatusTransaksi;
use App\Models\TahanPoin;
use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class MidtransPaymentService
{
    /**
     * Metode pembayaran yang dilarang/diblokir oleh sistem.
     *
     * @var list<string>
     */
    public const BLOCKED_PAYMENT_METHODS = ['dana'];

    /**
     * Daftar metode pembayaran Midtrans Snap yang diizinkan (secara eksplisit mengecualikan DANA).
     *
     * @var list<string>
     */
    public const ENABLED_SNAP_PAYMENTS = [
        'credit_card',
        'bca_va',
        'bni_va',
        'bri_va',
        'permata_va',
        'cimb_va',
        'danamon_va',
        'bsi_va',
        'seabank_va',
        'echannel',
        'other_va',
        'gopay',
        'shopeepay',
        'ovo',
        'other_qris',
        'indomaret',
        'alfamart',
        'kredivo',
        'akulaku',
    ];

    public function __construct(
        private readonly CustomerContext $customerContext,
        private readonly OrderNumberService $orderNumberService,
    ) {}

    public static function isMidtransSuccessStatus(string $transactionStatus, string $fraudStatus = ''): bool
    {
        $status = strtolower(trim($transactionStatus));
        $fraud = strtolower(trim($fraudStatus));

        return $status === 'settlement'
            || ($status === 'capture' && $fraud === 'accept');
    }

    public static function isBlockedPaymentMethod(?string $paymentType, ?string $acquirer = null, ?string $channel = null): bool
    {
        foreach ([$paymentType, $acquirer, $channel] as $candidate) {
            if (! is_string($candidate) || trim($candidate) === '') {
                continue;
            }
            $normalized = strtolower(trim($candidate));
            foreach (self::BLOCKED_PAYMENT_METHODS as $blocked) {
                if ($normalized === $blocked || str_contains($normalized, $blocked)) {
                    return true;
                }
            }
        }

        return false;
    }

    public function isSimulatorMode(): bool
    {
        return app()->environment(['local', 'testing'])
            && blank(config('services.midtrans.server_key'));
    }

    public function activeServerKey(): string
    {
        $configured = (string) config('services.midtrans.server_key', '');

        if ($configured !== '') {
            return $configured;
        }

        if (! app()->environment(['local', 'testing'])) {
            return '';
        }

        return (string) config('services.midtrans.simulator_secret', 'SB-Mid-server-local-simulator');
    }

    public function generateSignature(string $orderId, string $statusCode, string $grossAmount): string
    {
        return hash('sha512', $orderId.$statusCode.$grossAmount.$this->activeServerKey());
    }

    public function verifySignature(array $payload): bool
    {
        $serverKey = $this->activeServerKey();
        if ($serverKey === '') {
            return false;
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        $expected = $this->generateSignature($orderId, $statusCode, $grossAmount);

        return hash_equals($expected, $signatureKey);
    }

    /**
     * Meminta Snap Token Midtrans di luar DB lock (atau membuat token Simulator lokal jika key kosong).
     */
    public function ensureSnapToken(Pembayaran $pembayaran, Transaksi $transaksi): array
    {
        $isProduction = (bool) config('services.midtrans.is_production', false);
        $snapJsUrl = $isProduction
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';

        if ($this->isSimulatorMode()) {
            if (blank($pembayaran->token_snap)) {
                $pembayaran->forceFill([
                    'token_snap' => 'SIM-SNAP-'.strtoupper(Str::random(16)),
                ])->save();
            }

            return [
                'mode' => 'simulator',
                'token_snap' => $pembayaran->token_snap,
                'client_key' => null,
                'snap_js_url' => null,
            ];
        }

        if ($this->activeServerKey() === '') {
            Log::error('MIDTRANS_SERVER_KEY belum dikonfigurasi pada environment non-lokal.');

            return [
                'mode' => 'midtrans_error',
                'token_snap' => null,
                'client_key' => config('services.midtrans.client_key'),
                'snap_js_url' => $snapJsUrl,
                'error' => 'Layanan pembayaran Midtrans belum dikonfigurasi. Hubungi pengelola.',
            ];
        }

        if (filled($pembayaran->token_snap)) {
            return [
                'mode' => 'midtrans',
                'token_snap' => $pembayaran->token_snap,
                'client_key' => config('services.midtrans.client_key'),
                'snap_js_url' => $snapJsUrl,
            ];
        }

        $snapEndpoint = $isProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        try {
            $response = Http::withBasicAuth($this->activeServerKey(), '')
                ->acceptJson()
                ->timeout(15)
                ->post($snapEndpoint, [
                    'transaction_details' => [
                        'order_id' => $pembayaran->kode_order,
                        'gross_amount' => (int) $pembayaran->jumlah_dibayar,
                    ],
                    'enabled_payments' => self::ENABLED_SNAP_PAYMENTS,
                    'customer_details' => [
                        'first_name' => $transaksi->nama_tamu ?? $transaksi->pelanggan?->nama ?? 'Pelanggan',
                        'email' => $transaksi->email_tamu ?? $transaksi->pelanggan?->email,
                        'phone' => $transaksi->no_hp_tamu ?? $transaksi->pelanggan?->no_hp,
                    ],
                    'expiry' => [
                        'unit' => 'minutes',
                        'duration' => max(1, (int) now(AvailabilityService::OPERATIONAL_TZ)->diffInMinutes($pembayaran->batas_waktu_bayar ?? now(AvailabilityService::OPERATIONAL_TZ)->addMinutes(15), false)),
                    ],
                    'callbacks' => [
                        'finish' => $transaksi->sumber_transaksi === 'walkin'
                            ? route('kasir.pay', $transaksi)
                            : route('customer.bookings.pay', $transaksi),
                    ],
                ]);
        } catch (Throwable $e) {
            Log::error('Koneksi ke Midtrans Snap gagal saat meminta token.', [
                'kode_order' => $pembayaran->kode_order,
                'error' => $e->getMessage(),
            ]);

            return [
                'mode' => 'midtrans_error',
                'token_snap' => null,
                'client_key' => config('services.midtrans.client_key'),
                'snap_js_url' => $snapJsUrl,
                'error' => 'Tidak dapat terhubung ke Midtrans saat menyiapkan pembayaran. Periksa koneksi server lalu coba kembali.',
            ];
        }

        if ($response->successful() && filled($response->json('token'))) {
            $pembayaran->forceFill([
                'token_snap' => (string) $response->json('token'),
            ])->save();

            return [
                'mode' => 'midtrans',
                'token_snap' => $pembayaran->token_snap,
                'client_key' => config('services.midtrans.client_key'),
                'snap_js_url' => $snapJsUrl,
            ];
        }

        Log::error('Gagal meminta Midtrans Snap Token.', [
            'kode_order' => $pembayaran->kode_order,
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        return [
            'mode' => 'midtrans_error',
            'token_snap' => null,
            'client_key' => config('services.midtrans.client_key'),
            'snap_js_url' => $snapJsUrl,
            'error' => 'Gagal menghubungi Midtrans Snap. Silakan coba muat ulang halaman.',
        ];
    }

    /**
     * Membuat charge QRIS Dinamis via Midtrans Core API (/v2/charge) atau mode Simulator lokal.
     *
     * @return array<string, mixed>
     */
    public function chargeDynamicQris(Pembayaran $pembayaran, Transaksi $transaksi): array
    {
        $snapshot = is_array($transaksi->snapshot_harga) ? $transaksi->snapshot_harga : [];
        $existingQris = is_array($snapshot['qris_dinamis'] ?? null) ? $snapshot['qris_dinamis'] : null;

        if (
            $existingQris !== null
            && ($existingQris['order_id'] ?? '') === $pembayaran->kode_order
            && filled($existingQris['qr_string'] ?? null)
        ) {
            return $existingQris;
        }

        $expiresAt = $pembayaran->batas_waktu_bayar ?? $transaksi->batas_waktu_bayar ?? now(AvailabilityService::OPERATIONAL_TZ)->addMinutes(15);

        if ($this->isSimulatorMode()) {
            $refId = filled($pembayaran->referensi_penyedia)
                ? (string) $pembayaran->referensi_penyedia
                : 'SIM-QRIS-'.strtoupper(Str::random(12));
            $amountStr = (string) ((int) $pembayaran->jumlah_dibayar);
            $orderRef = Str::limit((string) $pembayaran->kode_order, 25, '');
            $qrString = '000201010212'
                .'26660014ID.PANGRANGO.QR01189360099900000000010215PANGRANGO00010303UMI'
                .'51440014ID.CO.QRIS.WWW0215ID10250000000010303UMI'
                .'520458125303360'
                .'54'.str_pad((string) strlen($amountStr), 2, '0', STR_PAD_LEFT).$amountStr
                .'5802ID5915PANGRANGO SPACE6005BOGOR610516143'
                .'62'.str_pad((string) (4 + strlen($orderRef)), 2, '0', STR_PAD_LEFT).'01'.str_pad((string) strlen($orderRef), 2, '0', STR_PAD_LEFT).$orderRef
                .'6304SIMU';

            $qrisPayload = [
                'mode' => 'simulator',
                'order_id' => (string) $pembayaran->kode_order,
                'transaction_id' => $refId,
                'acquirer' => 'gopay',
                'qr_string' => $qrString,
                'qr_image_url' => null,
                'expiry_time' => $expiresAt->toIso8601String(),
                'generated_at' => now(AvailabilityService::OPERATIONAL_TZ)->toIso8601String(),
            ];

            $snapshot['qris_dinamis'] = $qrisPayload;

            $pembayaran->forceFill(['referensi_penyedia' => $refId])->save();
            $transaksi->forceFill(['snapshot_harga' => $snapshot])->save();

            return $qrisPayload;
        }

        if ($this->activeServerKey() === '') {
            return [
                'mode' => 'midtrans_error',
                'order_id' => (string) $pembayaran->kode_order,
                'error' => 'Layanan pembayaran Midtrans belum dikonfigurasi. Hubungi pengelola.',
            ];
        }

        $isProduction = (bool) config('services.midtrans.is_production', false);
        $chargeEndpoint = $isProduction
            ? 'https://api.midtrans.com/v2/charge'
            : 'https://api.sandbox.midtrans.com/v2/charge';

        $expiryMinutes = max(1, (int) now(AvailabilityService::OPERATIONAL_TZ)->diffInMinutes($expiresAt, false));

        try {
            $response = Http::withBasicAuth($this->activeServerKey(), '')
                ->acceptJson()
                ->timeout(15)
                ->post($chargeEndpoint, [
                    'payment_type' => 'qris',
                    'transaction_details' => [
                        'order_id' => (string) $pembayaran->kode_order,
                        'gross_amount' => (int) $pembayaran->jumlah_dibayar,
                    ],
                    'qris' => [
                        'acquirer' => 'gopay',
                    ],
                    'custom_expiry' => [
                        'expiry_duration' => $expiryMinutes,
                        'unit' => 'minute',
                    ],
                    'customer_details' => [
                        'first_name' => $transaksi->nama_tamu ?? $transaksi->pelanggan?->nama ?? 'Tamu Walk-in',
                        'email' => $transaksi->email_tamu ?? $transaksi->pelanggan?->email,
                        'phone' => $transaksi->no_hp_tamu ?? $transaksi->pelanggan?->no_hp,
                    ],
                ]);
        } catch (Throwable $e) {
            Log::error('Koneksi ke Midtrans gagal saat membuat charge QRIS Dinamis.', [
                'kode_order' => $pembayaran->kode_order,
                'error' => $e->getMessage(),
            ]);

            return [
                'mode' => 'midtrans_error',
                'order_id' => (string) $pembayaran->kode_order,
                'error' => 'Tidak dapat terhubung ke Midtrans saat membuat QRIS Dinamis. Periksa koneksi server lalu coba kembali.',
            ];
        }

        $body = $response->json();
        $body = is_array($body) ? $body : [];
        $statusCode = (string) ($body['status_code'] ?? '');
        $qrString = is_string($body['qr_string'] ?? null) ? $body['qr_string'] : null;
        $qrImageUrl = null;
        foreach (($body['actions'] ?? []) as $action) {
            if (($action['name'] ?? '') === 'generate-qr-code' && is_string($action['url'] ?? null)) {
                $qrImageUrl = $action['url'];
                break;
            }
        }

        if ($response->successful() && in_array($statusCode, ['200', '201'], true) && (filled($qrString) || filled($qrImageUrl))) {
            $refId = (string) ($body['transaction_id'] ?? $pembayaran->kode_order);
            $qrisPayload = [
                'mode' => 'midtrans',
                'order_id' => (string) $pembayaran->kode_order,
                'transaction_id' => $refId,
                'acquirer' => (string) ($body['acquirer'] ?? 'qris'),
                'qr_string' => $qrString,
                'qr_image_url' => $qrImageUrl,
                'expiry_time' => $body['expiry_time'] ?? $expiresAt->toIso8601String(),
                'generated_at' => now(AvailabilityService::OPERATIONAL_TZ)->toIso8601String(),
            ];

            $snapshot['qris_dinamis'] = $qrisPayload;
            $pembayaran->forceFill(['referensi_penyedia' => $refId])->save();
            $transaksi->forceFill(['snapshot_harga' => $snapshot])->save();

            return $qrisPayload;
        }

        Log::error('Gagal membuat charge QRIS Dinamis Midtrans.', [
            'kode_order' => $pembayaran->kode_order,
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        return [
            'mode' => 'midtrans_error',
            'order_id' => (string) $pembayaran->kode_order,
            'error' => (string) ($body['status_message'] ?? 'Gagal membuat QRIS Dinamis dari Midtrans.'),
        ];
    }

    /**
     * Mensimulasikan settlement pembayaran QRIS Dinamis pada mode Sandbox / Simulator melalui alur webhook resmi.
     *
     * @return array<string, mixed>
     */
    public function simulateDynamicQrisSettlement(Pembayaran $pembayaran, Transaksi $transaksi): array
    {
        if (! $this->isSimulatorMode() && ! app()->environment(['local', 'testing'])) {
            return [
                'http_status' => 403,
                'ok' => false,
                'code' => 'SIMULATOR_FORBIDDEN',
                'message' => 'Mode Simulator tidak aktif pada lingkungan produksi.',
            ];
        }

        $orderId = (string) $pembayaran->kode_order;
        $statusCode = '200';
        $grossAmount = number_format((int) $pembayaran->jumlah_dibayar, 2, '.', '');
        $signature = $this->generateSignature($orderId, $statusCode, $grossAmount);

        return $this->handleWebhook([
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'currency' => 'IDR',
            'payment_type' => 'qris',
            'acquirer' => 'gopay',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'transaction_id' => $pembayaran->referensi_penyedia ?: 'SIM-QRIS-'.strtoupper(Str::random(10)),
            'signature_key' => $signature,
        ]);
    }

    /**
     * Membatalkan transaksi QRIS Dinamis yang masih menunggu pembayaran dan melepas tahan poin.
     *
     * @return array<string, mixed>
     */
    public function cancelDynamicQris(Pembayaran $pembayaran, Transaksi $transaksi, ?int $actorId = null, string $reason = 'Dibatalkan oleh kasir'): array
    {
        if (! $this->isSimulatorMode() && filled($pembayaran->referensi_penyedia) && $this->activeServerKey() !== '') {
            $isProduction = (bool) config('services.midtrans.is_production', false);
            $cancelUrl = ($isProduction ? 'https://api.midtrans.com/v2/' : 'https://api.sandbox.midtrans.com/v2/')
                .urlencode((string) $pembayaran->kode_order).'/cancel';

            try {
                Http::withBasicAuth($this->activeServerKey(), '')
                    ->acceptJson()
                    ->timeout(8)
                    ->post($cancelUrl);
            } catch (Throwable $e) {
                Log::warning('Midtrans cancel QRIS gagal dihubungi (melanjutkan pembatalan lokal).', [
                    'kode_order' => $pembayaran->kode_order,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return DB::transaction(function () use ($pembayaran, $transaksi, $actorId, $reason): array {
            $lockedTrx = Transaksi::query()
                ->where('id_transaksi', $transaksi->id_transaksi)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPay = Pembayaran::query()
                ->where('id_pembayaran', $pembayaran->id_pembayaran)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTrx->status_transaksi !== 'menunggu_pembayaran') {
                return [
                    'ok' => false,
                    'message' => 'Transaksi tidak lagi dalam status menunggu pembayaran.',
                    'status_transaksi' => $lockedTrx->status_transaksi,
                ];
            }

            $lockedPay->forceFill(['status_pembayaran' => 'dibatalkan'])->save();
            $lockedTrx->forceFill(['status_transaksi' => 'dibatalkan', 'batas_waktu_bayar' => null])->save();

            TahanPoin::query()
                ->where('id_transaksi', $lockedTrx->id_transaksi)
                ->where('status_tahan', 'ditahan')
                ->update(['status_tahan' => 'dilepas']);

            RiwayatStatusTransaksi::query()->create([
                'id_transaksi' => $lockedTrx->id_transaksi,
                'status_sebelumnya' => 'menunggu_pembayaran',
                'status_sesudahnya' => 'dibatalkan',
                'id_pelaku' => $actorId ?? $lockedTrx->id_kasir_pencatat ?? $lockedTrx->id_pelanggan,
                'alasan' => $reason,
                'waktu_kejadian' => now(AvailabilityService::OPERATIONAL_TZ),
            ]);

            return [
                'ok' => true,
                'message' => 'Pembayaran berhasil dibatalkan.',
                'status_transaksi' => 'dibatalkan',
            ];
        });
    }

    /**
     * Sinkronisasi status transaksi langsung dari Midtrans Status API (berguna saat uji Sandbox di localhost tanpa ngrok).
     */
    public function syncStatusFromMidtrans(Pembayaran $pembayaran, Transaksi $transaksi): array
    {
        if (in_array($pembayaran->status_pembayaran, ['lunas', 'refund_sebagian', 'refund_penuh'], true)) {
            return [
                'ok' => true,
                'code' => 'ALREADY_FINAL',
                'message' => 'Pembayaran sudah lunas dan terkonfirmasi.',
                'status_transaksi' => $transaksi->status_transaksi,
            ];
        }

        if ($this->isSimulatorMode()) {
            return [
                'ok' => false,
                'code' => 'SIMULATOR_MODE',
                'message' => 'Kunci Midtrans belum diisi di .env. Gunakan tombol Simulator di halaman pembayaran.',
            ];
        }

        if ($this->activeServerKey() === '') {
            return [
                'ok' => false,
                'code' => 'MIDTRANS_NOT_CONFIGURED',
                'message' => 'Layanan pembayaran Midtrans belum dikonfigurasi.',
            ];
        }

        $isProduction = (bool) config('services.midtrans.is_production', false);
        $statusBase = $isProduction
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';

        try {
            $response = Http::withBasicAuth($this->activeServerKey(), '')
                ->acceptJson()
                ->timeout(15)
                ->get("{$statusBase}/{$pembayaran->kode_order}/status");
        } catch (Throwable $e) {
            Log::warning('Koneksi ke Midtrans Status API gagal.', [
                'kode_order' => $pembayaran->kode_order,
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'code' => 'MIDTRANS_STATUS_UNAVAILABLE',
                'message' => 'Koneksi ke Midtrans sedang bermasalah. Halaman pembayaran tetap tersedia; coba cek status kembali setelah pembayaran.',
                'status_transaksi' => $transaksi->status_transaksi,
            ];
        }

        if (! $response->successful()) {
            return [
                'ok' => false,
                'code' => 'MIDTRANS_STATUS_UNAVAILABLE',
                'message' => 'Status pembayaran belum tersedia di Midtrans. Silakan selesaikan pembayaran pada pop-up Midtrans terlebih dahulu.',
            ];
        }

        $data = $response->json();
        $orderId = (string) ($data['order_id'] ?? $pembayaran->kode_order);
        $statusCode = (string) ($data['status_code'] ?? '');
        $grossAmount = (string) ($data['gross_amount'] ?? number_format((float) $pembayaran->jumlah_dibayar, 2, '.', ''));
        $txStatus = (string) ($data['transaction_status'] ?? '');

        if ($statusCode === '404' || $txStatus === '') {
            return [
                'ok' => false,
                'code' => 'NOT_PAID_YET',
                'message' => 'Belum ada transaksi tercatat di Midtrans. Silakan klik Bayar via Midtrans Snap terlebih dahulu.',
                'status_transaksi' => $transaksi->status_transaksi,
            ];
        }

        if ($txStatus === 'pending') {
            return [
                'ok' => false,
                'code' => 'PENDING',
                'message' => 'Pembayaran masih berstatus pending di Midtrans. Silakan selesaikan pembayaran Anda.',
                'status_transaksi' => $transaksi->status_transaksi,
            ];
        }

        $payload = [
            'order_id' => $orderId,
            'transaction_id' => (string) ($data['transaction_id'] ?? 'SYNC-'.strtoupper(Str::random(8))),
            'transaction_status' => $txStatus,
            'fraud_status' => (string) ($data['fraud_status'] ?? ''),
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'payment_type' => (string) ($data['payment_type'] ?? 'midtrans'),
            'acquirer' => (string) ($data['acquirer'] ?? ''),
            'currency' => (string) ($data['currency'] ?? 'IDR'),
            'settlement_time' => $data['settlement_time'] ?? null,
            'signature_key' => $this->generateSignature($orderId, $statusCode, $grossAmount),
        ];

        $result = $this->handleWebhook($payload);

        return array_merge(['ok' => ($result['http_status'] ?? 200) < 400], $result);
    }

    /**
     * Memproses webhook Midtrans (atau Simulator SHA-512) secara idempoten dengan verifikasi SHA-512,
     * state guard, deteksi late payment & amount mismatch, serta email konfirmasi DB::afterCommit.
     */
    public function handleWebhook(array $payload): array
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $transactionId = (string) ($payload['transaction_id'] ?? '');
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = strtolower((string) ($payload['fraud_status'] ?? ''));
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmountRaw = (string) ($payload['gross_amount'] ?? '0');
        $paymentType = (string) ($payload['payment_type'] ?? 'midtrans');
        $acquirer = (string) ($payload['acquirer'] ?? '');
        $currency = strtoupper((string) ($payload['currency'] ?? 'IDR'));

        $sanitizedPayload = [
            'order_id' => $orderId,
            'transaction_id' => $transactionId,
            'transaction_status' => $transactionStatus,
            'fraud_status' => $fraudStatus !== '' ? $fraudStatus : null,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmountRaw,
            'payment_type' => $paymentType,
            'acquirer' => $acquirer !== '' ? $acquirer : null,
            'currency' => $currency,
            'settlement_time' => $payload['settlement_time'] ?? null,
        ];

        $signatureValid = $this->verifySignature($payload);

        $eventKey = Str::limit(
            implode('|', [
                $orderId !== '' ? $orderId : 'unknown',
                $transactionStatus !== '' ? $transactionStatus : 'unknown',
                $fraudStatus !== '' ? $fraudStatus : '-',
                $transactionId !== '' ? $transactionId : $statusCode,
            ]),
            150,
            ''
        );

        // 1. Tolak segera jika signature SHA-512 tidak valid (HTTP 403)
        if (! $signatureValid) {
            $invalidKey = Str::limit('INVALID|'.$eventKey.'|'.Str::random(8), 150, '');
            LogWebhookPembayaran::query()->create([
                'id_pembayaran' => Pembayaran::query()->where('kode_order', $orderId)->value('id_pembayaran'),
                'kunci_kejadian' => $invalidKey,
                'isi_payload_tersaring' => $sanitizedPayload,
                'tanda_tangan_valid' => false,
                'status_proses' => 'gagal',
                'pesan_error' => 'Invalid SHA-512 signature.',
                'waktu_diterima' => now(AvailabilityService::OPERATIONAL_TZ),
            ]);

            return [
                'http_status' => 403,
                'code' => 'INVALID_SIGNATURE',
                'message' => 'Tanda tangan webhook SHA-512 tidak valid.',
            ];
        }

        // 2. Cek idempotensi kunci_kejadian
        $existingWebhook = LogWebhookPembayaran::query()
            ->where('kunci_kejadian', $eventKey)
            ->first();

        if ($existingWebhook !== null && in_array($existingWebhook->status_proses, ['diproses', 'diabaikan'], true)) {
            return [
                'http_status' => 200,
                'code' => 'IDEMPOTENT_REPLAY',
                'message' => 'Webhook sudah diproses sebelumnya.',
            ];
        }

        // 3. Proses mutasi pembayaran & transaksi secara atomik dengan lockForUpdate
        return DB::transaction(function () use (
            $orderId,
            $transactionId,
            $transactionStatus,
            $fraudStatus,
            $grossAmountRaw,
            $paymentType,
            $acquirer,
            $currency,
            $sanitizedPayload,
            $eventKey,
            $existingWebhook
        ): array {
            /** @var Pembayaran|null $pembayaran */
            $pembayaran = Pembayaran::query()
                ->where('kode_order', $orderId)
                ->lockForUpdate()
                ->first();

            $webhookLog = $existingWebhook ?? LogWebhookPembayaran::query()->create([
                'id_pembayaran' => $pembayaran?->id_pembayaran,
                'kunci_kejadian' => $eventKey,
                'isi_payload_tersaring' => $sanitizedPayload,
                'tanda_tangan_valid' => true,
                'status_proses' => 'diterima',
                'waktu_diterima' => now(AvailabilityService::OPERATIONAL_TZ),
            ]);

            if ($pembayaran === null) {
                $webhookLog->forceFill([
                    'status_proses' => 'diabaikan',
                    'pesan_error' => 'Pembayaran dengan kode_order tersebut tidak ditemukan.',
                ])->save();

                return [
                    'http_status' => 200,
                    'code' => 'ORDER_NOT_FOUND',
                    'message' => 'Order tidak ditemukan, webhook dicatat dan diabaikan.',
                ];
            }

            /** @var Transaksi $transaksi */
            $transaksi = Transaksi::query()
                ->where('id_transaksi', $pembayaran->id_transaksi)
                ->lockForUpdate()
                ->firstOrFail();

            // State guard: jangan downgrade pembayaran yang sudah lunas / refund
            if (in_array($pembayaran->status_pembayaran, ['lunas', 'refund_sebagian', 'refund_penuh'], true)) {
                $webhookLog->forceFill([
                    'status_proses' => 'diabaikan',
                    'pesan_error' => 'Pembayaran sudah final (state guard).',
                ])->save();

                return [
                    'http_status' => 200,
                    'code' => 'ALREADY_FINAL',
                    'message' => 'Pembayaran sudah berstatus final.',
                    'status_transaksi' => $transaksi->status_transaksi,
                ];
            }

            // Capture dengan fraud_status challenge -> biarkan menunggu sampai final
            if ($transactionStatus === 'capture' && $fraudStatus !== 'accept') {
                $webhookLog->forceFill([
                    'status_proses' => 'diabaikan',
                    'pesan_error' => "Status capture dengan fraud_status={$fraudStatus}; menunggu status final.",
                ])->save();

                return [
                    'http_status' => 200,
                    'code' => 'FRAUD_CHALLENGE',
                    'message' => 'Transaksi masih menunggu verifikasi fraud (challenge).',
                    'status_transaksi' => $transaksi->status_transaksi,
                ];
            }

            // Tolak metode pembayaran yang diblokir (mis. DANA) sebelum mengonfirmasi atau menambah poin
            if (self::isBlockedPaymentMethod($paymentType, $acquirer)) {
                $webhookLog->forceFill([
                    'status_proses' => 'gagal',
                    'pesan_error' => 'Metode pembayaran DANA diblokir oleh sistem.',
                ])->save();

                return [
                    'http_status' => 422,
                    'code' => 'PAYMENT_METHOD_BLOCKED',
                    'message' => 'Pembayaran melalui DANA tidak diperbolehkan oleh sistem.',
                    'status_transaksi' => $transaksi->status_transaksi,
                ];
            }

            $isPaidSuccess = self::isMidtransSuccessStatus($transactionStatus, $fraudStatus);

            if ($isPaidSuccess) {
                $grossAmount = (int) round((float) $grossAmountRaw);

                // Deteksi Amount / Currency Mismatch
                if ($currency !== 'IDR' || $grossAmount !== (int) $pembayaran->jumlah_dibayar) {
                    PengecualianPembayaran::query()->create([
                        'id_pembayaran' => $pembayaran->id_pembayaran,
                        'id_transaksi' => $transaksi->id_transaksi,
                        'jenis_masalah' => 'selisih_nominal',
                        'status_penanganan' => 'terbuka',
                        'catatan' => "Selisih nominal/mata uang webhook Midtrans: diterima {$currency} {$grossAmount}, seharusnya IDR {$pembayaran->jumlah_dibayar}.",
                    ]);

                    $webhookLog->forceFill([
                        'status_proses' => 'diproses',
                        'pesan_error' => 'Selisih nominal/mata uang; dicatat ke pengecualian_pembayaran.',
                    ])->save();

                    return [
                        'http_status' => 200,
                        'code' => 'AMOUNT_MISMATCH',
                        'message' => 'Selisih nominal terdeteksi dan dicatat untuk verifikasi Finance.',
                        'status_transaksi' => $transaksi->status_transaksi,
                    ];
                }

                // Deteksi Late Payment (transaksi sudah tidak menunggu_pembayaran atau hold 15 mnt sudah lewat)
                $isHoldExpired = $transaksi->batas_waktu_bayar !== null && $transaksi->batas_waktu_bayar->lte(now(AvailabilityService::OPERATIONAL_TZ));
                if ($transaksi->status_transaksi !== 'menunggu_pembayaran' || $isHoldExpired) {
                    if ($transaksi->status_transaksi === 'menunggu_pembayaran' && $isHoldExpired) {
                        $transaksi->forceFill(['status_transaksi' => 'kedaluwarsa'])->save();
                        TahanPoin::query()
                            ->where('id_transaksi', $transaksi->id_transaksi)
                            ->where('status_tahan', 'ditahan')
                            ->update(['status_tahan' => 'dilepas']);
                    }

                    $pembayaran->forceFill([
                        'status_pembayaran' => 'lunas',
                        'waktu_bayar' => now(AvailabilityService::OPERATIONAL_TZ),
                        'metode_pembayaran' => $paymentType,
                        'referensi_penyedia' => $transactionId !== '' ? $transactionId : $pembayaran->referensi_penyedia,
                    ])->save();

                    PengecualianPembayaran::query()->create([
                        'id_pembayaran' => $pembayaran->id_pembayaran,
                        'id_transaksi' => $transaksi->id_transaksi,
                        'jenis_masalah' => 'bayar_terlambat',
                        'status_penanganan' => 'terbuka',
                        'catatan' => "Pembayaran settlement diterima setelah batas hold 15 menit berakhir (status transaksi: {$transaksi->status_transaksi}).",
                    ]);

                    $webhookLog->forceFill([
                        'status_proses' => 'diproses',
                        'pesan_error' => 'Late payment; dicatat ke pengecualian_pembayaran.',
                    ])->save();

                    return [
                        'http_status' => 200,
                        'code' => 'LATE_PAYMENT',
                        'message' => 'Pembayaran diterima terlambat setelah hold berakhir dan masuk antrean pengecualian Finance.',
                        'status_transaksi' => $transaksi->status_transaksi,
                    ];
                }

                // Konfirmasi Booking Normal -> status_transaksi = 'terkonfirmasi'
                $invoiceNumber = $transaksi->nomor_invoice ?: $this->generateUniqueInvoiceNumber();

                $pembayaran->forceFill([
                    'status_pembayaran' => 'lunas',
                    'waktu_bayar' => now(AvailabilityService::OPERATIONAL_TZ),
                    'metode_pembayaran' => $paymentType,
                    'referensi_penyedia' => $transactionId !== '' ? $transactionId : $pembayaran->referensi_penyedia,
                ])->save();

                $snapshot = is_array($transaksi->snapshot_harga) ? $transaksi->snapshot_harga : [];
                $snapshot['midtrans_status'] = $transactionStatus;
                if ($fraudStatus !== '') {
                    $snapshot['midtrans_fraud_status'] = $fraudStatus;
                }

                $tz = AvailabilityService::OPERATIONAL_TZ;
                $nowWib = now($tz);
                $waktuMulaiWib = $transaksi->waktu_mulai?->copy()->timezone($tz);
                $waktuSelesaiWib = $transaksi->waktu_selesai?->copy()->timezone($tz);
                $shouldDirectCheckin = (bool) ($snapshot['direct_checkin_on_pay'] ?? false)
                    && (int) $transaksi->subtotal_ruangan > 0
                    && $waktuMulaiWib !== null
                    && $waktuSelesaiWib !== null
                    && $waktuMulaiWib->isSameDay($nowWib)
                    && $nowWib->greaterThanOrEqualTo($waktuMulaiWib)
                    && $nowWib->lessThan($waktuSelesaiWib);
                $finalTxStatus = $shouldDirectCheckin ? 'checkin' : 'terkonfirmasi';

                $transaksi->forceFill([
                    'status_transaksi' => $finalTxStatus,
                    'nomor_invoice' => $invoiceNumber,
                    'batas_waktu_bayar' => null,
                    'snapshot_harga' => $snapshot,
                ])->save();

                if ($shouldDirectCheckin) {
                    CheckInOut::query()->firstOrCreate(
                        ['id_transaksi' => $transaksi->id_transaksi],
                        [
                            'waktu_check_in' => now(AvailabilityService::OPERATIONAL_TZ),
                            'waktu_check_out' => null,
                            'id_kasir_check_in' => $transaksi->id_kasir_pencatat ?? $transaksi->id_pelanggan,
                            'id_kasir_check_out' => null,
                        ]
                    );
                }

                // Jika pesanan menu F&B atau walk-in dengan add-on menu, ubah status penyajian menunggu -> diproses
                if ($this->customerContext->isMenuOnly($transaksi) || $transaksi->sumber_transaksi === 'walkin') {
                    DetailTransaksiMenu::query()
                        ->where('id_transaksi', $transaksi->id_transaksi)
                        ->where('status_penyajian', 'menunggu')
                        ->update(['status_penyajian' => 'diproses']);
                }

                // Konsumsi tahan_poin jika pelanggan menukar poin
                $tahanPoin = TahanPoin::query()
                    ->where('id_transaksi', $transaksi->id_transaksi)
                    ->where('status_tahan', 'ditahan')
                    ->lockForUpdate()
                    ->first();

                if ($tahanPoin !== null) {
                    $poinRecord = Poin::query()
                        ->where('id_poin', $tahanPoin->id_poin)
                        ->lockForUpdate()
                        ->first();

                    $tahanPoin->forceFill(['status_tahan' => 'terpakai'])->save();

                    if ($poinRecord !== null) {
                        $deduct = min((int) $poinRecord->total_poin, (int) $tahanPoin->jumlah_poin);
                        if ($deduct > 0) {
                            $poinRecord->decrement('total_poin', $deduct);
                        }

                        MutasiPoin::query()->firstOrCreate(
                            ['kunci_kejadian' => "TUKAR-{$transaksi->id_transaksi}"],
                            [
                                'id_poin' => $poinRecord->id_poin,
                                'id_transaksi' => $transaksi->id_transaksi,
                                'perubahan_poin' => -1 * (int) $tahanPoin->jumlah_poin,
                                'jenis_mutasi' => 'tukar',
                                'versi_aturan' => (int) ($transaksi->snapshot_harga['poin']['versi_aturan'] ?? 1),
                                'keterangan' => "Penukaran poin untuk transaksi {$transaksi->kode_transaksi}",
                                'id_pelaku' => $transaksi->id_pelanggan,
                                'waktu_kejadian' => now(AvailabilityService::OPERATIONAL_TZ),
                            ]
                        );
                    }
                }

                // Tambahkan perolehan poin loyalitas HANYA jika status pembayaran Midtrans benar-benar berhasil (settlement / capture+accept)
                $earnedPoints = 0;
                $transaksi->loadMissing(['ruangan', 'pelanggan']);
                if (
                    $isPaidSuccess
                    && strtolower((string) $pembayaran->penyedia_pembayaran) === 'midtrans'
                    && $transaksi->pelanggan !== null
                    && ! $transaksi->pelanggan->isWalkinSystemAccount()
                ) {
                    $earnedPoints = $this->customerContext->awardPointsForTransaction(
                        $transaksi,
                        $transaksi->pelanggan,
                        null,
                        $transactionStatus,
                        $fraudStatus
                    );
                }

                RiwayatStatusTransaksi::query()->create([
                    'id_transaksi' => $transaksi->id_transaksi,
                    'status_sebelumnya' => 'menunggu_pembayaran',
                    'status_sesudahnya' => $finalTxStatus,
                    'id_pelaku' => $transaksi->id_kasir_pencatat ?? $transaksi->id_pelanggan,
                    'alasan' => "Pembayaran lunas via {$paymentType} ({$orderId})",
                    'waktu_kejadian' => now(AvailabilityService::OPERATIONAL_TZ),
                ]);

                $webhookLog->forceFill(['status_proses' => 'diproses'])->save();

                $confirmedId = (int) $transaksi->id_transaksi;
                DB::afterCommit(function () use ($confirmedId): void {
                    $this->sendConfirmationEmailSafely($confirmedId);
                });

                $pointSuffix = $earnedPoints > 0 ? " Anda memperoleh +{$earnedPoints} Poin!" : '';

                return [
                    'http_status' => 200,
                    'code' => 'CONFIRMED',
                    'message' => "Pembayaran terverifikasi. Booking Anda telah terkonfirmasi!{$pointSuffix}",
                    'status_transaksi' => $finalTxStatus,
                    'nomor_invoice' => $invoiceNumber,
                    'poin_didapatkan' => $earnedPoints,
                ];
            }

            // Status gagal / kedaluwarsa / dibatalkan dari Midtrans
            if (in_array($transactionStatus, ['expire', 'cancel', 'deny'], true)) {
                $targetPayStatus = match ($transactionStatus) {
                    'expire' => 'kedaluwarsa',
                    'cancel' => 'dibatalkan',
                    default => 'gagal',
                };
                $targetTxStatus = $transactionStatus === 'expire' ? 'kedaluwarsa' : 'dibatalkan';

                $pembayaran->forceFill([
                    'status_pembayaran' => $targetPayStatus,
                    'metode_pembayaran' => $paymentType,
                    'referensi_penyedia' => $transactionId !== '' ? $transactionId : $pembayaran->referensi_penyedia,
                ])->save();

                if ($transaksi->status_transaksi === 'menunggu_pembayaran') {
                    $transaksi->forceFill(['status_transaksi' => $targetTxStatus])->save();

                    TahanPoin::query()
                        ->where('id_transaksi', $transaksi->id_transaksi)
                        ->where('status_tahan', 'ditahan')
                        ->update(['status_tahan' => 'dilepas']);

                    RiwayatStatusTransaksi::query()->create([
                        'id_transaksi' => $transaksi->id_transaksi,
                        'status_sebelumnya' => 'menunggu_pembayaran',
                        'status_sesudahnya' => $targetTxStatus,
                        'id_pelaku' => $transaksi->id_pelanggan,
                        'alasan' => "Pembayaran {$targetPayStatus} dari gateway ({$transactionStatus})",
                        'waktu_kejadian' => now(AvailabilityService::OPERATIONAL_TZ),
                    ]);
                }

                $webhookLog->forceFill(['status_proses' => 'diproses'])->save();

                return [
                    'http_status' => 200,
                    'code' => strtoupper($targetTxStatus),
                    'message' => "Pembayaran {$targetPayStatus}. Slot dan poin telah dilepas kembali.",
                    'status_transaksi' => $transaksi->status_transaksi,
                ];
            }

            // Status pending atau lainnya
            $webhookLog->forceFill(['status_proses' => 'diabaikan'])->save();

            return [
                'http_status' => 200,
                'code' => 'PENDING',
                'message' => 'Pembayaran masih menunggu penyelesaian.',
                'status_transaksi' => $transaksi->status_transaksi,
            ];
        });
    }

    public function sendConfirmationEmailSafely(int $transaksiId): void
    {
        try {
            $transaksi = Transaksi::query()
                ->with(['ruangan', 'pelanggan', 'detailKursi.kursi'])
                ->find($transaksiId);

            $recipient = $transaksi?->email_tamu ?? $transaksi?->pelanggan?->email;
            if ($transaksi === null || blank($recipient) || str_ends_with(strtolower($recipient), '.local')) {
                return;
            }

            Mail::to($recipient)->send(new BookingConfirmedMail($transaksi));
        } catch (Throwable $exception) {
            Log::error('Gagal mengirim email konfirmasi booking.', [
                'id_transaksi' => $transaksiId,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function generateUniqueInvoiceNumber(): string
    {
        return $this->orderNumberService->generateInvoiceNumber();
    }
}
