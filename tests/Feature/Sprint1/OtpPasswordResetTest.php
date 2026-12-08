<?php

namespace Tests\Feature\Sprint1;

use App\Mail\OtpResetPasswordMail;
use App\Models\KodeOtp;
use App\Models\LogAudit;
use App\Models\Pengguna;
use App\Services\OtpPasswordResetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OtpPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_otp_flow_resets_password_logs_audit_and_invalidates_other_sessions(): void
    {
        Mail::fake();

        $user = Pengguna::factory()->create([
            'email' => 'pelanggan.otp@pangrangoweb.id',
            'kata_sandi' => Hash::make('PasswordLama1!'),
        ]);

        $oldPasswordHash = $user->kata_sandi;
        $oldRememberToken = $user->token_ingat_saya;

        // 1. Minta OTP
        $capturedOtp = null;
        $this->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect(route('password.otp.form'))
            ->assertSessionHas('success', OtpPasswordResetService::NEUTRAL_MESSAGE);

        Mail::assertSent(OtpResetPasswordMail::class, function (OtpResetPasswordMail $mail) use ($user, &$capturedOtp): bool {
            $capturedOtp = $mail->otpCode;

            return $mail->hasTo($user->email) && strlen($mail->otpCode) === 6;
        });

        $this->assertNotNull($capturedOtp);

        // OTP wajib disimpan sebagai hash, bukan plaintext
        $otpRecord = KodeOtp::query()->where('id_pengguna', $user->id_pengguna)->firstOrFail();
        $this->assertNotSame($capturedOtp, $otpRecord->kode_otp_hash);
        $this->assertTrue(Hash::check($capturedOtp, $otpRecord->kode_otp_hash));
        $this->assertNull($otpRecord->waktu_digunakan);

        // 2. Verifikasi OTP
        $this->post('/forgot-password/verify', [
            'email' => $user->email,
            'otp' => $capturedOtp,
        ])->assertRedirect(route('password.reset.form'));

        // 3. Reset Password
        $this->post('/reset-password', [
            'password' => 'PasswordBaru99!',
            'password_confirmation' => 'PasswordBaru99!',
        ])->assertRedirect(route('login'));

        $user->refresh();
        $otpRecord->refresh();

        $this->assertNotNull($otpRecord->waktu_digunakan);
        $this->assertTrue(Hash::check('PasswordBaru99!', $user->kata_sandi));
        $this->assertNotSame($oldRememberToken, $user->token_ingat_saya);

        // Audit log wajib tercatat
        $this->assertDatabaseHas('log_audit', [
            'id_pelaku' => $user->id_pengguna,
            'aksi' => 'reset_password_otp',
            'modul' => 'autentikasi',
            'tabel_target' => 'pengguna',
            'id_target' => $user->id_pengguna,
        ]);

        // Simulasi perangkat lain yang masih menyimpan hash password lama di session → harus otomatis di-logout oleh AuthenticateSession
        $otherDeviceResponse = $this->actingAs($user)
            ->withSession(['password_hash_web' => $oldPasswordHash])
            ->get(route('dashboard'));

        $otherDeviceResponse->assertRedirect(route('login'));
        $this->assertGuest();

        // Login password lama gagal, password baru berhasil
        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'PasswordLama1!',
        ])->assertSessionHasErrors('email');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'PasswordBaru99!',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_otp_is_burned_after_5_wrong_attempts(): void
    {
        Mail::fake();

        $user = Pengguna::factory()->create([
            'email' => 'salah5x@pangrangoweb.id',
        ]);

        $capturedOtp = null;
        $this->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect(route('password.otp.form'));

        Mail::assertSent(OtpResetPasswordMail::class, function (OtpResetPasswordMail $mail) use (&$capturedOtp): bool {
            $capturedOtp = $mail->otpCode;

            return true;
        });

        $wrongOtp = $capturedOtp === '000000' ? '111111' : '000000';

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from(route('password.otp.form'))
                ->post('/forgot-password/verify', [
                    'email' => $user->email,
                    'otp' => $wrongOtp,
                ])
                ->assertRedirect(route('password.otp.form'))
                ->assertSessionHasErrors('otp');
        }

        $otpRecord = KodeOtp::query()->where('id_pengguna', $user->id_pengguna)->firstOrFail();
        $this->assertSame(5, $otpRecord->percobaan_gagal);
        $this->assertFalse($otpRecord->isUsable());

        // Meski sekarang memasukkan OTP yang benar, tetap ditolak karena sudah hangus
        $this->from(route('password.otp.form'))
            ->post('/forgot-password/verify', [
                'email' => $user->email,
                'otp' => $capturedOtp,
            ])
            ->assertRedirect(route('password.otp.form'))
            ->assertSessionHasErrors('otp');
    }

    public function test_expired_otp_after_10_minutes_is_rejected(): void
    {
        Mail::fake();

        $user = Pengguna::factory()->create([
            'email' => 'expired.otp@pangrangoweb.id',
        ]);

        $capturedOtp = null;
        $this->post('/forgot-password', ['email' => $user->email]);

        Mail::assertSent(OtpResetPasswordMail::class, function (OtpResetPasswordMail $mail) use (&$capturedOtp): bool {
            $capturedOtp = $mail->otpCode;

            return true;
        });

        $this->travel(11)->minutes();

        $this->from(route('password.otp.form'))
            ->post('/forgot-password/verify', [
                'email' => $user->email,
                'otp' => $capturedOtp,
            ])
            ->assertRedirect(route('password.otp.form'))
            ->assertSessionHasErrors('otp');
    }

    public function test_requesting_new_otp_invalidates_previous_otp_and_enforces_cooldown_and_hourly_limit(): void
    {
        Mail::fake();

        $user = Pengguna::factory()->create([
            'email' => 'ratelimit.otp@pangrangoweb.id',
        ]);

        $sentCodes = [];

        // Permintaan ke-1 berhasil
        $this->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect(route('password.otp.form'));

        Mail::assertSent(OtpResetPasswordMail::class, function (OtpResetPasswordMail $mail) use (&$sentCodes): bool {
            $sentCodes[] = $mail->otpCode;

            return true;
        });

        // Cooldown 60 detik: permintaan ulang segera ditolak HTTP 429
        $this->post('/forgot-password', ['email' => $user->email])
            ->assertStatus(429);

        // Lewati cooldown 61 detik → permintaan ke-2 berhasil dan menghanguskan OTP pertama
        $this->travel(61)->seconds();
        $this->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect(route('password.otp.form'));

        $firstOtpRecord = KodeOtp::query()->where('id_pengguna', $user->id_pengguna)->orderBy('id_otp')->firstOrFail();
        $this->assertFalse($firstOtpRecord->isUsable());

        // Lakukan permintaan ke-3, ke-4, ke-5 dengan jeda 61 detik masing-masing
        for ($i = 3; $i <= 5; $i++) {
            $this->travel(61)->seconds();
            $this->post('/forgot-password', ['email' => $user->email])
                ->assertRedirect(route('password.otp.form'));
        }

        // Permintaan ke-6 dalam 1 jam yang sama tetap ditolak HTTP 429 (maks 5x/jam)
        $this->travel(61)->seconds();
        $this->post('/forgot-password', ['email' => $user->email])
            ->assertStatus(429);
    }

    public function test_neutral_response_prevents_user_enumeration_and_blocks_walkin_and_pending_staff(): void
    {
        Mail::fake();

        Pengguna::factory()->create([
            'email' => Pengguna::WALKIN_EMAIL,
            'status_aktif' => false,
            'status_persetujuan' => Pengguna::PERSETUJUAN_DISETUJUI,
        ]);

        $pendingStaff = Pengguna::factory()
            ->peran(Pengguna::PERAN_ADMIN)
            ->menungguPersetujuan()
            ->create([
                'email' => 'pending.otp@pangrangoweb.id',
            ]);

        foreach (['tidakada@pangrangoweb.id', Pengguna::WALKIN_EMAIL, $pendingStaff->email] as $email) {
            $this->post('/forgot-password', ['email' => $email])
                ->assertRedirect(route('password.otp.form'))
                ->assertSessionHas('success', OtpPasswordResetService::NEUTRAL_MESSAGE);
        }

        Mail::assertNothingSent();
        $this->assertDatabaseCount('kode_otp', 0);
        $this->assertSame(0, LogAudit::query()->where('aksi', 'permintaan_otp_reset_password')->count());
    }
}
