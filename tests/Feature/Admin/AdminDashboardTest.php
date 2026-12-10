<?php

namespace Tests\Feature\Admin;

use App\Models\DetailTransaksiMenu;
use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\PermintaanPersetujuan;
use App\Models\Refund;
use App\Models\Ruangan;
use App\Models\Transaksi;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_renders_real_metrics_charts_submissions_and_top_products_from_database(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = Pengguna::query()->where('email', 'admin@pangrangoweb.id')->firstOrFail();
        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $room = Ruangan::query()->where('slug', 'private-space')->firstOrFail();
        $menu = Menu::query()->orderBy('id_menu')->firstOrFail();

        // Pelanggan dilarang membuka beranda admin
        $this->actingAs($pelanggan)
            ->get(route('admin.dashboard'))
            ->assertStatus(403);

        $nowWib = Carbon::now('Asia/Jakarta');

        // 1. Buat transaksi booking ruangan hari ini (Rp200.000)
        $roomTx = Transaksi::query()->create([
            'kode_transaksi' => 'PGW-ADM-TODAY-01',
            'nomor_invoice' => 'INV-ADM-01',
            'id_pelanggan' => $pelanggan->id_pengguna,
            'id_ruangan' => $room->id_ruangan,
            'sumber_transaksi' => 'online',
            'waktu_mulai' => $nowWib->copy()->setTime(11, 0),
            'waktu_selesai' => $nowWib->copy()->setTime(12, 0),
            'jumlah_orang' => 4,
            'subtotal_ruangan' => 200000,
            'subtotal_menu' => 0,
            'total_bayar' => 200000,
            'snapshot_harga' => [],
            'status_transaksi' => 'terkonfirmasi',
        ]);

        // 2. Buat transaksi menu bulan ini (2x menu = Rp70.000)
        $menuTx = Transaksi::query()->create([
            'kode_transaksi' => 'MNU-ADM-MONTH-02',
            'nomor_invoice' => 'INV-ADM-02',
            'id_pelanggan' => $pelanggan->id_pengguna,
            'id_ruangan' => $room->id_ruangan,
            'sumber_transaksi' => 'online',
            'waktu_mulai' => $nowWib->copy(),
            'waktu_selesai' => $nowWib->copy()->addHour(),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 0,
            'subtotal_menu' => 70000,
            'total_bayar' => 70000,
            'snapshot_harga' => ['tipe_pesanan' => 'menu'],
            'status_transaksi' => 'selesai',
        ]);

        DetailTransaksiMenu::query()->create([
            'id_transaksi' => $menuTx->id_transaksi,
            'id_menu' => $menu->id_menu,
            'nama_item_saat_pesan' => $menu->nama_menu,
            'jumlah' => 2,
            'jumlah_gratis' => 0,
            'harga_satuan_saat_pesan' => 35000,
            'subtotal' => 70000,
            'status_penyajian' => 'disajikan',
        ]);

        // 3. Buat 1 pengajuan refund menunggu
        $pembayaran = Pembayaran::query()->create([
            'id_transaksi' => $roomTx->id_transaksi,
            'kode_order' => 'ORD-ADM-01',
            'penyedia_pembayaran' => 'midtrans',
            'metode_pembayaran' => 'qris',
            'jumlah_dibayar' => 200000,
            'mata_uang' => 'IDR',
            'status_pembayaran' => 'lunas',
            'waktu_bayar' => now(),
            'kunci_idempoten' => 'idem-adm-dash-01',
        ]);

        Refund::query()->create([
            'kode_refund' => 'RFD-ADM-001',
            'id_transaksi' => $roomTx->id_transaksi,
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'id_pengaju' => $pelanggan->id_pengguna,
            'metode_refund' => 'transfer',
            'no_rekening_tujuan' => '1234567890',
            'alasan_refund' => 'Perubahan jadwal mendadak',
            'nominal_kotor' => 200000,
            'potongan_admin' => 20000,
            'total_dana_refund' => 180000,
            'poin_dikembalikan' => 0,
            'poin_ditarik' => 0,
            'status_refund' => 'diajukan',
            'waktu_diajukan' => now(),
        ]);

        // 4. Buat 1 pengajuan perubahan ruangan ke Owner
        $persetujuan = PermintaanPersetujuan::query()->create([
            'jenis_aksi' => 'ruangan_baru',
            'tabel_target' => 'ruangan',
            'id_target' => $room->id_ruangan,
            'data_usulan' => ['nama_ruangan' => 'Ruang Pangrango Sky'],
            'versi_data' => 1,
            'status_persetujuan' => 'menunggu',
            'alasan_pengajuan' => 'Ekspansi lantai 2',
            'id_pengaju' => $admin->id_pengguna,
        ]);

        $expectedMenuCount = Menu::query()->where('status_tersedia', true)->where('status_persetujuan', 'disetujui')->count();
        $expectedSpaceCount = Ruangan::query()->where('status_aktif', true)->where('status_persetujuan', 'disetujui')->count();

        $response = $this->flushSession()
            ->actingAs($admin)
            ->get(route('admin.dashboard'));

        $response->assertStatus(200)
            // Data real dari database
            ->assertSee('1 Booking')
            ->assertSee('Rp 270.000')
            ->assertSee('1 Order')
            ->assertSee('1 Pengajuan')
            ->assertSee("{$expectedMenuCount} Menu")
            ->assertSee("{$expectedSpaceCount} Ruang")
            ->assertSee('CHG-'.str_pad((string) $persetujuan->id_persetujuan, 3, '0', STR_PAD_LEFT))
            ->assertSee('Tambah Ruangan: Ruang Pangrango Sky')
            ->assertSee($room->nama_ruangan)
            ->assertSee($menu->nama_menu)
            // Pastikan data dummy lama sudah tidak ada
            ->assertDontSee('Rp 148,5 Jt')
            ->assertDontSee('Private Room Merapi')
            ->assertDontSee('CHG-014');
    }
}
