<?php

namespace Tests\Feature\Admin;

use App\Models\Fasilitas;
use App\Models\KategoriMenu;
use App\Models\KursiRuangan;
use App\Models\Menu;
use App\Models\PaketMenu;
use App\Models\Pengguna;
use App\Models\Ruangan;
use App\Models\TarifRuangan;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminSpaceAndMenuManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_edit_and_delete_spaces_with_tariffs_seats_facilities_bonuses_and_approval(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $admin = Pengguna::query()->where('email', 'admin@pangrangoweb.id')->firstOrFail();
        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $facilities = Fasilitas::query()->orderBy('id_fasilitas')->take(2)->pluck('id_fasilitas')->all();
        $bonusMenu = Menu::query()->orderBy('id_menu')->firstOrFail();

        // Pelanggan tidak boleh akses halaman manajemen ruangan admin
        $this->actingAs($pelanggan)
            ->get(route('admin.spaces'))
            ->assertStatus(403);

        // 1. Admin membuka halaman daftar & form tambah ruangan
        $this->flushSession()
            ->actingAs($admin)
            ->get(route('admin.spaces'))
            ->assertStatus(200)
            ->assertSee('Shared Spot')
            ->assertSee('Private Space');

        $this->actingAs($admin)
            ->get(route('admin.spaces.create'))
            ->assertStatus(200)
            ->assertSee('Tambah Ruangan');

        // 2. Admin menambah ruangan Shared baru (hanya kirim jumlah_kursi sesuai form dinamis Shared)
        $createRes = $this->actingAs($admin)->post(route('admin.spaces.store'), [
            'nama_ruangan' => 'Cozy Garden Desk',
            'deskripsi' => 'Area kerja terbuka menghadap taman dengan Wi-Fi cepat.',
            'jenis_ruangan' => 'shared',
            'jumlah_kursi' => 8,
            'harga_ruangan' => '45.000',
            'harga_sesi_4_jam' => '160.000',
            'harga_seharian_8_jam' => '300.000',
            'foto_ruangan' => UploadedFile::fake()->image('cozy.jpg', 600, 400),
            'fasilitas' => $facilities,
            'bonuses' => [
                ['id_menu' => $bonusMenu->id_menu, 'jumlah_bonus' => 1],
            ],
        ]);

        $createRes->assertRedirect(route('admin.spaces'))
            ->assertSessionHas('success');

        $ruangan = Ruangan::query()->where('nama_ruangan', 'Cozy Garden Desk')->firstOrFail();

        $this->assertSame('shared', $ruangan->jenis_ruangan);
        $this->assertSame(8, (int) $ruangan->kapasitas);
        $this->assertSame(45000, (int) $ruangan->harga_ruangan);
        $this->assertSame('menunggu', $ruangan->status_persetujuan);
        $this->assertFalse((bool) $ruangan->status_aktif);
        $this->assertStringStartsWith('/storage/ruangan/', (string) $ruangan->foto_ruangan);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', (string) $ruangan->foto_ruangan));

        // Verifikasi kursi, tarif bertingkat, jam operasional, fasilitas, bonus, persetujuan, & audit
        $this->assertSame(8, KursiRuangan::query()->where('id_ruangan', $ruangan->id_ruangan)->where('status_aktif', true)->count());
        $this->assertSame(7, $ruangan->jamOperasional()->count());
        $this->assertSame(2, $ruangan->fasilitas()->count());
        $this->assertDatabaseHas('tarif_ruangan', [
            'id_ruangan' => $ruangan->id_ruangan,
            'nama_paket' => 'per_jam',
            'harga_tarif' => 45000,
        ]);
        $this->assertDatabaseHas('tarif_ruangan', [
            'id_ruangan' => $ruangan->id_ruangan,
            'nama_paket' => 'sesi_4_jam',
            'harga_tarif' => 160000,
        ]);
        $this->assertDatabaseHas('menu_bonus_ruangan', [
            'id_ruangan' => $ruangan->id_ruangan,
            'id_menu' => $bonusMenu->id_menu,
            'jumlah_bonus' => 1,
            'status_aktif' => true,
        ]);
        $this->assertDatabaseHas('permintaan_persetujuan', [
            'jenis_aksi' => 'ruangan_baru',
            'tabel_target' => 'ruangan',
            'id_target' => $ruangan->id_ruangan,
            'status_persetujuan' => 'menunggu',
            'id_pengaju' => $admin->id_pengguna,
        ]);
        $this->assertDatabaseHas('log_audit', [
            'aksi' => 'tambah_ruangan',
            'tabel_target' => 'ruangan',
            'id_target' => $ruangan->id_ruangan,
        ]);

        // 3. Admin mengedit ruangan yang sudah disetujui (Private Space)
        $approvedRoom = Ruangan::query()->where('slug', 'private-space')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.spaces.edit', $approvedRoom))
            ->assertStatus(200)
            ->assertSee('Edit Ruangan')
            ->assertSee($approvedRoom->nama_ruangan);

        $updateRes = $this->actingAs($admin)->put(route('admin.spaces.update', $approvedRoom), [
            'nama_ruangan' => 'Private Space Executive',
            'deskripsi' => 'Ruang rapat kedap suara versi baru.',
            'jenis_ruangan' => 'private',
            'kapasitas' => 10,
            'harga_ruangan' => 225000,
            'harga_sesi_4_jam' => 800000,
            'harga_seharian_8_jam' => 1450000,
            'fasilitas' => [$facilities[0]],
            'status_aktif' => '1',
        ]);

        $updateRes->assertRedirect(route('admin.spaces'))
            ->assertSessionHas('success');

        $approvedRoom->refresh();
        $this->assertSame('Private Space Executive', $approvedRoom->nama_ruangan);
        $this->assertSame(10, (int) $approvedRoom->kapasitas);
        $this->assertSame(225000, (int) $approvedRoom->harga_ruangan);
        $this->assertTrue((bool) $approvedRoom->status_aktif);
        $this->assertSame(2, (int) $approvedRoom->versi);
        $this->assertSame(1, $approvedRoom->fasilitas()->count());

        // Pastikan tarif aktif per_jam sekarang Rp225.000 dengan versi bertambah
        $activeHourly = TarifRuangan::query()
            ->where('id_ruangan', $approvedRoom->id_ruangan)
            ->where('nama_paket', 'per_jam')
            ->whereNull('berlaku_sampai')
            ->firstOrFail();
        $this->assertSame(225000, (int) $activeHourly->harga_tarif);
        $this->assertGreaterThanOrEqual(2, (int) $activeHourly->versi);

        // 4. Admin menghapus ruangan baru (soft delete)
        $this->actingAs($admin)
            ->delete(route('admin.spaces.destroy', $ruangan))
            ->assertRedirect(route('admin.spaces'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted($ruangan);
    }

    public function test_admin_can_add_category_and_create_edit_menus_and_packages(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $admin = Pengguna::query()->where('email', 'admin@pangrangoweb.id')->firstOrFail();
        $kategoriKopi = KategoriMenu::query()->where('slug', '!=', 'paket')->orderBy('id_kategori')->firstOrFail();
        $kategoriPaket = KategoriMenu::query()->where('slug', 'paket')->first() ?? $kategoriKopi;
        $existingMenus = Menu::query()->orderBy('id_menu')->take(2)->get();

        // 1. Halaman daftar menu & paket menampilkan data DB
        $this->actingAs($admin)
            ->get(route('admin.menus'))
            ->assertStatus(200)
            ->assertSee($existingMenus[0]->nama_menu)
            ->assertSee('Fresh Focus Combo');

        // 2. Tambah kategori menu baru
        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'nama_kategori' => 'Minuman Seasonal',
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kategori_menu', [
            'nama_kategori' => 'Minuman Seasonal',
            'status_aktif' => true,
        ]);

        // 3. Tambah Menu Satuan baru (validasi promo > harga ditolak dulu)
        $this->actingAs($admin)
            ->post(route('admin.menus.store'), [
                'nama_menu' => 'Aren Oat Cold Brew',
                'id_kategori' => $kategoriKopi->id_kategori,
                'harga' => 30000,
                'harga_promo' => 40000,
            ])
            ->assertSessionHasErrors('harga_promo');

        $this->actingAs($admin)
            ->post(route('admin.menus.store'), [
                'nama_menu' => 'Aren Oat Cold Brew',
                'id_kategori' => $kategoriKopi->id_kategori,
                'deskripsi' => 'Cold brew arabika dengan susu oat dan gula aren.',
                'harga' => '38.000',
                'harga_promo' => '34.000',
                'foto_menu' => UploadedFile::fake()->image('coldbrew.jpg', 500, 500),
                'tampil_beranda' => '1',
            ])
            ->assertRedirect(route('admin.menus', ['tab' => 'menus']))
            ->assertSessionHas('success');

        $newMenu = Menu::query()->where('nama_menu', 'Aren Oat Cold Brew')->firstOrFail();
        $this->assertSame(38000, (int) $newMenu->harga);
        $this->assertSame(34000, (int) $newMenu->harga_promo);
        $this->assertSame('menunggu', $newMenu->status_persetujuan);
        $this->assertFalse((bool) $newMenu->status_tersedia);
        $this->assertStringStartsWith('/storage/menu/', (string) $newMenu->foto_menu);

        $this->assertDatabaseHas('permintaan_persetujuan', [
            'jenis_aksi' => 'menu_baru',
            'tabel_target' => 'menu',
            'id_target' => $newMenu->id_menu,
            'status_persetujuan' => 'menunggu',
        ]);

        // 4. Tambah Paket Menu baru (validasi tanpa item ditolak)
        $this->actingAs($admin)
            ->post(route('admin.packages.store'), [
                'nama_paket' => 'Paket Fokus Pagi',
                'id_kategori' => $kategoriPaket->id_kategori,
                'harga' => 58000,
                'items' => [],
            ])
            ->assertSessionHasErrors('items');

        $this->actingAs($admin)
            ->post(route('admin.packages.store'), [
                'nama_paket' => 'Paket Fokus Pagi',
                'id_kategori' => $kategoriPaket->id_kategori,
                'deskripsi' => 'Bundling kopi spesialti + camilan hangat.',
                'harga' => 65000,
                'harga_promo' => 58000,
                'foto_paket' => UploadedFile::fake()->image('paket.jpg', 500, 500),
                'items' => [
                    ['id_menu' => $existingMenus[0]->id_menu, 'jumlah' => 1],
                    ['id_menu' => $existingMenus[1]->id_menu, 'jumlah' => 2],
                ],
            ])
            ->assertRedirect(route('admin.menus', ['tab' => 'packages']))
            ->assertSessionHas('success');

        $newPaket = PaketMenu::query()->where('nama_paket', 'Paket Fokus Pagi')->firstOrFail();
        $this->assertSame(65000, (int) $newPaket->harga);
        $this->assertSame(58000, (int) $newPaket->harga_promo);
        $this->assertSame('menunggu', $newPaket->status_persetujuan);
        $this->assertFalse((bool) $newPaket->status_tersedia);
        $this->assertStringStartsWith('/storage/paket/', (string) $newPaket->foto_paket);

        $this->assertDatabaseHas('detail_paket_menu', [
            'id_paket_menu' => $newPaket->id_paket_menu,
            'id_menu' => $existingMenus[0]->id_menu,
            'jumlah' => 1,
        ]);
        $this->assertDatabaseHas('detail_paket_menu', [
            'id_paket_menu' => $newPaket->id_paket_menu,
            'id_menu' => $existingMenus[1]->id_menu,
            'jumlah' => 2,
        ]);
        $this->assertDatabaseHas('permintaan_persetujuan', [
            'jenis_aksi' => 'paket_menu_baru',
            'tabel_target' => 'paket_menu',
            'id_target' => $newPaket->id_paket_menu,
            'status_persetujuan' => 'menunggu',
        ]);

        // 5. Edit Paket Menu & cek detail_paket_menu ter-update
        $this->actingAs($admin)
            ->get(route('admin.packages.edit', $newPaket))
            ->assertStatus(200)
            ->assertSee('Paket Fokus Pagi');

        $this->actingAs($admin)
            ->put(route('admin.packages.update', $newPaket), [
                'nama_paket' => 'Paket Fokus Pagi Plus',
                'id_kategori' => $kategoriPaket->id_kategori,
                'harga' => 62000,
                'items' => [
                    ['id_menu' => $existingMenus[0]->id_menu, 'jumlah' => 2],
                ],
            ])
            ->assertRedirect(route('admin.menus', ['tab' => 'packages']))
            ->assertSessionHas('success');

        $newPaket->refresh();
        $this->assertSame('Paket Fokus Pagi Plus', $newPaket->nama_paket);
        $this->assertSame(1, $newPaket->detailPaket()->count());
        $this->assertDatabaseHas('detail_paket_menu', [
            'id_paket_menu' => $newPaket->id_paket_menu,
            'id_menu' => $existingMenus[0]->id_menu,
            'jumlah' => 2,
        ]);
    }
}
