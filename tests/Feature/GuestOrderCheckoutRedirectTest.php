<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Pengguna;
use App\Models\Ruangan;
use App\Models\Transaksi;
use App\Services\AvailabilityService;
use App\Services\GuestOrderService;
use App\Services\OnlineSpaceBookingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestOrderCheckoutRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_menu_and_space_order_pages_without_login(): void
    {
        $this->seed(DatabaseSeeder::class);

        $menu = Menu::query()
            ->where('status_tersedia', true)
            ->where('status_persetujuan', 'disetujui')
            ->firstOrFail();

        $this->get(route('guest.order.menu'))
            ->assertStatus(200)
            ->assertSee($menu->nama_menu)
            ->assertSee('Lanjut ke Pembayaran')
            ->assertSee('Scan Barcode Meja');

        $this->get(route('guest.order.space', 'shared-spot'))
            ->assertStatus(200)
            ->assertSee('Shared Spot')
            ->assertSee('Lanjut ke Pembayaran');

        $tomorrow = now(AvailabilityService::OPERATIONAL_TZ)->addDay()->toDateString();

        $this->getJson(route('guest.order.space.availability', ['id' => 'shared-spot', 'date' => $tomorrow]))
            ->assertStatus(200)
            ->assertJsonStructure(['data' => ['availability' => ['time_slots', 'seat_zones']]]);
    }

    public function test_guest_menu_checkout_saves_draft_and_redirects_to_login_without_creating_transaction(): void
    {
        $this->seed(DatabaseSeeder::class);

        $menu = Menu::query()
            ->where('status_tersedia', true)
            ->where('status_persetujuan', 'disetujui')
            ->firstOrFail();
        $expectedTotal = (int) ($menu->harga_promo ?? $menu->harga) * 2;
        $txCountBefore = Transaksi::query()->count();

        $response = $this->post(route('guest.order.menu.checkout'), [
            'service_type' => 'cafe',
            'location' => 'Area Cafe Indoor',
            'seat' => 'MEJA-03',
            'notes' => 'Less sugar',
            'items' => [
                ['id' => 'menu-'.$menu->id_menu, 'qty' => 2],
            ],
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas(GuestOrderService::SESSION_KEY);
        $this->assertSame($txCountBefore, Transaksi::query()->count());

        $formattedTotal = 'Rp '.number_format($expectedTotal, 0, ',', '.');

        $this->get(route('login'))
            ->assertStatus(200)
            ->assertSee('Pesanan Menu Menunggu Pembayaran')
            ->assertSee($menu->nama_menu)
            ->assertSee($formattedTotal);

        $this->get(route('register'))
            ->assertStatus(200)
            ->assertSee('Pesanan Menu Menunggu Pembayaran')
            ->assertSee($formattedTotal);
    }

    public function test_guest_logging_in_as_customer_converts_menu_draft_with_server_pricing_and_locked_table_and_redirects_to_pay(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $menu = Menu::query()
            ->where('status_tersedia', true)
            ->where('status_persetujuan', 'disetujui')
            ->firstOrFail();
        $expectedUnitPrice = (int) ($menu->harga_promo ?? $menu->harga);
        $expectedTotal = $expectedUnitPrice * 3;
        $txCountBefore = Transaksi::query()->count();

        // 1. Tamu scan QR meja MEJA-01 -> terkunci di session
        $this->get(route('table.qr.enter', 'MEJA-01'))
            ->assertRedirect(route('guest.order.menu'));

        // Halaman menu tamu menampilkan badge terkunci
        $this->get(route('guest.order.menu'))
            ->assertStatus(200)
            ->assertSee('Terkunci via Scan Barcode Meja')
            ->assertSee('MEJA-01');

        // 2. Tamu checkout sambil mencoba memanipulasi meja & lokasi
        $checkoutRes = $this->postJson(route('guest.order.menu.checkout'), [
            'service_type' => 'cafe',
            'location' => 'Area Cafe Outdoor',
            'seat' => 'MEJA-12',
            'table_number' => 'MEJA-12',
            'nomor_meja' => 'MEJA-12',
            'items' => [
                ['id' => 'menu-'.$menu->id_menu, 'qty' => 3],
            ],
        ]);

        $checkoutRes->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('requires_login', true)
            ->assertJsonPath('redirect_url', route('login'))
            ->assertJsonPath('draft.seat', 'MEJA-01')
            ->assertJsonPath('draft.table_locked', true)
            ->assertJsonPath('draft.total_bayar', $expectedTotal);

        // Belum ada Transaksi sebelum login
        $this->assertSame($txCountBefore, Transaksi::query()->count());

        // 3. Tamu login sebagai pelanggan -> otomatis buat Transaksi & redirect ke halaman bayar
        $loginRes = $this->post('/login', [
            'email' => $pelanggan->email,
            'password' => 'Password123!',
        ]);

        $this->assertAuthenticatedAs($pelanggan);
        $this->assertSame($txCountBefore + 1, Transaksi::query()->count());

        $transaksi = Transaksi::query()->latest('id_transaksi')->firstOrFail();
        $loginRes->assertRedirect(route('customer.bookings.pay', $transaksi));
        $loginRes->assertSessionMissing(GuestOrderService::SESSION_KEY);

        $this->assertSame($pelanggan->id_pengguna, (int) $transaksi->id_pelanggan);
        $this->assertSame($expectedTotal, (int) $transaksi->total_bayar);
        $this->assertSame($expectedTotal, (int) $transaksi->subtotal_menu);
        $this->assertSame('menunggu_pembayaran', $transaksi->status_transaksi);
        $this->assertSame('MEJA-01', $transaksi->snapshot_harga['kode_kursi']);
        $this->assertSame('Area Cafe Indoor', $transaksi->snapshot_harga['lokasi_antar']);
        $this->assertTrue((bool) $transaksi->snapshot_harga['table_locked']);

        $this->get(route('customer.bookings.pay', $transaksi))
            ->assertStatus(200)
            ->assertSee($transaksi->kode_transaksi);
    }

    public function test_guest_registering_new_account_auto_converts_menu_draft_and_redirects_to_pay(): void
    {
        $this->seed(DatabaseSeeder::class);

        $menu = Menu::query()
            ->where('status_tersedia', true)
            ->where('status_persetujuan', 'disetujui')
            ->firstOrFail();
        $expectedTotal = (int) ($menu->harga_promo ?? $menu->harga) * 2;
        $txCountBefore = Transaksi::query()->count();

        $this->post(route('guest.order.menu.checkout'), [
            'service_type' => 'cafe',
            'location' => 'Area Cafe Indoor',
            'seat' => 'MEJA-05',
            'items' => [
                ['id' => 'menu-'.$menu->id_menu, 'qty' => 2],
            ],
        ])->assertRedirect(route('login'));

        $this->assertSame($txCountBefore, Transaksi::query()->count());

        $registerRes = $this->post('/register', [
            'name' => 'Tamu Baru Pangrango',
            'email' => 'tamu.baru@example.com',
            'phone' => '081299998888',
            'password' => 'Rahasia123!',
            'password_confirmation' => 'Rahasia123!',
        ]);

        $newUser = Pengguna::query()->where('email', 'tamu.baru@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($newUser);
        $this->assertSame($txCountBefore + 1, Transaksi::query()->count());

        $transaksi = Transaksi::query()->latest('id_transaksi')->firstOrFail();
        $registerRes->assertRedirect(route('customer.bookings.pay', $transaksi));
        $registerRes->assertSessionMissing(GuestOrderService::SESSION_KEY);

        $this->assertSame($newUser->id_pengguna, (int) $transaksi->id_pelanggan);
        $this->assertSame($expectedTotal, (int) $transaksi->total_bayar);
        $this->assertSame('MEJA-05', $transaksi->snapshot_harga['kode_kursi']);
    }

    public function test_guest_room_booking_saves_draft_redirects_to_login_and_converts_to_hold_after_login(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $privateRoom = Ruangan::query()->where('slug', 'private-space')->firstOrFail();
        $tomorrow = now(AvailabilityService::OPERATIONAL_TZ)->addDay()->toDateString();
        $txCountBefore = Transaksi::query()->count();

        $checkoutRes = $this->postJson(route('guest.order.space.checkout', $privateRoom->slug), [
            'date' => $tomorrow,
            'start_hour' => 11,
            'duration' => 2,
            'participants' => 4,
            'seat_ids' => [],
            'agree_snk' => true,
        ]);

        $checkoutRes->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('requires_login', true)
            ->assertJsonPath('redirect_url', route('login'));

        $this->assertSame($txCountBefore, Transaksi::query()->count());

        $loginRes = $this->post('/login', [
            'email' => $pelanggan->email,
            'password' => 'Password123!',
        ]);

        $this->assertAuthenticatedAs($pelanggan);
        $this->assertSame($txCountBefore + 1, Transaksi::query()->count());

        $transaksi = Transaksi::query()->latest('id_transaksi')->firstOrFail();
        $loginRes->assertRedirect(route('customer.bookings.pay', $transaksi));
        $loginRes->assertSessionMissing(GuestOrderService::SESSION_KEY);

        $this->assertSame($pelanggan->id_pengguna, (int) $transaksi->id_pelanggan);
        $this->assertSame($privateRoom->id_ruangan, (int) $transaksi->id_ruangan);
        $this->assertSame('menunggu_pembayaran', $transaksi->status_transaksi);
        $this->assertGreaterThan(0, (int) $transaksi->subtotal_ruangan);
        $this->assertNotNull($transaksi->batas_waktu_bayar);

        $this->get(route('customer.bookings.pay', $transaksi))
            ->assertStatus(200)
            ->assertSee($transaksi->kode_transaksi);
    }

    public function test_staff_login_clears_pending_guest_draft_and_redirects_to_staff_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = Pengguna::query()->where('email', 'admin@pangrangoweb.id')->firstOrFail();
        $menu = Menu::query()
            ->where('status_tersedia', true)
            ->where('status_persetujuan', 'disetujui')
            ->firstOrFail();
        $txCountBefore = Transaksi::query()->count();

        $this->post(route('guest.order.menu.checkout'), [
            'service_type' => 'cafe',
            'location' => 'Area Cafe Indoor',
            'seat' => 'MEJA-02',
            'items' => [
                ['id' => 'menu-'.$menu->id_menu, 'qty' => 1],
            ],
        ])->assertRedirect(route('login'));

        $loginRes = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'Password123!',
        ]);

        $loginRes->assertRedirect(route('admin.dashboard'));
        $loginRes->assertSessionMissing(GuestOrderService::SESSION_KEY);
        $this->assertSame($txCountBefore, Transaksi::query()->count());
    }

    public function test_room_slot_becoming_unavailable_before_login_redirects_gracefully_without_500(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $otherCustomer = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();
        $privateRoom = Ruangan::query()->where('slug', 'private-space')->firstOrFail();
        $tomorrow = now(AvailabilityService::OPERATIONAL_TZ)->addDay()->toDateString();

        // Tamu menyimpan draf booking slot besok jam 14:00 (2 jam)
        $this->postJson(route('guest.order.space.checkout', $privateRoom->slug), [
            'date' => $tomorrow,
            'start_hour' => 14,
            'duration' => 2,
            'participants' => 3,
            'seat_ids' => [],
            'agree_snk' => true,
        ])->assertStatus(200);

        // Sebelum tamu selesai login, pelanggan lain mengambil slot tersebut
        app(OnlineSpaceBookingService::class)->createBooking(
            pelanggan: $otherCustomer,
            ruangan: $privateRoom,
            dateYmd: $tomorrow,
            startHour: 14,
            durationHours: 2,
            participants: 3,
        );

        // Tamu login -> tidak 500, diarahkan rapi dengan pesan warning
        $loginRes = $this->post('/login', [
            'email' => $pelanggan->email,
            'password' => 'Password123!',
        ]);

        $loginRes->assertRedirect(route('customer.spaces.detail', $privateRoom->slug));
        $loginRes->assertSessionHas('warning');
        $loginRes->assertSessionMissing(GuestOrderService::SESSION_KEY);
    }

    public function test_user_can_cancel_or_opt_out_of_pending_guest_draft_so_account_does_not_inherit_order(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $menu = Menu::query()
            ->where('status_tersedia', true)
            ->where('status_persetujuan', 'disetujui')
            ->firstOrFail();
        $txCountBefore = Transaksi::query()->count();

        // 1. Tamu buat draf, lalu klik tombol "Batalkan & Login Biasa"
        $this->post(route('guest.order.menu.checkout'), [
            'service_type' => 'cafe',
            'location' => 'Area Cafe Indoor',
            'seat' => 'MEJA-04',
            'items' => [['id' => 'menu-'.$menu->id_menu, 'qty' => 1]],
        ])->assertRedirect(route('login'));

        $this->post(route('guest.order.cancel-draft'), ['redirect_to' => 'login'])
            ->assertRedirect(route('login'))
            ->assertSessionMissing(GuestOrderService::SESSION_KEY);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Pesanan Menu Menunggu Pembayaran');

        // 2. Tamu buat draf lagi, lalu pengguna login dengan uncheck "continue_guest_order"
        $this->post(route('guest.order.menu.checkout'), [
            'service_type' => 'cafe',
            'location' => 'Area Cafe Indoor',
            'seat' => 'MEJA-04',
            'items' => [['id' => 'menu-'.$menu->id_menu, 'qty' => 1]],
        ])->assertRedirect(route('login'));

        $this->post('/login', [
            'email' => $pelanggan->email,
            'password' => 'Password123!',
            'continue_guest_order' => '0',
        ])
            ->assertRedirect(route($pelanggan->dashboardRouteName()))
            ->assertSessionMissing(GuestOrderService::SESSION_KEY);

        $this->assertSame($txCountBefore, Transaksi::query()->count());

        // Logout untuk uji clear_draft dari navbar dan kedaluwarsa 15 menit
        $this->post(route('logout'));

        // 3. Klik "Masuk" dari navbar (?clear_draft=1) otomatis membersihkan draf tamu
        $this->post(route('guest.order.menu.checkout'), [
            'service_type' => 'cafe',
            'location' => 'Area Cafe Indoor',
            'seat' => 'MEJA-04',
            'items' => [['id' => 'menu-'.$menu->id_menu, 'qty' => 1]],
        ])->assertRedirect(route('login'));

        $this->get(route('login', ['clear_draft' => 1]))
            ->assertOk()
            ->assertDontSee('Pesanan Menu Menunggu Pembayaran')
            ->assertSessionMissing(GuestOrderService::SESSION_KEY);

        // 4. Draf tamu yang dibiarkan > 15 menit otomatis kedaluwarsa saat pengguna login
        $this->post(route('guest.order.menu.checkout'), [
            'service_type' => 'cafe',
            'location' => 'Area Cafe Indoor',
            'seat' => 'MEJA-04',
            'items' => [['id' => 'menu-'.$menu->id_menu, 'qty' => 1]],
        ])->assertRedirect(route('login'));

        $this->travel(16)->minutes();

        $this->post('/login', [
            'email' => $pelanggan->email,
            'password' => 'Password123!',
        ])
            ->assertRedirect(route($pelanggan->dashboardRouteName()))
            ->assertSessionMissing(GuestOrderService::SESSION_KEY);

        $this->assertSame($txCountBefore, Transaksi::query()->count());
    }
}
