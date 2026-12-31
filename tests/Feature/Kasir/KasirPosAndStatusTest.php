<?php

namespace Tests\Feature\Kasir;

use App\Models\CheckInOut;
use App\Models\DetailTransaksiKursi;
use App\Models\DetailTransaksiMenu;
use App\Models\KursiRuangan;
use App\Models\LogAudit;
use App\Models\Menu;
use App\Models\MutasiPoin;
use App\Models\PaketMenu;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Poin;
use App\Models\RiwayatStatusTransaksi;
use App\Models\Ruangan;
use App\Models\Transaksi;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KasirPosAndStatusTest extends TestCase
{
    use RefreshDatabase;

    private function kasir(): Pengguna
    {
        return Pengguna::query()->where('email', 'kasir@pangrangoweb.id')->firstOrFail();
    }

    private function pelanggan(): Pengguna
    {
        return Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
    }

    public function test_non_kasir_roles_cannot_access_kasir_pos_and_status_endpoints(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pelanggan = $this->pelanggan();
        $admin = Pengguna::query()->where('email', 'admin@pangrangoweb.id')->firstOrFail();
        $ruangan = Ruangan::query()->where('slug', 'shared-spot')->firstOrFail();

        foreach ([$pelanggan, $admin] as $user) {
            $this->actingAs($user)->get(route('kasir.menu'))->assertStatus(403);
            $this->actingAs($user)->get(route('kasir.menu.checkout'))->assertStatus(403);
            $this->actingAs($user)->postJson(route('kasir.menu.store'), [])->assertStatus(403);
            $this->actingAs($user)->get(route('kasir.rooms'))->assertStatus(403);
            $this->actingAs($user)->getJson(route('kasir.rooms.availability', $ruangan))->assertStatus(403);
            $this->actingAs($user)->postJson(route('kasir.rooms.store'), [])->assertStatus(403);
            $this->actingAs($user)->getJson(route('kasir.members.search'))->assertStatus(403);
            $this->actingAs($user)->get(route('kasir.status'))->assertStatus(403);
        }
    }

    public function test_kasir_menu_catalog_draft_checkout_page_and_walkin_cash_order(): void
    {
        $this->seed(DatabaseSeeder::class);
        $kasir = $this->kasir();
        $menu = Menu::query()->where('status_tersedia', true)->where('status_persetujuan', 'disetujui')->firstOrFail();
        $paket = PaketMenu::query()->where('status_tersedia', true)->where('status_persetujuan', 'disetujui')->firstOrFail();

        // 1. Buka katalog menu kasir
        $this->actingAs($kasir)
            ->get(route('kasir.menu'))
            ->assertOk()
            ->assertSee('Transaksi Menu')
            ->assertSee('Lanjut ke Halaman Checkout');

        // 2. Akses halaman checkout saat keranjang kosong -> redirect kembali ke katalog
        $this->actingAs($kasir)
            ->get(route('kasir.menu.checkout'))
            ->assertRedirect(route('kasir.menu'));

        // 3. Simpan draft keranjang ke session
        $itemsPayload = [
            ['id' => 'menu-'.$menu->id_menu, 'qty' => 2],
            ['id' => 'paket-'.$paket->id_paket_menu, 'qty' => 1],
        ];

        $this->actingAs($kasir)
            ->postJson(route('kasir.menu.checkout.draft'), ['items' => $itemsPayload])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'redirect_url' => route('kasir.menu.checkout'),
                'items_count' => 2,
            ]);

        // 4. Halaman checkout tampil dengan item yang dipilih
        $this->actingAs($kasir)
            ->get(route('kasir.menu.checkout'))
            ->assertOk()
            ->assertSee('Checkout Pesanan Menu')
            ->assertSee($menu->nama_menu)
            ->assertSee($paket->nama_paket);

        $menuPrice = ($menu->harga_promo && $menu->harga_promo > 0 && $menu->harga_promo < $menu->harga)
            ? (int) $menu->harga_promo
            : (int) $menu->harga;
        $paketPrice = ($paket->harga_promo && $paket->harga_promo > 0 && $paket->harga_promo < $paket->harga)
            ? (int) $paket->harga_promo
            : (int) $paket->harga;
        $expectedSubtotal = ($menuPrice * 2) + $paketPrice;

        // 5. Uang tunai kurang -> 422
        $this->actingAs($kasir)
            ->postJson(route('kasir.menu.store'), [
                'items' => $itemsPayload,
                'service_type' => 'cafe',
                'nomor_meja' => 'M4',
                'nama_tamu' => 'Budi Santoso',
                'payment_method' => 'tunai',
                'uang_diterima' => '1.000',
            ])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);

        // 6. Checkout sukses dengan input nominal berformat titik (.)
        $cashPaid = $expectedSubtotal + 15000;
        $cashFormatted = number_format($cashPaid, 0, ',', '.');

        $response = $this->actingAs($kasir)
            ->postJson(route('kasir.menu.store'), [
                'items' => $itemsPayload,
                'service_type' => 'cafe',
                'nomor_meja' => 'M4',
                'nama_tamu' => 'Budi Santoso',
                'no_hp_tamu' => '081299998888',
                'payment_method' => 'tunai',
                'uang_diterima' => $cashFormatted,
                'catatan' => 'Less ice',
            ])
            ->assertStatus(201)
            ->assertJson([
                'ok' => true,
                'total_bayar' => $expectedSubtotal,
                'kembalian' => 15000,
                'poin_didapatkan' => 0,
            ]);

        $trxId = (int) $response->json('id_transaksi');
        $trx = Transaksi::query()->findOrFail($trxId);

        $this->assertSame('walkin', $trx->sumber_transaksi);
        $this->assertSame((int) $kasir->id_pengguna, (int) $trx->id_kasir_pencatat);
        $this->assertSame(0, (int) $trx->subtotal_ruangan);
        $this->assertSame($expectedSubtotal, (int) $trx->subtotal_menu);
        $this->assertSame('terkonfirmasi', $trx->status_transaksi);
        $this->assertSame('Budi Santoso', $trx->nama_tamu);
        $this->assertSame('Area Cafe · Meja M4', $trx->snapshot_harga['lokasi_antar'] ?? null);

        $this->assertSame(2, DetailTransaksiMenu::query()->where('id_transaksi', $trxId)->count());
        $this->assertTrue(
            Pembayaran::query()
                ->where('id_transaksi', $trxId)
                ->where('penyedia_pembayaran', 'offline')
                ->where('metode_pembayaran', 'tunai')
                ->where('status_pembayaran', 'lunas')
                ->where('jumlah_dibayar', $expectedSubtotal)
                ->exists()
        );
        $this->assertTrue(
            RiwayatStatusTransaksi::query()->where('id_transaksi', $trxId)->where('status_sesudahnya', 'terkonfirmasi')->exists()
        );
        $this->assertTrue(
            LogAudit::query()->where('aksi', 'kasir_create_menu_order')->where('id_target', $trxId)->exists()
        );

        // 7. Halaman struk transaksi dapat dibuka (tanpa Unduh Struk, alert struk tampil 1x setelah bayar lalu tidak muncul lagi saat dibuka ulang)
        $this->actingAs($kasir)
            ->get(route('kasir.receipt', $trx))
            ->assertOk()
            ->assertSee($trx->orderNumber())
            ->assertSee($trx->kode_transaksi)
            ->assertSee('Budi Santoso')
            ->assertSee('Less ice')
            ->assertSee('Kembalian')
            ->assertSee('Struk berhasil dicetak')
            ->assertDontSee('Unduh Struk')
            ->assertDontSee('Cetak Struk')
            ->assertDontSee('Buat Transaksi Baru')
            ->assertDontSee('+ Pesan Menu')
            ->assertDontSee('+ Pesan Ruangan');

        $this->actingAs($kasir)
            ->get(route('kasir.receipt', $trx))
            ->assertOk()
            ->assertDontSee('Struk berhasil dicetak');

        // 8. Halaman Perubahan Status Transaksi menampilkan kolom Nomor Pesanan & Waktu
        $this->actingAs($kasir)
            ->get(route('kasir.status'))
            ->assertOk()
            ->assertSee('Nomor Pesanan &amp; Waktu', false)
            ->assertDontSee('Kode &amp; Waktu', false)
            ->assertDontSee('Kode &amp; Jadwal', false);
    }

    public function test_kasir_menu_checkout_with_registered_member_redeems_and_earns_points(): void
    {
        $this->seed(DatabaseSeeder::class);
        $kasir = $this->kasir();
        $member = $this->pelanggan();
        $menu = Menu::query()->where('status_tersedia', true)->where('status_persetujuan', 'disetujui')->firstOrFail();

        $poin = Poin::query()->firstOrCreate(
            ['id_pengguna' => $member->id_pengguna],
            ['total_poin' => 0, 'poin_hutang' => 0]
        );
        $poin->update(['total_poin' => 200]);

        // Cari member via endpoint pencarian kasir
        $this->actingAs($kasir)
            ->getJson(route('kasir.members.search', ['q' => $member->email]))
            ->assertOk()
            ->assertJson(['ok' => true])
            ->assertJsonFragment(['id' => (int) $member->id_pengguna, 'available_points' => 200]);

        // Tamu walk-in tidak boleh tukar poin -> 422
        $this->actingAs($kasir)
            ->postJson(route('kasir.menu.store'), [
                'items' => [['id' => 'menu-'.$menu->id_menu, 'qty' => 2]],
                'service_type' => 'takeaway',
                'payment_method' => 'qris',
                'poin_digunakan' => 20,
            ])
            ->assertStatus(422);

        // Member menukar 20 poin (diskon Rp 2.000) dan membayar sisanya via QRIS
        $menuPrice = ($menu->harga_promo && $menu->harga_promo > 0 && $menu->harga_promo < $menu->harga)
            ? (int) $menu->harga_promo
            : (int) $menu->harga;
        $subtotal = $menuPrice * 2;
        $expectedTotal = $subtotal - 2000;

        $res = $this->actingAs($kasir)
            ->postJson(route('kasir.menu.store'), [
                'items' => [['id' => 'menu-'.$menu->id_menu, 'qty' => 2]],
                'service_type' => 'takeaway',
                'member_id' => $member->id_pengguna,
                'poin_digunakan' => 20,
                'payment_method' => 'qris',
            ])
            ->assertStatus(201)
            ->assertJson([
                'ok' => true,
                'total_bayar' => $expectedTotal,
            ]);

        $trxId = (int) $res->json('id_transaksi');
        $earned = (int) $res->json('poin_didapatkan');

        $this->assertGreaterThan(0, $earned);
        $this->assertSame(200 - 20 + $earned, (int) $poin->fresh()->total_poin);
        $this->assertTrue(MutasiPoin::query()->where('id_transaksi', $trxId)->where('jenis_mutasi', 'tukar')->where('perubahan_poin', -20)->exists());
        $this->assertTrue(MutasiPoin::query()->where('id_transaksi', $trxId)->where('jenis_mutasi', 'dapat')->where('perubahan_poin', $earned)->exists());
    }

    public function test_kasir_menu_checkout_rejects_malformed_or_non_scalar_inputs(): void
    {
        $this->seed(DatabaseSeeder::class);
        $kasir = $this->kasir();

        $this->actingAs($kasir)
            ->postJson(route('kasir.menu.store'), [
                'items' => [['id' => ['nested'], 'qty' => 'invalid']],
                'service_type' => ['bad'],
                'payment_method' => ['bad'],
                'nama_tamu' => ['bad'],
            ])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);
    }

    public function test_kasir_legacy_room_category_url_redirects_to_dedicated_rooms_page(): void
    {
        $this->seed(DatabaseSeeder::class);
        $kasir = $this->kasir();

        $this->actingAs($kasir)
            ->get(route('kasir.menu', ['kategori' => 'sewa-ruang']))
            ->assertRedirect(route('kasir.rooms'));

        $this->actingAs($kasir)
            ->get(route('kasir.rooms'))
            ->assertOk()
            ->assertSee('Transaksi Ruangan')
            ->assertSee('Shared Spot')
            ->assertSee('Private Space');
    }

    public function test_kasir_can_book_private_room_with_tiered_pricing_addons_and_cash_payment(): void
    {
        $this->seed(DatabaseSeeder::class);
        $kasir = $this->kasir();
        $private = Ruangan::query()->where('slug', 'private-space')->firstOrFail();
        $addonMenu = Menu::query()->where('status_tersedia', true)->where('status_persetujuan', 'disetujui')->firstOrFail();
        $tomorrowYmd = Carbon::now('Asia/Jakarta')->addDay()->toDateString();

        // Cek endpoint availability + server quote (4 jam -> sesi_4_jam)
        $availRes = $this->actingAs($kasir)
            ->getJson(route('kasir.rooms.availability', [
                'ruangan' => $private->id_ruangan,
                'date' => $tomorrowYmd,
                'start_hour' => 10,
                'duration' => 4,
                'participants' => 4,
            ]))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'quote' => [
                    'paket_tarif' => 'sesi_4_jam',
                ],
            ]);

        $roomSubtotal = (int) $availRes->json('quote.subtotal_ruangan');
        $addonPrice = ($addonMenu->harga_promo && $addonMenu->harga_promo > 0 && $addonMenu->harga_promo < $addonMenu->harga)
            ? (int) $addonMenu->harga_promo
            : (int) $addonMenu->harga;
        $expectedTotal = $roomSubtotal + ($addonPrice * 2);

        $storeRes = $this->actingAs($kasir)
            ->postJson(route('kasir.rooms.store'), [
                'ruangan_id' => $private->id_ruangan,
                'date' => $tomorrowYmd,
                'start_hour' => 10,
                'duration' => 4,
                'participants' => 4,
                'addons' => [
                    ['id_menu' => $addonMenu->id_menu, 'qty' => 2],
                ],
                'nama_tamu' => 'Tim Startup Bogor',
                'no_hp_tamu' => '081355556666',
                'payment_method' => 'tunai',
                'uang_diterima' => number_format($expectedTotal + 20000, 0, ',', '.'),
                'catatan' => 'Butuh proyektor',
            ])
            ->assertStatus(201)
            ->assertJson([
                'ok' => true,
                'status_transaksi' => 'terkonfirmasi',
                'total_bayar' => $expectedTotal,
                'kembalian' => 20000,
            ]);

        $trxId = (int) $storeRes->json('id_transaksi');
        $trx = Transaksi::query()->findOrFail($trxId);

        $this->assertSame('walkin', $trx->sumber_transaksi);
        $this->assertSame($roomSubtotal, (int) $trx->subtotal_ruangan);
        $this->assertSame($addonPrice * 2, (int) $trx->subtotal_menu);
        $this->assertSame(4, (int) $trx->jumlah_orang);
        $this->assertTrue(LogAudit::query()->where('aksi', 'kasir_create_room_order')->where('id_target', $trxId)->exists());

        $this->actingAs($kasir)
            ->get(route('kasir.receipt', $trx))
            ->assertOk()
            ->assertSee('Private Space')
            ->assertSee('Tim Startup Bogor')
            ->assertSee('Butuh proyektor');
    }

    public function test_kasir_can_book_shared_room_with_specific_seats_and_direct_checkin(): void
    {
        $this->seed(DatabaseSeeder::class);
        $kasir = $this->kasir();
        $shared = Ruangan::query()->where('slug', 'shared-spot')->firstOrFail();

        $seats = KursiRuangan::query()
            ->where('id_ruangan', $shared->id_ruangan)
            ->where('status_aktif', true)
            ->orderBy('kode_kursi')
            ->take(2)
            ->get();

        // Freeze waktu pagi hari jam 09:20 WIB agar slot jam 09:00 hari ini valid untuk walk-in + direct check-in
        Carbon::setTestNow(Carbon::create(2026, 12, 16, 9, 20, 0, 'Asia/Jakarta'));

        try {
            $todayYmd = Carbon::now('Asia/Jakarta')->toDateString();

            $res = $this->actingAs($kasir)
                ->postJson(route('kasir.rooms.store'), [
                    'ruangan_id' => $shared->id_ruangan,
                    'date' => $todayYmd,
                    'start_hour' => 9,
                    'duration' => 2,
                    'participants' => 2,
                    'seat_ids' => $seats->pluck('id_kursi')->all(),
                    'nama_tamu' => 'Raka Pratama',
                    'payment_method' => 'qris',
                    'direct_checkin' => true,
                ])
                ->assertStatus(201)
                ->assertJson([
                    'ok' => true,
                    'status_transaksi' => 'checkin',
                ]);

            $trxId = (int) $res->json('id_transaksi');
            $this->assertSame(2, DetailTransaksiKursi::query()->where('id_transaksi', $trxId)->count());
            $this->assertTrue(
                CheckInOut::query()
                    ->where('id_transaksi', $trxId)
                    ->where('id_kasir_check_in', $kasir->id_pengguna)
                    ->whereNotNull('waktu_check_in')
                    ->whereNull('waktu_check_out')
                    ->exists()
            );

            $this->actingAs($kasir)
                ->get(route('kasir.receipt', $trxId))
                ->assertOk()
                ->assertSee($seats[0]->kode_kursi)
                ->assertSee($seats[1]->kode_kursi);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_kasir_room_booking_prevents_double_booking_for_private_and_shared_seats(): void
    {
        $this->seed(DatabaseSeeder::class);
        $kasir = $this->kasir();
        $private = Ruangan::query()->where('slug', 'private-space')->firstOrFail();
        $shared = Ruangan::query()->where('slug', 'shared-spot')->firstOrFail();
        $seats = KursiRuangan::query()
            ->where('id_ruangan', $shared->id_ruangan)
            ->where('status_aktif', true)
            ->orderBy('kode_kursi')
            ->take(2)
            ->get();

        $tomorrowYmd = Carbon::now('Asia/Jakarta')->addDay()->toDateString();

        // Private room booking 10:00-12:00 berhasil
        $this->actingAs($kasir)
            ->postJson(route('kasir.rooms.store'), [
                'ruangan_id' => $private->id_ruangan,
                'date' => $tomorrowYmd,
                'start_hour' => 10,
                'duration' => 2,
                'participants' => 2,
                'payment_method' => 'qris',
            ])
            ->assertStatus(201);

        // Private room bentrok 11:00-13:00 -> 409 Conflict
        $this->actingAs($kasir)
            ->postJson(route('kasir.rooms.store'), [
                'ruangan_id' => $private->id_ruangan,
                'date' => $tomorrowYmd,
                'start_hour' => 11,
                'duration' => 2,
                'participants' => 2,
                'payment_method' => 'qris',
            ])
            ->assertStatus(409)
            ->assertJson(['ok' => false]);

        // Shared kursi pertama 13:00-15:00 berhasil
        $this->actingAs($kasir)
            ->postJson(route('kasir.rooms.store'), [
                'ruangan_id' => $shared->id_ruangan,
                'date' => $tomorrowYmd,
                'start_hour' => 13,
                'duration' => 2,
                'participants' => 1,
                'seat_ids' => [$seats[0]->id_kursi],
                'payment_method' => 'qris',
            ])
            ->assertStatus(201);

        // Shared kursi sama bentrok 14:00-16:00 -> 409 Conflict
        $this->actingAs($kasir)
            ->postJson(route('kasir.rooms.store'), [
                'ruangan_id' => $shared->id_ruangan,
                'date' => $tomorrowYmd,
                'start_hour' => 14,
                'duration' => 2,
                'participants' => 1,
                'seat_ids' => [$seats[0]->id_kursi],
                'payment_method' => 'qris',
            ])
            ->assertStatus(409);

        // Shared kursi BERBEDA di jam sama -> 201 berhasil!
        $this->actingAs($kasir)
            ->postJson(route('kasir.rooms.store'), [
                'ruangan_id' => $shared->id_ruangan,
                'date' => $tomorrowYmd,
                'start_hour' => 14,
                'duration' => 2,
                'participants' => 1,
                'seat_ids' => [$seats[1]->id_kursi],
                'payment_method' => 'qris',
            ])
            ->assertStatus(201);
    }

    public function test_kasir_menu_only_order_does_not_block_room_availability(): void
    {
        $this->seed(DatabaseSeeder::class);
        $kasir = $this->kasir();
        $private = Ruangan::query()->where('slug', 'private-space')->firstOrFail();
        $menu = Menu::query()->where('status_tersedia', true)->where('status_persetujuan', 'disetujui')->firstOrFail();

        Carbon::setTestNow(Carbon::create(2026, 12, 16, 10, 15, 0, 'Asia/Jakarta'));

        try {
            // Pesan menu diantar ke Private Space (menu-only, subtotal_ruangan = 0)
            $this->actingAs($kasir)
                ->postJson(route('kasir.menu.store'), [
                    'items' => [['id' => 'menu-'.$menu->id_menu, 'qty' => 1]],
                    'service_type' => 'cowork',
                    'room_id' => $private->id_ruangan,
                    'payment_method' => 'qris',
                ])
                ->assertStatus(201);

            // Private Space jam 10:00 tetap bisa di-booking!
            $this->actingAs($kasir)
                ->postJson(route('kasir.rooms.store'), [
                    'ruangan_id' => $private->id_ruangan,
                    'date' => Carbon::now('Asia/Jakarta')->toDateString(),
                    'start_hour' => 10,
                    'duration' => 1,
                    'participants' => 2,
                    'payment_method' => 'qris',
                ])
                ->assertStatus(201);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_kasir_can_update_menu_order_serving_status_and_revert(): void
    {
        $this->seed(DatabaseSeeder::class);
        $kasir = $this->kasir();
        $menu = Menu::query()->where('status_tersedia', true)->where('status_persetujuan', 'disetujui')->firstOrFail();

        $orderRes = $this->actingAs($kasir)
            ->postJson(route('kasir.menu.store'), [
                'items' => [['id' => 'menu-'.$menu->id_menu, 'qty' => 1]],
                'service_type' => 'cafe',
                'nomor_meja' => 'M2',
                'payment_method' => 'qris',
            ])
            ->assertStatus(201);

        $trx = Transaksi::query()->findOrFail((int) $orderRes->json('id_transaksi'));

        // Tandai Selesai (Telah Disajikan)
        $this->actingAs($kasir)
            ->patchJson(route('kasir.status.menu.update', $trx), ['status' => 'disajikan'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'status' => 'Selesai (Telah Disajikan)',
                'status_key' => 'telah_disajikan',
                'status_transaksi' => 'selesai',
            ]);

        $this->assertSame('selesai', $trx->fresh()->status_transaksi);
        $this->assertSame(
            'disajikan',
            DetailTransaksiMenu::query()->where('id_transaksi', $trx->id_transaksi)->value('status_penyajian')
        );
        $this->assertTrue(
            LogAudit::query()->where('aksi', 'kasir_update_menu_status')->where('id_target', $trx->id_transaksi)->exists()
        );

        // Kembalikan ke Disiapkan
        $this->actingAs($kasir)
            ->patchJson(route('kasir.status.menu.update', $trx), ['status' => 'diproses'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'status' => 'Disiapkan',
                'status_key' => 'disiapkan',
                'status_transaksi' => 'terkonfirmasi',
            ]);

        $this->assertSame('terkonfirmasi', $trx->fresh()->status_transaksi);
        $this->assertSame(
            'diproses',
            DetailTransaksiMenu::query()->where('id_transaksi', $trx->id_transaksi)->value('status_penyajian')
        );
    }

    public function test_kasir_room_status_transitions_checkin_checkout_and_no_show_with_guardrails(): void
    {
        $this->seed(DatabaseSeeder::class);
        $kasir = $this->kasir();
        $private = Ruangan::query()->where('slug', 'private-space')->firstOrFail();
        $tomorrowYmd = Carbon::now('Asia/Jakarta')->addDay()->toDateString();

        // Booking 1: uji Check-in -> Check-out + guardrail
        $res1 = $this->actingAs($kasir)
            ->postJson(route('kasir.rooms.store'), [
                'ruangan_id' => $private->id_ruangan,
                'date' => $tomorrowYmd,
                'start_hour' => 9,
                'duration' => 2,
                'participants' => 2,
                'payment_method' => 'qris',
            ])
            ->assertStatus(201);
        $trx1 = Transaksi::query()->findOrFail((int) $res1->json('id_transaksi'));

        // Tidak boleh Check-out sebelum Check-in -> 422
        $this->actingAs($kasir)
            ->patchJson(route('kasir.status.room.update', $trx1), ['action' => 'checkout'])
            ->assertStatus(422);

        // Check-in berhasil
        $this->actingAs($kasir)
            ->patchJson(route('kasir.status.room.update', $trx1), ['action' => 'checkin'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'status' => 'Check-in',
                'status_transaksi' => 'checkin',
            ]);

        $this->assertSame('checkin', $trx1->fresh()->status_transaksi);
        $this->assertTrue(
            CheckInOut::query()
                ->where('id_transaksi', $trx1->id_transaksi)
                ->where('id_kasir_check_in', $kasir->id_pengguna)
                ->whereNotNull('waktu_check_in')
                ->exists()
        );

        // Tidak boleh No Show setelah Check-in -> 422
        $this->actingAs($kasir)
            ->patchJson(route('kasir.status.room.update', $trx1), ['action' => 'no_show'])
            ->assertStatus(422);

        // Check-out berhasil
        $this->actingAs($kasir)
            ->patchJson(route('kasir.status.room.update', $trx1), ['action' => 'checkout'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'status' => 'Selesai (Check-out)',
                'status_key' => 'check_out',
                'status_transaksi' => 'selesai',
            ]);

        $this->assertSame('selesai', $trx1->fresh()->status_transaksi);
        $this->assertTrue(
            CheckInOut::query()
                ->where('id_transaksi', $trx1->id_transaksi)
                ->where('id_kasir_check_out', $kasir->id_pengguna)
                ->whereNotNull('waktu_check_out')
                ->exists()
        );

        // Booking 2: uji No Show + guardrail
        $res2 = $this->actingAs($kasir)
            ->postJson(route('kasir.rooms.store'), [
                'ruangan_id' => $private->id_ruangan,
                'date' => $tomorrowYmd,
                'start_hour' => 13,
                'duration' => 1,
                'participants' => 2,
                'payment_method' => 'qris',
            ])
            ->assertStatus(201);
        $trx2 = Transaksi::query()->findOrFail((int) $res2->json('id_transaksi'));

        $this->actingAs($kasir)
            ->patchJson(route('kasir.status.room.update', $trx2), ['action' => 'no_show'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'status' => 'Selesai (No Show)',
                'status_key' => 'no_show',
                'status_transaksi' => 'no_show',
            ]);

        // Setelah No Show tidak boleh Check-in atau Check-out -> 422
        $this->actingAs($kasir)
            ->patchJson(route('kasir.status.room.update', $trx2), ['action' => 'checkin'])
            ->assertStatus(422);
        $this->actingAs($kasir)
            ->patchJson(route('kasir.status.room.update', $trx2), ['action' => 'checkout'])
            ->assertStatus(422);

        $this->assertSame(
            3,
            LogAudit::query()->where('aksi', 'kasir_update_room_status')->count()
        );
    }

    public function test_kasir_status_and_transactions_pages_reflect_real_checkin_and_receipt_links(): void
    {
        $this->seed(DatabaseSeeder::class);
        $kasir = $this->kasir();
        $private = Ruangan::query()->where('slug', 'private-space')->firstOrFail();
        $tomorrowYmd = Carbon::now('Asia/Jakarta')->addDay()->toDateString();

        $res = $this->actingAs($kasir)
            ->postJson(route('kasir.rooms.store'), [
                'ruangan_id' => $private->id_ruangan,
                'date' => $tomorrowYmd,
                'start_hour' => 15,
                'duration' => 1,
                'participants' => 3,
                'nama_tamu' => 'Andi Wijaya',
                'payment_method' => 'kartu_bank',
            ])
            ->assertStatus(201);

        $trx = Transaksi::query()->findOrFail((int) $res->json('id_transaksi'));

        $this->actingAs($kasir)
            ->patchJson(route('kasir.status.room.update', $trx), ['action' => 'checkin'])
            ->assertOk();

        $this->actingAs($kasir)
            ->get(route('kasir.status', ['tab' => 'ruangan']))
            ->assertOk()
            ->assertSee($trx->kode_transaksi)
            ->assertSee('Andi Wijaya')
            ->assertSee('Check-in');

        $this->actingAs($kasir)
            ->get(route('kasir.transactions'))
            ->assertOk()
            ->assertSee($trx->kode_transaksi)
            ->assertSee('Andi Wijaya')
            ->assertViewHas('transactions', function (array $rows) use ($trx): bool {
                foreach ($rows as $row) {
                    if (($row['code'] ?? null) === $trx->kode_transaksi) {
                        return ($row['receipt_url'] ?? null) === route('kasir.receipt', $trx)
                            && ($row['status'] ?? null) === 'Check-in';
                    }
                }

                return false;
            });
    }

    public function test_kasir_mandatory_autoprint_unique_order_numbers_shift_filter_and_timezone(): void
    {
        $this->seed(DatabaseSeeder::class);
        $kasir = $this->kasir();
        $menu = Menu::query()->where('status_tersedia', true)->where('status_persetujuan', 'disetujui')->firstOrFail();
        $private = Ruangan::query()->where('slug', 'private-space')->firstOrFail();

        // 1. Konfigurasi & sesi PostgreSQL timezone konsisten WIB (Asia/Jakarta)
        $this->assertSame('Asia/Jakarta', config('database.connections.pgsql.timezone'));
        $pgTz = DB::selectOne('SHOW TIMEZONE');
        $this->assertContains($pgTz->TimeZone ?? '', ['Asia/Jakarta', 'Asia/Bangkok', '+07:00', '+07']);

        $nowWib = Carbon::now('Asia/Jakarta');
        $expectedMenuPrefix = 'KSR-'.$nowWib->format('ymd').'-';
        $expectedRoomPrefix = 'KSR-R-'.$nowWib->format('ymd').'-';

        // 2. Pratinjau nomor pesanan otomatis sesuai urutan harian WIB
        $menuPreview = $this->actingAs($kasir)->get(route('kasir.menu'));
        $menuPreview->assertOk()->assertViewHas('nextOrderCode', $expectedMenuPrefix.'0001');

        $roomPreview = $this->actingAs($kasir)->get(route('kasir.rooms'));
        $roomPreview->assertOk()->assertViewHas('nextOrderCode', $expectedRoomPrefix.'0001');

        // 3. Checkout menu pertama & kedua -> nomor unik berurutan + wajib cetak aktif di session
        $res1 = $this->actingAs($kasir)->postJson(route('kasir.menu.store'), [
            'items' => [['id' => 'menu-'.$menu->id_menu, 'qty' => 1]],
            'service_type' => 'takeaway',
            'nama_tamu' => 'Pelanggan Satu',
            'payment_method' => 'qris',
        ])->assertStatus(201)->assertJsonPath('must_print', true)->assertJsonPath('auto_print', true);

        $res2 = $this->actingAs($kasir)->postJson(route('kasir.menu.store'), [
            'items' => [['id' => 'menu-'.$menu->id_menu, 'qty' => 1]],
            'service_type' => 'takeaway',
            'nama_tamu' => 'Pelanggan Dua',
            'payment_method' => 'qris',
        ])->assertStatus(201);

        $this->assertSame($expectedMenuPrefix.'0001', $res1->json('kode_transaksi'));
        $this->assertSame($expectedMenuPrefix.'0002', $res2->json('kode_transaksi'));

        $trx1 = Transaksi::query()->findOrFail((int) $res1->json('id_transaksi'));
        $diffMinutes = abs($trx1->tanggal_dibuat->copy()->timezone('Asia/Jakarta')->diffInMinutes($nowWib));
        $this->assertLessThanOrEqual(5, $diffMinutes, 'Jam transaksi tidak boleh meleset +7 jam dari WIB.');

        // 4. Checkout ruangan -> prefix KSR-R berurutan & ikut masuk antrean wajib cetak
        $resRoom = $this->actingAs($kasir)->postJson(route('kasir.rooms.store'), [
            'ruangan_id' => $private->id_ruangan,
            'date' => $nowWib->copy()->addDay()->toDateString(),
            'start_hour' => 10,
            'duration' => 1,
            'participants' => 2,
            'nama_tamu' => 'Tamu Ruang',
            'payment_method' => 'qris',
        ])->assertStatus(201)->assertJsonPath('must_print', true);

        $this->assertSame($expectedRoomPrefix.'0001', $resRoom->json('kode_transaksi'));

        // 5. Halaman struk mewajibkan cetak & auto-print bahkan tanpa ?autoprint=1 selama belum dikonfirmasi
        $this->actingAs($kasir)
            ->get(route('kasir.receipt', $trx1))
            ->assertOk()
            ->assertSee('data-auto-print-receipt="1"', false)
            ->assertSee('data-mandatory-print-banner="1"', false);

        // Konfirmasi cetak menghapus ID dari kasir_pending_print_ids & mencatat log audit
        $this->actingAs($kasir)
            ->postJson(route('kasir.receipt.confirm-print', $trx1))
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseHas('log_audit', [
            'aksi' => 'kasir_confirm_receipt_print',
            'id_target' => $trx1->id_transaksi,
        ]);

        // Setelah dikonfirmasi, buka ulang struk tidak lagi mengunci dengan auto-print wajib
        $this->actingAs($kasir)
            ->get(route('kasir.receipt', $trx1))
            ->assertOk()
            ->assertDontSee('data-auto-print-receipt="1"', false);

        // 6. Filter riwayat transaksi kasir per shift (Pagi vs Sore vs Semua)
        $targetDate = $nowWib->copy()->subDays(2)->toDateString();
        $morningTrx = Transaksi::query()->create([
            'kode_transaksi' => 'KSR-SHIFT-PAGI',
            'nomor_invoice' => 'INV-SHIFT-PAGI',
            'id_pelanggan' => $this->pelanggan()->id_pengguna,
            'id_kasir_pencatat' => $kasir->id_pengguna,
            'id_ruangan' => $private->id_ruangan,
            'sumber_transaksi' => 'walkin',
            'nama_tamu' => 'Tamu Shift Pagi',
            'waktu_mulai' => Carbon::createFromFormat('Y-m-d H:i:s', "{$targetDate} 09:00:00", 'Asia/Jakarta'),
            'waktu_selesai' => Carbon::createFromFormat('Y-m-d H:i:s', "{$targetDate} 10:00:00", 'Asia/Jakarta'),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 0,
            'subtotal_menu' => 25000,
            'total_bayar' => 25000,
            'snapshot_harga' => ['tipe_pesanan' => 'menu'],
            'status_transaksi' => 'selesai',
        ]);
        DB::table('transaksi')
            ->where('id_transaksi', $morningTrx->id_transaksi)
            ->update(['tanggal_dibuat' => Carbon::createFromFormat('Y-m-d H:i:s', "{$targetDate} 09:30:00", 'Asia/Jakarta')->toIso8601String()]);

        $eveningTrx = Transaksi::query()->create([
            'kode_transaksi' => 'KSR-SHIFT-SORE',
            'nomor_invoice' => 'INV-SHIFT-SORE',
            'id_pelanggan' => $this->pelanggan()->id_pengguna,
            'id_kasir_pencatat' => $kasir->id_pengguna,
            'id_ruangan' => $private->id_ruangan,
            'sumber_transaksi' => 'walkin',
            'nama_tamu' => 'Tamu Shift Sore',
            'waktu_mulai' => Carbon::createFromFormat('Y-m-d H:i:s', "{$targetDate} 18:00:00", 'Asia/Jakarta'),
            'waktu_selesai' => Carbon::createFromFormat('Y-m-d H:i:s', "{$targetDate} 19:00:00", 'Asia/Jakarta'),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 0,
            'subtotal_menu' => 40000,
            'total_bayar' => 40000,
            'snapshot_harga' => ['tipe_pesanan' => 'menu'],
            'status_transaksi' => 'selesai',
        ]);
        DB::table('transaksi')
            ->where('id_transaksi', $eveningTrx->id_transaksi)
            ->update(['tanggal_dibuat' => Carbon::createFromFormat('Y-m-d H:i:s', "{$targetDate} 18:15:00", 'Asia/Jakarta')->toIso8601String()]);

        $this->actingAs($kasir)
            ->get(route('kasir.transactions', ['tanggal' => $targetDate, 'shift' => 'pagi']))
            ->assertOk()
            ->assertSee('KSR-SHIFT-PAGI')
            ->assertDontSee('KSR-SHIFT-SORE');

        $this->actingAs($kasir)
            ->get(route('kasir.transactions', ['tanggal' => $targetDate, 'shift' => 'sore']))
            ->assertOk()
            ->assertSee('KSR-SHIFT-SORE')
            ->assertDontSee('KSR-SHIFT-PAGI');

        $this->actingAs($kasir)
            ->get(route('kasir.transactions', ['tanggal' => $targetDate, 'shift' => 'semua']))
            ->assertOk()
            ->assertSee('KSR-SHIFT-PAGI')
            ->assertSee('KSR-SHIFT-SORE');
    }

    public function test_kasir_transactions_shift_buttons_switch_cleanly_between_pagi_sore_and_semua(): void
    {
        $kasir = Pengguna::factory()->peran(Pengguna::PERAN_KASIR)->create();
        $pelanggan = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();
        $private = Ruangan::query()->create([
            'nama_ruangan' => 'Private Test Shift',
            'slug' => 'private-test-shift',
            'jenis_ruangan' => 'private',
            'kapasitas' => 4,
            'harga_ruangan' => 100000,
            'status_persetujuan' => 'disetujui',
            'status_aktif' => true,
        ]);

        $targetDate = Carbon::now('Asia/Jakarta')->toDateString();

        $pagiTrx = Transaksi::query()->create([
            'kode_transaksi' => 'KSR-BTN-PAGI',
            'nomor_invoice' => 'INV-BTN-PAGI',
            'id_pelanggan' => $pelanggan->id_pengguna,
            'id_kasir_pencatat' => $kasir->id_pengguna,
            'id_ruangan' => $private->id_ruangan,
            'sumber_transaksi' => 'walkin',
            'nama_tamu' => 'Pelanggan Pagi',
            'waktu_mulai' => Carbon::createFromFormat('Y-m-d H:i:s', "{$targetDate} 09:00:00", 'Asia/Jakarta'),
            'waktu_selesai' => Carbon::createFromFormat('Y-m-d H:i:s', "{$targetDate} 10:00:00", 'Asia/Jakarta'),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 0,
            'subtotal_menu' => 30000,
            'total_bayar' => 30000,
            'snapshot_harga' => ['tipe_pesanan' => 'menu'],
            'status_transaksi' => 'selesai',
        ]);
        DB::table('transaksi')
            ->where('id_transaksi', $pagiTrx->id_transaksi)
            ->update(['tanggal_dibuat' => Carbon::createFromFormat('Y-m-d H:i:s', "{$targetDate} 09:30:00", 'Asia/Jakarta')->toIso8601String()]);

        $soreTrx = Transaksi::query()->create([
            'kode_transaksi' => 'KSR-BTN-SORE',
            'nomor_invoice' => 'INV-BTN-SORE',
            'id_pelanggan' => $pelanggan->id_pengguna,
            'id_kasir_pencatat' => $kasir->id_pengguna,
            'id_ruangan' => $private->id_ruangan,
            'sumber_transaksi' => 'walkin',
            'nama_tamu' => 'Pelanggan Sore',
            'waktu_mulai' => Carbon::createFromFormat('Y-m-d H:i:s', "{$targetDate} 17:00:00", 'Asia/Jakarta'),
            'waktu_selesai' => Carbon::createFromFormat('Y-m-d H:i:s', "{$targetDate} 18:00:00", 'Asia/Jakarta'),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 0,
            'subtotal_menu' => 45000,
            'total_bayar' => 45000,
            'snapshot_harga' => ['tipe_pesanan' => 'menu'],
            'status_transaksi' => 'selesai',
        ]);
        DB::table('transaksi')
            ->where('id_transaksi', $soreTrx->id_transaksi)
            ->update(['tanggal_dibuat' => Carbon::createFromFormat('Y-m-d H:i:s', "{$targetDate} 17:15:00", 'Asia/Jakarta')->toIso8601String()]);

        $this->actingAs($kasir)
            ->get(route('kasir.transactions', ['tanggal' => $targetDate, 'shift' => 'pagi']))
            ->assertOk()
            ->assertViewHas('selectedShift', 'pagi')
            ->assertSee('Shift Pagi (00:00–15:59 WIB)')
            ->assertSee('KSR-BTN-PAGI')
            ->assertDontSee('KSR-BTN-SORE');

        $this->actingAs($kasir)
            ->get(route('kasir.transactions', ['tanggal' => $targetDate, 'shift' => 'sore']))
            ->assertOk()
            ->assertViewHas('selectedShift', 'sore')
            ->assertSee('Shift Sore (16:00–23:59 WIB)')
            ->assertSee('KSR-BTN-SORE')
            ->assertDontSee('KSR-BTN-PAGI');

        $this->actingAs($kasir)
            ->get(route('kasir.transactions', ['tanggal' => $targetDate, 'shift' => 'semua']))
            ->assertOk()
            ->assertViewHas('selectedShift', 'semua')
            ->assertSee('KSR-BTN-PAGI')
            ->assertSee('KSR-BTN-SORE');
    }
}
