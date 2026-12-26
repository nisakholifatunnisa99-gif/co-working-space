<?php

namespace Tests\Feature\Customer;

use App\Mail\PointMutationMail;
use App\Models\Menu;
use App\Models\MutasiPoin;
use App\Models\Pengguna;
use App\Models\Poin;
use App\Models\Transaksi;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class PointMutationEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_positive_point_mutation_sends_addition_email_with_balances_and_details(): void
    {
        Mail::fake();

        $pelanggan = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create([
            'nama' => 'Budi Santoso',
            'email' => 'budi.santoso@example.com',
        ]);

        $poin = Poin::query()->create([
            'id_pengguna' => $pelanggan->id_pengguna,
            'total_poin' => 100,
            'poin_hutang' => 0,
        ]);

        DB::transaction(function () use ($poin, $pelanggan): void {
            $poin->increment('total_poin', 25);

            MutasiPoin::query()->create([
                'id_poin' => $poin->id_poin,
                'id_transaksi' => null,
                'kunci_kejadian' => 'TEST-ADD-001',
                'perubahan_poin' => 25,
                'jenis_mutasi' => 'dapat',
                'versi_aturan' => 1,
                'keterangan' => 'Bonus perolehan poin transaksi',
                'id_pelaku' => $pelanggan->id_pengguna,
                'waktu_kejadian' => now(),
            ]);
        });

        Mail::assertSent(PointMutationMail::class, 1);
        Mail::assertSent(PointMutationMail::class, function (PointMutationMail $mail) use ($pelanggan): bool {
            $html = $mail->render();

            return $mail->hasTo($pelanggan->email)
                && $mail->envelope()->subject === 'Pangrango Space — Penambahan +25 Poin Reward'
                && $mail->isAddition() === true
                && $mail->saldoSebelum === 100
                && $mail->saldoSesudah === 125
                && str_contains($html, 'Budi Santoso')
                && str_contains($html, 'Penambahan Poin')
                && str_contains($html, '+25 Poin')
                && str_contains($html, '100 Poin')
                && str_contains($html, '125 Poin')
                && str_contains($html, 'Bonus perolehan poin transaksi')
                && str_contains($html, 'WIB')
                && str_contains($html, route('customer.points'));
        });
    }

    public function test_negative_point_mutation_sends_deduction_email_with_balances_and_details(): void
    {
        Mail::fake();

        $pelanggan = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create([
            'nama' => 'Siti Rahma',
            'email' => 'siti.rahma@example.com',
        ]);

        $poin = Poin::query()->create([
            'id_pengguna' => $pelanggan->id_pengguna,
            'total_poin' => 120,
            'poin_hutang' => 0,
        ]);

        DB::transaction(function () use ($poin, $pelanggan): void {
            $poin->decrement('total_poin', 50);

            MutasiPoin::query()->create([
                'id_poin' => $poin->id_poin,
                'id_transaksi' => null,
                'kunci_kejadian' => 'TEST-DEDUCT-001',
                'perubahan_poin' => -50,
                'jenis_mutasi' => 'tukar',
                'versi_aturan' => 1,
                'keterangan' => 'Penukaran poin diskon transaksi',
                'id_pelaku' => $pelanggan->id_pengguna,
                'waktu_kejadian' => now(),
            ]);
        });

        Mail::assertSent(PointMutationMail::class, 1);
        Mail::assertSent(PointMutationMail::class, function (PointMutationMail $mail) use ($pelanggan): bool {
            $html = $mail->render();

            return $mail->hasTo($pelanggan->email)
                && $mail->envelope()->subject === 'Pangrango Space — Pengurangan -50 Poin Reward'
                && $mail->isAddition() === false
                && $mail->saldoSebelum === 120
                && $mail->saldoSesudah === 70
                && str_contains($html, 'Siti Rahma')
                && str_contains($html, 'Pengurangan Poin')
                && str_contains($html, '-50 Poin')
                && str_contains($html, '120 Poin')
                && str_contains($html, '70 Poin')
                && str_contains($html, 'Penukaran Poin')
                && str_contains($html, 'Penukaran poin diskon transaksi')
                && str_contains($html, 'WIB');
        });
    }

    public function test_end_to_end_kasir_pos_checkout_sends_both_deduction_and_addition_emails_to_member(): void
    {
        Mail::fake();
        $this->seed(DatabaseSeeder::class);

        $kasir = Pengguna::query()->where('email', 'kasir@pangrangoweb.id')->firstOrFail();
        $member = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $menu = Menu::query()
            ->where('status_tersedia', true)
            ->where('status_persetujuan', 'disetujui')
            ->firstOrFail();

        $poin = Poin::query()->firstOrCreate(
            ['id_pengguna' => $member->id_pengguna],
            ['total_poin' => 0, 'poin_hutang' => 0]
        );
        $poin->update(['total_poin' => 200]);

        $response = $this->actingAs($kasir)
            ->postJson(route('kasir.menu.store'), [
                'items' => [['id' => 'menu-'.$menu->id_menu, 'qty' => 2]],
                'service_type' => 'takeaway',
                'member_id' => $member->id_pengguna,
                'poin_digunakan' => 20,
                'payment_method' => 'qris',
            ])
            ->assertStatus(201);

        $transaksi = Transaksi::query()->findOrFail((int) $response->json('id_transaksi'));
        $earned = (int) $response->json('poin_didapatkan');

        $this->assertGreaterThan(0, $earned);

        // Dua email: pengurangan (penukaran -20) dan penambahan (perolehan +earned), keduanya ke email member
        Mail::assertSent(PointMutationMail::class, 2);

        Mail::assertSent(PointMutationMail::class, function (PointMutationMail $mail) use ($member, $kasir, $transaksi): bool {
            return $mail->hasTo($member->email)
                && ! $mail->hasTo($kasir->email)
                && ! $mail->isAddition()
                && $mail->deltaPoints() === -20
                && $mail->saldoSebelum === 200
                && $mail->saldoSesudah === 180
                && $mail->kodeTransaksi === $transaksi->kode_transaksi
                && $mail->envelope()->subject === 'Pangrango Space — Pengurangan -20 Poin Reward'
                && str_contains($mail->render(), $transaksi->kode_transaksi);
        });

        Mail::assertSent(PointMutationMail::class, function (PointMutationMail $mail) use ($member, $kasir, $transaksi, $earned): bool {
            return $mail->hasTo($member->email)
                && ! $mail->hasTo($kasir->email)
                && $mail->isAddition()
                && $mail->deltaPoints() === $earned
                && $mail->saldoSebelum === 180
                && $mail->saldoSesudah === 180 + $earned
                && $mail->kodeTransaksi === $transaksi->kode_transaksi
                && $mail->envelope()->subject === "Pangrango Space — Penambahan +{$earned} Poin Reward"
                && str_contains($mail->render(), $transaksi->kode_transaksi);
        });
    }

    public function test_rolled_back_transaction_does_not_send_point_mutation_email(): void
    {
        Mail::fake();

        $pelanggan = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create([
            'email' => 'rollback.test@example.com',
        ]);

        $poin = Poin::query()->create([
            'id_pengguna' => $pelanggan->id_pengguna,
            'total_poin' => 50,
            'poin_hutang' => 0,
        ]);

        try {
            DB::transaction(function () use ($poin, $pelanggan): void {
                $poin->increment('total_poin', 30);

                MutasiPoin::query()->create([
                    'id_poin' => $poin->id_poin,
                    'id_transaksi' => null,
                    'kunci_kejadian' => 'TEST-ROLLBACK-001',
                    'perubahan_poin' => 30,
                    'jenis_mutasi' => 'dapat',
                    'versi_aturan' => 1,
                    'keterangan' => 'Seharusnya batal karena rollback',
                    'id_pelaku' => $pelanggan->id_pengguna,
                    'waktu_kejadian' => now(),
                ]);

                throw new RuntimeException('Simulasi kegagalan transaksi');
            });
        } catch (RuntimeException) {
            // Expected rollback
        }

        $this->assertDatabaseMissing('mutasi_poin', ['kunci_kejadian' => 'TEST-ROLLBACK-001']);
        $this->assertSame(50, (int) $poin->fresh()->total_poin);
        Mail::assertNothingSent();
    }

    public function test_walkin_system_account_does_not_receive_point_mutation_email(): void
    {
        Mail::fake();

        $walkin = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create([
            'nama' => 'Tamu Walk-in',
            'email' => Pengguna::WALKIN_EMAIL,
        ]);

        $poin = Poin::query()->create([
            'id_pengguna' => $walkin->id_pengguna,
            'total_poin' => 0,
            'poin_hutang' => 0,
        ]);

        DB::transaction(function () use ($poin, $walkin): void {
            $poin->increment('total_poin', 10);

            MutasiPoin::query()->create([
                'id_poin' => $poin->id_poin,
                'id_transaksi' => null,
                'kunci_kejadian' => 'TEST-WALKIN-001',
                'perubahan_poin' => 10,
                'jenis_mutasi' => 'dapat',
                'versi_aturan' => 1,
                'keterangan' => 'Mutasi akun walk-in',
                'id_pelaku' => $walkin->id_pengguna,
                'waktu_kejadian' => now(),
            ]);
        });

        Mail::assertNothingSent();
    }

    public function test_zero_point_delta_and_invalid_email_are_skipped_without_error(): void
    {
        Mail::fake();

        $validUser = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create([
            'email' => 'zero.delta@example.com',
        ]);
        $validPoin = Poin::query()->create([
            'id_pengguna' => $validUser->id_pengguna,
            'total_poin' => 40,
            'poin_hutang' => 0,
        ]);

        MutasiPoin::query()->create([
            'id_poin' => $validPoin->id_poin,
            'id_transaksi' => null,
            'kunci_kejadian' => 'TEST-ZERO-001',
            'perubahan_poin' => 0,
            'jenis_mutasi' => 'penyesuaian',
            'versi_aturan' => 1,
            'keterangan' => 'Penyesuaian nol poin',
            'id_pelaku' => $validUser->id_pengguna,
            'waktu_kejadian' => now(),
        ]);

        $invalidUser = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create([
            'email' => 'bukan-email-valid',
        ]);
        $invalidPoin = Poin::query()->create([
            'id_pengguna' => $invalidUser->id_pengguna,
            'total_poin' => 15,
            'poin_hutang' => 0,
        ]);

        MutasiPoin::query()->create([
            'id_poin' => $invalidPoin->id_poin,
            'id_transaksi' => null,
            'kunci_kejadian' => 'TEST-INVALID-EMAIL-001',
            'perubahan_poin' => 15,
            'jenis_mutasi' => 'dapat',
            'versi_aturan' => 1,
            'keterangan' => 'Email tidak valid',
            'id_pelaku' => $invalidUser->id_pengguna,
            'waktu_kejadian' => now(),
        ]);

        Mail::assertNothingSent();
    }

    public function test_smtp_exception_is_logged_and_does_not_break_point_mutation(): void
    {
        $pelanggan = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create([
            'email' => 'smtp.fail@example.com',
        ]);

        $poin = Poin::query()->create([
            'id_pengguna' => $pelanggan->id_pengguna,
            'total_poin' => 10,
            'poin_hutang' => 0,
        ]);

        Mail::shouldReceive('to')
            ->once()
            ->with($pelanggan->email)
            ->andThrow(new RuntimeException('SMTP connection refused'));

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                return str_contains($message, 'Gagal mengirim email notifikasi mutasi poin')
                    && ($context['error'] ?? null) === 'SMTP connection refused';
            });

        DB::transaction(function () use ($poin, $pelanggan): void {
            $poin->increment('total_poin', 15);

            MutasiPoin::query()->create([
                'id_poin' => $poin->id_poin,
                'id_transaksi' => null,
                'kunci_kejadian' => 'TEST-SMTP-FAIL-001',
                'perubahan_poin' => 15,
                'jenis_mutasi' => 'dapat',
                'versi_aturan' => 1,
                'keterangan' => 'Uji ketahanan SMTP error',
                'id_pelaku' => $pelanggan->id_pengguna,
                'waktu_kejadian' => now(),
            ]);
        });

        $this->assertDatabaseHas('mutasi_poin', ['kunci_kejadian' => 'TEST-SMTP-FAIL-001']);
        $this->assertSame(25, (int) $poin->fresh()->total_poin);
    }
}
