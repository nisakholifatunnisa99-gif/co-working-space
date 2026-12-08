<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE permintaan_persetujuan (
                id_persetujuan BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                jenis_aksi VARCHAR(40) NOT NULL,
                tabel_target VARCHAR(100) NOT NULL,
                id_target BIGINT,
                data_usulan JSONB NOT NULL,
                versi_data INTEGER NOT NULL DEFAULT 1,
                status_persetujuan VARCHAR(20) NOT NULL DEFAULT 'menunggu',
                alasan_pengajuan VARCHAR(255) NOT NULL,
                catatan_keputusan VARCHAR(255),
                id_pengaju BIGINT NOT NULL REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT,
                id_pemeriksa BIGINT NULL REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT,
                waktu_diputuskan TIMESTAMPTZ,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT chk_persetujuan_aksi CHECK (
                    jenis_aksi IN (
                        'ruangan_baru', 'menu_baru', 'paket_menu_baru', 'akun_baru',
                        'ubah_tarif', 'ubah_harga_menu', 'ubah_harga_paket',
                        'ubah_peran', 'ubah_pengaturan', 'ubah_aturan_poin',
                        'penyesuaian_poin', 'refund'
                    )
                ),
                CONSTRAINT chk_persetujuan_status CHECK (status_persetujuan IN ('menunggu', 'disetujui', 'ditolak')),
                CONSTRAINT chk_persetujuan_maker_checker CHECK (id_pemeriksa IS NULL OR id_pemeriksa <> id_pengaju)
            )
        SQL);

        DB::statement('CREATE INDEX idx_persetujuan_status_aksi ON permintaan_persetujuan (status_persetujuan, jenis_aksi)');

        DB::statement(<<<'SQL'
            CREATE TABLE mutasi_poin (
                id_mutasi BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_poin BIGINT NOT NULL REFERENCES poin(id_poin) ON DELETE RESTRICT,
                id_transaksi BIGINT NULL REFERENCES transaksi(id_transaksi) ON DELETE RESTRICT,
                kunci_kejadian VARCHAR(150) NOT NULL UNIQUE,
                perubahan_poin INTEGER NOT NULL,
                jenis_mutasi VARCHAR(25) NOT NULL,
                versi_aturan INTEGER NOT NULL DEFAULT 1,
                keterangan VARCHAR(255) NOT NULL,
                id_pelaku BIGINT NULL REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT,
                waktu_kejadian TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT chk_mutasi_poin_jenis CHECK (jenis_mutasi IN ('dapat', 'tukar', 'kembali_poin', 'penarikan_refund', 'penyesuaian'))
            )
        SQL);

        DB::statement('CREATE INDEX idx_mutasi_poin_waktu ON mutasi_poin (id_poin, waktu_kejadian)');
        DB::statement('CREATE INDEX idx_mutasi_poin_transaksi ON mutasi_poin (id_transaksi)');

        DB::statement(<<<'SQL'
            CREATE TABLE tahan_poin (
                id_tahan_poin BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_poin BIGINT NOT NULL REFERENCES poin(id_poin) ON DELETE RESTRICT,
                id_transaksi BIGINT NOT NULL UNIQUE REFERENCES transaksi(id_transaksi) ON DELETE RESTRICT,
                jumlah_poin INTEGER NOT NULL,
                status_tahan VARCHAR(20) NOT NULL DEFAULT 'ditahan',
                waktu_kedaluwarsa TIMESTAMPTZ NOT NULL,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT chk_tahan_poin_jumlah CHECK (jumlah_poin > 0),
                CONSTRAINT chk_tahan_poin_status CHECK (status_tahan IN ('ditahan', 'terpakai', 'dilepas'))
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE log_audit (
                id_log_audit BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_pelaku BIGINT NULL REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT,
                aksi VARCHAR(80) NOT NULL,
                modul VARCHAR(50) NOT NULL,
                tabel_target VARCHAR(100),
                id_target BIGINT,
                nilai_lama JSONB,
                nilai_baru JSONB,
                alamat_ip INET,
                waktu_kejadian TIMESTAMPTZ NOT NULL DEFAULT NOW()
            )
        SQL);

        DB::statement('CREATE INDEX idx_log_audit_modul_waktu ON log_audit (modul, waktu_kejadian)');

        DB::statement(<<<'SQL'
            CREATE TABLE pengaturan_sistem (
                id_pengaturan BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                kunci_pengaturan VARCHAR(100) NOT NULL UNIQUE,
                nilai_pengaturan JSONB NOT NULL,
                versi INTEGER NOT NULL DEFAULT 1,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW()
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE faq (
                id_faq BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                nama_faq VARCHAR(200) NOT NULL,
                deskripsi TEXT NOT NULL,
                urutan INTEGER NOT NULL DEFAULT 0,
                status_aktif BOOLEAN NOT NULL DEFAULT TRUE,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW()
            )
        SQL);

        DB::statement("COMMENT ON TABLE permintaan_persetujuan IS 'Antrean persetujuan Owner/Finance untuk data baru dan perubahan sensitif'");
        DB::statement("COMMENT ON TABLE mutasi_poin IS 'Ledger mutasi poin append-only (dapat, tukar, kembali, penarikan refund)'");
        DB::statement("COMMENT ON TABLE tahan_poin IS 'Penguncian sementara poin selama status transaksi menunggu_pembayaran (hold 15 menit)'");
        DB::statement("COMMENT ON TABLE log_audit IS 'Jejak audit aktivitas sistem append-only'");
        DB::statement("COMMENT ON TABLE pengaturan_sistem IS 'Konfigurasi global sistem (durasi hold, potongan refund, pajak, maks reschedule 2x, dll.)'");
        DB::statement("COMMENT ON TABLE faq IS 'Daftar pertanyaan yang sering diajukan (FAQ) untuk halaman publik'");
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS faq');
        DB::statement('DROP TABLE IF EXISTS pengaturan_sistem');
        DB::statement('DROP TABLE IF EXISTS log_audit');
        DB::statement('DROP TABLE IF EXISTS tahan_poin');
        DB::statement('DROP TABLE IF EXISTS mutasi_poin');
        DB::statement('DROP TABLE IF EXISTS permintaan_persetujuan');
    }
};
