<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE shift_kasir (
                id_shift BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                nama_shift VARCHAR(100) NOT NULL,
                jam_mulai TIME NOT NULL,
                jam_akhir TIME NOT NULL,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW()
            )
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE pengguna
            ADD COLUMN id_shift_kasir BIGINT NULL REFERENCES shift_kasir(id_shift) ON DELETE SET NULL
        SQL);

        DB::statement('CREATE INDEX idx_pengguna_shift_kasir ON pengguna (id_shift_kasir)');

        DB::table('shift_kasir')->insert([
            [
                'nama_shift' => 'Shift Pagi',
                'jam_mulai' => '08:00:00',
                'jam_akhir' => '16:00:00',
                'tanggal_dibuat' => now(),
                'tanggal_diubah' => now(),
            ],
            [
                'nama_shift' => 'Shift Sore',
                'jam_mulai' => '16:00:00',
                'jam_akhir' => '21:00:00',
                'tanggal_dibuat' => now(),
                'tanggal_diubah' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS idx_pengguna_shift_kasir');
        DB::statement('ALTER TABLE pengguna DROP COLUMN IF EXISTS id_shift_kasir');
        DB::statement('DROP TABLE IF EXISTS shift_kasir');
    }
};
