<?php

namespace Tests\Feature\Customer;

use App\Models\KursiRuangan;
use App\Models\Menu;
use App\Models\MenuBonusRuangan;
use App\Models\PaketMenu;
use App\Models\PengecualianJadwalRuangan;
use App\Models\Pengguna;
use App\Models\Poin;
use App\Models\Ruangan;
use App\Models\Transaksi;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerOrderSpaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_view_spaces_list_detail_and_addons_from_database(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();

        // Daftar ruangan
        $this->actingAs($pelanggan)
            ->get(route('customer.spaces'))
            ->assertStatus(200)
            ->assertSee('Daftar Ruangan Coworking Space')
            ->assertSee('Chill Corner')
            ->assertSee('Shared Spot')
            ->assertSee('Private Space');

        // Detail ruangan shared
        $this->actingAs($pelanggan)
            ->get(route('customer.spaces.detail', 'shared-spot'))
            ->assertStatus(200)
            ->assertSee('Detail Pesanan')
            ->assertSee('Shared Spot')
            ->assertSee('Sesi 4 Jam')
            ->assertSee('Seharian 8 Jam');

        // Detail ruangan private
        $this->actingAs($pelanggan)
            ->get(route('customer.spaces.detail', 'private-space'))
            ->assertStatus(200)
            ->assertSee('Ruangan Penuh (Private');

        // Halaman Add-on
        $this->actingAs($pelanggan)
            ->get(route('customer.spaces.addon', 'shared-spot'))
            ->assertStatus(200)
            ->assertSee('Tambahan Menu Add-on Berbayar')
            ->assertSee('Butterscotch Sea Salt Latte');

        // Ruangan belum disetujui -> 404
        Ruangan::query()->create([
            'nama_ruangan' => 'Ruang Belum Disetujui',
            'slug' => 'ruang-belum-disetujui',
            'jenis_ruangan' => 'private',
            'kapasitas' => 4,
            'status_persetujuan' => 'menunggu',
            'status_aktif' => false,
        ]);

        $this->actingAs($pelanggan)
            ->get(route('customer.spaces.detail', 'ruang-belum-disetujui'))
            ->assertStatus(404);
    }

    public function test_availability_ignores_expired_holds_and_respects_maintenance_and_disabled_seats(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $shared = Ruangan::query()->where('slug', 'shared-spot')->firstOrFail();

        $tomorrowWib = Carbon::now('Asia/Jakarta')->addDay()->startOfDay();
        $dateYmd = $tomorrowWib->toDateString();

        // Nonaktifkan kursi A1 (rusak)
        $seatA1 = KursiRuangan::query()
            ->where('id_ruangan', $shared->id_ruangan)
            ->where('kode_kursi', 'A1')
            ->firstOrFail();
        $seatA1->update(['status_aktif' => false]);

        // Buat hold kedaluwarsa pada kursi A2 jam 10:00–12:00 (harus diabaikan oleh engine ketersediaan!)
        $seatA2 = KursiRuangan::query()
            ->where('id_ruangan', $shared->id_ruangan)
            ->where('kode_kursi', 'A2')
            ->firstOrFail();

        $expiredTx = Transaksi::query()->create([
            'kode_transaksi' => 'PGW-EXP-001',
            'id_pelanggan' => $pelanggan->id_pengguna,
            'id_ruangan' => $shared->id_ruangan,
            'sumber_transaksi' => 'online',
            'waktu_mulai' => $tomorrowWib->copy()->setTime(10, 0),
            'waktu_selesai' => $tomorrowWib->copy()->setTime(12, 0),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 100000,
            'subtotal_menu' => 0,
            'total_bayar' => 100000,
            'snapshot_harga' => ['note' => 'expired'],
            'status_transaksi' => 'menunggu_pembayaran',
            'batas_waktu_bayar' => now()->subMinutes(5),
        ]);

        $expiredTx->detailKursi()->create([
            'id_ruangan' => $shared->id_ruangan,
            'id_kursi' => $seatA2->id_kursi,
        ]);

        // Blokir maintenance jam 15:00–17:00
        PengecualianJadwalRuangan::query()->create([
            'id_ruangan' => $shared->id_ruangan,
            'waktu_mulai' => $tomorrowWib->copy()->setTime(15, 0),
            'waktu_selesai' => $tomorrowWib->copy()->setTime(17, 0),
            'jenis_blokir' => 'maintenance',
            'alasan' => 'Perbaikan AC',
        ]);

        $response = $this->actingAs($pelanggan)
            ->getJson(route('customer.spaces.availability', [
                'id' => 'shared-spot',
                'date' => $dateYmd,
                'start_hour' => 10,
                'duration' => 2,
            ]));

        $response->assertStatus(200);

        $slots = collect($response->json('data.availability.time_slots'))->keyBy('value');
        $this->assertFalse($slots[10]['reserved']);
        $this->assertTrue($slots[15]['reserved']);
        $this->assertSame('maintenance', $slots[15]['reason']);
        $this->assertTrue($slots[16]['reserved']);

        $allSeats = collect($response->json('data.availability.seat_zones'))
            ->flatMap(fn (array $z) => array_merge($z['top'], $z['bottom']))
            ->keyBy('code');

        // A1 rusak -> booked=true; A2 hanya di-hold oleh transaksi expired -> booked=false!
        $this->assertTrue($allSeats['A1']['booked']);
        $this->assertSame('rusak', $allSeats['A1']['status']);
        $this->assertFalse($allSeats['A2']['booked']);
        $this->assertSame('tersedia', $allSeats['A2']['status']);
    }

    public function test_shared_booking_calculates_4h_tiered_rate_locks_seats_holds_points_and_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $shared = Ruangan::query()->where('slug', 'shared-spot')->firstOrFail();

        $seats = KursiRuangan::query()
            ->where('id_ruangan', $shared->id_ruangan)
            ->whereIn('kode_kursi', ['A1', 'A2'])
            ->get();
        $paket = PaketMenu::query()->where('slug', 'fresh-focus-combo')->firstOrFail();
        $addon = Menu::query()->where('slug', 'butterscotch-sea-salt-latte')->firstOrFail();
        $bonus = MenuBonusRuangan::query()->where('id_ruangan', $shared->id_ruangan)->firstOrFail();

        $dateYmd = Carbon::now('Asia/Jakarta')->addDay()->toDateString();

        $payload = [
            'date' => $dateYmd,
            'start_hour' => 10,
            'duration' => 4, // Paket sesi_4_jam = Rp180.000 × 2 kursi = Rp360.000
            'participants' => 2,
            'seat_ids' => $seats->pluck('id_kursi')->all(),
            'paket_menu_id' => $paket->id_paket_menu, // Rp50.000
            'bonus_id' => $bonus->id_bonus, // 2 × 1 gratis Rp0
            'addons' => [
                ['id_menu' => $addon->id_menu, 'qty' => 2], // 2 × Rp35.000 = Rp70.000
            ],
            'poin_digunakan' => 100, // 100 × Rp100 = Rp10.000 diskon
            'agree_snk' => true,
        ];

        $response = $this->actingAs($pelanggan)
            ->withHeader('Idempotency-Key', 'idem-shared-001')
            ->postJson(route('customer.spaces.store', 'shared-spot'), $payload);

        $response->assertStatus(201);
        $data = $response->json('data');

        // Verifikasi kalkulasi server-side
        $this->assertSame(360000, $data['subtotal_ruangan']);
        $this->assertSame(120000, $data['subtotal_menu']); // 50.000 + 70.000
        $this->assertSame(100, $data['poin_digunakan']);
        $this->assertSame(10000, $data['nilai_diskon_poin']);
        $this->assertSame(470000, $data['total_bayar']);
        $this->assertSame('menunggu_pembayaran', $data['status_transaksi']);
        $this->assertEqualsCanonicalizing(['A1', 'A2'], $data['kursi']);

        $transaksiId = $data['id_transaksi'];
        $this->assertDatabaseCount('detail_transaksi_kursi', 2);
        $this->assertDatabaseHas('tahan_poin', [
            'id_transaksi' => $transaksiId,
            'jumlah_poin' => 100,
            'status_tahan' => 'ditahan',
        ]);
        $this->assertDatabaseHas('detail_transaksi_menu', [
            'id_transaksi' => $transaksiId,
            'id_bonus' => $bonus->id_bonus,
            'jumlah' => 2,
            'jumlah_gratis' => 2,
            'subtotal' => 0,
        ]);
        $this->assertDatabaseHas('pembayaran', [
            'id_transaksi' => $transaksiId,
            'kunci_idempoten' => 'idem-shared-001',
            'jumlah_dibayar' => 470000,
            'status_pembayaran' => 'menunggu',
        ]);

        // Retry dengan Idempotency-Key yang sama -> mengembalikan transaksi sama (tidak buat transaksi ganda)
        $retry = $this->actingAs($pelanggan)
            ->withHeader('Idempotency-Key', 'idem-shared-001')
            ->postJson(route('customer.spaces.store', 'shared-spot'), $payload);

        $retry->assertStatus(201);
        $this->assertSame($transaksiId, $retry->json('data.id_transaksi'));
        $this->assertDatabaseCount('transaksi', 1);
    }

    public function test_private_booking_uses_flat_8h_rate_and_blocks_overlapping_customer_and_hold_griefing(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pelangganA = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $pelangganB = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();
        Poin::query()->create(['id_pengguna' => $pelangganB->id_pengguna, 'total_poin' => 0, 'poin_hutang' => 0]);

        $dateYmd = Carbon::now('Asia/Jakarta')->addDays(2)->toDateString();

        // Pelanggan A memesan Private Space 8 jam untuk 6 orang -> tarif flat seharian_8_jam Rp1.280.000 (tidak dikalikan 6)
        $resA = $this->actingAs($pelangganA)
            ->postJson(route('customer.spaces.store', 'private-space'), [
                'date' => $dateYmd,
                'start_hour' => 9,
                'duration' => 8,
                'participants' => 6,
                'agree_snk' => true,
            ]);

        $resA->assertStatus(201);
        $this->assertSame(1280000, $resA->json('data.subtotal_ruangan'));
        $transaksiA = Transaksi::query()->findOrFail($resA->json('data.id_transaksi'));

        // Anti Hold Griefing: Pelanggan A mencoba membuat hold ke-2 saat hold pertama masih aktif -> 409
        $this->actingAs($pelangganA)
            ->postJson(route('customer.spaces.store', 'chill-corner'), [
                'date' => $dateYmd,
                'start_hour' => 10,
                'duration' => 1,
                'participants' => 2,
                'agree_snk' => true,
            ])
            ->assertStatus(409);

        // Anti Double Booking: Pelanggan B mencoba memesan Private Space di jam overlap -> 409
        $this->flushSession()
            ->actingAs($pelangganB)
            ->postJson(route('customer.spaces.store', 'private-space'), [
                'date' => $dateYmd,
                'start_hour' => 12,
                'duration' => 2,
                'participants' => 4,
                'agree_snk' => true,
            ])
            ->assertStatus(409);

        // Anti-IDOR: Pelanggan B dilarang membatalkan hold milik Pelanggan A -> 403
        $this->flushSession()
            ->actingAs($pelangganB)
            ->postJson(route('customer.spaces.cancel-hold', $transaksiA))
            ->assertStatus(403);

        // Pelanggan A membatalkan hold miliknya -> slot langsung bebas!
        $this->flushSession()
            ->actingAs($pelangganA)
            ->postJson(route('customer.spaces.cancel-hold', $transaksiA))
            ->assertStatus(200)
            ->assertJsonPath('data.status_transaksi', 'dibatalkan');

        // Sekarang Pelanggan B berhasil memesan Private Space di jam yang sama
        $this->flushSession()
            ->actingAs($pelangganB)
            ->postJson(route('customer.spaces.store', 'private-space'), [
                'date' => $dateYmd,
                'start_hour' => 12,
                'duration' => 2,
                'participants' => 4,
                'agree_snk' => true,
            ])
            ->assertStatus(201);
    }

    public function test_booking_beyond_30_days_advance_is_rejected(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();

        $tooFarDate = Carbon::now('Asia/Jakarta')->addDays(35)->toDateString();

        $this->actingAs($pelanggan)
            ->postJson(route('customer.spaces.store', 'chill-corner'), [
                'date' => $tooFarDate,
                'start_hour' => 10,
                'duration' => 1,
                'participants' => 2,
                'agree_snk' => true,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('date');
    }
}
