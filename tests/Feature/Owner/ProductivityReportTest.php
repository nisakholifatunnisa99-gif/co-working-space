<?php

namespace Tests\Feature\Owner;

use App\Models\LogAudit;
use App\Models\Pengguna;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductivityReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_productivity_report_uses_real_audit_logs_and_exports(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = Pengguna::query()->where('peran', Pengguna::PERAN_OWNER)->firstOrFail();
        $kasir = Pengguna::query()->where('peran', Pengguna::PERAN_KASIR)->firstOrFail();
        $pelanggan = Pengguna::query()->where('peran', Pengguna::PERAN_PELANGGAN)->firstOrFail();

        Carbon::setTestNow(Carbon::create(2026, 12, 16, 10, 0, 0, 'Asia/Jakarta'));

        try {
            // Sesi loginlogout 2 jam untuk kasir (08:00 - 10:00 WIB)
            LogAudit::query()->create([
                'id_pelaku' => $kasir->id_pengguna,
                'aksi' => 'login',
                'modul' => 'auth',
                'waktu_kejadian' => Carbon::create(2026, 12, 16, 8, 0, 0, 'Asia/Jakarta'),
            ]);
            LogAudit::query()->create([
                'id_pelaku' => $kasir->id_pengguna,
                'aksi' => 'kasir_create_menu_order',
                'modul' => 'kasir_pos',
                'tabel_target' => 'transaksi',
                'id_target' => 12,
                'waktu_kejadian' => Carbon::create(2026, 12, 16, 9, 0, 0, 'Asia/Jakarta'),
            ]);
            LogAudit::query()->create([
                'id_pelaku' => $kasir->id_pengguna,
                'aksi' => 'logout',
                'modul' => 'auth',
                'waktu_kejadian' => Carbon::create(2026, 12, 16, 10, 0, 0, 'Asia/Jakarta'),
            ]);

            // Aktivitas customer tidak boleh masuk laporan produktivitas staf
            LogAudit::query()->create([
                'id_pelaku' => $pelanggan->id_pengguna,
                'aksi' => 'login',
                'modul' => 'auth',
                'waktu_kejadian' => Carbon::create(2026, 12, 16, 9, 30, 0, 'Asia/Jakarta'),
            ]);

            $response = $this->actingAs($owner)
                ->get(route('owner.productivity', ['date_start' => '2026-12-16', 'date_end' => '2026-12-16']))
                ->assertOk()
                ->assertSee('Nama Akun')
                ->assertSee('Email')
                ->assertSee('Role')
                ->assertSee('Mulai Aktif')
                ->assertSee('Terakhir Aktif')
                ->assertSee('Total Waktu Aktif')
                ->assertSee('Status Produktivitas')
                ->assertSee('Detail Aktivitas')
                ->assertSee($kasir->nama)
                ->assertSee($kasir->email)
                ->assertSee('2j 00m')
                ->assertSee('Kurang Produktif');

            $this->assertStringNotContainsString($pelanggan->email, $response->getContent());

            $this->actingAs($owner)
                ->get(route('owner.productivity.export.pdf', ['date_start' => '2026-12-16', 'date_end' => '2026-12-16']))
                ->assertOk()
                ->assertHeader('Content-Type', 'application/pdf');

            $excelRes = $this->actingAs($owner)
                ->get(route('owner.productivity.export.excel', ['date_start' => '2026-12-16', 'date_end' => '2026-12-16']))
                ->assertOk()
                ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

            $xlsxBinary = $excelRes->getContent();
            $this->assertStringStartsWith("PK\x03\x04", $xlsxBinary);
            $this->assertStringContainsString('xl/worksheets/sheet1.xml', $xlsxBinary);
            $this->assertStringContainsString('xl/workbook.xml', $xlsxBinary);

            $this->assertDatabaseHas('log_audit', [
                'id_pelaku' => $owner->id_pengguna,
                'aksi' => 'ekspor_laporan_produktivitas_pdf',
                'modul' => 'laporan_produktivitas',
            ]);
            $this->assertDatabaseHas('log_audit', [
                'id_pelaku' => $owner->id_pengguna,
                'aksi' => 'ekspor_laporan_produktivitas_excel',
                'modul' => 'laporan_produktivitas',
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_non_owner_roles_cannot_access_productivity_report(): void
    {
        $this->seed(DatabaseSeeder::class);
        $kasir = Pengguna::query()->where('peran', Pengguna::PERAN_KASIR)->firstOrFail();

        $this->actingAs($kasir)->get(route('owner.productivity'))->assertStatus(403);
        $this->actingAs($kasir)->get(route('owner.productivity.export.pdf'))->assertStatus(403);
        $this->actingAs($kasir)->get(route('owner.productivity.export.excel'))->assertStatus(403);
    }
}
