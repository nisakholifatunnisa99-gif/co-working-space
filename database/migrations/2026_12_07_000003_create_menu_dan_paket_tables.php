<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE kategori_menu (
                id_kategori BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                nama_kategori VARCHAR(100) NOT NULL,
                slug VARCHAR(120) NOT NULL UNIQUE,
                urutan INTEGER NOT NULL DEFAULT 0,
                status_aktif BOOLEAN NOT NULL DEFAULT TRUE,
                dihapus_pada TIMESTAMPTZ,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW()
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE menu (
                id_menu BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_kategori BIGINT NOT NULL REFERENCES kategori_menu(id_kategori) ON DELETE RESTRICT,
                nama_menu VARCHAR(150) NOT NULL,
                slug VARCHAR(170) NOT NULL UNIQUE,
                deskripsi TEXT,
                foto_menu VARCHAR(255),
                harga BIGINT NOT NULL,
                harga_promo BIGINT,
                status_tersedia BOOLEAN NOT NULL DEFAULT TRUE,
                tampil_beranda BOOLEAN NOT NULL DEFAULT FALSE,
                status_persetujuan VARCHAR(20) NOT NULL DEFAULT 'disetujui',
                alasan_penolakan VARCHAR(255),
                id_pengaju BIGINT NULL REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT,
                label_menu JSONB,
                versi INTEGER NOT NULL DEFAULT 1,
                dihapus_pada TIMESTAMPTZ,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT chk_menu_harga CHECK (harga >= 0 AND (harga_promo IS NULL OR (harga_promo >= 0 AND harga_promo <= harga))),
                CONSTRAINT chk_menu_persetujuan CHECK (status_persetujuan IN ('menunggu', 'disetujui', 'ditolak')),
                CONSTRAINT chk_menu_tersedia_disetujui CHECK (NOT status_tersedia OR status_persetujuan = 'disetujui')
            )
        SQL);

        DB::statement('CREATE INDEX idx_menu_kategori_tersedia ON menu (id_kategori, status_tersedia, status_persetujuan)');

        DB::statement(<<<'SQL'
            CREATE TABLE paket_menu (
                id_paket_menu BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_kategori BIGINT NOT NULL REFERENCES kategori_menu(id_kategori) ON DELETE RESTRICT,
                nama_paket VARCHAR(150) NOT NULL,
                slug VARCHAR(170) NOT NULL UNIQUE,
                deskripsi TEXT,
                foto_paket VARCHAR(255),
                harga BIGINT NOT NULL,
                harga_promo BIGINT,
                status_tersedia BOOLEAN NOT NULL DEFAULT TRUE,
                tampil_beranda BOOLEAN NOT NULL DEFAULT FALSE,
                status_persetujuan VARCHAR(20) NOT NULL DEFAULT 'disetujui',
                alasan_penolakan VARCHAR(255),
                id_pengaju BIGINT NULL REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT,
                versi INTEGER NOT NULL DEFAULT 1,
                dihapus_pada TIMESTAMPTZ,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT chk_paket_menu_harga CHECK (harga >= 0 AND (harga_promo IS NULL OR (harga_promo >= 0 AND harga_promo <= harga))),
                CONSTRAINT chk_paket_menu_persetujuan CHECK (status_persetujuan IN ('menunggu', 'disetujui', 'ditolak')),
                CONSTRAINT chk_paket_menu_tersedia_disetujui CHECK (NOT status_tersedia OR status_persetujuan = 'disetujui')
            )
        SQL);

        DB::statement('CREATE INDEX idx_paket_menu_kategori_tersedia ON paket_menu (id_kategori, status_tersedia, status_persetujuan)');

        DB::statement(<<<'SQL'
            CREATE TABLE detail_paket_menu (
                id_detail_paket BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_paket_menu BIGINT NOT NULL REFERENCES paket_menu(id_paket_menu) ON DELETE CASCADE,
                id_menu BIGINT NOT NULL REFERENCES menu(id_menu) ON DELETE RESTRICT,
                jumlah INTEGER NOT NULL DEFAULT 1,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT uq_detail_paket_menu UNIQUE (id_paket_menu, id_menu),
                CONSTRAINT chk_detail_paket_jumlah CHECK (jumlah > 0)
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE menu_bonus_ruangan (
                id_bonus BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_ruangan BIGINT NOT NULL REFERENCES ruangan(id_ruangan) ON DELETE CASCADE,
                id_menu BIGINT NOT NULL REFERENCES menu(id_menu) ON DELETE RESTRICT,
                jumlah_bonus INTEGER NOT NULL DEFAULT 1,
                status_aktif BOOLEAN NOT NULL DEFAULT TRUE,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT uq_menu_bonus_ruangan UNIQUE (id_ruangan, id_menu),
                CONSTRAINT chk_jumlah_bonus CHECK (jumlah_bonus >= 0)
            )
        SQL);

        DB::statement("COMMENT ON TABLE kategori_menu IS 'Kategori menu cafe (kopi, non-kopi, makanan)'");
        DB::statement("COMMENT ON TABLE menu IS 'Katalog menu F&B beserta status ketersediaan, harga promo, dan persetujuan Owner'");
        DB::statement("COMMENT ON TABLE paket_menu IS 'Paket combo/bundling menu cafe berbayar dengan persetujuan Owner'");
        DB::statement("COMMENT ON TABLE detail_paket_menu IS 'Rincian item menu beserta jumlah yang termasuk di dalam setiap paket_menu'");
        DB::statement("COMMENT ON TABLE menu_bonus_ruangan IS 'Daftar menu gratis bawaan paket ruangan'");
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS menu_bonus_ruangan');
        DB::statement('DROP TABLE IF EXISTS detail_paket_menu');
        DB::statement('DROP TABLE IF EXISTS paket_menu');
        DB::statement('DROP TABLE IF EXISTS menu');
        DB::statement('DROP TABLE IF EXISTS kategori_menu');
    }
};
