<?php

namespace Tests\Feature\Customer;

use App\Mail\BookingConfirmedMail;
use App\Mail\PointMutationMail;
use App\Models\KursiRuangan;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Poin;
use App\Models\Ruangan;
use App\Models\Transaksi;
use App\Services\MidtransPaymentService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertRedirect(route('customer.bookings.pay', $transaksi))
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

        // 4. Struk Booking (tanpa QR/barcode & simpan gambar PNG) & Riwayat Pesanan menampilkan status Terkonfirmasi
        $this->actingAs($pelanggan)
            ->get(route('customer.bookings.receipt', $transaksi))
            ->assertStatus(200)
            ->assertSee('Struk Booking')
            ->assertSee('Kode Booking')
            ->assertSee('Simpan Gambar Struk (PNG)')
            ->assertSee($transaksi->kode_transaksi)
            ->assertSee($transaksi->nomor_invoice)
            ->assertDontSee('eticket-qr')
            ->assertDontSee('Scan QR Check-in di Kasir')
            ->assertDontSee('Simpan PDF');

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
            ])->assertRedirect(route('customer.bookings.pay', $transaksi));

        $transaksi->refresh();
        $poin = Poin::query()->where('id_pengguna', $pelanggan->id_pengguna)->firstOrFail();
        $this->assertSame('terkonfirmasi', $transaksi->status_transaksi);
        $this->assertSame(7, (int) $transaksi->poin_didapatkan);
        $this->assertSame(227, (int) $poin->total_poin);
    }
}
