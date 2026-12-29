<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pengguna', 'shift_kasir')) {
            Schema::table('pengguna', function (Blueprint $table): void {
                $table->string('shift_kasir', 30)->nullable()->after('peran');
            });

            DB::statement(
                "ALTER TABLE pengguna ADD CONSTRAINT chk_pengguna_shift_kasir CHECK (shift_kasir IS NULL OR shift_kasir IN ('pagi', 'sore', 'malam', 'fleksibel'))"
            );
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pengguna', 'shift_kasir')) {
            DB::statement('ALTER TABLE pengguna DROP CONSTRAINT IF EXISTS chk_pengguna_shift_kasir');

            Schema::table('pengguna', function (Blueprint $table): void {
                $table->dropColumn('shift_kasir');
            });
        }
    }
};
