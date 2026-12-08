<?php

namespace App\Services;

use App\Mail\OtpResetPasswordMail;
use App\Models\KodeOtp;
use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class OtpPasswordResetService
{
    public const OTP_TTL_MINUTES = 10;
    public const OTP_MAX_ATTEMPTS = 5;
    public const NEUTRAL_MESSAGE = 'Jika email terdaftar dan aktif, kode OTP 6 digit telah dikirim ke alamat email Anda.';

    public function __construct(
        private readonly AuditLogService $auditLog
    ) {}

    /**
     * Membuat OTP baru (jika akun valid & aktif), menghanguskan OTP lama,
     * dan mengirim email via Gmail SMTP / mailer aktif.
     * Tidak pernah membocorkan apakah email terdaftar atau tidak.
     */
    public function requestOtp(string $email, ?string $ip = null): bool
    {
        $normalizedEmail = Str::lower(trim($email));

        $pengguna = Pengguna::query()
            ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
            ->first();

        if ($pengguna === null || ! $pengguna->canLogin()) {
            return false;
        }

        $plainOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $kodeOtp = DB::transaction(function () use ($pengguna, $plainOtp): KodeOtp {
            // Invalidasi seluruh OTP lama yang belum dipakai untuk akun ini
            KodeOtp::query()
                ->where('id_pengguna', $pengguna->id_pengguna)
                ->where('tujuan', KodeOtp::TUJUAN_RESET_PASSWORD)
                ->whereNull('waktu_digunakan')
                ->update([
                    'waktu_kedaluwarsa' => now()->subSecond(),
                    'percobaan_gagal' => DB::raw('maks_percobaan'),
                ]);

            return KodeOtp::query()->create([
                'id_pengguna' => $pengguna->id_pengguna,
                'tujuan' => KodeOtp::TUJUAN_RESET_PASSWORD,
                'kode_otp_hash' => Hash::make($plainOtp),
                'percobaan_gagal' => 0,
                'maks_percobaan' => self::OTP_MAX_ATTEMPTS,
                'waktu_kedaluwarsa' => now()->addMinutes(self::OTP_TTL_MINUTES),
                'waktu_digunakan' => null,
            ]);
        });

        try {
            Mail::to($pengguna->email)->send(
                new OtpResetPasswordMail($pengguna, $plainOtp, self::OTP_TTL_MINUTES)
            );
        } catch (Throwable $exception) {
            Log::error('Gagal mengirim email OTP reset password.', [
                'id_pengguna' => $pengguna->id_pengguna,
                'error' => $exception->getMessage(),
            ]);
        }

        $this->auditLog->record(
            aksi: 'permintaan_otp_reset_password',
            modul: 'autentikasi',
            pelaku: $pengguna,
            tabelTarget: 'kode_otp',
            idTarget: (int) $kodeOtp->id_otp,
            nilaiBaru: ['tujuan' => KodeOtp::TUJUAN_RESET_PASSWORD],
            alamatIp: $ip
        );

        return true;
    }

    /**
     * Memverifikasi OTP 6-digit. Mengembalikan array hasil:
     * ['ok' => bool, 'code' => string, 'message' => string, 'pengguna' => ?Pengguna, 'otp' => ?KodeOtp]
     */
    public function verifyOtp(string $email, string $plainOtp): array
    {
        $normalizedEmail = Str::lower(trim($email));

        $pengguna = Pengguna::query()
            ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
            ->first();

        if ($pengguna === null || ! $pengguna->canLogin()) {
            return [
                'ok' => false,
                'code' => 'invalid',
                'message' => 'Kode OTP tidak valid atau sudah kedaluwarsa.',
                'pengguna' => null,
                'otp' => null,
            ];
        }

        return DB::transaction(function () use ($pengguna, $plainOtp): array {
            /** @var KodeOtp|null $otpRecord */
            $otpRecord = KodeOtp::query()
                ->where('id_pengguna', $pengguna->id_pengguna)
                ->where('tujuan', KodeOtp::TUJUAN_RESET_PASSWORD)
                ->whereNull('waktu_digunakan')
                ->orderByDesc('id_otp')
                ->lockForUpdate()
                ->first();

            if ($otpRecord === null || $otpRecord->isExpired()) {
                return [
                    'ok' => false,
                    'code' => 'expired',
                    'message' => 'Kode OTP sudah kedaluwarsa atau tidak ditemukan. Silakan minta kode OTP baru.',
                    'pengguna' => null,
                    'otp' => null,
                ];
            }

            if ($otpRecord->isExhausted()) {
                return [
                    'ok' => false,
                    'code' => 'exhausted',
                    'message' => 'Kode OTP telah hangus karena terlalu banyak percobaan salah. Silakan minta kode OTP baru.',
                    'pengguna' => null,
                    'otp' => null,
                ];
            }

            if (! Hash::check($plainOtp, $otpRecord->kode_otp_hash)) {
                $newAttempts = $otpRecord->percobaan_gagal + 1;
                $updates = ['percobaan_gagal' => $newAttempts];

                if ($newAttempts >= $otpRecord->maks_percobaan) {
                    $updates['waktu_kedaluwarsa'] = now()->subSecond();
                }

                $otpRecord->forceFill($updates)->save();

                if ($newAttempts >= $otpRecord->maks_percobaan) {
                    return [
                        'ok' => false,
                        'code' => 'exhausted',
                        'message' => 'Kode OTP telah hangus karena 5 kali percobaan salah. Silakan minta kode OTP baru.',
                        'pengguna' => null,
                        'otp' => null,
                    ];
                }

                $remaining = $otpRecord->maks_percobaan - $newAttempts;

                return [
                    'ok' => false,
                    'code' => 'invalid',
                    'message' => "Kode OTP tidak sesuai. Sisa percobaan: {$remaining} kali.",
                    'pengguna' => null,
                    'otp' => null,
                ];
            }

            return [
                'ok' => true,
                'code' => 'verified',
                'message' => 'Kode OTP terverifikasi.',
                'pengguna' => $pengguna,
                'otp' => $otpRecord,
            ];
        });
    }

    /**
     * Menyimpan password baru, menandai OTP telah digunakan, memutar remember token
     * (sehingga AuthenticateSession mengeluarkan seluruh sesi lain), dan mencatat log_audit.
     */
    public function resetPassword(int $penggunaId, int $otpId, string $newPassword, ?string $ip = null): bool
    {
        return DB::transaction(function () use ($penggunaId, $otpId, $newPassword, $ip): bool {
            /** @var Pengguna|null $pengguna */
            $pengguna = Pengguna::query()
                ->where('id_pengguna', $penggunaId)
                ->lockForUpdate()
                ->first();

            /** @var KodeOtp|null $otpRecord */
            $otpRecord = KodeOtp::query()
                ->where('id_otp', $otpId)
                ->where('id_pengguna', $penggunaId)
                ->where('tujuan', KodeOtp::TUJUAN_RESET_PASSWORD)
                ->lockForUpdate()
                ->first();

            if ($pengguna === null || ! $pengguna->canLogin() || $otpRecord === null || ! $otpRecord->isUsable()) {
                return false;
            }

            $pengguna->forceFill([
                'kata_sandi' => Hash::make($newPassword),
                'token_ingat_saya' => Str::random(60),
            ])->save();

            $otpRecord->forceFill([
                'waktu_digunakan' => now(),
            ])->save();

            // Pastikan tidak ada OTP aktif tersisa untuk pengguna ini
            KodeOtp::query()
                ->where('id_pengguna', $pengguna->id_pengguna)
                ->where('tujuan', KodeOtp::TUJUAN_RESET_PASSWORD)
                ->whereNull('waktu_digunakan')
                ->update([
                    'waktu_kedaluwarsa' => now()->subSecond(),
                ]);

            $this->auditLog->record(
                aksi: 'reset_password_otp',
                modul: 'autentikasi',
                pelaku: $pengguna,
                tabelTarget: 'pengguna',
                idTarget: (int) $pengguna->id_pengguna,
                nilaiBaru: [
                    'metode' => 'otp_gmail',
                    'id_otp' => $otpRecord->id_otp,
                    'sesi_lain_dikeluarkan' => true,
                ],
                alamatIp: $ip
            );

            return true;
        });
    }
}
