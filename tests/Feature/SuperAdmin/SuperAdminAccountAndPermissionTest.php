<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\PengaturanSistem;
use App\Models\Pengguna;
use App\Models\Poin;
use App\Models\Ruangan;
use App\Models\Transaksi;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

        // Pastikan 13 modul tersimpan di tabel pengaturan_sistem (kunci: matriks_hak_akses)
        $matrix = $service->getMatrix();
        $this->assertCount(13, $matrix);
        $this->assertDatabaseHas('pengaturan_sistem', [
            'kunci_pengaturan' => RolePermissionService::SETTING_KEY,
        ]);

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

        // 1. Self-lockout guard: Superadmin tidak boleh menghapus R atau U dari pengaturan_sistem
        $this->actingAs($superadmin)->putJson(route('superadmin.permissions.update'), [
            'module_code' => 'pengaturan_sistem',
            'role' => 'superadmin',
            'perms' => ['C', 'D', 'A'],
        ])->assertStatus(422)->assertJsonValidationErrors('perms');

        // 2. Cabut izin katalog_pemesanan_mandiri dari Customer -> route diblokir 403 & menu sidebar hilang
        $this->actingAs($superadmin)->putJson(route('superadmin.permissions.update'), [
            'module_code' => 'katalog_pemesanan_mandiri',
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
}
