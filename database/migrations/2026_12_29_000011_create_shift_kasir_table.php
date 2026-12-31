<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('shift_kasir')) {
            DB::statement(<<<'SQL'
                CREATE TABLE shift_kasir (
                    id_shift BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                    nama_shift VARCHAR(100) NOT NULL,
                    jam_mulai TIME NOT NULL,
                    jam_selesai TIME NOT NULL,
                    warna VARCHAR(30) NOT NULL DEFAULT 'lime',
                    status_aktif BOOLEAN NOT NULL DEFAULT TRUE,
                    tanggal_dibuat TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                    tanggal_diubah TIMESTAMPTZ NOT NULL DEFAULT NOW()
                )
            SQL);
        } elseif (! Schema::hasColumn('shift_kasir', 'jam_selesai')) {
            // Skema lama memakai `jam_akhir`; samakan ke `jam_selesai` tanpa mengubah data.
            DB::statement('ALTER TABLE shift_kasir ADD COLUMN IF NOT EXISTS jam_selesai TIME NULL');
            DB::statement('UPDATE shift_kasir SET jam_selesai = jam_akhir WHERE jam_selesai IS NULL');
        }

        if (! Schema::hasColumn('pengguna', 'id_shift_kasir')) {
            DB::statement(<<<'SQL'
                ALTER TABLE pengguna
                ADD COLUMN id_shift_kasir BIGINT NULL REFERENCES shift_kasir(id_shift) ON DELETE SET NULL
            SQL);
        }

        DB::statement('CREATE INDEX IF NOT EXISTS idx_pengguna_shift_kasir ON pengguna (id_shift_kasir)');

        $endColumn = Schema::hasColumn('shift_kasir', 'jam_selesai') ? 'jam_selesai' : 'jam_akhir';
        $defaultShifts = [
            'Shift Pagi' => ['08:00:00', '16:00:00', 'lime'],
            'Shift Sore' => ['16:00:00', '21:00:00', 'amber'],
        ];

        foreach ($defaultShifts as $nama => [$mulai, $selesai, $warna]) {
            $existing = DB::table('shift_kasir')->where('nama_shift', $nama)->first();

            if (! $existing) {
                $row = [
                    'nama_shift' => $nama,
                    'jam_mulai' => $mulai,
                    $endColumn => $selesai,
                    'tanggal_dibuat' => now(),
                    'tanggal_diubah' => now(),
                ];
                if (Schema::hasColumn('shift_kasir', 'warna')) {
                    $row['warna'] = $warna;
                }
                if (Schema::hasColumn('shift_kasir', 'status_aktif')) {
                    $row['status_aktif'] = true;
                }

                DB::table('shift_kasir')->insert($row);
            } elseif (empty($existing->{$endColumn})) {
                // Perbaiki baris lama yang jam selesainya kosong/null.
                DB::table('shift_kasir')
                    ->where('id_shift', $existing->id_shift)
                    ->update([$endColumn => $selesai]);
            }
        }
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS idx_pengguna_shift_kasir');
        DB::statement('ALTER TABLE pengguna DROP COLUMN IF EXISTS id_shift_kasir');
        DB::statement('DROP TABLE IF EXISTS shift_kasir');
    }
};
