<?php

namespace Tests\Feature\Customer;

use App\Models\Menu;
use App\Models\Pengguna;
use App\Models\Poin;
use App\Models\Ruangan;
use App\Models\Transaksi;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerOrderMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_order_menu_for_cafe_with_points_and_for_coworking_private_and_shared(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pelanggan = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $menu = Menu::query()->where('status_tersedia', true)->where('status_persetujuan', 'disetujui')->firstOrFail();
        $privateRoom = Ruangan::query()->where('slug', 'private-space')->firstOrFail();
        $sharedRoom = Ruangan::query()->where('slug', 'shared-spot')->firstOrFail();
        $menuPrice = (int) ($menu->harga_promo ?? $menu->harga);

        // Halaman Pesan Menu aktif menampilkan Cafe, Coworking Space, & opsi Gunakan Poin
        $this->actingAs($pelanggan)
            ->get(route('customer.menu'))
            ->assertStatus(200)
            ->assertSee('Coworking Space')
            ->assertSee('Gunakan Poin?')
            ->assertDontSee('Pemesanan ruangan belum diaktifkan');

        // 1. Pesan Menu untuk Cafe (Meja M3) dengan penukaran 50 poin (-Rp5.000)
        $qty = 3;
        $subtotal = $menuPrice * $qty;
        $expectedTotal = $subtotal - 5000;
        $expectedEarned = intdiv($expectedTotal, 10000);

        $resCafe = $this->actingAs($pelanggan)->postJson(route('customer.menu.store'), [
            'service_type' => 'cafe',
            'location' => 'Area Cafe Indoor',
            'seat' => 'M3',
            'poin_digunakan' => 50,
            'payment_method' => 'e_wallet',
            'payment_channel' => 'QRIS',
            'items' => [
                ['id' => 'menu-'.$menu->id_menu, 'qty' => $qty],
            ],
        ]);

        $resCafe->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('total_bayar', $expectedTotal)
            ->assertJsonPath('points_used', 50)
            ->assertJsonPath('points_discount', 5000)
            ->assertJsonPath('points_earned', $expectedEarned);

        $txCafe = Transaksi::query()->where('kode_transaksi', $resCafe->json('kode_transaksi'))->firstOrFail();
        $this->assertSame(50, (int) $txCafe->poin_digunakan);
        $this->assertSame(5000, (int) $txCafe->nilai_diskon_poin);
        $this->assertSame($expectedEarned, (int) $txCafe->poin_didapatkan);
        $this->assertDatabaseHas('mutasi_poin', [
            'id_transaksi' => $txCafe->id_transaksi,
            'perubahan_poin' => -50,
            'jenis_mutasi' => 'tukar',
        ]);
        $this->assertDatabaseHas('mutasi_poin', [
            'id_transaksi' => $txCafe->id_transaksi,
            'perubahan_poin' => $expectedEarned,
            'jenis_mutasi' => 'dapat',
        ]);

        $poin = Poin::query()->where('id_pengguna', $pelanggan->id_pengguna)->firstOrFail();
        $this->assertSame(320 - 50 + $expectedEarned, (int) $poin->total_poin);

        // 2. Pesan Menu untuk Coworking Private (tanpa pilih kursi -> berhasil)
        $resPrivate = $this->actingAs($pelanggan)->postJson(route('customer.menu.store'), [
            'service_type' => 'cowork',
            'room_id' => $privateRoom->id_ruangan,
            'location' => $privateRoom->nama_ruangan,
            'seat' => null,
            'payment_method' => 'kartu_bank',
            'payment_channel' => 'BCA',
            'items' => [
                ['id' => 'menu-'.$menu->id_menu, 'qty' => 1],
            ],
        ]);

        $resPrivate->assertStatus(200)->assertJsonPath('ok', true);
        $txPrivate = Transaksi::query()->where('kode_transaksi', $resPrivate->json('kode_transaksi'))->firstOrFail();
        $this->assertSame($privateRoom->id_ruangan, (int) $txPrivate->id_ruangan);
        $this->assertSame('private', $txPrivate->snapshot_harga['room_type']);
        $this->assertNull($txPrivate->snapshot_harga['kode_kursi']);

        // 3. Pesan Menu untuk Coworking Shared tanpa kursi -> 422; dengan kursi A1 -> 200
        $this->actingAs($pelanggan)->postJson(route('customer.menu.store'), [
            'service_type' => 'cowork',
            'room_id' => $sharedRoom->id_ruangan,
            'location' => $sharedRoom->nama_ruangan,
            'seat' => null,
            'payment_method' => 'e_wallet',
            'payment_channel' => 'GoPay',
            'items' => [
                ['id' => 'menu-'.$menu->id_menu, 'qty' => 1],
            ],
        ])->assertStatus(422);

        $resShared = $this->actingAs($pelanggan)->postJson(route('customer.menu.store'), [
            'service_type' => 'cowork',
            'room_id' => $sharedRoom->id_ruangan,
            'location' => $sharedRoom->nama_ruangan,
            'seat' => 'A1',
            'payment_method' => 'e_wallet',
            'payment_channel' => 'GoPay',
            'items' => [
                ['id' => 'menu-'.$menu->id_menu, 'qty' => 1],
            ],
        ]);

        $resShared->assertStatus(200)->assertJsonPath('ok', true);
        $txShared = Transaksi::query()->where('kode_transaksi', $resShared->json('kode_transaksi'))->firstOrFail();
        $this->assertSame('shared', $txShared->snapshot_harga['room_type']);
        $this->assertSame('A1', $txShared->snapshot_harga['kode_kursi']);
    }
}
