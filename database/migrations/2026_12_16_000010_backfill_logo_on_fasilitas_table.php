<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Pastikan kolom logo ada pada tabel fasilitas
        DB::statement('ALTER TABLE fasilitas ADD COLUMN IF NOT EXISTS logo VARCHAR(255) NULL');

        // Backfill logo bawaan untuk baris fasilitas yang masih kosong/NULL
        DB::statement(<<<'SQL'
            UPDATE fasilitas
            SET logo = CASE
                WHEN LOWER(nama_fasilitas) LIKE '%wifi%' OR LOWER(nama_fasilitas) LIKE '%wi-fi%' THEN 'lucide:wifi'
                WHEN LOWER(nama_fasilitas) LIKE '%tv%' OR LOWER(nama_fasilitas) LIKE '%display%' OR LOWER(nama_fasilitas) LIKE '%proyektor%' THEN 'lucide:tv'
                WHEN LOWER(nama_fasilitas) LIKE '%whiteboard%' OR LOWER(nama_fasilitas) LIKE '%papan%' THEN 'lucide:presentation'
                WHEN LOWER(nama_fasilitas) LIKE '%ac%' OR LOWER(nama_fasilitas) LIKE '%air conditioning%' THEN 'lucide:wind'
                WHEN LOWER(nama_fasilitas) LIKE '%kontak%' OR LOWER(nama_fasilitas) LIKE '%listrik%' THEN 'lucide:plug-zap'
                WHEN LOWER(nama_fasilitas) LIKE '%cafe%' OR LOWER(nama_fasilitas) LIKE '%kopi%' OR LOWER(nama_fasilitas) LIKE '%air%' THEN 'lucide:coffee'
                WHEN LOWER(nama_fasilitas) LIKE '%sofa%' OR LOWER(nama_fasilitas) LIKE '%kursi%' OR LOWER(nama_fasilitas) LIKE '%meja%' THEN 'lucide:armchair'
                ELSE 'lucide:sparkles'
            END
            WHERE logo IS NULL OR TRIM(logo) = ''
        SQL);
    }

    public function down(): void
    {
        // Tidak menghapus kolom logo karena sudah dimiliki oleh migrasi sebelumnya
    }
};
