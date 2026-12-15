<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom logo pada tabel fasilitas
        DB::statement('ALTER TABLE fasilitas ADD COLUMN IF NOT EXISTS logo VARCHAR(255) NULL');

        // 2. Perluas CHECK constraint jenis_aksi pada permintaan_persetujuan agar mendukung edit & hapus ruangan/menu/paket
        DB::statement('ALTER TABLE permintaan_persetujuan DROP CONSTRAINT IF EXISTS chk_persetujuan_aksi');
        DB::statement(<<<'SQL'
            ALTER TABLE permintaan_persetujuan
            ADD CONSTRAINT chk_persetujuan_aksi CHECK (
                jenis_aksi IN (
                    'ruangan_baru', 'menu_baru', 'paket_menu_baru', 'akun_baru',
                    'ubah_ruangan', 'hapus_ruangan',
                    'ubah_menu', 'hapus_menu',
                    'ubah_paket_menu', 'hapus_paket_menu',
                    'ubah_tarif', 'ubah_harga_menu', 'ubah_harga_paket',
                    'ubah_peran', 'ubah_pengaturan', 'ubah_aturan_poin',
                    'penyesuaian_poin', 'refund'
                )
            )
        SQL);

        // 3. Hapus minimal tukar poin (set 0) & izinkan potongan poin sampai 100% (gratis) pada aturan_poin aktif
        DB::statement('UPDATE aturan_poin SET minimal_tukar_poin = 0, maksimal_persen_potong = 100 WHERE status_aktif = TRUE');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE fasilitas DROP COLUMN IF EXISTS logo');

        DB::statement('ALTER TABLE permintaan_persetujuan DROP CONSTRAINT IF EXISTS chk_persetujuan_aksi');
        DB::statement(<<<'SQL'
            ALTER TABLE permintaan_persetujuan
            ADD CONSTRAINT chk_persetujuan_aksi CHECK (
                jenis_aksi IN (
                    'ruangan_baru', 'menu_baru', 'paket_menu_baru', 'akun_baru',
                    'ubah_tarif', 'ubah_harga_menu', 'ubah_harga_paket',
                    'ubah_peran', 'ubah_pengaturan', 'ubah_aturan_poin',
                    'penyesuaian_poin', 'refund'
                )
            )
        SQL);
    }
};
