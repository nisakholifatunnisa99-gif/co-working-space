<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\PengaturanSistem;
use App\Models\Pengguna;
use App\Models\Poin;
use App\Models\Ruangan;
use App\Models\ShiftKasir;
use App\Models\Transaksi;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SuperAdminAccountAndPermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_can_create_edit_and_delete_accounts_with_database_persistence(): void
    {
        $superadmin = Pengguna::factory()->peran(Pengguna::PERAN_SUPERADMIN)->create();

        // 1. Tambah akun baru (Customer) -> membuat baris pengguna & poin awal
        $createRes = $this->actingAs($superadmin)->postJson(route('superadmin.accounts.store'), [
            'name' => 'Rani Kusuma',
            'email' => 'RANI@Example.COM',
            'phone' => '081299990001',
            'role' => 'Customer',
            'status' => 'Aktif',
            'password' => 'Rahasia123!',
        ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('account.name', 'Rani Kusuma')
            ->assertJsonPath('account.email', 'rani@example.com')
            ->assertJsonPath('account.phone', '081299990001')
            ->assertJsonPath('account.role', 'Customer')
            ->assertJsonPath('account.status', 'Aktif');

        $createdId = (int) $createRes->json('account.id');
        $created = Pengguna::query()->findOrFail($createdId);
        $this->assertSame(Pengguna::PERAN_PELANGGAN, $created->peran);
        $this->assertTrue(Hash::check('Rahasia123!', $created->kata_sandi));
        $this->assertDatabaseHas('poin', ['id_pengguna' => $createdId, 'total_poin' => 0]);
        $this->assertDatabaseHas('log_audit', [
            'id_pelaku' => $superadmin->id_pengguna,
            'aksi' => 'tambah_akun',
            'id_target' => $createdId,
        ]);

        // Email duplikat -> 422
        $this->actingAs($superadmin)->postJson(route('superadmin.accounts.store'), [
            'name' => 'Duplikat',
            'email' => 'rani@example.com',
            'role' => 'Admin',
            'status' => 'Aktif',
            'password' => 'Rahasia123!',
        ])->assertStatus(422)->assertJsonValidationErrors('email');

        // 2. Edit akun tanpa ubah password -> password lama tetap berlaku
        $updateRes = $this->actingAs($superadmin)->putJson(route('superadmin.accounts.update', $created), [
            'name' => 'Rani Kusuma Dewi',
            'email' => 'rani.dewi@example.com',
            'phone' => '081299990099',
            'role' => 'Kasir',
            'status' => 'Nonaktif',
            'password' => '',
        ]);

        $updateRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('account.name', 'Rani Kusuma Dewi')
            ->assertJsonPath('account.role', 'Kasir')
            ->assertJsonPath('account.status', 'Nonaktif');

        $created->refresh();
        $this->assertSame('Rani Kusuma Dewi', $created->nama);
        $this->assertSame('rani.dewi@example.com', $created->email);
        $this->assertSame(Pengguna::PERAN_KASIR, $created->peran);
        $this->assertFalse($created->status_aktif);
        $this->assertTrue(Hash::check('Rahasia123!', $created->kata_sandi));

        // Edit dengan password baru -> password terbarui
        $this->actingAs($superadmin)->putJson(route('superadmin.accounts.update', $created), [
            'name' => 'Rani Kusuma Dewi',
            'email' => 'rani.dewi@example.com',
            'phone' => '081299990099',
            'role' => 'Admin',
            'status' => 'Aktif',
            'password' => 'BaruBanget99!',
        ])->assertOk();

        $created->refresh();
        $this->assertTrue(Hash::check('BaruBanget99!', $created->kata_sandi));
        $this->assertDatabaseHas('log_audit', [
            'id_pelaku' => $superadmin->id_pengguna,
            'aksi' => 'ubah_akun',
            'id_target' => $createdId,
        ]);

        // 3. Hapus akun (memiliki baris poin kosong tanpa mutasi -> terhapus bersih!)
        $deleteRes = $this->actingAs($superadmin)->deleteJson(route('superadmin.accounts.destroy', $created));
        $deleteRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('deleted_id', $createdId);

        $this->assertDatabaseMissing('pengguna', ['id_pengguna' => $createdId]);
        $this->assertDatabaseMissing('poin', ['id_pengguna' => $createdId]);
        $this->assertDatabaseHas('log_audit', [
            'id_pelaku' => $superadmin->id_pengguna,
            'aksi' => 'hapus_akun',
            'id_target' => $createdId,
        ]);
    }

    public function test_superadmin_account_guards_protect_self_last_owner_walkin_and_fk_history(): void
    {
        $owner = Pengguna::factory()->peran(Pengguna::PERAN_OWNER)->create();
        $superadmin = Pengguna::factory()->peran(Pengguna::PERAN_SUPERADMIN)->create();
        $walkin = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->nonaktif()->create([
            'email' => Pengguna::WALKIN_EMAIL,
        ]);

        // Tidak bisa hapus akun sendiri
        $this->actingAs($superadmin)
            ->deleteJson(route('superadmin.accounts.destroy', $superadmin))
            ->assertStatus(422)
            ->assertJsonPath('ok', false);

        // Tidak bisa menonaktifkan atau mengubah peran diri sendiri
        $this->actingAs($superadmin)
            ->putJson(route('superadmin.accounts.update', $superadmin), [
                'name' => $superadmin->nama,
                'email' => $superadmin->email,
                'role' => 'Super Admin',
                'status' => 'Nonaktif',
            ])
            ->assertStatus(422);

        $this->actingAs($superadmin)
            ->putJson(route('superadmin.accounts.update', $superadmin), [
                'name' => $superadmin->nama,
                'email' => $superadmin->email,
                'role' => 'Admin',
                'status' => 'Aktif',
            ])
            ->assertStatus(422);

        // Tidak bisa hapus / nonaktifkan satu-satunya Owner aktif
        $this->actingAs($superadmin)
            ->deleteJson(route('superadmin.accounts.destroy', $owner))
            ->assertStatus(422);

        $this->actingAs($superadmin)
            ->putJson(route('superadmin.accounts.update', $owner), [
                'name' => $owner->nama,
                'email' => $owner->email,
                'role' => 'Owner',
                'status' => 'Nonaktif',
            ])
            ->assertStatus(422);

        // Tidak bisa ubah / hapus akun sistem Walk-in
        $this->actingAs($superadmin)
            ->putJson(route('superadmin.accounts.update', $walkin), [
                'name' => 'Hacked Walkin',
                'email' => Pengguna::WALKIN_EMAIL,
                'role' => 'Customer',
                'status' => 'Aktif',
            ])
            ->assertStatus(403);

        $this->actingAs($superadmin)
            ->deleteJson(route('superadmin.accounts.destroy', $walkin))
            ->assertStatus(403);

        // Akun yang masih memiliki transaksi tidak boleh melempar 500 -> harus 422 rapi
        $customerWithTrx = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();
        $ruangan = Ruangan::query()->create([
            'nama_ruangan' => 'Ruang Guard',
            'slug' => 'ruang-guard',
            'jenis_ruangan' => 'private',
            'kapasitas' => 4,
            'harga_ruangan' => 100000,
            'status_persetujuan' => 'disetujui',
            'status_aktif' => true,
        ]);
        Transaksi::query()->create([
            'kode_transaksi' => 'PGW-GUARD-001',
            'id_pelanggan' => $customerWithTrx->id_pengguna,
            'id_ruangan' => $ruangan->id_ruangan,
            'sumber_transaksi' => 'online',
            'waktu_mulai' => now()->addDay()->setTime(9, 0),
            'waktu_selesai' => now()->addDay()->setTime(11, 0),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 200000,
            'subtotal_menu' => 0,
            'total_bayar' => 200000,
            'snapshot_harga' => ['tarif' => 100000],
            'status_transaksi' => 'terkonfirmasi',
        ]);

        $this->actingAs($superadmin)
            ->deleteJson(route('superadmin.accounts.destroy', $customerWithTrx))
            ->assertStatus(422)
            ->assertJsonPath('ok', false);

        $this->assertDatabaseHas('pengguna', ['id_pengguna' => $customerWithTrx->id_pengguna]);

        // Super Admin mengubah kata sandi akunnya sendiri -> sesi aktif tetap valid (tidak ter-logout oleh AuthenticateSession)
        $oldSelfHash = $superadmin->kata_sandi;
        $this->actingAs($superadmin)
            ->withSession(['password_hash_web' => $oldSelfHash])
            ->putJson(route('superadmin.accounts.update', $superadmin), [
                'name' => $superadmin->nama,
                'email' => $superadmin->email,
                'role' => 'Super Admin',
                'status' => 'Aktif',
                'password' => 'SelfBaruAman99!',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $superadmin->refresh();
        $this->assertTrue(Hash::check('SelfBaruAman99!', $superadmin->kata_sandi));
        $this->get(route('superadmin.accounts'))->assertOk();

        // Password hanya spasi & payload array non-scalar -> 422 rapi (bukan 500)
        $this->actingAs($superadmin)
            ->postJson(route('superadmin.accounts.store'), [
                'name' => 'Spasi Pass',
                'email' => 'spasi@example.com',
                'role' => 'Admin',
                'status' => 'Aktif',
                'password' => '        ',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');

        $this->actingAs($superadmin)
            ->postJson(route('superadmin.accounts.store'), [
                'name' => ['invalid_array'],
                'email' => ['invalid_array'],
                'role' => ['admin'],
                'status' => 'Aktif',
                'password' => 'Rahasia123!',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'role']);
    }

    public function test_permissions_page_reflects_database_and_superadmin_can_update_every_role(): void
    {
        $superadmin = Pengguna::factory()->peran(Pengguna::PERAN_SUPERADMIN)->create();
        $service = app(RolePermissionService::class);

        // Pastikan seluruh modul (termasuk laporan produktivitas, ekspornya, dan modul Super Admin) tersimpan di tabel pengaturan_sistem (kunci: matriks_hak_akses)
        $matrix = $service->getMatrix();
        $this->assertCount(36, $matrix);
        $this->assertDatabaseHas('pengaturan_sistem', [
            'kunci_pengaturan' => RolePermissionService::SETTING_KEY,
        ]);

        // Pastikan 5 modul baru tersedia dan Superadmin terkunci wajib pada manajemen_hak_akses
        $codes = array_column($matrix, 'code');
        foreach ([
            'ekspor_laporan_produktivitas_excel',
            'ekspor_laporan_produktivitas_pdf',
            'manajemen_akun',
            'manajemen_hak_akses',
            'manajemen_shift',
        ] as $requiredCode) {
            $this->assertContains($requiredCode, $codes);
        }

        $this->actingAs($superadmin)->putJson(route('superadmin.permissions.update'), [
            'module_code' => 'manajemen_hak_akses',
            'role' => 'superadmin',
            'perms' => [],
        ])->assertStatus(422)->assertJsonValidationErrors('perms');

        $this->actingAs($superadmin)->putJson(route('superadmin.permissions.update'), [
            'module_code' => 'manajemen_hak_akses',
            'role' => 'superadmin',
            'perms' => ['R'],
        ])->assertStatus(422)->assertJsonValidationErrors('perms');

        $this->assertTrue($service->hasPermission(Pengguna::PERAN_SUPERADMIN, 'manajemen_hak_akses', 'R'));
        $this->assertTrue($service->hasPermission(Pengguna::PERAN_SUPERADMIN, 'manajemen_hak_akses', 'U'));

        // Ubah langsung di DB lalu pastikan halaman /superadmin/hak-akses menampilkan data DB tersebut
        $setting = PengaturanSistem::query()->where('kunci_pengaturan', RolePermissionService::SETTING_KEY)->firstOrFail();
        $payload = $setting->nilai_pengaturan;
        foreach ($payload['modules'] as &$mod) {
            if ($mod['code'] === 'manajemen_ruangan') {
                $mod['perms'][Pengguna::PERAN_FINANCE] = ['C', 'R', 'U'];
            }
        }
        unset($mod);
        $setting->update(['nilai_pengaturan' => $payload]);

        $pageRes = $this->actingAs($superadmin)->get(route('superadmin.permissions'));
        $pageRes->assertOk();
        $pageRes->assertSee('manajemen_ruangan', false);
        $pageRes->assertSee('Manajemen Ruangan', false);
        $this->assertTrue($service->hasPermission(Pengguna::PERAN_FINANCE, 'manajemen_ruangan', 'U'));

        // Uji update hak akses untuk setiap role (termasuk alias 'customer' -> 'pelanggan')
        $roleTests = [
            ['inputRole' => 'customer',   'dbRole' => Pengguna::PERAN_PELANGGAN,  'perms' => ['R', 'U']],
            ['inputRole' => 'kasir',      'dbRole' => Pengguna::PERAN_KASIR,      'perms' => ['C', 'R', 'A']],
            ['inputRole' => 'finance',    'dbRole' => Pengguna::PERAN_FINANCE,    'perms' => ['R', 'A']],
            ['inputRole' => 'admin',      'dbRole' => Pengguna::PERAN_ADMIN,      'perms' => ['C', 'R', 'U', 'D', 'A']],
            ['inputRole' => 'superadmin', 'dbRole' => Pengguna::PERAN_SUPERADMIN, 'perms' => ['R', 'U', 'A']],
            ['inputRole' => 'owner',      'dbRole' => Pengguna::PERAN_OWNER,      'perms' => []],
        ];

        foreach ($roleTests as $case) {
            $res = $this->actingAs($superadmin)->putJson(route('superadmin.permissions.update'), [
                'module_code' => 'manajemen_ruangan',
                'role' => $case['inputRole'],
                'perms' => $case['perms'],
            ]);

            $res->assertOk()
                ->assertJsonPath('ok', true)
                ->assertJsonPath('module_code', 'manajemen_ruangan')
                ->assertJsonPath('role', $case['dbRole'])
                ->assertJsonPath('perms', $case['perms']);

            $reloadedMatrix = collect($service->getMatrix())->firstWhere('code', 'manajemen_ruangan');
            $this->assertSame($case['perms'], $reloadedMatrix['perms'][$case['dbRole']]);
        }

        // Validasi penolakan input tidak valid
        $this->actingAs($superadmin)->putJson(route('superadmin.permissions.update'), [
            'module_code' => 'modul_tidak_ada',
            'role' => 'admin',
            'perms' => ['R'],
        ])->assertStatus(422)->assertJsonValidationErrors('module_code');

        $this->actingAs($superadmin)->putJson(route('superadmin.permissions.update'), [
            'module_code' => 'manajemen_ruangan',
            'role' => 'admin',
            'perms' => ['X'],
        ])->assertStatus(422)->assertJsonValidationErrors('perms.0');

        // Payload nested array pada perms / module_code -> 422 rapi (bukan 500)
        $this->actingAs($superadmin)->putJson(route('superadmin.permissions.update'), [
            'module_code' => ['manajemen_ruangan'],
            'role' => ['admin'],
            'perms' => [['R']],
        ])->assertStatus(422)->assertJsonValidationErrors(['module_code', 'role', 'perms.0']);

        $this->assertDatabaseHas('log_audit', [
            'id_pelaku' => $superadmin->id_pengguna,
            'aksi' => 'ubah_hak_akses',
            'modul' => 'hak_akses',
            'tabel_target' => 'pengaturan_sistem',
        ]);
    }

    public function test_non_superadmin_roles_cannot_manage_accounts_or_permissions(): void
    {
        $target = Pengguna::factory()->peran(Pengguna::PERAN_ADMIN)->create();

        foreach ([Pengguna::PERAN_PELANGGAN, Pengguna::PERAN_KASIR, Pengguna::PERAN_ADMIN, Pengguna::PERAN_FINANCE, Pengguna::PERAN_OWNER] as $role) {
            $user = Pengguna::factory()->peran($role)->create();

            $this->flushSession()->actingAs($user)->postJson(route('superadmin.accounts.store'), [])->assertStatus(403);
            $this->flushSession()->actingAs($user)->putJson(route('superadmin.accounts.update', $target), [])->assertStatus(403);
            $this->flushSession()->actingAs($user)->deleteJson(route('superadmin.accounts.destroy', $target))->assertStatus(403);
            $this->flushSession()->actingAs($user)->get(route('superadmin.permissions'))->assertStatus(403);
            $this->flushSession()->actingAs($user)->putJson(route('superadmin.permissions.update'), [])->assertStatus(403);
            $this->flushSession()->actingAs($user)->postJson(route('superadmin.permissions.reset'))->assertStatus(403);
        }
    }

    public function test_permission_changes_immediately_enforce_routes_sidebars_and_prevent_self_lockout(): void
    {
        $superadmin = Pengguna::factory()->peran(Pengguna::PERAN_SUPERADMIN)->create();
        $customer = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();
        $admin = Pengguna::factory()->peran(Pengguna::PERAN_ADMIN)->create();
        $owner = Pengguna::factory()->peran(Pengguna::PERAN_OWNER)->create();

        // 1. Cabut izin pesan_menu_pelanggan & pesan_ruangan_pelanggan dari Customer -> route diblokir 403 & menu sidebar hilang
        $this->actingAs($superadmin)->putJson(route('superadmin.permissions.update'), [
            'module_code' => 'pesan_menu_pelanggan',
            'role' => 'pelanggan',
            'perms' => [],
        ])->assertOk();
        $this->actingAs($superadmin)->putJson(route('superadmin.permissions.update'), [
            'module_code' => 'pesan_ruangan_pelanggan',
            'role' => 'pelanggan',
            'perms' => [],
        ])->assertOk();

        $this->flushSession()->actingAs($customer)->get(route('customer.menu'))->assertStatus(403);
        $this->flushSession()->actingAs($customer)->get(route('customer.spaces'))->assertStatus(403);
        $this->flushSession()->actingAs($customer)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('customer.menu'), false);

        // 3. Cabut C & D (sisakan R) pada manajemen_ruangan untuk Admin -> halaman tetap bisa dibuka tanpa tombol Tambah, tapi /tambah -> 403
        $this->flushSession()->actingAs($superadmin)->putJson(route('superadmin.permissions.update'), [
            'module_code' => 'manajemen_ruangan',
            'role' => 'admin',
            'perms' => ['R'],
        ])->assertOk();

        $this->flushSession()->actingAs($admin)->get(route('admin.spaces'))
            ->assertOk()
            ->assertDontSee('+ Tambah Ruangan');
        $this->flushSession()->actingAs($admin)->get(route('admin.spaces.create'))->assertStatus(403);

        // 4. Cabut laporan_keuangan dari Owner -> /owner/laporan-keuangan -> 403 & hilang dari sidebar Owner
        $this->flushSession()->actingAs($superadmin)->putJson(route('superadmin.permissions.update'), [
            'module_code' => 'laporan_keuangan',
            'role' => 'owner',
            'perms' => [],
        ])->assertOk();

        $this->flushSession()->actingAs($owner)->get(route('owner.financial'))->assertStatus(403);
        $this->flushSession()->actingAs($owner)->get(route('owner.dashboard'))
            ->assertOk()
            ->assertDontSee(route('owner.financial'), false);

        // 5. Reset ke default -> semua izin kembali pulih!
        $this->flushSession()->actingAs($superadmin)->postJson(route('superadmin.permissions.reset'))
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->flushSession()->actingAs($customer)->get(route('customer.menu'))->assertOk();
        $this->flushSession()->actingAs($admin)->get(route('admin.spaces.create'))->assertOk();
        $this->flushSession()->actingAs($owner)->get(route('owner.financial'))->assertOk();

        $this->assertDatabaseHas('log_audit', [
            'id_pelaku' => $superadmin->id_pengguna,
            'aksi' => 'reset_hak_akses',
            'modul' => 'hak_akses',
        ]);
    }

    public function test_cross_role_permission_grant_enables_customer_to_create_rooms_in_own_layout(): void
    {
        $superadmin = Pengguna::factory()->peran(Pengguna::PERAN_SUPERADMIN)->create();
        $customer = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();
        $existingRoom = Ruangan::query()->create([
            'nama_ruangan' => 'Ruang Eksisting',
            'slug' => 'ruang-eksisting',
            'jenis_ruangan' => 'private',
            'kapasitas' => 4,
            'harga_ruangan' => 100000,
            'status_persetujuan' => 'disetujui',
            'status_aktif' => true,
        ]);

        // 1. Default pelanggan (hanya izin pasif R bawaan) -> tidak boleh buka halaman Manajemen Ruangan Admin
        $this->actingAs($customer)->get(route('admin.spaces'))->assertStatus(403);
        $this->actingAs($customer)->get(route('admin.spaces.create'))->assertStatus(403);
        $this->actingAs($customer)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Akses Tambahan');

        // 2. Superadmin memberikan izin Create (C) saja pada manajemen_ruangan untuk Customer
        $this->flushSession()->actingAs($superadmin)->putJson(route('superadmin.permissions.update'), [
            'module_code' => 'manajemen_ruangan',
            'role' => 'pelanggan',
            'perms' => ['C'],
        ])->assertOk();

        // Sidebar Customer langsung menampilkan Akses Tambahan -> Manajemen Ruangan
        $this->flushSession()->actingAs($customer)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Akses Tambahan')
            ->assertSee(route('admin.spaces'), false);

        // Customer bisa membuka daftar ruangan (dalam layout Customer) & melihat tombol Tambah, tanpa Edit/Hapus
        $this->flushSession()->actingAs($customer)->get(route('admin.spaces'))
            ->assertOk()
            ->assertSee('+ Tambah Ruangan')
            ->assertDontSee('Edit Ruangan')
            ->assertDontSee('Hapus ruangan')
            ->assertSee('Pesan Ruangan');

        // Customer bisa membuka form tambah ruangan & menyimpan ruangan baru (menunggu persetujuan Owner)
        $this->flushSession()->actingAs($customer)->get(route('admin.spaces.create'))
            ->assertOk()
            ->assertSee('Tambah Ruangan')
            ->assertSee('Pesan Ruangan');

        $this->flushSession()->actingAs($customer)->post(route('admin.spaces.store'), [
            'nama_ruangan' => 'Ruang Karya Customer',
            'jenis_ruangan' => 'private',
            'kapasitas' => 6,
            'harga_ruangan' => '150.000',
            'status_aktif' => '1',
            'deskripsi' => 'Ruangan dibuat oleh Customer via RBAC dinamis',
        ])->assertRedirect(route('admin.spaces'));

        $this->assertDatabaseHas('ruangan', [
            'nama_ruangan' => 'Ruang Karya Customer',
            'status_persetujuan' => 'menunggu',
        ]);

        // Customer tetap ditolak 403 untuk Edit / Hapus karena hanya diberi izin C
        $this->flushSession()->actingAs($customer)->get(route('admin.spaces.edit', $existingRoom))->assertStatus(403);
        $this->flushSession()->actingAs($customer)->delete(route('admin.spaces.destroy', $existingRoom))->assertStatus(403);

        // 3. Superadmin memberikan Read (R) pada laporan_operasional untuk Customer
        $this->flushSession()->actingAs($superadmin)->putJson(route('superadmin.permissions.update'), [
            'module_code' => 'laporan_operasional',
            'role' => 'pelanggan',
            'perms' => ['R'],
        ])->assertOk();

        $this->flushSession()->actingAs($customer)->get(route('owner.operational'))
            ->assertOk()
            ->assertSee('Pesan Ruangan');

        // 4. Reset ke default -> akses lintas-role langsung dicabut kembali
        $this->flushSession()->actingAs($superadmin)->postJson(route('superadmin.permissions.reset'))->assertOk();
        $this->flushSession()->actingAs($customer)->get(route('admin.spaces'))->assertStatus(403);
        $this->flushSession()->actingAs($customer)->get(route('admin.spaces.create'))->assertStatus(403);
        $this->flushSession()->actingAs($customer)->get(route('owner.operational'))->assertStatus(403);
        $this->flushSession()->actingAs($customer)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Akses Tambahan');
    }

    public function test_cross_role_rbac_covers_status_refunds_owner_pages_and_all_exports(): void
    {
        $superadmin = Pengguna::factory()->peran(Pengguna::PERAN_SUPERADMIN)->create();
        $customer = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();

        // 1. Default: seluruh halaman & ekspor lintas-role ditolak 403
        foreach ([
            route('kasir.status'),
            route('finance.refunds'),
            route('finance.transactions'),
            route('finance.transactions.export.excel'),
            route('finance.transactions.export.pdf'),
            route('finance.reports'),
            route('finance.reports.export.excel'),
            route('finance.reports.export.pdf'),
            route('owner.dashboard'),
            route('owner.approvals'),
            route('owner.audit'),
            route('owner.financial'),
            route('owner.financial.export.excel'),
            route('owner.financial.export.pdf'),
            route('owner.operational'),
            route('owner.operational.export.excel'),
            route('owner.operational.export.pdf'),
        ] as $url) {
            $this->flushSession()->actingAs($customer)->get($url)->assertStatus(403);
        }

        // 2. Berikan izin lintas-role melalui Super Admin
        foreach ([
            ['module_code' => 'perubahan_status_transaksi', 'perms' => ['R', 'U']],
            ['module_code' => 'daftar_refund', 'perms' => ['R', 'A']],
            ['module_code' => 'riwayat_transaksi', 'perms' => ['R']],
            ['module_code' => 'ekspor_riwayat_transaksi_excel', 'perms' => ['R']],
            ['module_code' => 'ekspor_riwayat_transaksi_pdf', 'perms' => ['R']],
            ['module_code' => 'laporan_keuangan', 'perms' => ['R']],
            ['module_code' => 'ekspor_laporan_keuangan_excel', 'perms' => ['R']],
            ['module_code' => 'ekspor_laporan_keuangan_pdf', 'perms' => ['R']],
            ['module_code' => 'laporan_operasional', 'perms' => ['R']],
            ['module_code' => 'ekspor_laporan_operasional_excel', 'perms' => ['R']],
            ['module_code' => 'ekspor_laporan_operasional_pdf', 'perms' => ['R']],
            ['module_code' => 'beranda_owner', 'perms' => ['R']],
            ['module_code' => 'persetujuan_perubahan', 'perms' => ['R', 'A']],
            ['module_code' => 'audit_log', 'perms' => ['R']],
        ] as $grant) {
            $this->flushSession()->actingAs($superadmin)->putJson(route('superadmin.permissions.update'), [
                'module_code' => $grant['module_code'],
                'role' => 'pelanggan',
                'perms' => $grant['perms'],
            ])->assertOk();
        }

        // 3. Sidebar Customer memuat seluruh menu lintas-role baru
        $this->flushSession()->actingAs($customer)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Akses Tambahan')
            ->assertSee(route('kasir.status'), false)
            ->assertSee(route('finance.refunds'), false)
            ->assertSee(route('finance.transactions'), false)
            ->assertSee(route('owner.dashboard'), false)
            ->assertSee(route('owner.approvals'), false)
            ->assertSee(route('owner.audit'), false)
            ->assertSee(route('owner.financial'), false)
            ->assertSee(route('owner.operational'), false);

        // 4. Semua halaman & ekspor PDF/Excel bisa diakses 200 dalam layout Customer
        RateLimiter::clear(md5('report-export'.'report-export|'.$customer->id_pengguna));
        foreach ([
            route('kasir.status'),
            route('finance.refunds'),
            route('finance.transactions'),
            route('finance.transactions.export.excel'),
            route('finance.transactions.export.pdf'),
            route('finance.reports'),
            route('finance.reports.export.excel'),
            route('finance.reports.export.pdf'),
            route('owner.dashboard'),
            route('owner.approvals'),
            route('owner.audit'),
            route('owner.financial'),
            route('owner.financial.export.excel'),
            route('owner.financial.export.pdf'),
            route('owner.operational'),
            route('owner.operational.export.excel'),
            route('owner.operational.export.pdf'),
        ] as $url) {
            $res = $this->flushSession()->actingAs($customer)->get($url);
            $this->assertSame(200, $res->status(), "Expected 200 for {$url}, got {$res->status()}");
        }

        // 5. Reset ke default -> semua kembali 403
        $this->flushSession()->actingAs($superadmin)->postJson(route('superadmin.permissions.reset'))->assertOk();
        $this->flushSession()->actingAs($customer)->get(route('kasir.status'))->assertStatus(403);
        $this->flushSession()->actingAs($customer)->get(route('finance.transactions.export.excel'))->assertStatus(403);
        $this->flushSession()->actingAs($customer)->get(route('owner.dashboard'))->assertStatus(403);
        $this->flushSession()->actingAs($customer)->get(route('owner.audit'))->assertStatus(403);
        $this->flushSession()->actingAs($customer)->get(route('owner.financial.export.pdf'))->assertStatus(403);
        $this->flushSession()->actingAs($customer)->get(route('owner.operational.export.excel'))->assertStatus(403);
    }

    public function test_cross_role_grant_allows_non_customer_to_book_room_and_manage_own_transaction(): void
    {
        $superadmin = Pengguna::factory()->peran(Pengguna::PERAN_SUPERADMIN)->create();
        $admin = Pengguna::factory()->peran(Pengguna::PERAN_ADMIN)->create();
        $ruangan = Ruangan::query()->create([
            'nama_ruangan' => 'Ruang Lintas Role',
            'slug' => 'ruang-lintas-role',
            'jenis_ruangan' => 'private',
            'kapasitas' => 4,
            'harga_ruangan' => 100000,
            'status_persetujuan' => 'disetujui',
            'status_aktif' => true,
        ]);

        // Default: admin & superadmin belum diberi pesan_ruangan_pelanggan -> createOnline ditolak
        $this->assertFalse($admin->can('createOnline', Transaksi::class));
        $this->assertFalse($superadmin->can('createOnline', Transaksi::class));

        // Grant pesan_ruangan_pelanggan ke admin & superadmin
        foreach (['admin', 'superadmin'] as $role) {
            $this->flushSession()->actingAs($superadmin)->putJson(route('superadmin.permissions.update'), [
                'module_code' => 'pesan_ruangan_pelanggan',
                'role' => $role,
                'perms' => ['C', 'R', 'U', 'D', 'A'],
            ])->assertOk();
        }

        $this->assertTrue($admin->fresh()->can('createOnline', Transaksi::class));
        $this->assertTrue($superadmin->fresh()->can('createOnline', Transaksi::class));

        // Superadmin dapat membuat booking ruangan online & mengelola/membatalkan hold miliknya sendiri
        $res = $this->flushSession()->actingAs($superadmin)
            ->postJson(route('customer.spaces.store', $ruangan->id_ruangan), [
                'date' => now('Asia/Jakarta')->addDays(4)->format('Y-m-d'),
                'start_hour' => 10,
                'duration' => 1,
                'participants' => 1,
                'agree_snk' => true,
            ])->assertStatus(201);

        $ownTx = Transaksi::query()->findOrFail($res->json('data.id_transaksi'));
        $this->assertTrue($superadmin->fresh()->can('view', $ownTx));
        $this->assertTrue($superadmin->fresh()->can('cancelHold', $ownTx));

        // Superadmin tetap tidak boleh melihat transaksi milik pelanggan lain (anti-IDOR)
        $customer = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();
        $otherTx = Transaksi::query()->create([
            'kode_transaksi' => 'PGW-OTHER-001',
            'id_pelanggan' => $customer->id_pengguna,
            'id_ruangan' => $ruangan->id_ruangan,
            'sumber_transaksi' => 'online',
            'waktu_mulai' => now('Asia/Jakarta')->addDays(5)->setTime(9, 0),
            'waktu_selesai' => now('Asia/Jakarta')->addDays(5)->setTime(10, 0),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 100000,
            'subtotal_menu' => 0,
            'total_bayar' => 100000,
            'snapshot_harga' => ['tarif' => 100000],
            'status_transaksi' => 'menunggu_pembayaran',
        ]);
        $this->assertFalse($superadmin->fresh()->can('view', $otherTx));
        $this->assertFalse($superadmin->fresh()->can('cancelHold', $otherTx));
    }

    public function test_member_points_rbac_split_kasir_history_and_unified_sidebar(): void
    {
        $superadmin = Pengguna::factory()->peran(Pengguna::PERAN_SUPERADMIN)->create();
        $owner = Pengguna::factory()->peran(Pengguna::PERAN_OWNER)->create();
        $admin = Pengguna::factory()->peran(Pengguna::PERAN_ADMIN)->create();
        $finance = Pengguna::factory()->peran(Pengguna::PERAN_FINANCE)->create();
        $kasir = Pengguna::factory()->peran(Pengguna::PERAN_KASIR)->create();
        $member = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create(['nama' => 'Member Test Poin']);

        // 1. Unified sidebar Riwayat Transaksi (single entry pointing to finance.transactions)
        foreach ([$admin, $finance, $owner, $superadmin] as $user) {
            $homeRoute = match ($user->peran) {
                Pengguna::PERAN_ADMIN => route('admin.dashboard'),
                Pengguna::PERAN_FINANCE => route('finance.dashboard'),
                Pengguna::PERAN_OWNER => route('owner.dashboard'),
                default => route('superadmin.dashboard'),
            };

            $this->flushSession()->actingAs($user)->get($homeRoute)
                ->assertOk()
                ->assertSee(route('finance.transactions'), false)
                ->assertDontSee('Riwayat Transaksi (Admin)')
                ->assertDontSee('Riwayat Transaksi (Finance)');
        }

        // 2. Riwayat transaksi kasir terpisah dari finance/admin/owner
        $this->flushSession()->actingAs($kasir)->get(route('kasir.transactions'))->assertOk();
        $this->flushSession()->actingAs($kasir)->get(route('finance.transactions'))->assertStatus(403);

        foreach ([$admin, $finance, $owner] as $user) {
            $this->flushSession()->actingAs($user)->get(route('finance.transactions'))->assertOk();
            $this->flushSession()->actingAs($user)->get(route('kasir.transactions'))->assertStatus(403);
        }

        // 3. Poin Member default access
        foreach ([$kasir, $admin, $superadmin, $owner] as $user) {
            $this->flushSession()->actingAs($user)->get(route('member-points.index'))
                ->assertOk()
                ->assertSee('Member Test Poin');
        }
        $this->flushSession()->actingAs($finance)->get(route('member-points.index'))->assertStatus(403);
        $this->flushSession()->actingAs($member)->get(route('member-points.index'))->assertStatus(403);

        // 4. Penyesuaian poin (tambah, tolak negatif, kurangi) & riwayat mutasi
        $this->flushSession()->actingAs($kasir)
            ->postJson(route('member-points.adjust', $member), [
                'direction' => 'add',
                'amount' => 50,
                'reason' => 'Bonus loyalitas uji coba',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('total_poin', 50);

        $this->flushSession()->actingAs($kasir)
            ->postJson(route('member-points.adjust', $member), [
                'direction' => 'subtract',
                'amount' => 100,
                'reason' => 'Melebihi saldo',
            ])
            ->assertStatus(422);

        $this->flushSession()->actingAs($admin)
            ->postJson(route('member-points.adjust', $member), [
                'direction' => 'subtract',
                'amount' => 20,
                'reason' => 'Koreksi poin uji coba',
            ])
            ->assertOk()
            ->assertJsonPath('total_poin', 30);

        $this->flushSession()->actingAs($owner)
            ->getJson(route('member-points.history', $member))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('member.total_poin', 30)
            ->assertJsonCount(2, 'mutations');

        $this->assertDatabaseHas('log_audit', [
            'aksi' => 'penyesuaian_poin_member',
            'modul' => 'poin_member',
            'tabel_target' => 'poin',
        ]);
    }

    public function test_superadmin_can_create_assign_and_delete_kasir_shifts(): void
    {
        $superadmin = Pengguna::factory()->peran(Pengguna::PERAN_SUPERADMIN)->create();

        // 1. Halaman manajemen akun memuat daftar shift bawaan & form tambah shift
        $this->actingAs($superadmin)
            ->get(route('superadmin.accounts'))
            ->assertOk()
            ->assertSee('Shift Pagi')
            ->assertSee('Pilih Shift Kasir');

        // 2. Super Admin menambah shift kasir baru
        $createShiftRes = $this->actingAs($superadmin)
            ->postJson(route('superadmin.shifts.store'), [
                'nama_shift' => 'Shift Malam',
                'jam_mulai' => '17:00',
                'jam_akhir' => '21:00',
            ]);

        $createShiftRes->assertStatus(201)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('shift.nama_shift', 'Shift Malam')
            ->assertJsonPath('shift.jam_mulai', '17:00')
            ->assertJsonPath('shift.jam_akhir', '21:00');

        $shiftId = (int) $createShiftRes->json('shift.id');
        $this->assertDatabaseHas('shift_kasir', [
            'id_shift' => $shiftId,
            'nama_shift' => 'Shift Malam',
            ShiftKasir::endTimeColumn() => '21:00:00',
        ]);
        $this->assertDatabaseHas('log_audit', [
            'aksi' => 'tambah_shift_kasir',
            'tabel_target' => 'shift_kasir',
            'id_target' => $shiftId,
        ]);

        // 3. Super Admin membuat akun Kasir dengan shift yang baru dibuat
        $createKasirRes = $this->actingAs($superadmin)
            ->postJson(route('superadmin.accounts.store'), [
                'name' => 'Barista Shift Malam',
                'email' => 'barista.malam@example.com',
                'phone' => '081233344455',
                'role' => 'Kasir',
                'shift_id' => $shiftId,
                'status' => 'Aktif',
                'password' => 'Rahasia123!',
            ]);

        $createKasirRes->assertStatus(201)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('account.role', 'Kasir')
            ->assertJsonPath('account.shift_id', $shiftId)
            ->assertJsonPath('account.shift_label', 'Shift Malam (17:00–21:00)');

        $kasir = Pengguna::query()->findOrFail((int) $createKasirRes->json('account.id'));
        $this->assertSame($shiftId, (int) $kasir->id_shift_kasir);

        // Kasir yang login menampilkan nama shift yang ditugaskan
        $this->flushSession()->actingAs($kasir)
            ->get(route('kasir.dashboard'))
            ->assertOk()
            ->assertSee('Shift Malam');

        // 4. Menghapus shift melepas relasi di akun Kasir tanpa error FK dan mencatat audit
        $this->flushSession()->actingAs($superadmin)
            ->deleteJson(route('superadmin.shifts.destroy', ['shiftKasir' => $shiftId]))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('deleted_id', $shiftId);

        $this->assertNull(ShiftKasir::query()->find($shiftId));
        $this->assertNull($kasir->fresh()->id_shift_kasir);
        $this->assertDatabaseHas('log_audit', [
            'aksi' => 'hapus_shift_kasir',
            'tabel_target' => 'shift_kasir',
            'id_target' => $shiftId,
        ]);

        // 5. Super Admin menetapkan lebih dari 1 jadwal shift (kasir_shifts array) pada akun Kasir
        $multiShiftRes = $this->flushSession()->actingAs($superadmin)
            ->postJson(route('superadmin.accounts.store'), [
                'name' => 'Kasir Double Shift',
                'email' => 'kasir.double@example.com',
                'phone' => '081277788899',
                'role' => 'Kasir',
                'kasir_shifts' => [
                    ['nama_shift' => 'Shift Pagi', 'jam_mulai' => '08:00', 'jam_akhir' => '16:00'],
                    ['nama_shift' => 'Shift Sore', 'jam_mulai' => '16:00', 'jam_akhir' => '21:00'],
                ],
                'status' => 'Aktif',
                'password' => 'Rahasia123!',
            ]);

        $multiShiftRes->assertStatus(201)
            ->assertJsonPath('ok', true)
            ->assertJsonCount(2, 'account.kasir_shifts')
            ->assertJsonPath('account.shift_label', 'Shift Pagi (08:00–16:00), Shift Sore (16:00–21:00)');

        $doubleKasir = Pengguna::query()->findOrFail((int) $multiShiftRes->json('account.id'));
        $this->assertCount(2, $doubleKasir->assignedKasirShifts());

        $this->flushSession()->actingAs($doubleKasir)
            ->get(route('kasir.dashboard'))
            ->assertOk()
            ->assertSee('Shift Pagi &amp; Shift Sore', false);
    }
}
