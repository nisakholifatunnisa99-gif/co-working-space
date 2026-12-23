<?php

namespace Tests\Feature\Security;

use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Poin;
use App\Models\Ruangan;
use App\Models\Transaksi;
use App\Services\RolePermissionService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_search_requires_min_chars_escapes_like_wildcards_and_masks_pii(): void
    {
        $this->seed(DatabaseSeeder::class);
        $kasir = Pengguna::query()->where('email', 'kasir@pangrangoweb.id')->firstOrFail();
        $member = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();

        // Halaman rooms tidak pre-load PII member di payload awal
        $this->actingAs($kasir)
            ->get(route('kasir.rooms'))
            ->assertOk()
            ->assertDontSee($member->email)
            ->assertDontSee((string) $member->no_hp);

        // Query kosong, 1 karakter, dan wildcard SQL LIKE (% atau _) harus ditolak / kosong
        foreach (['', 'a', '%%', '___', '%_%'] as $badQuery) {
            $this->actingAs($kasir)
                ->getJson(route('kasir.members.search', ['q' => $badQuery]))
                ->assertOk()
                ->assertExactJson([
                    'ok' => true,
                    'min_chars' => 2,
                    'members' => [],
                ]);
        }

        // Query valid >= 2 karakter mengembalikan email & no HP tersamarkan, bukan mentah
        $res = $this->actingAs($kasir)
            ->getJson(route('kasir.members.search', ['q' => 'pelanggan']))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $members = $res->json('members');
        $this->assertNotEmpty($members);

        $found = collect($members)->firstWhere('id', (int) $member->id_pengguna);
        $this->assertNotNull($found);
        $this->assertArrayNotHasKey('email', $found);
        $this->assertArrayNotHasKey('no_hp', $found);
        $this->assertStringContainsString('*', $found['email_masked']);
        $this->assertNotSame($member->email, $found['email_masked']);
        $this->assertStringContainsString('*', $found['no_hp_masked']);
        $this->assertNotSame($member->no_hp, $found['no_hp_masked']);
    }

    public function test_kasir_menu_and_room_orders_honor_client_idempotency_key(): void
    {
        $this->seed(DatabaseSeeder::class);
        $kasir = Pengguna::query()->where('email', 'kasir@pangrangoweb.id')->firstOrFail();
        $member = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $menu = Menu::query()->where('status_tersedia', true)->where('status_persetujuan', 'disetujui')->firstOrFail();
        $private = Ruangan::query()->where('slug', 'private-space')->firstOrFail();

        $poin = Poin::query()->firstOrCreate(
            ['id_pengguna' => $member->id_pengguna],
            ['total_poin' => 0, 'poin_hutang' => 0]
        );
        $poin->update(['total_poin' => 100]);

        $menuKey = 'retry-menu-001';
        $menuPayload = [
            'items' => [['id' => 'menu-'.$menu->id_menu, 'qty' => 2]],
            'service_type' => 'takeaway',
            'member_id' => $member->id_pengguna,
            'poin_digunakan' => 10,
            'payment_method' => 'qris',
        ];

        $firstMenu = $this->actingAs($kasir)
            ->withHeaders(['Idempotency-Key' => $menuKey])
            ->postJson(route('kasir.menu.store'), $menuPayload)
            ->assertStatus(201);

        $pointsAfterFirst = (int) $poin->fresh()->total_poin;

        // Retry dengan Idempotency-Key sama -> tidak membuat transaksi/pembayaran kedua & tidak memotong poin dua kali
        $secondMenu = $this->actingAs($kasir)
            ->withHeaders(['Idempotency-Key' => $menuKey])
            ->postJson(route('kasir.menu.store'), $menuPayload)
            ->assertStatus(201);

        $this->assertSame($firstMenu->json('id_transaksi'), $secondMenu->json('id_transaksi'));
        $this->assertSame($firstMenu->json('kode_transaksi'), $secondMenu->json('kode_transaksi'));
        $this->assertSame($pointsAfterFirst, (int) $poin->fresh()->total_poin);
        $this->assertSame(
            1,
            Pembayaran::query()->where('id_transaksi', (int) $firstMenu->json('id_transaksi'))->count()
        );

        // Uji idempotency pada pemesanan ruangan
        $tomorrowYmd = Carbon::now('Asia/Jakarta')->addDay()->toDateString();
        $roomKey = 'retry-room-001';
        $roomPayload = [
            'ruangan_id' => $private->id_ruangan,
            'date' => $tomorrowYmd,
            'start_hour' => 10,
            'duration' => 2,
            'participants' => 2,
            'payment_method' => 'qris',
        ];

        $firstRoom = $this->actingAs($kasir)
            ->withHeaders(['Idempotency-Key' => $roomKey])
            ->postJson(route('kasir.rooms.store'), $roomPayload)
            ->assertStatus(201);

        $secondRoom = $this->actingAs($kasir)
            ->withHeaders(['Idempotency-Key' => $roomKey])
            ->postJson(route('kasir.rooms.store'), $roomPayload)
            ->assertStatus(201);

        $this->assertSame($firstRoom->json('id_transaksi'), $secondRoom->json('id_transaksi'));
        $this->assertSame(
            1,
            Transaksi::query()->where('kode_transaksi', (string) $firstRoom->json('kode_transaksi'))->count()
        );
    }

    public function test_dynamic_permission_matrix_is_enforced_on_routes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $kasir = Pengguna::query()->where('email', 'kasir@pangrangoweb.id')->firstOrFail();
        $finance = Pengguna::query()->where('email', 'finance@pangrangoweb.id')->firstOrFail();
        $menu = Menu::query()->where('status_tersedia', true)->where('status_persetujuan', 'disetujui')->firstOrFail();

        /** @var RolePermissionService $permissions */
        $permissions = app(RolePermissionService::class);

        // Cabut hak Create (C) transaksi_menu_kasir dari Kasir -> POST checkout ditolak 403, tapi GET katalog (R) tetap 200
        $permissions->updateRoleModulePermission('transaksi_menu_kasir', Pengguna::PERAN_KASIR, ['R', 'U']);

        $this->actingAs($kasir)
            ->get(route('kasir.menu'))
            ->assertOk();

        $this->actingAs($kasir)
            ->postJson(route('kasir.menu.store'), [
                'items' => [['id' => 'menu-'.$menu->id_menu, 'qty' => 1]],
                'service_type' => 'takeaway',
                'payment_method' => 'qris',
            ])
            ->assertStatus(403)
            ->assertJson(['ok' => false]);

        // Cabut hak Read (R) laporan_keuangan & ekspor_laporan_keuangan_excel dari Finance -> laporan & ekspor ditolak 403
        $permissions->updateRoleModulePermission('laporan_keuangan', Pengguna::PERAN_FINANCE, []);
        $permissions->updateRoleModulePermission('ekspor_laporan_keuangan_excel', Pengguna::PERAN_FINANCE, []);

        $this->actingAs($finance)
            ->get(route('finance.reports'))
            ->assertStatus(403);

        $this->actingAs($finance)
            ->get(route('finance.reports.export.excel'))
            ->assertStatus(403);

        // Kembalikan izin -> akses kembali normal (200)
        $permissions->updateRoleModulePermission('laporan_keuangan', Pengguna::PERAN_FINANCE, ['C', 'R', 'U', 'D', 'A']);
        $permissions->updateRoleModulePermission('ekspor_laporan_keuangan_excel', Pengguna::PERAN_FINANCE, ['C', 'R', 'U', 'D', 'A']);

        $this->actingAs($finance)
            ->get(route('finance.reports'))
            ->assertOk();
    }

    public function test_rate_limiting_blocks_excessive_member_search_and_report_export_requests(): void
    {
        $this->seed(DatabaseSeeder::class);
        $kasir = Pengguna::query()->where('email', 'kasir@pangrangoweb.id')->firstOrFail();
        $finance = Pengguna::query()->where('email', 'finance@pangrangoweb.id')->firstOrFail();

        RateLimiter::clear('kasir-search|'.$kasir->id_pengguna);
        RateLimiter::clear('report-export|'.$finance->id_pengguna);

        // 30 permintaan pencarian member dalam 1 menit diizinkan, ke-31 terkena 429
        for ($i = 0; $i < 30; $i++) {
            $this->actingAs($kasir)
                ->getJson(route('kasir.members.search', ['q' => 'pe']))
                ->assertOk();
        }
        $this->actingAs($kasir)
            ->getJson(route('kasir.members.search', ['q' => 'pe']))
            ->assertStatus(429);

        // 15 ekspor laporan dalam 1 menit diizinkan, ke-16 terkena 429
        for ($i = 0; $i < 15; $i++) {
            $this->actingAs($finance)
                ->get(route('finance.reports.export.excel'))
                ->assertOk();
        }
        $this->actingAs($finance)
            ->get(route('finance.reports.export.excel'))
            ->assertStatus(429);
    }
}
