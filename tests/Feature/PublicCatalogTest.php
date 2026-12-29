<?php

namespace Tests\Feature;

use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\PaketMenu;
use App\Models\Ruangan;
use App\Models\TarifRuangan;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_page_loads_approved_menus_and_packages_from_database_and_hides_pending_items(): void
    {
        $this->seed(DatabaseSeeder::class);

        $coffeeCategory = KategoriMenu::query()->where('slug', 'coffee')->firstOrFail();

        Menu::query()->create([
            'id_kategori' => $coffeeCategory->id_kategori,
            'nama_menu' => 'Kopi Spesial Database Baru',
            'slug' => 'kopi-spesial-database-baru',
            'deskripsi' => 'Diambil langsung dari PostgreSQL.',
            'foto_menu' => 'images/latte.jpg',
            'harga' => 33000,
            'status_tersedia' => true,
            'status_persetujuan' => 'disetujui',
        ]);

        Menu::query()->create([
            'id_kategori' => $coffeeCategory->id_kategori,
            'nama_menu' => 'Menu Rahasia Pending Owner',
            'slug' => 'menu-rahasia-pending-owner',
            'deskripsi' => 'Belum disetujui Owner.',
            'foto_menu' => 'images/latte.jpg',
            'harga' => 29000,
            'status_tersedia' => false,
            'status_persetujuan' => 'menunggu',
        ]);

        $response = $this->get('/menu');

        $response->assertStatus(200);
        $response->assertSee('Kopi Spesial Database Baru');
        $response->assertSee('Fresh Focus Combo');
        $response->assertSee('Lunch Break Fuel');
        $response->assertSee('Butterscotch Sea Salt Latte');
        $response->assertDontSee('Menu Rahasia Pending Owner');
    }

    public function test_menu_detail_page_renders_database_menu_and_combo_package_and_returns_404_for_pending(): void
    {
        $this->seed(DatabaseSeeder::class);

        $menu = Menu::query()->where('slug', 'butterscotch-sea-salt-latte')->firstOrFail();
        $paket = PaketMenu::query()->where('slug', 'fresh-focus-combo')->firstOrFail();

        // Detail menu via slug
        $this->get(route('menu.show', $menu->slug))
            ->assertStatus(200)
            ->assertSee('Butterscotch Sea Salt Latte')
            ->assertSee('Rp 35.000')
            ->assertSee('Rekomendasi Menu Lainnya');

        // Detail menu via integer id_menu (backward compatibility)
        $this->get(route('menu.show', $menu->id_menu))
            ->assertStatus(200)
            ->assertSee('Butterscotch Sea Salt Latte');

        // Detail paket combo via slug
        $this->get(route('menu.show', $paket->slug))
            ->assertStatus(200)
            ->assertSee('Fresh Focus Combo')
            ->assertSee('Rp 50.000');

        // Item belum disetujui harus 404
        $coffeeCategory = KategoriMenu::query()->where('slug', 'coffee')->firstOrFail();
        $pending = Menu::query()->create([
            'id_kategori' => $coffeeCategory->id_kategori,
            'nama_menu' => 'Kopi Pending 404',
            'slug' => 'kopi-pending-404',
            'harga' => 25000,
            'status_tersedia' => false,
            'status_persetujuan' => 'menunggu',
        ]);

        $this->get(route('menu.show', $pending->slug))->assertStatus(404);
        $this->get(route('menu.show', 'tidak-ada-slug'))->assertStatus(404);
    }

    public function test_coworking_and_detail_pages_load_approved_rooms_from_database_and_hide_pending(): void
    {
        $this->seed(DatabaseSeeder::class);

        $approvedRoom = Ruangan::query()->create([
            'nama_ruangan' => 'Studio Kreatif DB',
            'slug' => 'studio-kreatif-db',
            'deskripsi' => 'Ruang rekaman & kolaborasi dari database.',
            'jenis_ruangan' => 'private',
            'kapasitas' => 8,
            'foto_ruangan' => 'images/private.jpg',
            'status_persetujuan' => 'disetujui',
            'status_aktif' => true,
        ]);

        TarifRuangan::query()->create([
            'id_ruangan' => $approvedRoom->id_ruangan,
            'nama_paket' => 'per_jam',
            'harga_tarif' => 175000,
            'berlaku_sampai' => null,
        ]);

        Ruangan::query()->create([
            'nama_ruangan' => 'Ruang Pending Owner',
            'slug' => 'ruang-pending-owner',
            'deskripsi' => 'Belum boleh tampil di publik.',
            'jenis_ruangan' => 'private',
            'kapasitas' => 5,
            'foto_ruangan' => 'images/private.jpg',
            'status_persetujuan' => 'menunggu',
            'status_aktif' => false,
        ]);

        // Halaman daftar /coworking
        $listResponse = $this->get('/coworking');
        $listResponse->assertStatus(200);
        $listResponse->assertSee('Chill Corner');
        $listResponse->assertSee('Shared Spot');
        $listResponse->assertSee('Private Space');
        $listResponse->assertSee('Studio Kreatif DB');
        $listResponse->assertSee('Rp 175.000');
        $listResponse->assertDontSee('Ruang Pending Owner');

        // Detail ruangan via slug & integer ID
        $this->get(route('coworking.show', 'shared-spot'))
            ->assertStatus(200)
            ->assertSee('Shared Spot')
            ->assertSee('MEJA ZONA A')
            ->assertSee('A1');

        $this->get(route('coworking.show', $approvedRoom->id_ruangan))
            ->assertStatus(200)
            ->assertSee('Studio Kreatif DB')
            ->assertSee('Rp 175.000');

        // Ruangan belum disetujui harus 404
        $this->get(route('coworking.show', 'ruang-pending-owner'))->assertStatus(404);
    }

    public function test_all_seeded_catalog_images_exist_in_public_directory(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (Ruangan::query()->get() as $ruangan) {
            $this->assertFileExists(public_path($ruangan->foto_ruangan));
        }

        foreach (Menu::query()->get() as $menu) {
            $this->assertFileExists(public_path($menu->foto_menu));
        }

        foreach (PaketMenu::query()->get() as $paket) {
            $this->assertFileExists(public_path($paket->foto_paket));
        }
    }
}
