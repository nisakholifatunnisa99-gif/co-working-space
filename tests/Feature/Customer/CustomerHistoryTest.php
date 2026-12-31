<?php

namespace Tests\Feature\Customer;

use App\Models\DetailTransaksiMenu;
use App\Models\KursiRuangan;
use App\Models\Menu;
use App\Models\MutasiPoin;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Poin;
use App\Models\Ruangan;
use App\Models\TahanPoin;
use App\Models\Transaksi;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_point_history_displays_real_balance_active_holds_mutations_and_filters_with_anti_idor(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $otherCustomer = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();

        $poinPelanggan = Poin::query()->where('id_pengguna', $pelanggan->id_pengguna)->firstOrFail();
        $poinOther = Poin::query()->create([
            'id_pengguna' => $otherCustomer->id_pengguna,
            'total_poin' => 999,
            'poin_hutang' => 0,
        ]);

        $room = Ruangan::query()->where('slug', 'shared-spot')->firstOrFail();
        $nowWib = Carbon::now('Asia/Jakarta');

        // Transaksi menu yang menghasilkan poin
        $menuTx = Transaksi::query()->create([
            'kode_transaksi' => 'MNU-TEST-1001',
            'nomor_invoice' => 'INV-TEST-1001',
            'id_pelanggan' => $pelanggan->id_pengguna,
            'id_ruangan' => $room->id_ruangan,
            'sumber_transaksi' => 'online',
            'waktu_mulai' => $nowWib->copy()->subHours(2),
            'waktu_selesai' => $nowWib->copy()->subHour(),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 0,
            'subtotal_menu' => 100000,
            'poin_digunakan' => 0,
            'nilai_diskon_poin' => 0,
            'pajak' => 0,
            'poin_didapatkan' => 10,
            'total_bayar' => 100000,
            'snapshot_harga' => ['tipe_pesanan' => 'menu'],
            'status_transaksi' => 'terkonfirmasi',
        ]);

        // Transaksi booking yang sedang menahan 50 poin (hold 15 menit aktif)
        $holdTx = Transaksi::query()->create([
            'kode_transaksi' => 'PGW-HOLD-2002',
            'id_pelanggan' => $pelanggan->id_pengguna,
            'id_ruangan' => $room->id_ruangan,
            'sumber_transaksi' => 'online',
            'waktu_mulai' => $nowWib->copy()->addDay()->setTime(10, 0),
            'waktu_selesai' => $nowWib->copy()->addDay()->setTime(12, 0),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 100000,
            'subtotal_menu' => 0,
            'poin_digunakan' => 50,
            'nilai_diskon_poin' => 5000,
            'pajak' => 0,
            'poin_didapatkan' => 0,
            'total_bayar' => 95000,
            'snapshot_harga' => ['ruangan' => ['nama_ruangan' => $room->nama_ruangan]],
            'status_transaksi' => 'menunggu_pembayaran',
            'batas_waktu_bayar' => now()->addMinutes(12),
        ]);

        TahanPoin::query()->create([
            'id_poin' => $poinPelanggan->id_poin,
            'id_transaksi' => $holdTx->id_transaksi,
            'jumlah_poin' => 50,
            'status_tahan' => 'ditahan',
            'waktu_kedaluwarsa' => now()->addMinutes(12),
        ]);

        // Mutasi milik pelanggan login (perolehan, penukaran, dan penyesuaian tanpa id_transaksi)
        MutasiPoin::query()->create([
            'id_poin' => $poinPelanggan->id_poin,
            'id_transaksi' => $menuTx->id_transaksi,
            'kunci_kejadian' => 'earn_MNU-TEST-1001',
            'perubahan_poin' => 10,
            'jenis_mutasi' => 'dapat',
            'versi_aturan' => 1,
            'keterangan' => 'Pesanan Menu F&B (MNU-TEST-1001)',
            'id_pelaku' => $pelanggan->id_pengguna,
            'waktu_kejadian' => now()->subHours(2),
        ]);

        MutasiPoin::query()->create([
            'id_poin' => $poinPelanggan->id_poin,
            'id_transaksi' => null,
            'kunci_kejadian' => 'bonus_welcome_pelanggan',
            'perubahan_poin' => 25,
            'jenis_mutasi' => 'penyesuaian',
            'versi_aturan' => 1,
            'keterangan' => 'Bonus Loyalti Member Baru',
            'id_pelaku' => $pelanggan->id_pengguna,
            'waktu_kejadian' => now()->subDay(),
        ]);

        MutasiPoin::query()->create([
            'id_poin' => $poinPelanggan->id_poin,
            'id_transaksi' => $holdTx->id_transaksi,
            'kunci_kejadian' => 'tukar_prev_tx',
            'perubahan_poin' => -30,
            'jenis_mutasi' => 'tukar',
            'versi_aturan' => 1,
            'keterangan' => 'Penukaran poin sebelumnya',
            'id_pelaku' => $pelanggan->id_pengguna,
            'waktu_kejadian' => now()->subHours(5),
        ]);

        // Mutasi milik pelanggan lain (TIDAK boleh muncul!)
        MutasiPoin::query()->create([
            'id_poin' => $poinOther->id_poin,
            'id_transaksi' => null,
            'kunci_kejadian' => 'other_secret_point',
            'perubahan_poin' => 777,
            'jenis_mutasi' => 'dapat',
            'versi_aturan' => 1,
            'keterangan' => 'RAHASIA_PELANGGAN_LAIN',
            'id_pelaku' => $otherCustomer->id_pengguna,
            'waktu_kejadian' => now(),
        ]);

        // Halaman utama riwayat poin menampilkan saldo asli (320), poin siap pakai (270), hold (50), & seluruh mutasi milik sendiri
        $this->actingAs($pelanggan)
            ->get(route('customer.points'))
            ->assertStatus(200)
            ->assertSee('320 Poin')
            ->assertSee('270 Poin')
            ->assertSee('50 poin sedang ditahan')
            ->assertSee('PGW-HOLD-2002')
            ->assertSee('MNU-TEST-1001')
            ->assertSee('Bonus Loyalti Member Baru')
            ->assertSee('+35 Poin')
            ->assertDontSee('RAHASIA_PELANGGAN_LAIN');

        // Filter tipe mutasi = tukar
        $this->actingAs($pelanggan)
            ->get(route('customer.points', ['type' => 'tukar']))
            ->assertStatus(200)
            ->assertSee('Penukaran Poin')
            ->assertSee('-30 Poin')
            ->assertDontSee('Bonus Loyalti Member Baru');

        // Pencarian berdasarkan kode transaksi
        $this->actingAs($pelanggan)
            ->get(route('customer.points', ['search' => 'MNU-TEST-1001']))
            ->assertStatus(200)
            ->assertSee('MNU-TEST-1001')
            ->assertDontSee('Bonus Loyalti Member Baru');

        // Filter rentang Tanggal Mulai & Tanggal Akhir (hanya hari ini -> tidak termasuk mutasi kemarin)
        $todayYmd = $nowWib->toDateString();
        $this->actingAs($pelanggan)
            ->get(route('customer.points', ['date_start' => $todayYmd, 'date_end' => $todayYmd]))
            ->assertStatus(200)
            ->assertSee('Tanggal Mulai')
            ->assertSee('Tanggal Akhir')
            ->assertSee('MNU-TEST-1001')
            ->assertDontSee('Bonus Loyalti Member Baru');

        // Filter kombinasi yang menghasilkan kosong -> menampilkan empty state tanpa error
        $this->actingAs($pelanggan)
            ->get(route('customer.points', ['search' => 'booki', 'type' => 'tukar', 'date_start' => '', 'date_end' => '']))
            ->assertStatus(200)
            ->assertSee('Tidak ada mutasi poin yang cocok dengan filter periode atau pencarian Anda.');
    }

    public function test_order_history_displays_room_and_menu_orders_from_database_with_anti_idor_and_expired_hold_handling(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $otherCustomer = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();
        $shared = Ruangan::query()->where('slug', 'shared-spot')->firstOrFail();
        $seat = KursiRuangan::query()->where('id_ruangan', $shared->id_ruangan)->where('kode_kursi', 'A1')->firstOrFail();
        $menu = Menu::query()->firstOrFail();

        $nowWib = Carbon::now('Asia/Jakarta');

        // 1. Pesanan menu terkonfirmasi milik pelanggan
        $menuTx = Transaksi::query()->create([
            'kode_transaksi' => 'MNU-HIST-001',
            'nomor_invoice' => 'INV-MNU-001',
            'id_pelanggan' => $pelanggan->id_pengguna,
            'id_ruangan' => $shared->id_ruangan,
            'sumber_transaksi' => 'online',
            'waktu_mulai' => $nowWib->copy()->subHours(3),
            'waktu_selesai' => $nowWib->copy()->subHours(2),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 0,
            'subtotal_menu' => 70000,
            'poin_didapatkan' => 7,
            'total_bayar' => 70000,
            'snapshot_harga' => [
                'tipe_pesanan' => 'menu',
                'lokasi_antar' => 'Shared Spot',
                'channel_pembayaran' => 'GoPay',
            ],
            'status_transaksi' => 'terkonfirmasi',
        ]);

        DetailTransaksiMenu::query()->create([
            'id_transaksi' => $menuTx->id_transaksi,
            'id_menu' => $menu->id_menu,
            'nama_item_saat_pesan' => $menu->nama_menu,
            'jumlah' => 2,
            'jumlah_gratis' => 0,
            'harga_satuan_saat_pesan' => 35000,
            'subtotal' => 70000,
            'status_penyajian' => 'diproses',
        ]);

        Pembayaran::query()->create([
            'id_transaksi' => $menuTx->id_transaksi,
            'kode_order' => 'PAY-MNU-HIST-001',
            'penyedia_pembayaran' => 'midtrans',
            'metode_pembayaran' => 'e_wallet',
            'jumlah_dibayar' => 70000,
            'mata_uang' => 'IDR',
            'status_pembayaran' => 'lunas',
            'waktu_bayar' => now()->subHours(3),
            'kunci_idempoten' => 'idem-mnu-hist-001',
        ]);

        // 2. Pesanan ruangan yang hold 15 menitnya sudah lewat -> tampil sebagai Kedaluwarsa
        $expiredRoomTx = Transaksi::query()->create([
            'kode_transaksi' => 'PGW-EXPIRED-002',
            'id_pelanggan' => $pelanggan->id_pengguna,
            'id_ruangan' => $shared->id_ruangan,
            'sumber_transaksi' => 'online',
            'waktu_mulai' => $nowWib->copy()->addDay()->setTime(13, 0),
            'waktu_selesai' => $nowWib->copy()->addDay()->setTime(15, 0),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 100000,
            'subtotal_menu' => 0,
            'total_bayar' => 100000,
            'snapshot_harga' => ['ruangan' => ['nama_ruangan' => $shared->nama_ruangan]],
            'status_transaksi' => 'menunggu_pembayaran',
            'batas_waktu_bayar' => now()->subMinutes(10),
        ]);

        $expiredRoomTx->detailKursi()->create([
            'id_ruangan' => $shared->id_ruangan,
            'id_kursi' => $seat->id_kursi,
        ]);

        // 3. Pesanan milik pelanggan lain (TIDAK boleh bocor)
        Transaksi::query()->create([
            'kode_transaksi' => 'PGW-OTHER-SECRET-999',
            'id_pelanggan' => $otherCustomer->id_pengguna,
            'id_ruangan' => $shared->id_ruangan,
            'sumber_transaksi' => 'online',
            'waktu_mulai' => $nowWib->copy()->addDay()->setTime(9, 0),
            'waktu_selesai' => $nowWib->copy()->addDay()->setTime(10, 0),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 50000,
            'subtotal_menu' => 0,
            'total_bayar' => 50000,
            'snapshot_harga' => [],
            'status_transaksi' => 'terkonfirmasi',
        ]);

        // Cek halaman Riwayat Pesanan
        $this->actingAs($pelanggan)
            ->get(route('customer.orders'))
            ->assertStatus(200)
            ->assertSee($menuTx->orderNumber())
            ->assertSee($expiredRoomTx->orderNumber())
            ->assertSee('MNU-HIST-001')
            ->assertSee('INV-MNU-001')
            ->assertSee($menu->nama_menu)
            ->assertSee('PGW-EXPIRED-002')
            ->assertSee('Kedaluwarsa')
            ->assertSee('A1')
            ->assertSee('Lihat Struk')
            ->assertDontSee('PGW-OTHER-SECRET-999');

        // Cek halaman Dashboard Pelanggan terhubung ke Riwayat Pesanan & Riwayat Poin
        $this->actingAs($pelanggan)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee(route('customer.orders'))
            ->assertSee(route('customer.points'))
            ->assertSee('MNU-HIST-001')
            ->assertSee('PGW-EXPIRED-002')
            ->assertSee('Kedaluwarsa')
            ->assertDontSee('PGW-OTHER-SECRET-999');
    }
}
