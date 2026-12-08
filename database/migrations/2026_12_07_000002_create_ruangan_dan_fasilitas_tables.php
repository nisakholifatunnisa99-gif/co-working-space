<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE ruangan (
                id_ruangan BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                nama_ruangan VARCHAR(150) NOT NULL,
                slug VARCHAR(170) NOT NULL UNIQUE,
                deskripsi TEXT,
                jenis_ruangan VARCHAR(20) NOT NULL,
                kapasitas INTEGER NOT NULL,
                foto_ruangan VARCHAR(255),
                status_persetujuan VARCHAR(20) NOT NULL DEFAULT 'disetujui',
                alasan_penolakan VARCHAR(255),
                id_pengaju BIGINT NULL REFERENCES pengguna(id_pengguna) ON DELETE RESTRICT,
                status_aktif BOOLEAN NOT NULL DEFAULT TRUE,
                versi INTEGER NOT NULL DEFAULT 1,
                dihapus_pada TIMESTAMPTZ,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT chk_ruangan_jenis CHECK (jenis_ruangan IN ('private', 'shared')),
                CONSTRAINT chk_ruangan_kapasitas CHECK (kapasitas > 0),
                CONSTRAINT chk_ruangan_persetujuan CHECK (status_persetujuan IN ('menunggu', 'disetujui', 'ditolak')),
                CONSTRAINT chk_ruangan_aktif_disetujui CHECK (NOT status_aktif OR status_persetujuan = 'disetujui')
            )
        SQL);

        DB::statement('CREATE INDEX idx_ruangan_jenis_aktif ON ruangan (jenis_ruangan, status_aktif, status_persetujuan)');

        DB::statement(<<<'SQL'
            CREATE TABLE kursi_ruangan (
                id_kursi BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_ruangan BIGINT NOT NULL REFERENCES ruangan(id_ruangan) ON DELETE CASCADE,
                kode_kursi VARCHAR(15) NOT NULL,
                zona_meja VARCHAR(50),
                keterangan VARCHAR(255),
                status_aktif BOOLEAN NOT NULL DEFAULT TRUE,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT uq_kursi_ruangan_kode UNIQUE (id_ruangan, kode_kursi),
                CONSTRAINT uq_kursi_ruangan_id UNIQUE (id_ruangan, id_kursi)
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE tarif_ruangan (
                id_tarif BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_ruangan BIGINT NOT NULL REFERENCES ruangan(id_ruangan) ON DELETE CASCADE,
                nama_paket VARCHAR(20) NOT NULL DEFAULT 'per_jam',
                harga_tarif BIGINT NOT NULL,
                durasi_minimal INTEGER NOT NULL DEFAULT 60,
                durasi_maksimal INTEGER NOT NULL DEFAULT 480,
                berlaku_mulai TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                berlaku_sampai TIMESTAMPTZ,
                versi INTEGER NOT NULL DEFAULT 1,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT chk_tarif_paket CHECK (nama_paket IN ('per_jam', 'sesi_4_jam', 'seharian_8_jam')),
                CONSTRAINT chk_tarif_harga CHECK (harga_tarif >= 0 AND durasi_minimal > 0 AND durasi_maksimal >= durasi_minimal)
            )
        SQL);

        DB::statement('CREATE INDEX idx_tarif_ruangan_berlaku ON tarif_ruangan (id_ruangan, berlaku_mulai, berlaku_sampai)');
        DB::statement('CREATE UNIQUE INDEX uq_tarif_ruangan_aktif ON tarif_ruangan (id_ruangan, nama_paket) WHERE berlaku_sampai IS NULL');

        DB::statement(<<<'SQL'
            CREATE TABLE jam_operasional_ruangan (
                id_jam_operasional BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_ruangan BIGINT NOT NULL REFERENCES ruangan(id_ruangan) ON DELETE CASCADE,
                hari_dalam_minggu SMALLINT NOT NULL,
                jam_buka TIME NOT NULL,
                jam_tutup TIME NOT NULL,
                status_buka BOOLEAN NOT NULL DEFAULT TRUE,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT uq_jam_operasional_hari UNIQUE (id_ruangan, hari_dalam_minggu),
                CONSTRAINT chk_hari_dalam_minggu CHECK (hari_dalam_minggu BETWEEN 0 AND 6),
                CONSTRAINT chk_jam_buka_tutup CHECK (jam_tutup > jam_buka)
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE pengecualian_jadwal_ruangan (
                id_pengecualian BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_ruangan BIGINT NOT NULL REFERENCES ruangan(id_ruangan) ON DELETE CASCADE,
                waktu_mulai TIMESTAMPTZ NOT NULL,
                waktu_selesai TIMESTAMPTZ NOT NULL,
                jenis_blokir VARCHAR(20) NOT NULL DEFAULT 'maintenance',
                alasan VARCHAR(255) NOT NULL,
                id_pembuat BIGINT NULL REFERENCES pengguna(id_pengguna) ON DELETE SET NULL,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT chk_pengecualian_jenis CHECK (jenis_blokir IN ('maintenance', 'blackout', 'libur')),
                CONSTRAINT chk_pengecualian_interval CHECK (waktu_selesai > waktu_mulai)
            )
        SQL);

        DB::statement('CREATE INDEX idx_pengecualian_jadwal ON pengecualian_jadwal_ruangan (id_ruangan, waktu_mulai, waktu_selesai)');

        DB::statement(<<<'SQL'
            CREATE TABLE fasilitas (
                id_fasilitas BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                nama_fasilitas VARCHAR(100) NOT NULL UNIQUE,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW()
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE ruangan_fasilitas (
                id_ruangan_fasilitas BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_ruangan BIGINT NOT NULL REFERENCES ruangan(id_ruangan) ON DELETE CASCADE,
                id_fasilitas BIGINT NOT NULL REFERENCES fasilitas(id_fasilitas) ON DELETE RESTRICT,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                CONSTRAINT uq_ruangan_fasilitas UNIQUE (id_ruangan, id_fasilitas)
            )
        SQL);

        DB::statement("COMMENT ON TABLE ruangan IS 'Master ruangan coworking (private/shared) beserta status persetujuan Owner'");
        DB::statement("COMMENT ON TABLE kursi_ruangan IS 'Master kursi permanen per ruangan beserta status aktif kursi rusak/tersedia'");
        DB::statement("COMMENT ON TABLE tarif_ruangan IS 'Tarif bertingkat ruangan (per jam, sesi 4 jam, seharian 8 jam) berversi'");
        DB::statement("COMMENT ON TABLE jam_operasional_ruangan IS 'Jadwal jam buka dan tutup operasional tiap ruangan per hari'");
        DB::statement("COMMENT ON TABLE pengecualian_jadwal_ruangan IS 'Pemblokiran slot jadwal ruangan untuk maintenance, blackout, atau hari libur'");
        DB::statement("COMMENT ON TABLE fasilitas IS 'Master nama fasilitas ruangan'");
        DB::statement("COMMENT ON TABLE ruangan_fasilitas IS 'Relasi banyak-ke-banyak antara ruangan dan fasilitas'");
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS ruangan_fasilitas');
        DB::statement('DROP TABLE IF EXISTS fasilitas');
        DB::statement('DROP TABLE IF EXISTS pengecualian_jadwal_ruangan');
        DB::statement('DROP TABLE IF EXISTS jam_operasional_ruangan');
        DB::statement('DROP TABLE IF EXISTS tarif_ruangan');
        DB::statement('DROP TABLE IF EXISTS kursi_ruangan');
        DB::statement('DROP TABLE IF EXISTS ruangan');
    }
};
