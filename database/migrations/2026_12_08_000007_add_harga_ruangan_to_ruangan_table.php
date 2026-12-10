<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE ruangan ADD COLUMN harga_ruangan BIGINT NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE ruangan ADD CONSTRAINT chk_ruangan_harga CHECK (harga_ruangan >= 0)');

        // Sinkronkan harga_ruangan pada data yang sudah ada dari tarif aktif per_jam
        DB::statement(<<<'SQL'
            UPDATE ruangan r
            SET harga_ruangan = t.harga_tarif
            FROM tarif_ruangan t
            WHERE t.id_ruangan = r.id_ruangan
              AND t.nama_paket = 'per_jam'
              AND t.berlaku_sampai IS NULL
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE ruangan DROP CONSTRAINT IF EXISTS chk_ruangan_harga');
        DB::statement('ALTER TABLE ruangan DROP COLUMN IF EXISTS harga_ruangan');
    }
};
