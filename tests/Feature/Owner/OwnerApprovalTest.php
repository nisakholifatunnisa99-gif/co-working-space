<?php

namespace Tests\Feature\Owner;

use App\Models\KategoriMenu;
use App\Models\LogAudit;
use App\Models\Menu;
use App\Models\PaketMenu;
use App\Models\Pengguna;
use App\Models\PermintaanPersetujuan;
use App\Models\Ruangan;
use App\Models\TarifRuangan;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerApprovalTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $owner;

    private Pengguna $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        $this->owner = Pengguna::query()->where('email', 'owner@pangrangoweb.id')->firstOrFail();
        $this->admin = Pengguna::query()->where('email', 'admin@pangrangoweb.id')->firstOrFail();
    }

    public function test_owner_can_view_real_approvals_excluding_refunds(): void
    {
        $ruangan = Ruangan::query()->create([
            'nama_ruangan' => 'Studio Fokus Baru',
            'slug' => 'studio-fokus-baru',
            'deskripsi' => 'Ruang baru untuk podcast & rapat.',
            'jenis_ruangan' => 'private',
            'kapasitas' => 6,
            'harga_ruangan' => 175000,
            'status_persetujuan' => 'menunggu',
            'id_pengaju' => $this->admin->id_pengguna,
            'status_aktif' => false,
            'versi' => 1,
        ]);

        $roomApproval = PermintaanPersetujuan::query()->create([
            'jenis_aksi' => 'ruangan_baru',
            'tabel_target' => 'ruangan',
            'id_target' => $ruangan->id_ruangan,
            'data_usulan' => [
                'nama_ruangan' => 'Studio Fokus Baru',
                'jenis_ruangan' => 'private',
                'kapasitas' => 6,
                'harga_ruangan' => 175000,
            ],
            'versi_data' => 1,
            'status_persetujuan' => 'menunggu',
            'alasan_pengajuan' => 'Kebutuhan ruang meeting baru',
            'id_pengaju' => $this->admin->id_pengguna,
        ]);

        $refundApproval = PermintaanPersetujuan::query()->create([
            'jenis_aksi' => 'refund',
            'tabel_target' => 'refund',
            'id_target' => 999,
            'data_usulan' => ['nominal' => 50000],
            'versi_data' => 1,
            'status_persetujuan' => 'menunggu',
            'alasan_pengajuan' => 'Permintaan refund dummy',
            'id_pengaju' => $this->admin->id_pengguna,
        ]);

        $response = $this->actingAs($this->owner)->get(route('owner.approvals'));

        $response->assertOk();
        $response->assertSee('Studio Fokus Baru');
        $response->assertSee('Rp 175.000');
        $response->assertSee('CHG-'.str_pad((string) $roomApproval->id_persetujuan, 3, '0', STR_PAD_LEFT));
        $response->assertDontSee('Permintaan refund dummy');

        // Non-owner forbidden
        $this->actingAs($this->admin)
            ->get(route('owner.approvals'))
            ->assertForbidden();

        // Owner cannot process refund approval through owner endpoint
        $this->actingAs($this->owner)
            ->patchJson(route('owner.approvals.approve', ['permintaanPersetujuan' => $refundApproval->id_persetujuan]))
            ->assertStatus(422)
            ->assertJson(['ok' => false]);
    }

    public function test_owner_approving_new_room_activates_room_and_records_audit(): void
    {
        $ruangan = Ruangan::query()->create([
            'nama_ruangan' => 'Meeting Pod Selatan',
            'slug' => 'meeting-pod-selatan',
            'deskripsi' => 'Ruang privat kecil.',
            'jenis_ruangan' => 'private',
            'kapasitas' => 4,
            'harga_ruangan' => 120000,
            'status_persetujuan' => 'menunggu',
            'id_pengaju' => $this->admin->id_pengguna,
            'status_aktif' => false,
            'versi' => 1,
        ]);

        $approval = PermintaanPersetujuan::query()->create([
            'jenis_aksi' => 'ruangan_baru',
            'tabel_target' => 'ruangan',
            'id_target' => $ruangan->id_ruangan,
            'data_usulan' => [
                'nama_ruangan' => 'Meeting Pod Selatan',
                'kapasitas' => 4,
                'harga_ruangan' => 120000,
            ],
            'versi_data' => 1,
            'status_persetujuan' => 'menunggu',
            'alasan_pengajuan' => 'Menambah opsi ruang privat 4 orang',
            'id_pengaju' => $this->admin->id_pengguna,
        ]);

        $response = $this->actingAs($this->owner)
            ->patchJson(route('owner.approvals.approve', ['permintaanPersetujuan' => $approval->id_persetujuan]), [
                'catatan_keputusan' => 'Oke, langsung aktifkan untuk weekend ini.',
            ]);

        $response->assertOk()
            ->assertJson([
                'ok' => true,
                'pending_count' => 0,
                'approval' => [
                    'status' => 'Disetujui',
                    'decision_note' => 'Oke, langsung aktifkan untuk weekend ini.',
                ],
            ]);

        $approval->refresh();
        $ruangan->refresh();

        $this->assertSame('disetujui', $approval->status_persetujuan);
        $this->assertSame((int) $this->owner->id_pengguna, (int) $approval->id_pemeriksa);
        $this->assertSame('Oke, langsung aktifkan untuk weekend ini.', $approval->catatan_keputusan);
        $this->assertNotNull($approval->waktu_diputuskan);

        $this->assertSame('disetujui', $ruangan->status_persetujuan);
        $this->assertTrue((bool) $ruangan->status_aktif);
        $this->assertNull($ruangan->alasan_penolakan);

        $this->assertTrue(
            LogAudit::query()
                ->where('aksi', 'setujui_persetujuan_perubahan')
                ->where('tabel_target', 'permintaan_persetujuan')
                ->where('id_target', $approval->id_persetujuan)
                ->exists()
        );

        // Double-approve rejected
        $this->actingAs($this->owner)
            ->patchJson(route('owner.approvals.approve', ['permintaanPersetujuan' => $approval->id_persetujuan]))
            ->assertStatus(422)
            ->assertJson(['ok' => false]);
    }

    public function test_owner_approving_new_menu_and_package_makes_them_available(): void
    {
        $kategoriCoffee = KategoriMenu::query()->where('slug', 'coffee')->firstOrFail();
        $kategoriPaket = KategoriMenu::query()->where('slug', 'paket')->firstOrFail();

        $menu = Menu::query()->create([
            'id_kategori' => $kategoriCoffee->id_kategori,
            'nama_menu' => 'Oat Matcha Espresso',
            'slug' => 'oat-matcha-espresso',
            'deskripsi' => 'Matcha susu oat dengan shot espresso.',
            'harga' => 38000,
            'status_tersedia' => false,
            'tampil_beranda' => false,
            'status_persetujuan' => 'menunggu',
            'id_pengaju' => $this->admin->id_pengguna,
            'versi' => 1,
        ]);

        $menuApproval = PermintaanPersetujuan::query()->create([
            'jenis_aksi' => 'menu_baru',
            'tabel_target' => 'menu',
            'id_target' => $menu->id_menu,
            'data_usulan' => ['nama_menu' => 'Oat Matcha Espresso', 'harga' => 38000],
            'versi_data' => 1,
            'status_persetujuan' => 'menunggu',
            'alasan_pengajuan' => 'Menu musiman baru',
            'id_pengaju' => $this->admin->id_pengguna,
        ]);

        $paket = PaketMenu::query()->create([
            'id_kategori' => $kategoriPaket->id_kategori,
            'nama_paket' => 'Morning Boost Set',
            'slug' => 'morning-boost-set',
            'deskripsi' => 'Kopi pagi + croissant.',
            'harga' => 52000,
            'status_tersedia' => false,
            'tampil_beranda' => false,
            'status_persetujuan' => 'menunggu',
            'id_pengaju' => $this->admin->id_pengguna,
            'versi' => 1,
        ]);

        $paketApproval = PermintaanPersetujuan::query()->create([
            'jenis_aksi' => 'paket_menu_baru',
            'tabel_target' => 'paket_menu',
            'id_target' => $paket->id_paket_menu,
            'data_usulan' => ['nama_paket' => 'Morning Boost Set', 'harga' => 52000],
            'versi_data' => 1,
            'status_persetujuan' => 'menunggu',
            'alasan_pengajuan' => 'Promo sarapan kerja',
            'id_pengaju' => $this->admin->id_pengguna,
        ]);

        $this->actingAs($this->owner)
            ->patchJson(route('owner.approvals.approve', ['permintaanPersetujuan' => $menuApproval->id_persetujuan]))
            ->assertOk()
            ->assertJson(['ok' => true, 'pending_count' => 1]);

        $this->actingAs($this->owner)
            ->patchJson(route('owner.approvals.approve', ['permintaanPersetujuan' => $paketApproval->id_persetujuan]))
            ->assertOk()
            ->assertJson(['ok' => true, 'pending_count' => 0]);

        $menu->refresh();
        $paket->refresh();

        $this->assertSame('disetujui', $menu->status_persetujuan);
        $this->assertTrue((bool) $menu->status_tersedia);

        $this->assertSame('disetujui', $paket->status_persetujuan);
        $this->assertTrue((bool) $paket->status_tersedia);
    }

    public function test_owner_approving_tariff_and_menu_price_updates_applies_new_values(): void
    {
        $ruangan = Ruangan::query()->where('slug', 'private-space')->firstOrFail();
        $menu = Menu::query()->where('slug', 'butterscotch-sea-salt-latte')->firstOrFail();

        $tarifApproval = PermintaanPersetujuan::query()->create([
            'jenis_aksi' => 'ubah_tarif',
            'tabel_target' => 'ruangan',
            'id_target' => $ruangan->id_ruangan,
            'data_usulan' => [
                'harga_ruangan' => 225000,
                'harga_sesi_4_jam' => 800000,
                'kapasitas' => 12,
            ],
            'versi_data' => $ruangan->versi,
            'status_persetujuan' => 'menunggu',
            'alasan_pengajuan' => 'Upgrade proyektor 4K & tambahan 2 kursi',
            'id_pengaju' => $this->admin->id_pengguna,
        ]);

        $menuPriceApproval = PermintaanPersetujuan::query()->create([
            'jenis_aksi' => 'ubah_harga_menu',
            'tabel_target' => 'menu',
            'id_target' => $menu->id_menu,
            'data_usulan' => [
                'harga' => 39000,
                'harga_promo' => 36000,
            ],
            'versi_data' => $menu->versi,
            'status_persetujuan' => 'menunggu',
            'alasan_pengajuan' => 'Penyesuaian bahan baku',
            'id_pengaju' => $this->admin->id_pengguna,
        ]);

        $this->actingAs($this->owner)
            ->patchJson(route('owner.approvals.approve', ['permintaanPersetujuan' => $tarifApproval->id_persetujuan]))
            ->assertOk();

        $this->actingAs($this->owner)
            ->patchJson(route('owner.approvals.approve', ['permintaanPersetujuan' => $menuPriceApproval->id_persetujuan]))
            ->assertOk();

        $ruangan->refresh();
        $menu->refresh();

        $this->assertSame(225000, (int) $ruangan->harga_ruangan);
        $this->assertSame(12, (int) $ruangan->kapasitas);
        $this->assertSame(
            800000,
            (int) TarifRuangan::query()
                ->where('id_ruangan', $ruangan->id_ruangan)
                ->where('nama_paket', 'sesi_4_jam')
                ->whereNull('berlaku_sampai')
                ->value('harga_tarif')
        );

        $this->assertSame(39000, (int) $menu->harga);
        $this->assertSame(36000, (int) $menu->harga_promo);
    }

    public function test_owner_rejecting_submission_requires_reason_updates_target_and_shows_in_admin_history(): void
    {
        $kategori = KategoriMenu::query()->where('slug', 'snack')->firstOrFail();

        $menu = Menu::query()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_menu' => 'Truffle Fries Deluxe',
            'slug' => 'truffle-fries-deluxe',
            'deskripsi' => 'Kentang goreng minyak truffle.',
            'harga' => 75000,
            'status_tersedia' => false,
            'tampil_beranda' => false,
            'status_persetujuan' => 'menunggu',
            'id_pengaju' => $this->admin->id_pengguna,
            'versi' => 1,
        ]);

        $approval = PermintaanPersetujuan::query()->create([
            'jenis_aksi' => 'menu_baru',
            'tabel_target' => 'menu',
            'id_target' => $menu->id_menu,
            'data_usulan' => ['nama_menu' => 'Truffle Fries Deluxe', 'harga' => 75000],
            'versi_data' => 1,
            'status_persetujuan' => 'menunggu',
            'alasan_pengajuan' => 'Menambah snack premium',
            'id_pengaju' => $this->admin->id_pengguna,
        ]);

        // Empty, too short, and non-scalar array payloads must return 422 (never 500)
        $this->actingAs($this->owner)
            ->patchJson(route('owner.approvals.reject', ['permintaanPersetujuan' => $approval->id_persetujuan]), [
                'alasan_penolakan' => '   ',
            ])
            ->assertStatus(422);

        $this->actingAs($this->owner)
            ->patchJson(route('owner.approvals.reject', ['permintaanPersetujuan' => $approval->id_persetujuan]), [
                'alasan_penolakan' => 'No',
            ])
            ->assertStatus(422);

        $this->actingAs($this->owner)
            ->patchJson(route('owner.approvals.reject', ['permintaanPersetujuan' => $approval->id_persetujuan]), [
                'alasan_penolakan' => ['bad', 'payload'],
            ])
            ->assertStatus(422);

        $reason = 'Harga Rp 75.000 terlalu tinggi untuk segmen snack coworking.';

        $this->actingAs($this->owner)
            ->patchJson(route('owner.approvals.reject', ['permintaanPersetujuan' => $approval->id_persetujuan]), [
                'alasan_penolakan' => $reason,
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'pending_count' => 0,
                'approval' => [
                    'status' => 'Ditolak',
                    'reject_note' => $reason,
                ],
            ]);

        $approval->refresh();
        $menu->refresh();

        $this->assertSame('ditolak', $approval->status_persetujuan);
        $this->assertSame($reason, $approval->catatan_keputusan);
        $this->assertSame((int) $this->owner->id_pengguna, (int) $approval->id_pemeriksa);

        // Target record stays in DB (not soft-deleted) with ditolak + nonaktif
        $this->assertNull($menu->dihapus_pada);
        $this->assertSame('ditolak', $menu->status_persetujuan);
        $this->assertSame($reason, $menu->alasan_penolakan);
        $this->assertFalse((bool) $menu->status_tersedia);

        $this->assertTrue(
            LogAudit::query()
                ->where('aksi', 'tolak_persetujuan_perubahan')
                ->where('tabel_target', 'permintaan_persetujuan')
                ->where('id_target', $approval->id_persetujuan)
                ->exists()
        );

        // Admin sees the Owner's rejection note in /admin/riwayat-pengajuan
        $this->actingAs($this->admin)
            ->get(route('admin.submissions'))
            ->assertOk()
            ->assertSee($reason);
    }

    public function test_maker_checker_blocks_owner_from_deciding_own_submission(): void
    {
        $approval = PermintaanPersetujuan::query()->create([
            'jenis_aksi' => 'ubah_pengaturan',
            'tabel_target' => 'pengaturan_sistem',
            'id_target' => 1,
            'data_usulan' => ['kunci' => 'durasi_hold_menit', 'nilai' => 20],
            'versi_data' => 1,
            'status_persetujuan' => 'menunggu',
            'alasan_pengajuan' => 'Pengajuan sendiri oleh Owner',
            'id_pengaju' => $this->owner->id_pengguna,
        ]);

        $this->actingAs($this->owner)
            ->patchJson(route('owner.approvals.approve', ['permintaanPersetujuan' => $approval->id_persetujuan]))
            ->assertForbidden()
            ->assertJson(['ok' => false]);

        $this->actingAs($this->owner)
            ->patchJson(route('owner.approvals.reject', ['permintaanPersetujuan' => $approval->id_persetujuan]), [
                'alasan_penolakan' => 'Mencoba menolak pengajuan sendiri',
            ])
            ->assertForbidden()
            ->assertJson(['ok' => false]);

        $approval->refresh();
        $this->assertSame('menunggu', $approval->status_persetujuan);
    }
}
