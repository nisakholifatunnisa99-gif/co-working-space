<?php

namespace Tests\Feature\Sprint1;

use App\Livewire\Auth\ChangePasswordForm;
use App\Models\Pengguna;
use App\Models\PermintaanPersetujuan;
use App\Models\Ruangan;
use App\Models\Transaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class RoleAccessAndPasswordManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_all_6_dashboards(): void
    {
        foreach (['/dashboard', '/kasir', '/admin', '/finance', '/owner', '/superadmin', '/profil/ubah-password'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_six_role_dashboards_enforce_strict_403_isolation_and_noindex(): void
    {
        $roleUrls = [
            Pengguna::PERAN_PELANGGAN => '/dashboard',
            Pengguna::PERAN_KASIR => '/kasir',
            Pengguna::PERAN_ADMIN => '/admin',
            Pengguna::PERAN_FINANCE => '/finance',
            Pengguna::PERAN_OWNER => '/owner',
            Pengguna::PERAN_SUPERADMIN => '/superadmin',
        ];

        foreach ($roleUrls as $role => $ownUrl) {
            $user = Pengguna::factory()->peran($role)->create();

            // Dashboard miliknya sendiri -> 200 OK, noindex aktif, tanpa Alpine CDN ganda
            $ownResponse = $this->flushSession()->actingAs($user)->get($ownUrl);
            $ownResponse->assertStatus(200);
            $ownResponse->assertSee('<meta name="robots" content="noindex, nofollow">', false);
            $ownResponse->assertDontSee('cdn.jsdelivr.net/npm/alpinejs', false);

            // Semua 5 dashboard peran lain -> 403 Forbidden
            foreach ($roleUrls as $otherRole => $otherUrl) {
                if ($otherRole === $role) {
                    continue;
                }

                $this->flushSession()
                    ->actingAs($user)
                    ->get($otherUrl)
                    ->assertStatus(403);
            }
        }
    }

    public function test_livewire_change_password_component_updates_password_logs_audit_and_locks_id(): void
    {
        $pelanggan = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create([
            'kata_sandi' => Hash::make('PasswordAwal1!'),
        ]);

        // Halaman profil ubah password merender Livewire component
        $this->actingAs($pelanggan)
            ->get(route('password.change'))
            ->assertStatus(200)
            ->assertSeeLivewire(ChangePasswordForm::class);

        // Password lama salah -> validasi gagal
        Livewire::actingAs($pelanggan)
            ->test(ChangePasswordForm::class)
            ->set('current_password', 'SalahBanget1!')
            ->set('password', 'PasswordBaru2!')
            ->set('password_confirmation', 'PasswordBaru2!')
            ->call('updatePassword')
            ->assertHasErrors('current_password');

        // Password lama benar -> sukses & catat log_audit
        Livewire::actingAs($pelanggan)
            ->test(ChangePasswordForm::class)
            ->set('current_password', 'PasswordAwal1!')
            ->set('password', 'PasswordBaru2!')
            ->set('password_confirmation', 'PasswordBaru2!')
            ->call('updatePassword')
            ->assertHasNoErrors()
            ->assertSet('successMessage', 'Password berhasil diperbarui dan sesi di perangkat lain telah dikeluarkan.');

        $pelanggan->refresh();
        $this->assertTrue(Hash::check('PasswordBaru2!', $pelanggan->kata_sandi));

        $this->assertDatabaseHas('log_audit', [
            'id_pelaku' => $pelanggan->id_pengguna,
            'aksi' => 'ubah_password_mandiri',
            'modul' => 'autentikasi',
            'id_target' => $pelanggan->id_pengguna,
        ]);

        // Properti #[Locked] penggunaId tidak boleh bisa di-tamper dari client
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($pelanggan)
            ->test(ChangePasswordForm::class)
            ->set('penggunaId', 999999);
    }

    public function test_staff_password_reset_enforces_owner_and_superadmin_sod_policies(): void
    {
        $owner = Pengguna::factory()->peran(Pengguna::PERAN_OWNER)->create();
        $superadmin = Pengguna::factory()->peran(Pengguna::PERAN_SUPERADMIN)->create();
        $finance = Pengguna::factory()->peran(Pengguna::PERAN_FINANCE)->create();
        $admin = Pengguna::factory()->peran(Pengguna::PERAN_ADMIN)->create();
        $kasir = Pengguna::factory()->peran(Pengguna::PERAN_KASIR)->create();
        $pelanggan = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();

        // Superadmin BOLEH reset password kasir & admin
        $this->flushSession()
            ->actingAs($superadmin)
            ->post(route('staff.password.reset', $kasir), [
                'password' => 'ResetKasir123!',
                'password_confirmation' => 'ResetKasir123!',
            ])
            ->assertRedirect();

        $kasir->refresh();
        $this->assertTrue(Hash::check('ResetKasir123!', $kasir->kata_sandi));
        $this->assertDatabaseHas('log_audit', [
            'id_pelaku' => $superadmin->id_pengguna,
            'aksi' => 'reset_password_staf',
            'id_target' => $kasir->id_pengguna,
        ]);

        // Superadmin DIBLOKIR (403) mereset password Owner maupun Finance
        $this->flushSession()
            ->actingAs($superadmin)
            ->post(route('staff.password.reset', $owner), [
                'password' => 'ResetOwner123!',
                'password_confirmation' => 'ResetOwner123!',
            ])
            ->assertStatus(403);

        $this->flushSession()
            ->actingAs($superadmin)
            ->post(route('staff.password.reset', $finance), [
                'password' => 'ResetFinance123!',
                'password_confirmation' => 'ResetFinance123!',
            ])
            ->assertStatus(403);

        // Owner BOLEH reset password Finance & Superadmin
        $oldFinanceHash = $finance->kata_sandi;
        $this->flushSession()
            ->actingAs($owner)
            ->post(route('staff.password.reset', $finance), [
                'password' => 'OwnerResetFin1!',
                'password_confirmation' => 'OwnerResetFin1!',
            ])
            ->assertRedirect();

        $finance->refresh();
        $this->assertTrue(Hash::check('OwnerResetFin1!', $finance->kata_sandi));

        // Sesi lama Finance yang memegang hash lama otomatis ter-logout setelah passwordnya direset Owner
        $this->flushSession()
            ->actingAs($finance)
            ->withSession(['password_hash_web' => $oldFinanceHash])
            ->get(route('finance.dashboard'))
            ->assertRedirect(route('login'));

        // Pelanggan / Admin / Finance / Kasir DIBLOKIR (403)
        foreach ([$pelanggan, $admin, $finance, $kasir] as $unauthorized) {
            $this->flushSession()
                ->actingAs($unauthorized)
                ->post(route('staff.password.reset', $admin), [
                    'password' => 'HackPass123!',
                    'password_confirmation' => 'HackPass123!',
                ])
                ->assertStatus(403);
        }
    }

    public function test_policies_protect_last_owner_maker_checker_and_idor(): void
    {
        $owner = Pengguna::factory()->peran(Pengguna::PERAN_OWNER)->create();
        $superadmin = Pengguna::factory()->peran(Pengguna::PERAN_SUPERADMIN)->create();
        $finance = Pengguna::factory()->peran(Pengguna::PERAN_FINANCE)->create();
        $pelangganA = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();
        $pelangganB = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();

        // Tidak boleh menonaktifkan satu-satunya Owner aktif
        $this->assertFalse(Gate::forUser($superadmin)->allows('deactivate', $owner));
        $this->assertFalse(Gate::forUser($owner)->allows('deactivate', $owner));

        // Maker-Checker PersetujuanPolicy: pengaju tidak boleh approve pengajuannya sendiri
        $persetujuan = PermintaanPersetujuan::query()->create([
            'jenis_aksi' => 'refund',
            'tabel_target' => 'refund',
            'data_usulan' => ['nominal' => 50000],
            'alasan_pengajuan' => 'Refund uji',
            'id_pengaju' => $finance->id_pengguna,
        ]);

        $this->assertFalse(Gate::forUser($finance)->allows('decide', $persetujuan));
        $this->assertTrue(Gate::forUser($owner)->allows('decide', $persetujuan));

        // Anti-IDOR TransaksiPolicy: Pelanggan B dilarang melihat transaksi Pelanggan A
        $ruangan = Ruangan::query()->create([
            'nama_ruangan' => 'Ruang Policy',
            'slug' => 'ruang-policy',
            'jenis_ruangan' => 'private',
            'kapasitas' => 4,
            'status_persetujuan' => 'disetujui',
            'status_aktif' => true,
        ]);

        $transaksiA = Transaksi::query()->create([
            'kode_transaksi' => 'PGW-IDOR-001',
            'id_pelanggan' => $pelangganA->id_pengguna,
            'id_ruangan' => $ruangan->id_ruangan,
            'sumber_transaksi' => 'online',
            'waktu_mulai' => now()->addDay()->setTime(9, 0),
            'waktu_selesai' => now()->addDay()->setTime(11, 0),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 240000,
            'subtotal_menu' => 0,
            'total_bayar' => 240000,
            'snapshot_harga' => ['tarif' => 120000],
            'status_transaksi' => 'terkonfirmasi',
        ]);

        $this->assertTrue(Gate::forUser($pelangganA)->allows('view', $transaksiA));
        $this->assertFalse(Gate::forUser($pelangganB)->allows('view', $transaksiA));
        $this->assertFalse(Gate::forUser($pelangganA)->allows('checkin', $transaksiA));
    }
}
