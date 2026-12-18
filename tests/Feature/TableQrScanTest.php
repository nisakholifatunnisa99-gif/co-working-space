<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Pengguna;
use App\Models\Ruangan;
use App\Models\Transaksi;
use App\Services\TableQrService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class TableQrScanTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_visiting_table_qr_enter_locks_table_in_session_and_redirects_to_guest_menu_order(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->get('/meja/MEJA-01/pesan');

        $response->assertRedirect('/pesan/menu');
        $response->assertSessionHas('success');
        $response->assertSessionHas(TableQrService::SESSION_KEY, function (mixed $value): bool {
            return is_array($value)
                && ($value['code'] ?? null) === 'MEJA-01'
                && ($value['label'] ?? null) === 'Meja 01'
                && ($value['area'] ?? null) === 'Area Cafe Indoor'
                && ($value['service_type'] ?? null) === 'cafe'
                && ($value['locked'] ?? false) === true;
        });
    }

    public function test_authenticated_customer_visiting_table_qr_enter_locks_table_and_redirects_to_customer_menu(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();

        $response = $this->actingAs($pelanggan)->get('/meja/MEJA-10/pesan');

        $response->assertRedirect(route('customer.menu'));
        $response->assertSessionHas('success');
        $response->assertSessionHas(TableQrService::SESSION_KEY, function (mixed $value): bool {
            return is_array($value)
                && ($value['code'] ?? null) === 'MEJA-10'
                && ($value['area'] ?? null) === 'Area Cafe Outdoor'
                && ($value['locked'] ?? false) === true;
        });
    }

    public function test_scanner_page_renders_and_resolve_endpoint_accepts_raw_code_full_url_and_shared_seat(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/scan-meja')
            ->assertStatus(200)
            ->assertSee('Pindai QR Meja untuk Mulai Memesan')
            ->assertSee('MEJA-01');

        // 1. Resolve kode mentah MEJA-05
        $rawRes = $this->postJson('/scan-meja/resolve', [
            'code' => 'MEJA-05',
        ]);

        $rawRes->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('table.code', 'MEJA-05')
            ->assertJsonPath('table.label', 'Meja 05')
            ->assertJsonPath('table.locked', true);

        // 2. Resolve URL penuh hasil scan QR
        $urlRes = $this->postJson('/scan-meja/resolve', [
            'code' => 'http://127.0.0.1:8000/meja/MEJA-07/pesan',
        ]);

        $urlRes->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('table.code', 'MEJA-07')
            ->assertJsonPath('table.area', 'Area Cafe Indoor')
            ->assertJsonPath('table.locked', true);

        // 3. Resolve kursi Shared Workspace aktif dari database (A1)
        $sharedRoom = Ruangan::query()->where('slug', 'shared-spot')->firstOrFail();

        $seatRes = $this->postJson('/scan-meja/resolve', [
            'code' => 'https://pangrangoweb.id/meja/A1/pesan',
        ]);

        $seatRes->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('table.code', 'A1')
            ->assertJsonPath('table.service_type', 'cowork')
            ->assertJsonPath('table.room_type', 'shared')
            ->assertJsonPath('table.room_id', $sharedRoom->id_ruangan)
            ->assertJsonPath('table.locked', true);

        // Scanner page menampilkan banner meja terkunci aktif
        $this->get('/scan-meja')
            ->assertStatus(200)
            ->assertSee('Nomor Meja Terkunci di Sesi Ini')
            ->assertSee('Kursi A1');
    }

    public function test_invalid_table_codes_are_rejected_cleanly(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/meja/MEJA-99/pesan')->assertStatus(404);
        $this->get('/meja/INVALID-XYZ/pesan')->assertStatus(404);

        $this->postJson('/scan-meja/resolve', ['code' => 'MEJA-99'])
            ->assertStatus(422)
            ->assertJsonPath('ok', false);

        $this->postJson('/scan-meja/resolve', ['code' => 'https://example.com/random-url'])
            ->assertStatus(422)
            ->assertJsonPath('ok', false);

        $this->postJson('/scan-meja/resolve', ['code' => ''])
            ->assertStatus(422)
            ->assertJsonPath('ok', false);

        $this->assertNull(session(TableQrService::SESSION_KEY));
    }

    public function test_post_tampering_cannot_override_locked_table_number_on_order_creation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $menu = Menu::query()->where('status_tersedia', true)->where('status_persetujuan', 'disetujui')->firstOrFail();
        $privateRoom = Ruangan::query()->where('slug', 'private-space')->firstOrFail();

        // Pelanggan memindai QR MEJA-01 terlebih dahulu
        $this->actingAs($pelanggan)
            ->get('/meja/MEJA-01/pesan')
            ->assertRedirect(route('customer.menu'));

        // Pelanggan mencoba memanipulasi nomor meja & lokasi pada payload POST
        $orderRes = $this->actingAs($pelanggan)->postJson(route('customer.menu.store'), [
            'service_type' => 'cowork',
            'room_id' => $privateRoom->id_ruangan,
            'location' => 'Area Cafe Outdoor',
            'seat' => 'MEJA-09',
            'nomor_meja' => 'MEJA-09',
            'table_number' => 'MEJA-09',
            'items' => [
                ['id' => 'menu-'.$menu->id_menu, 'qty' => 1],
            ],
        ]);

        $orderRes->assertStatus(200)
            ->assertJsonPath('ok', true);

        $tx = Transaksi::query()
            ->where('kode_transaksi', $orderRes->json('kode_transaksi'))
            ->firstOrFail();

        $this->assertSame('MEJA-01', $tx->snapshot_harga['kode_kursi'] ?? null);
        $this->assertSame('Area Cafe Indoor', $tx->snapshot_harga['lokasi_antar'] ?? null);
        $this->assertSame('cafe', $tx->snapshot_harga['service_type'] ?? null);
        $this->assertTrue((bool) ($tx->snapshot_harga['table_locked'] ?? true));
    }

    public function test_table_qr_lock_is_cleared_after_payment_succeeds_so_next_order_can_pick_table_freely(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $menu = Menu::query()->where('status_tersedia', true)->where('status_persetujuan', 'disetujui')->firstOrFail();

        // 1. Scan QR MEJA-05 -> terkunci
        $this->actingAs($pelanggan)
            ->get('/meja/MEJA-05/pesan')
            ->assertRedirect(route('customer.menu'))
            ->assertSessionHas(TableQrService::SESSION_KEY);

        // 2. Pesan menu -> masuk menunggu pembayaran, meja masih terkunci ke MEJA-05
        $orderRes = $this->actingAs($pelanggan)->postJson(route('customer.menu.store'), [
            'service_type' => 'cafe',
            'location' => 'Area Cafe Indoor',
            'seat' => 'MEJA-05',
            'items' => [['id' => 'menu-'.$menu->id_menu, 'qty' => 1]],
        ])->assertStatus(200);

        $tx = Transaksi::query()->where('kode_transaksi', $orderRes->json('kode_transaksi'))->firstOrFail();
        $this->assertSame('MEJA-05', $tx->snapshot_harga['kode_kursi'] ?? null);
        $this->assertNotNull(session(TableQrService::SESSION_KEY));

        // 3. Selesaikan pembayaran -> kunci meja otomatis dilepas
        $this->actingAs($pelanggan)
            ->post(route('customer.bookings.simulate', $tx), [
                'scenario' => 'settlement',
                'payment_type' => 'qris',
            ])
            ->assertRedirect(route('customer.bookings.receipt', ['transaksi' => $tx, 'autoprint' => 1]))
            ->assertSessionMissing(TableQrService::SESSION_KEY);

        // 4. Buka halaman pesan menu lagi -> tidak terkunci di MEJA-05 dan bisa pilih meja lain
        $this->actingAs($pelanggan)
            ->get(route('customer.menu'))
            ->assertOk()
            ->assertDontSee('Terkunci via Scan Barcode Meja')
            ->assertSee('Scan Barcode Meja');
    }

    public function test_table_qr_service_enforce_table_selection_respects_lock_state(): void
    {
        $this->seed(DatabaseSeeder::class);

        /** @var TableQrService $service */
        $service = app(TableQrService::class);
        $request = Request::create('/pesan/menu', 'POST');
        $request->setLaravelSession(app('session.store'));

        // Sebelum dikunci: nilai kiriman diteruskan apa adanya
        $unlocked = $service->enforceTableSelection($request, 'Area Cafe Outdoor', 'M4', 'cafe', null);
        $this->assertFalse($unlocked['locked']);
        $this->assertSame('Area Cafe Outdoor', $unlocked['location']);
        $this->assertSame('M4', $unlocked['table']);

        // Setelah dikunci ke MEJA-03: semua manipulasi diabaikan
        $table = $service->resolveTable('MEJA-03');
        $this->assertNotNull($table);
        $service->lockInSession($request, $table);

        $enforced = $service->enforceTableSelection($request, 'Area Cafe Outdoor', 'MEJA-12', 'cowork', 99);
        $this->assertTrue($enforced['locked']);
        $this->assertSame('MEJA-03', $enforced['code']);
        $this->assertSame('MEJA-03', $enforced['table']);
        $this->assertSame('MEJA-03', $enforced['seat']);
        $this->assertSame('Area Cafe Indoor', $enforced['location']);
        $this->assertSame('cafe', $enforced['service_type']);
        $this->assertNull($enforced['room_id']);
    }

    public function test_admin_can_view_table_qr_generator_while_non_admin_is_forbidden(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = Pengguna::query()->where('email', 'admin@pangrangoweb.id')->firstOrFail();
        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $kasir = Pengguna::query()->where('email', 'kasir@pangrangoweb.id')->firstOrFail();

        // Guest diarahkan ke login
        $this->get('/admin/qr-meja')->assertRedirect(route('login'));

        // Non-admin ditolak 403
        $this->actingAs($pelanggan)->get('/admin/qr-meja')->assertStatus(403);
        $this->actingAs($kasir)->get('/admin/qr-meja')->assertStatus(403);

        // Admin mendapatkan 200 OK dengan daftar QR meja cafe & kursi coworking
        $this->actingAs($admin)
            ->get('/admin/qr-meja')
            ->assertStatus(200)
            ->assertSee('QR Code Meja')
            ->assertSee('MEJA-01')
            ->assertSee('MEJA-12')
            ->assertSee('A1')
            ->assertSee('Cetak Semua QR Meja');
    }
}
