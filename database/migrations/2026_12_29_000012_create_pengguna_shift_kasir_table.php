<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE IF NOT EXISTS pengguna_shift_kasir (
                id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                id_pengguna BIGINT NOT NULL REFERENCES pengguna(id_pengguna) ON DELETE CASCADE,
                id_shift BIGINT NOT NULL REFERENCES shift_kasir(id_shift) ON DELETE CASCADE,
                urutan INTEGER NOT NULL DEFAULT 1,
                tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                UNIQUE (id_pengguna, id_shift)
            )
        SQL);

        DB::statement('CREATE INDEX IF NOT EXISTS idx_pengguna_shift_kasir_user ON pengguna_shift_kasir (id_pengguna, urutan)');

        $hasMalam = DB::table('shift_kasir')->where('nama_shift', 'Shift Malam')->exists();
        if (! $hasMalam) {
            DB::table('shift_kasir')->insert([
                'nama_shift' => 'Shift Malam',
                'jam_mulai' => '21:00:00',
                'jam_akhir' => '06:00:00',
                'tanggal_dibuat' => now(),
                'tanggal_diubah' => now(),
            ]);
        }

        $existingAssigned = DB::table('pengguna')
            ->whereNotNull('id_shift_kasir')
            ->get(['id_pengguna', 'id_shift_kasir']);

        foreach ($existingAssigned as $row) {
            DB::table('pengguna_shift_kasir')->insertOrIgnore([
                'id_pengguna' => $row->id_pengguna,
                'id_shift' => $row->id_shift_kasir,
                'urutan' => 1,
                'tanggal_dibuat' => now(),
                'tanggal_diubah' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS idx_pengguna_shift_kasir_user');
        DB::statement('DROP TABLE IF EXISTS pengguna_shift_kasir');
    }
};
