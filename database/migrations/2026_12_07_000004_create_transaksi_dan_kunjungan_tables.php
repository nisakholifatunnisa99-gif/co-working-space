<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE transaksi (
                id_transaksi BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                kode_transaksi VARCHAR(30) NOT NULL UNIQUE,
                nomor_invoice VARCHAR(30) UNIQUE,
                id_pelanggan BIGINT NOT NULL REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT,
                id_kasir_pencatat BIGINT NULL REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT,
                id_ruangan BIGINT NOT NULL REFERENCES ruangan(id_ruangan) ON DELETE RESTRICT,
                id_aturan_poin BIGINT NULL REFERENCES aturan_poin(id_aturan_poin) ON DELETE RESTRICT,
                sumber_transaksi VARCHAR(15) NOT NULL DEFAULT 'online',
                nama_tamu VARCHAR(150),
                no_hp_tamu VARCHAR(30),
                email_tamu VARCHAR(255),
                waktu_mulai TIMESTAMPTZ NOT NULL,
                waktu_selesai TIMESTAMPTZ NOT NULL,
                jumlah_orang INTEGER NOT NULL DEFAULT 1,
                subtotal_ruangan BIGINT NOT NULL DEFAULT 0,
                subtotal_menu BIGINT NOT NULL DEFAULT 0,
                poin_digunakan INTEGER NOT NULL DEFAULT 0,
                nilai_diskon_poin BIGINT NOT NULL DEFAULT 0,
                pajak BIGINT NOT NULL DEFAULT 0,
                poin_didapatkan INTEGER NOT NULL DEFAULT 0,
                total_bayar BIGINT NOT NULL,
                snapshot_harga JSONB NOT NULL,
                status_transaksi VARCHAR(25) NOT NULL DEFAULT 'menunggu_pembayaran',
                batas_waktu_bayar TIMESTAMPTZ,
                jumlah_reschedule INTEGER NOT NULL DEFAULT 0,
                waktu_setuju_snk TIMESTAMPTZ,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT uq_transaksi_ruangan UNIQUE (id_transaksi, id_ruangan),
                CONSTRAINT chk_transaksi_sumber CHECK (sumber_transaksi IN ('online', 'walkin')),
                CONSTRAINT chk_transaksi_interval CHECK (waktu_selesai > waktu_mulai),
                CONSTRAINT chk_transaksi_jumlah CHECK (jumlah_orang > 0),
                CONSTRAINT chk_transaksi_nominal CHECK (
                    subtotal_ruangan >= 0 AND subtotal_menu >= 0
                    AND poin_digunakan >= 0 AND nilai_diskon_poin >= 0
                    AND pajak >= 0 AND poin_didapatkan >= 0
                    AND total_bayar >= 0 AND jumlah_reschedule BETWEEN 0 AND 2
                ),
                CONSTRAINT chk_transaksi_status CHECK (
                    status_transaksi IN ('menunggu_pembayaran', 'terkonfirmasi', 'checkin', 'selesai', 'dibatalkan', 'kedaluwarsa', 'no_show')
                )
            )
        SQL);

        DB::statement('CREATE INDEX idx_transaksi_ketersediaan ON transaksi (id_ruangan, status_transaksi, waktu_mulai, waktu_selesai)');
        DB::statement('CREATE INDEX idx_transaksi_pelanggan ON transaksi (id_pelanggan, tanggal_dibuat)');
        DB::statement('CREATE INDEX idx_transaksi_hold ON transaksi (status_transaksi, batas_waktu_bayar)');

        DB::statement(<<<'SQL'
            CREATE TABLE detail_transaksi_kursi (
                id_detail_kursi BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_transaksi BIGINT NOT NULL,
                id_ruangan BIGINT NOT NULL,
                id_kursi BIGINT NOT NULL,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT uq_detail_transaksi_kursi UNIQUE (id_transaksi, id_kursi),
                CONSTRAINT fk_detail_kursi_transaksi_ruangan FOREIGN KEY (id_transaksi, id_ruangan) REFERENCES transaksi(id_transaksi, id_ruangan) ON DELETE RESTRICT,
                CONSTRAINT fk_detail_kursi_ruangan_kursi FOREIGN KEY (id_ruangan, id_kursi) REFERENCES kursi_ruangan(id_ruangan, id_kursi) ON DELETE RESTRICT
            )
        SQL);

        DB::statement('CREATE INDEX idx_detail_kursi_id_kursi ON detail_transaksi_kursi (id_kursi)');
        DB::statement('CREATE INDEX idx_detail_kursi_ruangan_kursi ON detail_transaksi_kursi (id_ruangan, id_kursi)');

        DB::statement(<<<'SQL'
            CREATE TABLE detail_transaksi_menu (
                id_detail_menu BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_transaksi BIGINT NOT NULL REFERENCES transaksi(id_transaksi) ON DELETE RESTRICT,
                id_menu BIGINT NULL REFERENCES menu(id_menu) ON DELETE RESTRICT,
                id_paket_menu BIGINT NULL REFERENCES paket_menu(id_paket_menu) ON DELETE RESTRICT,
                id_bonus BIGINT NULL REFERENCES menu_bonus_ruangan(id_bonus) ON DELETE RESTRICT,
                nama_item_saat_pesan VARCHAR(150) NOT NULL,
                jumlah INTEGER NOT NULL,
                jumlah_gratis INTEGER NOT NULL DEFAULT 0,
                harga_satuan_saat_pesan BIGINT NOT NULL,
                subtotal BIGINT NOT NULL,
                status_penyajian VARCHAR(20) NOT NULL DEFAULT 'menunggu',
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT chk_detail_menu_item CHECK (
                    (id_menu IS NOT NULL AND id_paket_menu IS NULL)
                    OR (id_menu IS NULL AND id_paket_menu IS NOT NULL)
                    OR (id_menu IS NULL AND id_paket_menu IS NULL AND id_bonus IS NOT NULL)
                ),
                CONSTRAINT chk_detail_menu_jumlah CHECK (jumlah > 0 AND jumlah_gratis >= 0 AND jumlah_gratis <= jumlah),
                CONSTRAINT chk_detail_menu_harga CHECK (harga_satuan_saat_pesan >= 0 AND subtotal >= 0),
                CONSTRAINT chk_detail_menu_penyajian CHECK (status_penyajian IN ('menunggu', 'diproses', 'disajikan', 'dibatalkan'))
            )
        SQL);

        DB::statement('CREATE INDEX idx_detail_menu_transaksi ON detail_transaksi_menu (id_transaksi)');

        DB::statement(<<<'SQL'
            CREATE TABLE check_in_out (
                id_checkin BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_transaksi BIGINT NOT NULL UNIQUE REFERENCES transaksi(id_transaksi) ON DELETE RESTRICT,
                waktu_check_in TIMESTAMPTZ NOT NULL,
                waktu_check_out TIMESTAMPTZ,
                id_kasir_check_in BIGINT NOT NULL REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT,
                id_kasir_check_out BIGINT NULL REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT chk_checkin_interval CHECK (waktu_check_out IS NULL OR waktu_check_out >= waktu_check_in)
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE riwayat_status_transaksi (
                id_riwayat BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_transaksi BIGINT NOT NULL REFERENCES transaksi(id_transaksi) ON DELETE RESTRICT,
                status_sebelumnya VARCHAR(25),
                status_sesudahnya VARCHAR(25) NOT NULL,
                jadwal_lama VARCHAR(100),
                jadwal_baru VARCHAR(100),
                id_pelaku BIGINT NULL REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT,
                alasan VARCHAR(255),
                waktu_kejadian TIMESTAMPTZ NOT NULL DEFAULT NOW()
            )
        SQL);

        DB::statement('CREATE INDEX idx_riwayat_status_transaksi ON riwayat_status_transaksi (id_transaksi, waktu_kejadian)');

        DB::statement("COMMENT ON TABLE transaksi IS 'Header transaksi pemesanan ruangan & F&B (online maupun walk-in kasir)'");
        DB::statement("COMMENT ON TABLE detail_transaksi_kursi IS 'Penguncian kursi spesifik pada setiap transaksi ruang shared'");
        DB::statement("COMMENT ON TABLE detail_transaksi_menu IS 'Item F&B (menu satuan, paket combo, atau bonus ruang) beserta snapshot harga dan kuota gratis'");
        DB::statement("COMMENT ON TABLE check_in_out IS 'Pencatatan waktu check-in & check-out aktual tamu oleh kasir'");
        DB::statement("COMMENT ON TABLE riwayat_status_transaksi IS 'Log perubahan status transaksi termasuk riwayat reschedule jadwal'");
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS riwayat_status_transaksi');
        DB::statement('DROP TABLE IF EXISTS check_in_out');
        DB::statement('DROP TABLE IF EXISTS detail_transaksi_menu');
        DB::statement('DROP TABLE IF EXISTS detail_transaksi_kursi');
        DB::statement('DROP TABLE IF EXISTS transaksi');
    }
};
