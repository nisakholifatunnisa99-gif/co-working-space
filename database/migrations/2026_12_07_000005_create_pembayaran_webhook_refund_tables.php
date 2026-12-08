<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE pembayaran (
                id_pembayaran BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_transaksi BIGINT NOT NULL REFERENCES transaksi(id_transaksi) ON DELETE RESTRICT,
                kode_order VARCHAR(64) NOT NULL UNIQUE,
                penyedia_pembayaran VARCHAR(20) NOT NULL DEFAULT 'midtrans',
                referensi_penyedia VARCHAR(100) UNIQUE,
                token_snap VARCHAR(255),
                metode_pembayaran VARCHAR(30),
                no_rekening_pengirim VARCHAR(60),
                jumlah_dibayar BIGINT NOT NULL,
                mata_uang CHAR(3) NOT NULL DEFAULT 'IDR',
                status_pembayaran VARCHAR(25) NOT NULL DEFAULT 'menunggu',
                waktu_bayar TIMESTAMPTZ,
                batas_waktu_bayar TIMESTAMPTZ,
                kunci_idempoten VARCHAR(100) NOT NULL UNIQUE,
                id_pencatat BIGINT NULL REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT chk_pembayaran_penyedia CHECK (penyedia_pembayaran IN ('midtrans', 'offline', 'internal')),
                CONSTRAINT chk_pembayaran_jumlah CHECK (jumlah_dibayar >= 0),
                CONSTRAINT chk_pembayaran_status CHECK (
                    status_pembayaran IN ('menunggu', 'lunas', 'gagal', 'dibatalkan', 'kedaluwarsa', 'refund_sebagian', 'refund_penuh')
                )
            )
        SQL);

        DB::statement('CREATE INDEX idx_pembayaran_transaksi_status ON pembayaran (id_transaksi, status_pembayaran)');
        DB::statement('CREATE INDEX idx_pembayaran_pencatat ON pembayaran (id_pencatat, waktu_bayar)');

        DB::statement(<<<'SQL'
            CREATE TABLE log_webhook_pembayaran (
                id_webhook BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_pembayaran BIGINT NULL REFERENCES pembayaran(id_pembayaran) ON DELETE SET NULL,
                kunci_kejadian VARCHAR(150) NOT NULL UNIQUE,
                isi_payload_tersaring JSONB NOT NULL,
                tanda_tangan_valid BOOLEAN NOT NULL DEFAULT FALSE,
                status_proses VARCHAR(20) NOT NULL DEFAULT 'diterima',
                pesan_error TEXT,
                waktu_diterima TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT chk_webhook_status CHECK (status_proses IN ('diterima', 'diproses', 'gagal', 'diabaikan'))
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE pengecualian_pembayaran (
                id_pengecualian_bayar BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_pembayaran BIGINT NOT NULL REFERENCES pembayaran(id_pembayaran) ON DELETE RESTRICT,
                id_transaksi BIGINT NOT NULL REFERENCES transaksi(id_transaksi) ON DELETE RESTRICT,
                jenis_masalah VARCHAR(30) NOT NULL,
                status_penanganan VARCHAR(20) NOT NULL DEFAULT 'terbuka',
                catatan TEXT,
                id_penanggung_jawab BIGINT NULL REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT,
                waktu_selesai TIMESTAMPTZ,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT chk_pengecualian_bayar_jenis CHECK (jenis_masalah IN ('bayar_terlambat', 'selisih_nominal', 'kelebihan_refund')),
                CONSTRAINT chk_pengecualian_bayar_status CHECK (status_penanganan IN ('terbuka', 'selesai'))
            )
        SQL);

        DB::statement('CREATE INDEX idx_pengecualian_bayar_status ON pengecualian_pembayaran (status_penanganan, tanggal_dibuat)');

        DB::statement(<<<'SQL'
            CREATE TABLE refund (
                id_refund BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                kode_refund VARCHAR(64) NOT NULL UNIQUE,
                id_transaksi BIGINT NOT NULL REFERENCES transaksi(id_transaksi) ON DELETE RESTRICT,
                id_pembayaran BIGINT NOT NULL REFERENCES pembayaran(id_pembayaran) ON DELETE RESTRICT,
                id_pengaju BIGINT NOT NULL REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT,
                id_pemeriksa BIGINT NULL REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT,
                metode_refund VARCHAR(20) NOT NULL DEFAULT 'transfer',
                no_rekening_tujuan VARCHAR(80),
                alasan_refund VARCHAR(255) NOT NULL,
                nominal_kotor BIGINT NOT NULL,
                potongan_admin BIGINT NOT NULL DEFAULT 0,
                total_dana_refund BIGINT NOT NULL,
                poin_dikembalikan INTEGER NOT NULL DEFAULT 0,
                poin_ditarik INTEGER NOT NULL DEFAULT 0,
                status_refund VARCHAR(25) NOT NULL DEFAULT 'diajukan',
                alasan_ditolak VARCHAR(255),
                catatan_keputusan VARCHAR(255),
                referensi_refund_gateway VARCHAR(100),
                bukti_transfer_path VARCHAR(255),
                waktu_diajukan TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                waktu_diputuskan TIMESTAMPTZ,
                waktu_selesai TIMESTAMPTZ,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT chk_refund_metode CHECK (metode_refund IN ('midtrans_api', 'transfer', 'tunai')),
                CONSTRAINT chk_refund_nominal CHECK (
                    nominal_kotor > 0
                    AND potongan_admin >= 0
                    AND total_dana_refund >= 0
                    AND total_dana_refund <= nominal_kotor
                    AND poin_dikembalikan >= 0
                    AND poin_ditarik >= 0
                ),
                CONSTRAINT chk_refund_status CHECK (status_refund IN ('diajukan', 'disetujui', 'ditolak', 'diproses', 'berhasil', 'gagal')),
                CONSTRAINT chk_refund_maker_checker CHECK (id_pemeriksa IS NULL OR id_pemeriksa <> id_pengaju)
            )
        SQL);

        DB::statement('CREATE INDEX idx_refund_pembayaran_status ON refund (id_pembayaran, status_refund)');
        DB::statement('CREATE INDEX idx_refund_transaksi ON refund (id_transaksi)');

        DB::statement("COMMENT ON TABLE pembayaran IS 'Data pembayaran Midtrans maupun offline kasir dengan kunci idempoten'");
        DB::statement("COMMENT ON TABLE log_webhook_pembayaran IS 'Catatan mentah webhook Midtrans & status validasi signature SHA-512'");
        DB::statement("COMMENT ON TABLE pengecualian_pembayaran IS 'Antrean kasus pembayaran terlambat (late payment) atau selisih nominal'");
        DB::statement("COMMENT ON TABLE refund IS 'Pengajuan dan proses pengembalian dana dengan potongan admin & aturan Maker-Checker'");
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS refund');
        DB::statement('DROP TABLE IF EXISTS pengecualian_pembayaran');
        DB::statement('DROP TABLE IF EXISTS log_webhook_pembayaran');
        DB::statement('DROP TABLE IF EXISTS pembayaran');
    }
};
