<?php

namespace Tests\Feature;

use App\Models\CheckInOut;
use App\Models\DetailTransaksiMenu;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\Pengguna;
use App\Models\Ruangan;
use App\Models\Transaksi;
use App\Services\RolePermissionService;
use App\Support\TransactionStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TransactionStatusConsistencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_unified_status_labels_and_filters_match_across_all_pages(): void
    {
        $customer = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();
        $kasir = Pengguna::factory()->peran(Pengguna::PERAN_KASIR)->create();
        $admin = Pengguna::factory()->peran(Pengguna::PERAN_ADMIN)->create();
        $finance = Pengguna::factory()->peran(Pengguna::PERAN_FINANCE)->create();

        $room = Ruangan::query()->create([
            'nama_ruangan' => 'Private Focus Room',
            'slug' => 'private-focus-room',
            'jenis_ruangan' => 'private',
            'kapasitas' => 6,
            'harga_ruangan' => 100000,
            'status_persetujuan' => 'disetujui',
            'status_aktif' => true,
        ]);

        $kategori = KategoriMenu::query()->create([
            'nama_kategori' => 'Kopi',
            'slug' => 'kopi',
            'urutan' => 1,
            'status_aktif' => true,
        ]);

        $menu = Menu::query()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_menu' => 'Latte Panas',
            'slug' => 'latte-panas',
            'harga' => 30000,
            'status_tersedia' => true,
            'status_persetujuan' => 'disetujui',
            'versi' => 1,
        ]);

        $now = Carbon::now('Asia/Jakarta');

        $roomWaiting = $this->makeTrx('R-WAIT', $customer, $room, 100000, 0, 'menunggu_pembayaran', $now->copy()->addMinutes(15));
        $roomBooked = $this->makeTrx('R-BOOK', $customer, $room, 100000, 0, 'terkonfirmasi');
        $roomCheckin = $this->makeTrx('R-IN', $customer, $room, 100000, 0, 'checkin', null, false, $now->copy()->subHour(), $now->copy()->addHour());
        $roomCheckout = $this->makeTrx('R-OUT', $customer, $room, 100000, 0, 'selesai');
        CheckInOut::query()->create([
            'id_transaksi' => $roomCheckout->id_transaksi,
            'waktu_check_in' => $now->copy()->subHours(2),
            'waktu_check_out' => $now->copy()->subHour(),
            'id_kasir_check_in' => $kasir->id_pengguna,
            'id_kasir_check_out' => $kasir->id_pengguna,
        ]);
        $roomNoShow = $this->makeTrx('R-NS', $customer, $room, 100000, 0, 'no_show');

        $menuWaiting = $this->makeTrx('M-WAIT', $customer, $room, 0, 30000, 'menunggu_pembayaran', $now->copy()->addMinutes(15), true);
        $menuPrep = $this->makeTrx('M-PREP', $customer, $room, 0, 30000, 'terkonfirmasi', null, true);
        DetailTransaksiMenu::query()->create([
            'id_transaksi' => $menuPrep->id_transaksi,
            'id_menu' => $menu->id_menu,
            'nama_item_saat_pesan' => $menu->nama_menu,
            'jumlah' => 1,
            'jumlah_gratis' => 0,
            'harga_satuan_saat_pesan' => 30000,
            'subtotal' => 30000,
            'status_penyajian' => 'diproses',
        ]);
        $menuServed = $this->makeTrx('M-SERV', $customer, $room, 0, 30000, 'selesai', null, true);
        DetailTransaksiMenu::query()->create([
            'id_transaksi' => $menuServed->id_transaksi,
            'id_menu' => $menu->id_menu,
            'nama_item_saat_pesan' => $menu->nama_menu,
            'jumlah' => 1,
            'jumlah_gratis' => 0,
            'harga_satuan_saat_pesan' => 30000,
            'subtotal' => 30000,
            'status_penyajian' => 'disajikan',
        ]);

        $expectedByCode = [
            'R-WAIT' => ['key' => 'menunggu_pembayaran', 'label' => 'Menunggu Pembayaran', 'completed' => false],
            'R-BOOK' => ['key' => 'booked', 'label' => 'Booked', 'completed' => false],
            'R-IN' => ['key' => 'check_in', 'label' => 'Check-in', 'completed' => false],
            'R-OUT' => ['key' => 'check_out', 'label' => 'Selesai (Check-out)', 'completed' => true],
            'R-NS' => ['key' => 'no_show', 'label' => 'Selesai (No Show)', 'completed' => true],
            'M-WAIT' => ['key' => 'menunggu_pembayaran', 'label' => 'Menunggu Pembayaran', 'completed' => false],
            'M-PREP' => ['key' => 'disiapkan', 'label' => 'Disiapkan', 'completed' => false],
            'M-SERV' => ['key' => 'telah_disajikan', 'label' => 'Selesai (Telah Disajikan)', 'completed' => true],
        ];

        // 1. Admin Orders
        $this->flushSession()->actingAs($admin)->get(route('admin.orders'))
            ->assertOk()
            ->assertViewHas('orders', function (array $rows) use ($expectedByCode): bool {
                foreach ($rows as $row) {
                    $exp = $expectedByCode[$row['code']] ?? null;
                    if ($exp === null) {
                        continue;
                    }
                    if ($row['status'] !== $exp['label'] || $row['status_key'] !== $exp['key'] || $row['is_completed'] !== $exp['completed']) {
                        return false;
                    }
                }

                return true;
            });

        // 2. Finance Transactions
        $this->flushSession()->actingAs($finance)->get(route('finance.transactions'))
            ->assertOk()
            ->assertViewHas('transactions', function (array $rows) use ($expectedByCode): bool {
                foreach ($rows as $row) {
                    $exp = $expectedByCode[$row['code']] ?? null;
                    if ($exp === null) {
                        continue;
                    }
                    if ($row['status'] !== $exp['label'] || $row['status_key'] !== $exp['key'] || $row['is_completed'] !== $exp['completed']) {
                        return false;
                    }
                }

                return true;
            });

        // 3. Kasir Transactions
        $this->flushSession()->actingAs($kasir)->get(route('kasir.transactions', ['shift' => 'semua', 'tanggal' => $now->toDateString()]))
            ->assertOk()
            ->assertViewHas('transactions', function (array $rows) use ($expectedByCode): bool {
                foreach ($rows as $row) {
                    $exp = $expectedByCode[$row['code']] ?? null;
                    if ($exp === null) {
                        continue;
                    }
                    if ($row['status'] !== $exp['label'] || $row['status_key'] !== $exp['key'] || $row['is_completed'] !== $exp['completed']) {
                        return false;
                    }
                }

                return true;
            });

        // 4. Kasir Status page (menu & room tabs)
        $this->flushSession()->actingAs($kasir)->get(route('kasir.status'))
            ->assertOk()
            ->assertViewHas('menuOrders', function (array $rows): bool {
                $byCode = collect($rows)->keyBy('code');

                return ($byCode['M-PREP']['status'] ?? null) === 'Disiapkan'
                    && ($byCode['M-SERV']['status'] ?? null) === 'Selesai (Telah Disajikan)';
            })
            ->assertViewHas('roomOrders', function (array $rows): bool {
                $byCode = collect($rows)->keyBy('code');

                return ($byCode['R-BOOK']['status'] ?? null) === 'Booked'
                    && ($byCode['R-IN']['status'] ?? null) === 'Check-in'
                    && ($byCode['R-OUT']['status'] ?? null) === 'Selesai (Check-out)'
                    && ($byCode['R-NS']['status'] ?? null) === 'Selesai (No Show)';
            });

        // 5. Customer Order History
        $this->flushSession()->actingAs($customer)->get(route('customer.orders'))
            ->assertOk()
            ->assertViewHas('orders', function ($rows) use ($expectedByCode): bool {
                foreach ($rows as $row) {
                    $exp = $expectedByCode[$row->code] ?? null;
                    if ($exp === null) {
                        continue;
                    }
                    if ($row->status !== $exp['label'] || $row->status_key !== $exp['key'] || $row->is_completed !== $exp['completed']) {
                        return false;
                    }
                }

                return true;
            });

        // 6. Filter 'selesai' mencakup Check-out, No Show, dan Telah Disajikan
        $this->assertTrue(TransactionStatus::matchesFilter('check_out', 'selesai'));
        $this->assertTrue(TransactionStatus::matchesFilter('no_show', 'selesai'));
        $this->assertTrue(TransactionStatus::matchesFilter('telah_disajikan', 'selesai'));
        $this->assertFalse(TransactionStatus::matchesFilter('booked', 'selesai'));
        $this->assertFalse(TransactionStatus::matchesFilter('disiapkan', 'selesai'));
        $this->assertFalse(TransactionStatus::matchesFilter('check_in', 'selesai'));
        $this->assertFalse(TransactionStatus::matchesFilter('menunggu_pembayaran', 'selesai'));

        // Pastikan seluruh opsi filter menggunakan daftar standar yang sama
        $filterLabels = array_column(TransactionStatus::filterOptions(), 'label');
        $this->assertContains('Menunggu Pembayaran', $filterLabels);
        $this->assertContains('Booked', $filterLabels);
        $this->assertContains('Check-in', $filterLabels);
        $this->assertContains('Disiapkan', $filterLabels);
        $this->assertContains('Selesai (Semua)', $filterLabels);
        $this->assertContains('Selesai (Check-out)', $filterLabels);
        $this->assertContains('Selesai (No Show)', $filterLabels);
        $this->assertContains('Selesai (Telah Disajikan)', $filterLabels);
    }

    public function test_rbac_new_modules_are_present_and_superadmin_is_locked_on_permissions_module(): void
    {
        $superadmin = Pengguna::factory()->peran(Pengguna::PERAN_SUPERADMIN)->create();
        $admin = Pengguna::factory()->peran(Pengguna::PERAN_ADMIN)->create();
        $service = app(RolePermissionService::class);

        // Normalisasi tetap menjaga Superadmin wajib aktif pada manajemen_hak_akses walau data DB diubah kosong
        $matrix = $service->getMatrix();
        $this->assertCount(35, $matrix);
        $this->assertTrue(RolePermissionService::isLockedPermission('manajemen_hak_akses', Pengguna::PERAN_SUPERADMIN));
        $this->assertFalse(RolePermissionService::isLockedPermission('manajemen_hak_akses', Pengguna::PERAN_ADMIN));

        // Admin default ditolak ke manajemen akun, hak akses, dan manajemen shift
        $this->actingAs($admin)->get(route('superadmin.accounts'))->assertStatus(403);
        $this->actingAs($admin)->get(route('superadmin.permissions'))->assertStatus(403);
        $this->actingAs($admin)->postJson(route('superadmin.shifts.store'), [])->assertStatus(403);

        // Superadmin memberi izin manajemen_akun (C,R) ke Admin -> Admin bisa membuka /superadmin/akun, tapi tetap 403 ke shift
        $this->flushSession()->actingAs($superadmin)->putJson(route('superadmin.permissions.update'), [
            'module_code' => 'manajemen_akun',
            'role' => 'admin',
            'perms' => ['C', 'R'],
        ])->assertOk();

        $this->flushSession()->actingAs($admin)->get(route('superadmin.accounts'))->assertOk();
        $this->flushSession()->actingAs($admin)->postJson(route('superadmin.shifts.store'), [
            'nama_shift' => 'Shift Uji',
            'jam_mulai' => '09:00',
            'jam_akhir' => '17:00',
        ])->assertStatus(403);

        // Superadmin memberi izin manajemen_shift (C,R,D) ke Admin -> Admin kini bisa menambah shift
        $this->flushSession()->actingAs($superadmin)->putJson(route('superadmin.permissions.update'), [
            'module_code' => 'manajemen_shift',
            'role' => 'admin',
            'perms' => ['C', 'R', 'D'],
        ])->assertOk();

        $this->flushSession()->actingAs($admin)->postJson(route('superadmin.shifts.store'), [
            'nama_shift' => 'Shift Uji',
            'jam_mulai' => '09:00',
            'jam_akhir' => '17:00',
        ])->assertStatus(201);

        // Superadmin tidak bisa mencabut hak akses dirinya sendiri pada manajemen_hak_akses
        $this->flushSession()->actingAs($superadmin)->putJson(route('superadmin.permissions.update'), [
            'module_code' => 'manajemen_hak_akses',
            'role' => 'superadmin',
            'perms' => [],
        ])->assertStatus(422);

        $this->flushSession()->actingAs($superadmin)->get(route('superadmin.permissions'))
            ->assertOk()
            ->assertSee('Ekspor Laporan Produktivitas Excel')
            ->assertSee('Ekspor Laporan Produktivitas PDF')
            ->assertSee('Manajemen Akun')
            ->assertSee('Manajemen Hak Akses')
            ->assertSee('Manajemen Shift');
    }

    private function makeTrx(
        string $code,
        Pengguna $customer,
        ?Ruangan $room,
        int $subtotalRuangan,
        int $subtotalMenu,
        string $status,
        ?Carbon $batasBayar = null,
        bool $isMenuOnly = false,
        ?Carbon $waktuMulai = null,
        ?Carbon $waktuSelesai = null,
    ): Transaksi {
        $now = Carbon::now('Asia/Jakarta');

        return Transaksi::query()->create([
            'kode_transaksi' => $code,
            'id_pelanggan' => $customer->id_pengguna,
            'id_ruangan' => $room?->id_ruangan,
            'sumber_transaksi' => 'online',
            'waktu_mulai' => $waktuMulai ?? $now->copy()->subHours(2),
            'waktu_selesai' => $waktuSelesai ?? $now->copy()->subHour(),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => $subtotalRuangan,
            'subtotal_menu' => $subtotalMenu,
            'total_bayar' => $subtotalRuangan + $subtotalMenu,
            'snapshot_harga' => $isMenuOnly ? ['tipe_pesanan' => 'menu', 'lokasi_antar' => 'Area Cafe'] : ['tarif' => $subtotalRuangan],
            'status_transaksi' => $status,
            'batas_waktu_bayar' => $batasBayar,
        ]);
    }
}
