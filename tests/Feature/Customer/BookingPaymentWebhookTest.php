<?php

namespace Tests\Feature\Customer;

use App\Mail\BookingConfirmedMail;
use App\Mail\PointMutationMail;
use App\Models\KursiRuangan;
use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Poin;
use App\Models\Ruangan;
use App\Models\Transaksi;
use App\Services\CustomerContext;
use App\Services\MidtransPaymentService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BookingPaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_hold_15_minutes_becomes_confirmed_after_payment_with_invoice_points_email_receipt_and_history(): void
    {
        Mail::fake();
        $this->seed(DatabaseSeeder::class);

        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $otherCustomer = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();
        $shared = Ruangan::query()->where('slug', 'shared-spot')->firstOrFail();
        $seat = KursiRuangan::query()->where('id_ruangan', $shared->id_ruangan)->where('kode_kursi', 'A1')->firstOrFail();

        $dateYmd = Carbon::now('Asia/Jakarta')->addDay()->toDateString();

        // 1. Buat booking -> masuk hold 15 menit (menunggu_pembayaran)
        $res = $this->actingAs($pelanggan)
            ->postJson(route('customer.spaces.store', 'shared-spot'), [
                'date' => $dateYmd,
                'start_hour' => 10,
                'duration' => 2, // Rp100.000
                'participants' => 1,
                'seat_ids' => [$seat->id_kursi],
                'poin_digunakan' => 100, // Diskon Rp10.000 -> total Rp90.000
                'agree_snk' => true,
            ]);

        $res->assertStatus(201);
        $transaksi = Transaksi::query()->findOrFail($res->json('data.id_transaksi'));

        $this->assertSame('menunggu_pembayaran', $transaksi->status_transaksi);
        $this->assertNotNull($transaksi->batas_waktu_bayar);
        $this->assertNull($transaksi->nomor_invoice);

        // Poin masih 320 (belum dipotong sebelum lunas, hanya ditahan di tahan_poin)
        $poin = Poin::query()->where('id_pengguna', $pelanggan->id_pengguna)->firstOrFail();
        $this->assertSame(320, (int) $poin->total_poin);
        $this->assertDatabaseHas('tahan_poin', [
            'id_transaksi' => $transaksi->id_transaksi,
            'jumlah_poin' => 100,
            'status_tahan' => 'ditahan',
        ]);

        // Riwayat pesanan menampilkan transaksi hold nyata
        $this->actingAs($pelanggan)
            ->get(route('customer.orders'))
            ->assertStatus(200)
            ->assertSee($transaksi->kode_transaksi)
            ->assertSee('Menunggu Bayar');

        // Anti-IDOR: pelanggan lain dilarang akses halaman bayar & struk
        $this->flushSession()->actingAs($otherCustomer)
            ->get(route('customer.bookings.pay', $transaksi))
            ->assertStatus(403);
        $this->flushSession()->actingAs($otherCustomer)
            ->get(route('customer.bookings.receipt', $transaksi))
            ->assertStatus(403);

        // 2. Pemilik buka halaman bayar & bayar via Simulator SHA-512 (settlement)
        $this->flushSession()->actingAs($pelanggan)
            ->get(route('customer.bookings.pay', $transaksi))
            ->assertStatus(200)
            ->assertSee($transaksi->kode_transaksi)
            ->assertSee('Sisa Waktu Hold 15 Menit');

        $this->actingAs($pelanggan)
            ->post(route('customer.bookings.simulate', $transaksi), [
                'scenario' => 'settlement',
                'payment_type' => 'qris',
            ])
            ->assertRedirect(route('customer.bookings.receipt', $transaksi))
            ->assertSessionMissing('auto_print_receipt')
            ->assertSessionHas('success');

        // 3. Verifikasi transaksi menjadi terkonfirmasi + invoice + poin terpakai + email terkirim
        $transaksi->refresh();
        $poin->refresh();

        $this->assertSame('terkonfirmasi', $transaksi->status_transaksi);
        $this->assertNotNull($transaksi->nomor_invoice);
        $this->assertNull($transaksi->batas_waktu_bayar);
        // 320 awal - 100 ditukar + 9 didapat (Rp90.000 / Rp10.000) = 229
        $this->assertSame(9, (int) $transaksi->poin_didapatkan);
        $this->assertSame(229, (int) $poin->total_poin);

        $this->assertDatabaseHas('pembayaran', [
            'id_transaksi' => $transaksi->id_transaksi,
            'status_pembayaran' => 'lunas',
            'metode_pembayaran' => 'qris',
        ]);
        $this->assertDatabaseHas('tahan_poin', [
            'id_transaksi' => $transaksi->id_transaksi,
            'status_tahan' => 'terpakai',
        ]);
        $this->assertDatabaseHas('mutasi_poin', [
            'id_transaksi' => $transaksi->id_transaksi,
            'perubahan_poin' => -100,
            'jenis_mutasi' => 'tukar',
        ]);
        $this->assertDatabaseHas('mutasi_poin', [
            'id_transaksi' => $transaksi->id_transaksi,
            'perubahan_poin' => 9,
            'jenis_mutasi' => 'dapat',
        ]);

        Mail::assertSent(BookingConfirmedMail::class, fn (BookingConfirmedMail $m): bool => $m->hasTo($pelanggan->email));

        // 4. Struk Booking (tanpa QR/barcode, tanpa Cetak PDF, unduh PNG; alert struk hanya tampil 1x setelah bayar)
        $this->actingAs($pelanggan)
            ->get(route('customer.bookings.receipt', $transaksi))
            ->assertStatus(200)
            ->assertSee('Struk Booking')
            ->assertSee('Kode Booking')
            ->assertSee('Struk berhasil dicetak')
            ->assertSee('Unduh Struk')
            ->assertSee($transaksi->orderNumber())
            ->assertSee($transaksi->kode_transaksi)
            ->assertSee($transaksi->nomor_invoice)
            ->assertDontSee('Cetak Struk (PDF)')
            ->assertDontSee('eticket-qr')
            ->assertDontSee('Scan QR Check-in di Kasir')
            ->assertDontSee('Simpan PDF');

        $this->actingAs($pelanggan)
            ->get(route('customer.bookings.receipt', $transaksi))
            ->assertStatus(200)
            ->assertDontSee('Struk berhasil dicetak');

        $this->actingAs($pelanggan)
            ->get(route('customer.orders'))
            ->assertStatus(200)
            ->assertSee($transaksi->kode_transaksi)
            ->assertSee('Terkonfirmasi');
    }

    public function test_webhook_rejects_invalid_signature_guards_fraud_challenge_and_is_idempotent(): void
    {
        Mail::fake();
        $this->seed(DatabaseSeeder::class);

        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $dateYmd = Carbon::now('Asia/Jakarta')->addDays(2)->toDateString();

        $res = $this->actingAs($pelanggan)
            ->postJson(route('customer.spaces.store', 'chill-corner'), [
                'date' => $dateYmd,
                'start_hour' => 11,
                'duration' => 2, // Rp80.000
                'participants' => 2,
                'agree_snk' => true,
            ])->assertStatus(201);

        $transaksi = Transaksi::query()->findOrFail($res->json('data.id_transaksi'));
        $pembayaran = Pembayaran::query()->where('id_transaksi', $transaksi->id_transaksi)->firstOrFail();
        $midtrans = app(MidtransPaymentService::class);
        $gross = number_format((float) $pembayaran->jumlah_dibayar, 2, '.', '');

        // 1. Invalid signature -> 403
        $this->postJson('/api/v1/webhooks/midtrans', [
            'order_id' => $pembayaran->kode_order,
            'transaction_id' => 'TX-FAKE-1',
            'transaction_status' => 'settlement',
            'status_code' => '200',
            'gross_amount' => $gross,
            'signature_key' => 'invalid-signature',
        ])->assertStatus(403);

        $this->assertSame('menunggu_pembayaran', $transaksi->fresh()->status_transaksi);

        // 2. Capture dengan fraud_status = challenge -> tetap menunggu_pembayaran
        $challengeSig = $midtrans->generateSignature($pembayaran->kode_order, '200', $gross);
        $this->postJson('/api/v1/webhooks/midtrans', [
            'order_id' => $pembayaran->kode_order,
            'transaction_id' => 'TX-CHALLENGE-1',
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
            'status_code' => '200',
            'gross_amount' => $gross,
            'payment_type' => 'credit_card',
            'currency' => 'IDR',
            'signature_key' => $challengeSig,
        ])->assertStatus(200)
            ->assertJsonPath('data.code', 'FRAUD_CHALLENGE');

        $this->assertSame('menunggu_pembayaran', $transaksi->fresh()->status_transaksi);
        Mail::assertNothingSent();

        // 3. Valid settlement -> terkonfirmasi
        $settlementPayload = [
            'order_id' => $pembayaran->kode_order,
            'transaction_id' => 'TX-VALID-1',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'status_code' => '200',
            'gross_amount' => $gross,
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'signature_key' => $midtrans->generateSignature($pembayaran->kode_order, '200', $gross),
        ];

        $this->postJson('/api/v1/webhooks/midtrans', $settlementPayload)
            ->assertStatus(200)
            ->assertJsonPath('data.code', 'CONFIRMED');

        $this->assertSame('terkonfirmasi', $transaksi->fresh()->status_transaksi);
        Mail::assertSent(BookingConfirmedMail::class, 1);
        Mail::assertSent(PointMutationMail::class, 1);
        Mail::assertSentCount(2);

        // 4. Replay settlement identik -> idempoten (tidak kirim email dobel)
        $this->postJson('/api/v1/webhooks/midtrans', $settlementPayload)
            ->assertStatus(200)
            ->assertJsonPath('data.code', 'IDEMPOTENT_REPLAY');

        Mail::assertSent(BookingConfirmedMail::class, 1);
        Mail::assertSent(PointMutationMail::class, 1);
        Mail::assertSentCount(2);

        // 5. State guard: webhook expire datang setelah lunas tidak boleh downgrade status
        $this->postJson('/api/v1/webhooks/midtrans', [
            'order_id' => $pembayaran->kode_order,
            'transaction_id' => 'TX-LATE-EXPIRE',
            'transaction_status' => 'expire',
            'status_code' => '202',
            'gross_amount' => $gross,
            'currency' => 'IDR',
            'signature_key' => $midtrans->generateSignature($pembayaran->kode_order, '202', $gross),
        ])->assertStatus(200)
            ->assertJsonPath('data.code', 'ALREADY_FINAL');

        $this->assertSame('terkonfirmasi', $transaksi->fresh()->status_transaksi);
        $this->assertSame('lunas', $pembayaran->fresh()->status_pembayaran);
    }

    public function test_late_payment_and_amount_mismatch_are_recorded_as_payment_exceptions_without_confirming(): void
    {
        Mail::fake();
        $this->seed(DatabaseSeeder::class);

        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $dateYmd = Carbon::now('Asia/Jakarta')->addDays(3)->toDateString();
        $midtrans = app(MidtransPaymentService::class);

        // Kasus 1: Amount Mismatch
        $res1 = $this->actingAs($pelanggan)
            ->postJson(route('customer.spaces.store', 'chill-corner'), [
                'date' => $dateYmd,
                'start_hour' => 9,
                'duration' => 1, // Rp40.000
                'participants' => 2,
                'agree_snk' => true,
            ])->assertStatus(201);

        $tx1 = Transaksi::query()->findOrFail($res1->json('data.id_transaksi'));
        $pay1 = Pembayaran::query()->where('id_transaksi', $tx1->id_transaksi)->firstOrFail();
        $wrongAmount = '10000.00';

        $this->postJson('/api/v1/webhooks/midtrans', [
            'order_id' => $pay1->kode_order,
            'transaction_id' => 'TX-MISMATCH-1',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'status_code' => '200',
            'gross_amount' => $wrongAmount,
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'signature_key' => $midtrans->generateSignature($pay1->kode_order, '200', $wrongAmount),
        ])->assertStatus(200)
            ->assertJsonPath('data.code', 'AMOUNT_MISMATCH');

        $this->assertSame('menunggu_pembayaran', $tx1->fresh()->status_transaksi);
        $this->assertDatabaseHas('pengecualian_pembayaran', [
            'id_transaksi' => $tx1->id_transaksi,
            'jenis_masalah' => 'selisih_nominal',
            'status_penanganan' => 'terbuka',
        ]);

        // Kasus 2: Late Payment (> 15 menit setelah hold berakhir)
        $this->travel(16)->minutes();

        $correctAmount = number_format((float) $pay1->jumlah_dibayar, 2, '.', '');
        $this->postJson('/api/v1/webhooks/midtrans', [
            'order_id' => $pay1->kode_order,
            'transaction_id' => 'TX-LATE-1',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'status_code' => '200',
            'gross_amount' => $correctAmount,
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'signature_key' => $midtrans->generateSignature($pay1->kode_order, '200', $correctAmount),
        ])->assertStatus(200)
            ->assertJsonPath('data.code', 'LATE_PAYMENT');

        $this->assertSame('kedaluwarsa', $tx1->fresh()->status_transaksi);
        $this->assertDatabaseHas('pengecualian_pembayaran', [
            'id_transaksi' => $tx1->id_transaksi,
            'jenis_masalah' => 'bayar_terlambat',
            'status_penanganan' => 'terbuka',
        ]);
        Mail::assertNothingSent();
    }

    public function test_opening_pay_page_after_15_minutes_expires_hold_and_releases_points(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $dateYmd = Carbon::now('Asia/Jakarta')->addDays(2)->toDateString();

        $res = $this->actingAs($pelanggan)
            ->postJson(route('customer.spaces.store', 'chill-corner'), [
                'date' => $dateYmd,
                'start_hour' => 14,
                'duration' => 2,
                'participants' => 2,
                'poin_digunakan' => 50,
                'agree_snk' => true,
            ])->assertStatus(201);

        $transaksi = Transaksi::query()->findOrFail($res->json('data.id_transaksi'));

        $this->travel(16)->minutes();

        $this->actingAs($pelanggan)
            ->get(route('customer.bookings.pay', $transaksi))
            ->assertStatus(200)
            ->assertSee('Pesanan Kedaluwarsa');

        $this->assertSame('kedaluwarsa', $transaksi->fresh()->status_transaksi);
        $this->assertDatabaseHas('tahan_poin', [
            'id_transaksi' => $transaksi->id_transaksi,
            'status_tahan' => 'dilepas',
        ]);
    }

    public function test_customer_can_apply_and_release_points_on_payment_page_during_hold_and_earn_points_on_pay(): void
    {
        Mail::fake();
        $this->seed(DatabaseSeeder::class);

        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $dateYmd = Carbon::now('Asia/Jakarta')->addDays(2)->toDateString();

        // 1. Booking tanpa poin dulu (Rp80.000)
        $res = $this->actingAs($pelanggan)
            ->postJson(route('customer.spaces.store', 'chill-corner'), [
                'date' => $dateYmd,
                'start_hour' => 10,
                'duration' => 2,
                'participants' => 2,
                'agree_snk' => true,
            ])->assertStatus(201);

        $transaksi = Transaksi::query()->findOrFail($res->json('data.id_transaksi'));
        $this->assertSame(80000, (int) $transaksi->total_bayar);
        $this->assertSame(0, (int) $transaksi->poin_digunakan);

        // 2. Terapkan 100 poin di halaman pembayaran -> diskon Rp10.000 -> total Rp70.000
        $this->actingAs($pelanggan)
            ->post(route('customer.bookings.apply-points', $transaksi), [
                'poin_digunakan' => 100,
            ])
            ->assertRedirect(route('customer.bookings.pay', $transaksi))
            ->assertSessionHas('success');

        $transaksi->refresh();
        $this->assertSame(100, (int) $transaksi->poin_digunakan);
        $this->assertSame(10000, (int) $transaksi->nilai_diskon_poin);
        $this->assertSame(70000, (int) $transaksi->total_bayar);
        $this->assertDatabaseHas('pembayaran', [
            'id_transaksi' => $transaksi->id_transaksi,
            'jumlah_dibayar' => 70000,
        ]);
        $this->assertDatabaseHas('tahan_poin', [
            'id_transaksi' => $transaksi->id_transaksi,
            'jumlah_poin' => 100,
            'status_tahan' => 'ditahan',
        ]);

        // 3. Lepas poin (set ke 0) -> total kembali Rp80.000
        $this->actingAs($pelanggan)
            ->post(route('customer.bookings.apply-points', $transaksi), [
                'poin_digunakan' => 0,
            ])
            ->assertRedirect(route('customer.bookings.pay', $transaksi))
            ->assertSessionHas('success');

        $transaksi->refresh();
        $this->assertSame(80000, (int) $transaksi->total_bayar);
        $this->assertDatabaseHas('tahan_poin', [
            'id_transaksi' => $transaksi->id_transaksi,
            'status_tahan' => 'dilepas',
        ]);

        // 4. Terapkan lagi 100 poin lalu bayar via Simulator -> saldo 320 - 100 + 7 = 227
        $this->actingAs($pelanggan)
            ->post(route('customer.bookings.apply-points', $transaksi), [
                'poin_digunakan' => 100,
            ])->assertRedirect(route('customer.bookings.pay', $transaksi));

        $this->actingAs($pelanggan)
            ->post(route('customer.bookings.simulate', $transaksi), [
                'scenario' => 'settlement',
                'payment_type' => 'qris',
            ])
            ->assertRedirect(route('customer.bookings.receipt', $transaksi))
            ->assertSessionMissing('auto_print_receipt');

        $transaksi->refresh();
        $poin = Poin::query()->where('id_pengguna', $pelanggan->id_pengguna)->firstOrFail();
        $this->assertSame('terkonfirmasi', $transaksi->status_transaksi);
        $this->assertSame(7, (int) $transaksi->poin_didapatkan);
        $this->assertSame(227, (int) $poin->total_poin);
    }

    public function test_points_are_only_awarded_when_midtrans_payment_succeeds(): void
    {
        Mail::fake();
        $this->seed(DatabaseSeeder::class);

        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $poin = Poin::query()->where('id_pengguna', $pelanggan->id_pengguna)->firstOrFail();
        $initialPoints = (int) $poin->total_poin;
        $dateYmd = Carbon::now('Asia/Jakarta')->addDays(3)->toDateString();

        $res = $this->actingAs($pelanggan)
            ->postJson(route('customer.spaces.store', 'chill-corner'), [
                'date' => $dateYmd,
                'start_hour' => 12,
                'duration' => 2, // Rp80.000
                'participants' => 2,
                'agree_snk' => true,
            ])->assertStatus(201);

        $transaksi = Transaksi::query()->findOrFail($res->json('data.id_transaksi'));
        $pembayaran = Pembayaran::query()->where('id_transaksi', $transaksi->id_transaksi)->firstOrFail();
        $context = app(CustomerContext::class);
        $midtrans = app(MidtransPaymentService::class);
        $gross = number_format((float) $pembayaran->jumlah_dibayar, 2, '.', '');

        // 1. Sebelum bayar (menunggu_pembayaran): panggil awardPointsForTransaction langsung harus tetap 0
        $this->assertSame(0, $context->awardPointsForTransaction($transaksi, $pelanggan));
        $this->assertSame($initialPoints, (int) $poin->fresh()->total_poin);

        // 2. Webhook Midtrans fraud challenge -> tidak menambah poin
        $this->postJson('/api/v1/webhooks/midtrans', [
            'order_id' => $pembayaran->kode_order,
            'transaction_id' => 'TX-PNT-CHALLENGE',
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
            'status_code' => '200',
            'gross_amount' => $gross,
            'payment_type' => 'credit_card',
            'currency' => 'IDR',
            'signature_key' => $midtrans->generateSignature($pembayaran->kode_order, '200', $gross),
        ])->assertStatus(200);

        $this->assertSame(0, (int) $transaksi->fresh()->poin_didapatkan);
        $this->assertSame($initialPoints, (int) $poin->fresh()->total_poin);

        // 3. Walau dipaksa status transaksi terkonfirmasi tanpa webhook Midtrans berhasil -> tidak boleh dapat poin
        $transaksi->forceFill(['status_transaksi' => 'terkonfirmasi'])->save();
        $pembayaran->forceFill(['status_pembayaran' => 'lunas'])->save();
        $this->assertSame(0, $context->awardPointsForTransaction($transaksi->fresh(), $pelanggan, null, 'pending', null));
        $this->assertSame($initialPoints, (int) $poin->fresh()->total_poin);

        // Kembalikan ke menunggu_pembayaran lalu kirim webhook Midtrans capture+accept -> poin baru ditambahkan
        $transaksi->forceFill(['status_transaksi' => 'menunggu_pembayaran'])->save();
        $pembayaran->forceFill(['status_pembayaran' => 'menunggu'])->save();

        $this->postJson('/api/v1/webhooks/midtrans', [
            'order_id' => $pembayaran->kode_order,
            'transaction_id' => 'TX-PNT-CAPTURE-OK',
            'transaction_status' => 'capture',
            'fraud_status' => 'accept',
            'status_code' => '200',
            'gross_amount' => $gross,
            'payment_type' => 'credit_card',
            'currency' => 'IDR',
            'signature_key' => $midtrans->generateSignature($pembayaran->kode_order, '200', $gross),
        ])->assertStatus(200)
            ->assertJsonPath('data.code', 'CONFIRMED');

        $this->assertSame(8, (int) $transaksi->fresh()->poin_didapatkan);
        $this->assertSame($initialPoints + 8, (int) $poin->fresh()->total_poin);
    }

    public function test_dana_payment_is_blocked_in_midtrans_snap_webhook_and_order_endpoints(): void
    {
        Mail::fake();
        $this->seed(DatabaseSeeder::class);

        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $kasir = Pengguna::query()->where('email', 'kasir@pangrangoweb.id')->firstOrFail();
        $menu = Menu::query()->where('status_tersedia', true)->where('status_persetujuan', 'disetujui')->firstOrFail();
        $dateYmd = Carbon::now('Asia/Jakarta')->addDays(4)->toDateString();

        $res = $this->actingAs($pelanggan)
            ->postJson(route('customer.spaces.store', 'chill-corner'), [
                'date' => $dateYmd,
                'start_hour' => 13,
                'duration' => 1,
                'participants' => 2,
                'agree_snk' => true,
            ])->assertStatus(201);

        $transaksi = Transaksi::query()->findOrFail($res->json('data.id_transaksi'));
        $pembayaran = Pembayaran::query()->where('id_transaksi', $transaksi->id_transaksi)->firstOrFail();

        // 1. Midtrans Snap request hanya mengirim enabled_payments tanpa 'dana'
        config()->set('services.midtrans.server_key', 'SB-Mid-server-TESTKEY');
        config()->set('services.midtrans.client_key', 'SB-Mid-client-TESTKEY');
        config()->set('services.midtrans.is_production', false);

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-no-dana',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-no-dana',
            ], 201),
        ]);

        $midtrans = app(MidtransPaymentService::class);
        $snap = $midtrans->ensureSnapToken($pembayaran, $transaksi);
        $this->assertSame('snap-token-no-dana', $snap['token_snap']);

        Http::assertSent(function (HttpClientRequest $request): bool {
            $enabled = $request['enabled_payments'] ?? [];

            return is_array($enabled)
                && count($enabled) > 0
                && ! in_array('dana', $enabled, true);
        });

        // 2. Webhook Midtrans dengan payment_type=dana atau acquirer=dana ditolak 422 tanpa konfirmasi / poin
        $gross = number_format((float) $pembayaran->jumlah_dibayar, 2, '.', '');
        $sig = $midtrans->generateSignature($pembayaran->kode_order, '200', $gross);

        $this->postJson('/api/v1/webhooks/midtrans', [
            'order_id' => $pembayaran->kode_order,
            'transaction_id' => 'TX-DANA-1',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'status_code' => '200',
            'gross_amount' => $gross,
            'payment_type' => 'dana',
            'currency' => 'IDR',
            'signature_key' => $sig,
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'PAYMENT_METHOD_BLOCKED');

        $this->postJson('/api/v1/webhooks/midtrans', [
            'order_id' => $pembayaran->kode_order,
            'transaction_id' => 'TX-DANA-2',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'status_code' => '200',
            'gross_amount' => $gross,
            'payment_type' => 'qris',
            'acquirer' => 'dana',
            'currency' => 'IDR',
            'signature_key' => $sig,
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'PAYMENT_METHOD_BLOCKED');

        $this->assertSame('menunggu_pembayaran', $transaksi->fresh()->status_transaksi);
        $this->assertSame(0, (int) $transaksi->fresh()->poin_didapatkan);
        Mail::assertNothingSent();

        // 3. Simulator, Order Menu pelanggan, dan Kasir POS menolak metode DANA
        $this->actingAs($pelanggan)
            ->postJson(route('customer.bookings.simulate', $transaksi), [
                'scenario' => 'settlement',
                'payment_type' => 'dana',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('payment_type');

        $this->actingAs($pelanggan)
            ->postJson(route('customer.menu.store'), [
                'service_type' => 'cafe',
                'location' => 'Area Cafe Indoor',
                'seat' => 'M1',
                'payment_method' => 'dana',
                'items' => [['id' => 'menu-'.$menu->id_menu, 'qty' => 1]],
            ])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);

        $this->actingAs($kasir)
            ->postJson(route('kasir.menu.store'), [
                'items' => [['id' => 'menu-'.$menu->id_menu, 'qty' => 1]],
                'service_type' => 'takeaway',
                'payment_method' => 'dana',
            ])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);
    }

    public function test_completed_payment_redirects_straight_to_auto_print_receipt_without_view_receipt_choice(): void
    {
        Mail::fake();
        $this->seed(DatabaseSeeder::class);

        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $kasir = Pengguna::query()->where('email', 'kasir@pangrangoweb.id')->firstOrFail();
        $menu = Menu::query()->where('status_tersedia', true)->where('status_persetujuan', 'disetujui')->firstOrFail();
        $dateYmd = Carbon::now('Asia/Jakarta')->addDays(5)->toDateString();

        $res = $this->actingAs($pelanggan)
            ->postJson(route('customer.spaces.store', 'chill-corner'), [
                'date' => $dateYmd,
                'start_hour' => 15,
                'duration' => 1,
                'participants' => 2,
                'agree_snk' => true,
            ])->assertStatus(201);

        $transaksi = Transaksi::query()->findOrFail($res->json('data.id_transaksi'));

        // Halaman bayar tidak memiliki tombol pilihan "Lihat Struk"
        $this->actingAs($pelanggan)
            ->get(route('customer.bookings.pay', $transaksi))
            ->assertOk()
            ->assertDontSee('Lihat Struk Booking')
            ->assertDontSee('Lihat Struk Pesanan');

        // Setelah bayar via simulate -> langsung diarahkan ke halaman struk pelanggan TANPA autoprint
        $expectedReceiptUrl = route('customer.bookings.receipt', $transaksi);
        $this->actingAs($pelanggan)
            ->post(route('customer.bookings.simulate', $transaksi), [
                'scenario' => 'settlement',
                'payment_type' => 'qris',
            ])
            ->assertRedirect($expectedReceiptUrl)
            ->assertSessionMissing('auto_print_receipt');

        // Halaman struk pelanggan (meski dibuka dengan ?autoprint=1) TIDAK boleh memuat skrip cetak otomatis saat load
        // (tombol manual "Cetak Struk" dari upstream tetap diizinkan)
        $this->actingAs($pelanggan)
            ->get($expectedReceiptUrl)
            ->assertOk()
            ->assertDontSee('data-auto-print-receipt="1"', false)
            ->assertDontSee("window.addEventListener('load'", false);

        $this->actingAs($pelanggan)
            ->get(route('customer.bookings.receipt', ['transaksi' => $transaksi, 'autoprint' => 1]))
            ->assertOk()
            ->assertDontSee('data-auto-print-receipt="1"', false)
            ->assertDontSee("window.addEventListener('load'", false);

        // Membuka kembali halaman bayar pada transaksi yang sudah lunas langsung redirect ke struk tanpa autoprint
        $this->actingAs($pelanggan)
            ->get(route('customer.bookings.pay', $transaksi))
            ->assertRedirect($expectedReceiptUrl);

        // Endpoint sync-status JSON mengembalikan receipt_url tanpa autoprint untuk pelanggan
        $this->actingAs($pelanggan)
            ->postJson(route('customer.bookings.sync-status', $transaksi))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'code' => 'ALREADY_FINAL',
                'receipt_url' => $expectedReceiptUrl,
                'auto_print' => false,
            ]);

        // Kasir POS WAJIB tetap mengembalikan receipt_url dengan autoprint=1 dan halaman struk kasir memuat window.print() otomatis
        $kasirRes = $this->actingAs($kasir)
            ->postJson(route('kasir.menu.store'), [
                'items' => [['id' => 'menu-'.$menu->id_menu, 'qty' => 1]],
                'service_type' => 'takeaway',
                'payment_method' => 'qris',
            ])
            ->assertStatus(201)
            ->assertJson(['ok' => true, 'auto_print' => true]);

        $kasirReceiptUrl = (string) $kasirRes->json('receipt_url');
        $this->assertStringContainsString('autoprint=1', $kasirReceiptUrl);

        $this->actingAs($kasir)
            ->get($kasirReceiptUrl)
            ->assertOk()
            ->assertSee('data-auto-print-receipt="1"', false)
            ->assertSee('window.print()', false);
    }

    public function test_simulator_is_blocked_in_production_even_when_server_key_is_blank(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pelanggan = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();
        $ruangan = Ruangan::query()->where('slug', 'private-space')->firstOrFail();

        $res = $this->actingAs($pelanggan)
            ->postJson(route('customer.spaces.store', $ruangan->id_ruangan), [
                'date' => now('Asia/Jakarta')->addDays(5)->format('Y-m-d'),
                'start_hour' => 11,
                'duration' => 1,
                'participants' => 1,
                'agree_snk' => true,
            ])->assertStatus(201);

        $transaksi = Transaksi::query()->findOrFail($res->json('data.id_transaksi'));

        config()->set('services.midtrans.server_key', '');
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $midtrans = app(MidtransPaymentService::class);
            $this->assertFalse($midtrans->isSimulatorMode());
            $this->assertSame('', $midtrans->activeServerKey());
            $this->assertFalse($midtrans->verifySignature([
                'order_id' => 'ORD-FAKE',
                'status_code' => '200',
                'gross_amount' => '100000.00',
                'signature_key' => 'fake',
            ]));

            $this->actingAs($pelanggan)
                ->withSession(['_token' => 'prod-test-token'])
                ->post(route('customer.bookings.simulate', $transaksi), [
                    '_token' => 'prod-test-token',
                    'scenario' => 'settlement',
                    'payment_type' => 'qris',
                ])
                ->assertStatus(403);

            $this->actingAs($pelanggan)
                ->get(route('customer.bookings.pay', $transaksi))
                ->assertOk()
                ->assertDontSee('Mode Sandbox Simulator');

            $this->assertSame('menunggu_pembayaran', $transaksi->fresh()->status_transaksi);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_sync_status_returns_already_final_for_paid_transaction_in_simulator_mode(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pelanggan = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();
        $ruangan = Ruangan::query()->where('slug', 'private-space')->firstOrFail();

        config()->set('services.midtrans.server_key', '');

        $res = $this->actingAs($pelanggan)
            ->postJson(route('customer.spaces.store', $ruangan->id_ruangan), [
                'date' => now('Asia/Jakarta')->addDays(6)->format('Y-m-d'),
                'start_hour' => 13,
                'duration' => 1,
                'participants' => 1,
                'agree_snk' => true,
            ])->assertStatus(201);

        $transaksi = Transaksi::query()->findOrFail($res->json('data.id_transaksi'));

        $this->actingAs($pelanggan)
            ->post(route('customer.bookings.simulate', $transaksi), [
                'scenario' => 'settlement',
                'payment_type' => 'qris',
            ])
            ->assertRedirect(route('customer.bookings.receipt', $transaksi));

        $this->actingAs($pelanggan)
            ->postJson(route('customer.bookings.sync-status', $transaksi))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'code' => 'ALREADY_FINAL',
            ]);
    }
}
