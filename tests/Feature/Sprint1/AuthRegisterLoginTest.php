<?php

namespace Tests\Feature\Sprint1;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthRegisterLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_and_gets_initial_point_balance(): void
    {
        $response = $this->post('/register', [
            'name' => 'Raka Pratama',
            'email' => 'Raka@Example.com',
            'phone' => '081234567890',
            'password' => 'Rahasia123!',
            'password_confirmation' => 'Rahasia123!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = Pengguna::query()->where('email', 'raka@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Raka Pratama', $user->nama);
        $this->assertSame(Pengguna::PERAN_PELANGGAN, $user->peran);
        $this->assertTrue($user->status_aktif);
        $this->assertSame(Pengguna::PERSETUJUAN_DISETUJUI, $user->status_persetujuan);
        $this->assertNotSame('Rahasia123!', $user->kata_sandi);
        $this->assertTrue(Hash::check('Rahasia123!', $user->kata_sandi));

        $this->assertDatabaseHas('poin', [
            'id_pengguna' => $user->id_pengguna,
            'total_poin' => 0,
            'poin_hutang' => 0,
        ]);
    }

    public function test_register_is_rate_limited_to_5_per_hour_per_ip(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $res = $this->post('/register', [
                'name' => "User {$i}",
                'email' => "user{$i}@example.com",
                'phone' => '08123456789'.$i,
                'password' => 'Rahasia123!',
                'password_confirmation' => 'Rahasia123!',
            ]);
            $res->assertRedirect(route('dashboard'));
            $this->post('/logout');
        }

        $blocked = $this->post('/register', [
            'name' => 'User 6',
            'email' => 'user6@example.com',
            'phone' => '081234567896',
            'password' => 'Rahasia123!',
            'password_confirmation' => 'Rahasia123!',
        ]);

        $blocked->assertStatus(429);
    }

    public function test_each_role_redirects_to_its_own_dashboard_and_regenerates_session(): void
    {
        $roleRoutes = [
            Pengguna::PERAN_PELANGGAN => 'dashboard',
            Pengguna::PERAN_KASIR => 'kasir.dashboard',
            Pengguna::PERAN_ADMIN => 'admin.dashboard',
            Pengguna::PERAN_FINANCE => 'finance.dashboard',
            Pengguna::PERAN_OWNER => 'owner.dashboard',
            Pengguna::PERAN_SUPERADMIN => 'superadmin.dashboard',
        ];

        foreach ($roleRoutes as $peran => $expectedRoute) {
            $user = Pengguna::factory()->peran($peran)->create([
                'email' => "{$peran}.login@pangrangoweb.id",
                'kata_sandi' => Hash::make('Password123!'),
            ]);

            $this->get('/login')->assertStatus(200);
            $oldSessionId = session()->getId();

            $response = $this->post('/login', [
                'email' => $user->email,
                'password' => 'Password123!',
            ]);

            $response->assertRedirect(route($expectedRoute));
            $this->assertAuthenticatedAs($user);
            $this->assertNotSame($oldSessionId, session()->getId());

            $this->post('/logout')->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_login_blocks_walkin_system_account(): void
    {
        Pengguna::factory()->create([
            'nama' => 'Walk-in Guest',
            'email' => Pengguna::WALKIN_EMAIL,
            'kata_sandi' => Hash::make('Password123!'),
            'peran' => Pengguna::PERAN_PELANGGAN,
            'status_aktif' => false,
            'status_persetujuan' => Pengguna::PERSETUJUAN_DISETUJUI,
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => Pengguna::WALKIN_EMAIL,
            'password' => 'Password123!',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_blocks_staff_pending_owner_approval(): void
    {
        $staff = Pengguna::factory()
            ->peran(Pengguna::PERAN_KASIR)
            ->menungguPersetujuan()
            ->create([
                'email' => 'kasir.pending@pangrangoweb.id',
                'kata_sandi' => Hash::make('Password123!'),
            ]);

        $response = $this->from('/login')->post('/login', [
            'email' => $staff->email,
            'password' => 'Password123!',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_blocks_inactive_approved_account(): void
    {
        $inactive = Pengguna::factory()
            ->peran(Pengguna::PERAN_ADMIN)
            ->nonaktif()
            ->create([
                'email' => 'admin.nonaktif@pangrangoweb.id',
                'kata_sandi' => Hash::make('Password123!'),
            ]);

        $response = $this->from('/login')->post('/login', [
            'email' => $inactive->email,
            'password' => 'Password123!',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_to_5_attempts_per_minute(): void
    {
        $user = Pengguna::factory()->create([
            'email' => 'bruteforce@pangrangoweb.id',
            'kata_sandi' => Hash::make('Password123!'),
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $res = $this->from('/login')->post('/login', [
                'email' => $user->email,
                'password' => 'SalahPassword1!',
            ]);
            $res->assertRedirect('/login');
            $res->assertSessionHasErrors('email');
        }

        $blocked = $this->post('/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ]);

        $blocked->assertStatus(429);
        $this->assertGuest();
    }
}
