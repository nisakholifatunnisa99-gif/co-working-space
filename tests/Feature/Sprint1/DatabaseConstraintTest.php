<?php

namespace Tests\Feature\Sprint1;

use App\Models\AturanPoin;
use App\Models\DetailTransaksiKursi;
use App\Models\KategoriMenu;
use App\Models\KursiRuangan;
use App\Models\LogAudit;
use App\Models\Menu;
use App\Models\MutasiPoin;
use App\Models\Pengguna;
use App\Models\PermintaanPersetujuan;
use App\Models\Poin;
use App\Models\Ruangan;
use App\Models\TarifRuangan;
use App\Models\Transaksi;
use App\Support\ApiResponse;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;
use Tests\TestCase;

class DatabaseConstraintTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_core_tables_exist_and_seeder_is_idempotent(): void
    {
        $expectedTables = [
            'aturan_poin',
            'check_in_out',
            'detail_paket_menu',
            'detail_transaksi_kursi',
            'detail_transaksi_menu',
            'faq',
            'fasilitas',
            'jam_operasional_ruangan',
            'kategori_menu',
            'kode_otp',
            'kursi_ruangan',
            'log_audit',
            'log_webhook_pembayaran',
            'menu',
            'menu_bonus_ruangan',
            'mutasi_poin',
            'paket_menu',
            'pembayaran',
            'pengaturan_sistem',
            'pengecualian_jadwal_ruangan',
            'pengecualian_pembayaran',
            'pengguna',
            'pengguna_shift_kasir',
            'permintaan_persetujuan',
            'poin',
            'refund',
            'riwayat_status_transaksi',
            'ruangan',
            'ruangan_fasilitas',
            'shift_kasir',
            'tahan_poin',
            'tarif_ruangan',
            'transaksi',
        ];

        $tables = collect(DB::select("SELECT tablename FROM pg_tables WHERE schemaname = 'public'"))
            ->pluck('tablename')
            ->reject(fn (string $name) => $name === 'migrations')
            ->sort()
            ->values()
            ->all();

        $this->assertSame($expectedTables, $tables);
        $this->assertCount(33, $tables);

        // Jalankan seeder 2 kali untuk memastikan idempoten
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('pengguna', 7);
        $this->assertDatabaseHas('pengguna', [
            'email' => Pengguna::WALKIN_EMAIL,
            'status_aktif' => false,
            'status_persetujuan' => 'disetujui',
        ]);
        $this->assertDatabaseHas('aturan_poin', [
            'versi' => 1,
            'status_aktif' => true,
            'nominal_per_poin' => 10000,
        ]);
        $this->assertDatabaseHas('pengaturan_sistem', [
            'kunci_pengaturan' => 'durasi_hold_menit',
        ]);
    }

    public function test_database_rejects_active_user_with_pending_approval(): void
    {
        $this->expectException(QueryException::class);

        DB::table('pengguna')->insert([
            'nama' => 'Staf Ilegal',
            'email' => 'ilegal@pangrangoweb.id',
            'kata_sandi' => Hash::make('Password123!'),
            'peran' => 'kasir',
            'status_aktif' => true,
            'status_persetujuan' => 'menunggu',
        ]);
    }

    public function test_database_rejects_invalid_role(): void
    {
        $this->expectException(QueryException::class);

        DB::table('pengguna')->insert([
            'nama' => 'Supervisor Ilegal',
            'email' => 'supervisor@pangrangoweb.id',
            'kata_sandi' => Hash::make('Password123!'),
            'peran' => 'supervisor',
            'status_aktif' => true,
            'status_persetujuan' => 'disetujui',
        ]);
    }

    public function test_database_rejects_multiple_active_aturan_poin(): void
    {
        AturanPoin::query()->create([
            'versi' => 1,
            'status_aktif' => true,
        ]);

        $this->expectException(QueryException::class);

        AturanPoin::query()->create([
            'versi' => 2,
            'status_aktif' => true,
        ]);
    }

    public function test_database_rejects_negative_harga_ruangan_and_seeder_syncs_room_prices(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('ruangan', [
            'slug' => 'chill-corner',
            'harga_ruangan' => 40000,
        ]);
        $this->assertDatabaseHas('ruangan', [
            'slug' => 'shared-spot',
            'harga_ruangan' => 50000,
        ]);
        $this->assertDatabaseHas('ruangan', [
            'slug' => 'private-space',
            'harga_ruangan' => 200000,
        ]);

        // Pastikan PricingService fallback ke ruangan.harga_ruangan saat tarif_ruangan kosong
        $ruangTanpaTarif = Ruangan::query()->create([
            'nama_ruangan' => 'Ruang Fallback Harga',
            'slug' => 'ruang-fallback-harga',
            'jenis_ruangan' => 'private',
            'kapasitas' => 6,
            'harga_ruangan' => 75000,
            'status_persetujuan' => 'disetujui',
            'status_aktif' => true,
        ]);

        $quote = app(\App\Services\PricingService::class)->calculateQuote(
            ruangan: $ruangTanpaTarif,
            durationHours: 2,
            jumlahOrang: 2,
        );
        $this->assertSame(150000, $quote['subtotal_ruangan']);
        $this->assertSame(150000, $quote['total_bayar']);

        $this->expectException(QueryException::class);

        Ruangan::query()->create([
            'nama_ruangan' => 'Ruang Harga Negatif',
            'slug' => 'ruang-harga-negatif',
            'jenis_ruangan' => 'private',
            'kapasitas' => 4,
            'harga_ruangan' => -10000,
            'status_persetujuan' => 'disetujui',
            'status_aktif' => true,
        ]);
    }

    public function test_database_rejects_multiple_active_tarif_for_same_room_and_package(): void
    {
        $ruangan = Ruangan::query()->create([
            'nama_ruangan' => 'Ruang Uji Tarif',
            'slug' => 'ruang-uji-tarif',
            'jenis_ruangan' => 'private',
            'kapasitas' => 4,
            'status_persetujuan' => 'disetujui',
            'status_aktif' => true,
        ]);

        TarifRuangan::query()->create([
            'id_ruangan' => $ruangan->id_ruangan,
            'nama_paket' => 'per_jam',
            'harga_tarif' => 100000,
            'berlaku_sampai' => null,
        ]);

        $this->expectException(QueryException::class);

        TarifRuangan::query()->create([
            'id_ruangan' => $ruangan->id_ruangan,
            'nama_paket' => 'per_jam',
            'harga_tarif' => 120000,
            'berlaku_sampai' => null,
        ]);
    }

    public function test_database_composite_fk_rejects_seat_from_another_room(): void
    {
        $pelanggan = Pengguna::factory()->create();

        $ruangA = Ruangan::query()->create([
            'nama_ruangan' => 'Shared A',
            'slug' => 'shared-a',
            'jenis_ruangan' => 'shared',
            'kapasitas' => 4,
            'status_persetujuan' => 'disetujui',
            'status_aktif' => true,
        ]);

        $ruangB = Ruangan::query()->create([
            'nama_ruangan' => 'Shared B',
            'slug' => 'shared-b',
            'jenis_ruangan' => 'shared',
            'kapasitas' => 4,
            'status_persetujuan' => 'disetujui',
            'status_aktif' => true,
        ]);

        $kursiRuangB = KursiRuangan::query()->create([
            'id_ruangan' => $ruangB->id_ruangan,
            'kode_kursi' => 'B1',
            'status_aktif' => true,
        ]);

        $transaksiRuangA = Transaksi::query()->create([
            'kode_transaksi' => 'PGW-TEST-001',
            'id_pelanggan' => $pelanggan->id_pengguna,
            'id_ruangan' => $ruangA->id_ruangan,
            'sumber_transaksi' => 'online',
            'waktu_mulai' => now()->addDay()->setTime(10, 0),
            'waktu_selesai' => now()->addDay()->setTime(12, 0),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 50000,
            'subtotal_menu' => 0,
            'total_bayar' => 50000,
            'snapshot_harga' => ['tarif' => 25000],
            'status_transaksi' => 'menunggu_pembayaran',
        ]);

        $this->expectException(QueryException::class);

        DetailTransaksiKursi::query()->create([
            'id_transaksi' => $transaksiRuangA->id_transaksi,
            'id_ruangan' => $ruangA->id_ruangan,
            'id_kursi' => $kursiRuangB->id_kursi,
        ]);
    }

    public function test_database_rejects_maker_checker_self_approval(): void
    {
        $owner = Pengguna::factory()->peran(Pengguna::PERAN_OWNER)->create();

        $this->expectException(QueryException::class);

        PermintaanPersetujuan::query()->create([
            'jenis_aksi' => 'ubah_pengaturan',
            'tabel_target' => 'pengaturan_sistem',
            'data_usulan' => ['persen_pajak' => 11],
            'alasan_pengajuan' => 'Uji self-approval',
            'id_pengaju' => $owner->id_pengguna,
            'id_pemeriksa' => $owner->id_pengguna,
        ]);
    }

    public function test_database_rejects_available_menu_before_owner_approval(): void
    {
        $kategori = KategoriMenu::query()->create([
            'nama_kategori' => 'Coffee',
            'slug' => 'coffee-test',
        ]);

        $this->expectException(QueryException::class);

        Menu::query()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_menu' => 'Kopi Pending',
            'slug' => 'kopi-pending',
            'harga' => 25000,
            'status_tersedia' => true,
            'status_persetujuan' => 'menunggu',
        ]);
    }

    public function test_log_audit_and_mutasi_poin_are_append_only(): void
    {
        $pelanggan = Pengguna::factory()->create();

        $log = LogAudit::query()->create([
            'id_pelaku' => $pelanggan->id_pengguna,
            'aksi' => 'uji_audit',
            'modul' => 'pengujian',
            'alamat_ip' => '127.0.0.1',
            'waktu_kejadian' => now(),
        ]);

        try {
            $log->update(['aksi' => 'diubah']);
            $this->fail('LogAudit seharusnya menolak operasi update.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('append-only', $e->getMessage());
        }

        try {
            $log->delete();
            $this->fail('LogAudit seharusnya menolak operasi delete.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('append-only', $e->getMessage());
        }

        $poin = Poin::query()->create([
            'id_pengguna' => $pelanggan->id_pengguna,
            'total_poin' => 100,
            'poin_hutang' => 0,
        ]);

        $mutasi = MutasiPoin::query()->create([
            'id_poin' => $poin->id_poin,
            'kunci_kejadian' => 'TEST-MUTASI-1',
            'perubahan_poin' => 10,
            'jenis_mutasi' => 'dapat',
            'versi_aturan' => 1,
            'keterangan' => 'Uji append-only',
            'waktu_kejadian' => now(),
        ]);

        try {
            $mutasi->update(['perubahan_poin' => 999]);
            $this->fail('MutasiPoin seharusnya menolak operasi update.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('append-only', $e->getMessage());
        }

        try {
            $mutasi->delete();
            $this->fail('MutasiPoin seharusnya menolak operasi delete.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('append-only', $e->getMessage());
        }
    }

    public function test_api_response_helper_follows_v1_contract(): void
    {
        $ok = ApiResponse::success(['status' => 'ok'], ['version' => 'v1'], 201);
        $this->assertSame(201, $ok->getStatusCode());
        $okJson = $ok->getData(true);
        $this->assertSame(['status' => 'ok'], $okJson['data']);
        $this->assertSame(['version' => 'v1'], $okJson['meta']);

        $err = ApiResponse::error('CONFLICT', 'Slot sudah dipesan.', 409, ['slot' => ['Bentrok']], 'req-123');
        $this->assertSame(409, $err->getStatusCode());
        $errJson = $err->getData(true);
        $this->assertSame('CONFLICT', $errJson['error']['code']);
        $this->assertSame('Slot sudah dipesan.', $errJson['error']['message']);
        $this->assertSame(['slot' => ['Bentrok']], $errJson['error']['fields']);
        $this->assertSame('req-123', $errJson['error']['request_id']);
    }
}
