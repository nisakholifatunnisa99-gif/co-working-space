<?php

namespace Tests\Feature\Admin;

use App\Models\Fasilitas;
use App\Models\Menu;
use App\Models\MenuBonusRuangan;
use App\Models\PaketMenu;
use App\Models\Pengguna;
use App\Models\PermintaanPersetujuan;
use App\Models\Ruangan;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFacilitiesAndSubmissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_edit_and_safely_delete_facilities(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = Pengguna::query()->where('email', 'admin@pangrangoweb.id')->firstOrFail();
        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();

        // Pelanggan dilarang akses
        $this->actingAs($pelanggan)
            ->get(route('admin.facilities'))
            ->assertStatus(403);

        // 1. Admin melihat daftar & form tambah fasilitas
        $this->flushSession()
            ->actingAs($admin)
            ->get(route('admin.facilities'))
            ->assertStatus(200)
            ->assertSee('Wifi berkecepatan tinggi');

        $this->actingAs($admin)
            ->get(route('admin.facilities.create'))
            ->assertStatus(200)
            ->assertSee('Tambah Fasilitas');

        // 2. Tambah fasilitas baru
        $this->actingAs($admin)
            ->post(route('admin.facilities.store'), [
                'nama_fasilitas' => 'Soundproof Booth Mic',
                'deskripsi' => 'Mikrofon kondensor untuk meeting online jernih.',
            ])
            ->assertRedirect(route('admin.facilities'))
            ->assertSessionHas('success');

        $fac = Fasilitas::query()->where('nama_fasilitas', 'Soundproof Booth Mic')->firstOrFail();
        $this->assertSame('Mikrofon kondensor untuk meeting online jernih.', $fac->deskripsi);
        $this->assertDatabaseHas('log_audit', [
            'aksi' => 'tambah_fasilitas',
            'tabel_target' => 'fasilitas',
            'id_target' => $fac->id_fasilitas,
        ]);

        // Duplikat nama (case-insensitive) ditolak
        $this->actingAs($admin)
            ->post(route('admin.facilities.store'), [
                'nama_fasilitas' => 'soundproof booth mic',
            ])
            ->assertSessionHasErrors('nama_fasilitas');

        // 3. Edit fasilitas
        $this->flushSession()
            ->actingAs($admin)
            ->get(route('admin.facilities.edit', $fac))
            ->assertStatus(200)
            ->assertSee('Edit Fasilitas')
            ->assertSee('Soundproof Booth Mic');

        $this->actingAs($admin)
            ->put(route('admin.facilities.update', $fac), [
                'nama_fasilitas' => 'Soundproof Studio Mic',
                'deskripsi' => 'Mikrofon studio USB-C untuk podcast dan rapat.',
            ])
            ->assertRedirect(route('admin.facilities'))
            ->assertSessionHas('success');

        $fac->refresh();
        $this->assertSame('Soundproof Studio Mic', $fac->nama_fasilitas);
        $this->assertSame('Mikrofon studio USB-C untuk podcast dan rapat.', $fac->deskripsi);

        // 4. Fasilitas yang masih dipakai ruangan aktif tidak boleh terhapus (tidak 500 error)
        $usedFacility = Fasilitas::query()->whereHas('ruangan')->firstOrFail();
        $this->actingAs($admin)
            ->delete(route('admin.facilities.destroy', $usedFacility))
            ->assertRedirect(route('admin.facilities'))
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('fasilitas', ['id_fasilitas' => $usedFacility->id_fasilitas]);

        // 5. Fasilitas yang belum dipakai ruangan aktif dapat dihapus permanen
        $this->actingAs($admin)
            ->delete(route('admin.facilities.destroy', $fac))
            ->assertRedirect(route('admin.facilities'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('fasilitas', ['id_fasilitas' => $fac->id_fasilitas]);
        $this->assertDatabaseHas('log_audit', [
            'aksi' => 'hapus_fasilitas',
            'tabel_target' => 'fasilitas',
            'id_target' => $fac->id_fasilitas,
        ]);
    }

    public function test_admin_submissions_history_displays_real_database_rows_with_filter_and_search(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = Pengguna::query()->where('email', 'admin@pangrangoweb.id')->firstOrFail();
        $owner = Pengguna::query()->where('email', 'owner@pangrangoweb.id')->firstOrFail();
        $room = Ruangan::query()->firstOrFail();
        $menu = Menu::query()->firstOrFail();

        $pending = PermintaanPersetujuan::query()->create([
            'jenis_aksi' => 'ruangan_baru',
            'tabel_target' => 'ruangan',
            'id_target' => $room->id_ruangan,
            'data_usulan' => ['nama_ruangan' => 'Studio Pangrango Lantai 2', 'jenis_ruangan' => 'private'],
            'versi_data' => 1,
            'status_persetujuan' => 'menunggu',
            'alasan_pengajuan' => 'Penambahan ruang meeting baru',
            'id_pengaju' => $admin->id_pengguna,
        ]);

        $approved = PermintaanPersetujuan::query()->create([
            'jenis_aksi' => 'menu_baru',
            'tabel_target' => 'menu',
            'id_target' => $menu->id_menu,
            'data_usulan' => ['nama_menu' => 'Matcha Cream Brulee'],
            'versi_data' => 1,
            'status_persetujuan' => 'disetujui',
            'alasan_pengajuan' => 'Menu musiman favorit',
            'catatan_keputusan' => 'Disetujui untuk rilis akhir pekan',
            'id_pengaju' => $admin->id_pengguna,
            'id_pemeriksa' => $owner->id_pengguna,
            'waktu_diputuskan' => now(),
        ]);

        // Semua pengajuan tampil dari DB tanpa dummy
        $this->actingAs($admin)
            ->get(route('admin.submissions'))
            ->assertStatus(200)
            ->assertSee('CHG-'.str_pad((string) $pending->id_persetujuan, 3, '0', STR_PAD_LEFT))
            ->assertSee('Studio Pangrango Lantai 2')
            ->assertSee('CHG-'.str_pad((string) $approved->id_persetujuan, 3, '0', STR_PAD_LEFT))
            ->assertSee('Matcha Cream Brulee')
            ->assertSee('Disetujui untuk rilis akhir pekan')
            ->assertDontSee('Pod Salak')
            ->assertDontSee('Boleh, saya setuju');

        // Filter status = disetujui
        $this->actingAs($admin)
            ->get(route('admin.submissions', ['status' => 'disetujui']))
            ->assertStatus(200)
            ->assertSee('Matcha Cream Brulee')
            ->assertDontSee('Studio Pangrango Lantai 2');

        // Pencarian
        $this->actingAs($admin)
            ->get(route('admin.submissions', ['search' => 'Studio Pangrango']))
            ->assertStatus(200)
            ->assertSee('Studio Pangrango Lantai 2')
            ->assertDontSee('Matcha Cream Brulee');
    }

    public function test_admin_can_delete_menu_and_package_safely_with_soft_delete_and_audit_log(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = Pengguna::query()->where('email', 'admin@pangrangoweb.id')->firstOrFail();
        $menu = Menu::query()->orderByDesc('id_menu')->firstOrFail();
        $paket = PaketMenu::query()->orderByDesc('id_paket_menu')->firstOrFail();
        $room = Ruangan::query()->firstOrFail();

        MenuBonusRuangan::query()->updateOrCreate(
            ['id_ruangan' => $room->id_ruangan, 'id_menu' => $menu->id_menu],
            ['jumlah_bonus' => 1, 'status_aktif' => true]
        );

        // 1. Hapus Menu
        $this->actingAs($admin)
            ->delete(route('admin.menus.destroy', $menu))
            ->assertRedirect(route('admin.menus', ['tab' => 'menus']))
            ->assertSessionHas('success');

        $this->assertSoftDeleted($menu);
        $this->assertFalse((bool) Menu::withTrashed()->findOrFail($menu->id_menu)->status_tersedia);
        $this->assertDatabaseHas('menu_bonus_ruangan', [
            'id_ruangan' => $room->id_ruangan,
            'id_menu' => $menu->id_menu,
            'status_aktif' => false,
        ]);
        $this->assertDatabaseHas('log_audit', [
            'aksi' => 'hapus_menu',
            'tabel_target' => 'menu',
            'id_target' => $menu->id_menu,
        ]);

        // 2. Hapus Paket Menu
        $this->actingAs($admin)
            ->delete(route('admin.packages.destroy', $paket))
            ->assertRedirect(route('admin.menus', ['tab' => 'packages']))
            ->assertSessionHas('success');

        $this->assertSoftDeleted($paket);
        $this->assertFalse((bool) PaketMenu::withTrashed()->findOrFail($paket->id_paket_menu)->status_tersedia);
        $this->assertDatabaseHas('log_audit', [
            'aksi' => 'hapus_paket_menu',
            'tabel_target' => 'paket_menu',
            'id_target' => $paket->id_paket_menu,
        ]);
    }
}
