<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE pengguna (
                id_pengguna BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                nama VARCHAR(150) NOT NULL,
                email VARCHAR(255) NOT NULL UNIQUE,
                no_hp VARCHAR(30),
                kata_sandi VARCHAR(255) NOT NULL,
                peran VARCHAR(30) NOT NULL DEFAULT 'pelanggan',
                status_aktif BOOLEAN NOT NULL DEFAULT TRUE,
                status_persetujuan VARCHAR(20) NOT NULL DEFAULT 'disetujui',
                id_pengaju BIGINT NULL REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT,
                alasan_penolakan VARCHAR(255),
                email_terverifikasi_pada TIMESTAMPTZ,
                token_ingat_saya VARCHAR(100),
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT chk_pengguna_peran CHECK (peran IN ('pelanggan', 'kasir', 'admin', 'finance', 'owner', 'superadmin')),
                CONSTRAINT chk_pengguna_persetujuan CHECK (status_persetujuan IN ('menunggu', 'disetujui', 'ditolak')),
                CONSTRAINT chk_pengguna_aktif_disetujui CHECK (NOT status_aktif OR status_persetujuan = 'disetujui')
            )
        SQL);

        DB::statement('CREATE INDEX idx_pengguna_peran_aktif ON pengguna (peran, status_aktif)');

        DB::statement(<<<'SQL'
            CREATE TABLE kode_otp (
                id_otp BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_pengguna BIGINT NOT NULL REFERENCES pengguna(id_pengguna) ON DELETE CASCADE,
                tujuan VARCHAR(30) NOT NULL DEFAULT 'reset_password',
                kode_otp_hash VARCHAR(255) NOT NULL,
                percobaan_gagal INTEGER NOT NULL DEFAULT 0,
                maks_percobaan INTEGER NOT NULL DEFAULT 5,
                waktu_kedaluwarsa TIMESTAMPTZ NOT NULL,
                waktu_digunakan TIMESTAMPTZ,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT chk_otp_tujuan CHECK (tujuan IN ('reset_password', 'verifikasi_email')),
                CONSTRAINT chk_otp_percobaan CHECK (percobaan_gagal >= 0 AND maks_percobaan > 0)
            )
        SQL);

        DB::statement('CREATE INDEX idx_kode_otp_pengguna_tujuan ON kode_otp (id_pengguna, tujuan, waktu_kedaluwarsa)');

        DB::statement(<<<'SQL'
            CREATE TABLE poin (
                id_poin BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_pengguna BIGINT NOT NULL UNIQUE REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT,
                total_poin INTEGER NOT NULL DEFAULT 0,
                poin_hutang INTEGER NOT NULL DEFAULT 0,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT chk_poin_nonnegatif CHECK (total_poin >= 0 AND poin_hutang >= 0)
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE aturan_poin (
                id_aturan_poin BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                versi INTEGER NOT NULL UNIQUE,
                nominal_per_poin BIGINT NOT NULL DEFAULT 10000,
                poin_diperoleh INTEGER NOT NULL DEFAULT 1,
                nilai_rupiah_per_poin BIGINT NOT NULL DEFAULT 100,
                minimal_tukar_poin INTEGER NOT NULL DEFAULT 10,
                maksimal_persen_potong INTEGER NOT NULL DEFAULT 30,
                status_aktif BOOLEAN NOT NULL DEFAULT TRUE,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT chk_aturan_poin_positif CHECK (
                    nominal_per_poin > 0
                    AND poin_diperoleh > 0
                    AND nilai_rupiah_per_poin > 0
                    AND minimal_tukar_poin >= 0
                    AND maksimal_persen_potong BETWEEN 0 AND 100
                )
            )
        SQL);

        DB::statement('CREATE UNIQUE INDEX uq_aturan_poin_satu_aktif ON aturan_poin (status_aktif) WHERE status_aktif = TRUE');

        DB::statement("COMMENT ON TABLE pengguna IS 'Data seluruh akun pengguna (pelanggan & staf internal) dengan persetujuan dan status aktif'");
        DB::statement("COMMENT ON TABLE kode_otp IS 'Kode OTP 6-digit tersandi (hash) untuk reset password via email & verifikasi'");
        DB::statement("COMMENT ON TABLE poin IS 'Saldo poin loyalitas aktif pelanggan beserta poin hutang anti saldo minus'");
        DB::statement("COMMENT ON TABLE aturan_poin IS 'Konfigurasi berversi untuk rumus perolehan & penukaran poin'");
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS aturan_poin');
        DB::statement('DROP TABLE IF EXISTS poin');
        DB::statement('DROP TABLE IF EXISTS kode_otp');
        DB::statement('DROP TABLE IF EXISTS pengguna');
    }
};
