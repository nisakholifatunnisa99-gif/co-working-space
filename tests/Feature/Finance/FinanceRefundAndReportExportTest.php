<?php

namespace Tests\Feature\Finance;

use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Refund;
use App\Models\Ruangan;
use App\Models\Transaksi;
use App\Services\FinanceReportExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FinanceRefundAndReportExportTest extends TestCase
{
    use RefreshDatabase;

    private function createRuangan(string $name = 'Private Space', string $slug = 'private-space'): Ruangan
    {
        return Ruangan::query()->create([
            'nama_ruangan' => $name,
            'slug' => $slug,
            'jenis_ruangan' => 'private',
            'kapasitas' => 8,
            'harga_ruangan' => 200000,
            'status_persetujuan' => 'disetujui',
            'status_aktif' => true,
        ]);
    }

    /**
     * @return array{transaksi: Transaksi, pembayaran: Pembayaran, refund: Refund}
     */
    private function createRefundFixture(
        Pengguna $pelanggan,
        ?Pengguna $pengaju = null,
        string $statusRefund = 'diajukan',
        string $kodeSuffix = '001'
    ): array {
        $ruangan = $this->createRuangan("Ruang {$kodeSuffix}", "ruang-{$kodeSuffix}");

        $transaksi = Transaksi::query()->create([
            'kode_transaksi' => "PGW-TRX-{$kodeSuffix}",
            'id_pelanggan' => $pelanggan->id_pengguna,
            'id_ruangan' => $ruangan->id_ruangan,
            'sumber_transaksi' => 'online',
            'nama_tamu' => $pelanggan->nama,
            'email_tamu' => $pelanggan->email,
            'no_hp_tamu' => $pelanggan->no_hp,
            'waktu_mulai' => now()->addDays(2)->setTime(10, 0),
            'waktu_selesai' => now()->addDays(2)->setTime(12, 0),
            'jumlah_orang' => 2,
            'subtotal_ruangan' => 400000,
            'subtotal_menu' => 0,
            'total_bayar' => 400000,
            'snapshot_harga' => ['tarif' => 200000],
            'status_transaksi' => 'terkonfirmasi',
        ]);

        $pembayaran = Pembayaran::query()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'kode_order' => "ORD-{$kodeSuffix}",
            'penyedia_pembayaran' => 'midtrans',
            'metode_pembayaran' => 'qris',
            'jumlah_dibayar' => 400000,
            'status_pembayaran' => 'lunas',
            'waktu_bayar' => now()->subHours(2),
            'kunci_idempoten' => "IDEMP-{$kodeSuffix}",
        ]);

        $refund = Refund::query()->create([
            'kode_refund' => "RF-{$kodeSuffix}",
            'id_transaksi' => $transaksi->id_transaksi,
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'id_pengaju' => ($pengaju ?? $pelanggan)->id_pengguna,
            'metode_refund' => 'transfer',
            'no_rekening_tujuan' => 'BCA 1234567890',
            'alasan_refund' => 'Jadwal meeting mendadak dibatalkan oleh klien.',
            'nominal_kotor' => 400000,
            'potongan_admin' => 40000,
            'total_dana_refund' => 360000,
            'status_refund' => $statusRefund,
            'waktu_diajukan' => now()->subHour(),
        ]);

        return [
            'transaksi' => $transaksi,
            'pembayaran' => $pembayaran,
            'refund' => $refund,
        ];
    }

    public function test_finance_can_approve_pending_refund_and_records_audit_log(): void
    {
        $finance = Pengguna::factory()->peran(Pengguna::PERAN_FINANCE)->create();
        $pelanggan = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();
        ['refund' => $refund] = $this->createRefundFixture($pelanggan, kodeSuffix: 'APP1');

        $this->actingAs($finance)
            ->get(route('finance.refunds'))
            ->assertOk()
            ->assertSee('RF-APP1');

        $response = $this->actingAs($finance)
            ->patchJson(route('finance.refunds.approve', $refund), [
                'catatan_keputusan' => 'Sesuai kebijakan H-1, siap ditransfer.',
            ]);

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('refund.status', 'Disetujui')
            ->assertJsonPath('refund.status_key', 'disetujui')
            ->assertJsonPath('refund.decision_note', 'Sesuai kebijakan H-1, siap ditransfer.')
            ->assertJsonPath('pending_count', 0);

        $refund->refresh();
        $this->assertSame('disetujui', $refund->status_refund);
        $this->assertSame((int) $finance->id_pengguna, (int) $refund->id_pemeriksa);
        $this->assertNull($refund->alasan_ditolak);
        $this->assertSame('Sesuai kebijakan H-1, siap ditransfer.', $refund->catatan_keputusan);
        $this->assertNotNull($refund->waktu_diputuskan);

        $this->assertDatabaseHas('log_audit', [
            'id_pelaku' => $finance->id_pengguna,
            'aksi' => 'setujui_refund',
            'modul' => 'refund',
            'tabel_target' => 'refund',
            'id_target' => $refund->id_refund,
        ]);
    }

    public function test_finance_can_reject_pending_refund_with_reason_and_requires_reason(): void
    {
        $finance = Pengguna::factory()->peran(Pengguna::PERAN_FINANCE)->create();
        $pelanggan = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();
        ['refund' => $refund] = $this->createRefundFixture($pelanggan, kodeSuffix: 'REJ1');

        // Alasan kosong / hanya spasi -> 422
        $this->actingAs($finance)
            ->patchJson(route('finance.refunds.reject', $refund), [
                'alasan_ditolak' => '   ',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('alasan_ditolak');

        // Alasan terlalu pendek -> 422
        $this->actingAs($finance)
            ->patchJson(route('finance.refunds.reject', $refund), [
                'alasan_ditolak' => 'No',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('alasan_ditolak');

        // Payload non-string (array) -> 422 rapi (bukan 500 Array to string conversion)
        $this->actingAs($finance)
            ->patchJson(route('finance.refunds.reject', $refund), [
                'alasan_ditolak' => ['array_tidak_valid'],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('alasan_ditolak');

        $this->assertSame('diajukan', $refund->fresh()->status_refund);

        // Alasan valid -> 200 OK & tersimpan
        $reason = 'Melewati batas pengajuan refund H-1 sesuai ketentuan.';
        $this->actingAs($finance)
            ->patchJson(route('finance.refunds.reject', $refund), [
                'alasan_ditolak' => $reason,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('refund.status', 'Ditolak')
            ->assertJsonPath('refund.status_key', 'ditolak')
            ->assertJsonPath('refund.reject_note', $reason)
            ->assertJsonPath('pending_count', 0);

        $refund->refresh();
        $this->assertSame('ditolak', $refund->status_refund);
        $this->assertSame($reason, $refund->alasan_ditolak);
        $this->assertSame($reason, $refund->catatan_keputusan);
        $this->assertSame((int) $finance->id_pengguna, (int) $refund->id_pemeriksa);
        $this->assertNotNull($refund->waktu_diputuskan);

        $this->assertDatabaseHas('log_audit', [
            'id_pelaku' => $finance->id_pengguna,
            'aksi' => 'tolak_refund',
            'modul' => 'refund',
            'tabel_target' => 'refund',
            'id_target' => $refund->id_refund,
        ]);
    }

    public function test_refund_enforces_maker_checker_and_prevents_double_decision(): void
    {
        $finance = Pengguna::factory()->peran(Pengguna::PERAN_FINANCE)->create();
        $pelanggan = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();

        // Maker-checker: pengaju == pemeriksa -> 403
        ['refund' => $selfRefund] = $this->createRefundFixture($pelanggan, pengaju: $finance, kodeSuffix: 'MC1');

        $this->actingAs($finance)
            ->patchJson(route('finance.refunds.approve', $selfRefund))
            ->assertStatus(403)
            ->assertJsonPath('ok', false);

        $this->actingAs($finance)
            ->patchJson(route('finance.refunds.reject', $selfRefund), [
                'alasan_ditolak' => 'Coba tolak sendiri',
            ])
            ->assertStatus(403)
            ->assertJsonPath('ok', false);

        // Refund yang sudah diputuskan tidak boleh diproses ulang -> 422
        ['refund' => $decidedRefund] = $this->createRefundFixture($pelanggan, statusRefund: 'disetujui', kodeSuffix: 'DEC1');

        $this->actingAs($finance)
            ->patchJson(route('finance.refunds.approve', $decidedRefund))
            ->assertStatus(422)
            ->assertJsonPath('ok', false);

        $this->actingAs($finance)
            ->patchJson(route('finance.refunds.reject', $decidedRefund), [
                'alasan_ditolak' => 'Sudah terlambat',
            ])
            ->assertStatus(422)
            ->assertJsonPath('ok', false);
    }

    public function test_finance_can_export_filtered_financial_report_to_pdf_and_xlsx(): void
    {
        $finance = Pengguna::factory()->peran(Pengguna::PERAN_FINANCE)->create();
        $pelanggan = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create(['nama' => 'Budi Santoso']);
        $ruangan = $this->createRuangan('Shared Spot', 'shared-spot-rpt');

        // Transaksi 1: Booking Ruangan Online (2026-12-05)
        $trx1 = Transaksi::query()->create([
            'kode_transaksi' => 'PGW-RPT-001',
            'id_pelanggan' => $pelanggan->id_pengguna,
            'id_ruangan' => $ruangan->id_ruangan,
            'sumber_transaksi' => 'online',
            'nama_tamu' => 'Budi Santoso',
            'waktu_mulai' => Carbon::parse('2026-12-05 09:00:00', 'Asia/Jakarta'),
            'waktu_selesai' => Carbon::parse('2026-12-05 11:00:00', 'Asia/Jakarta'),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 100000,
            'subtotal_menu' => 35000,
            'total_bayar' => 135000,
            'snapshot_harga' => ['tarif' => 50000],
            'status_transaksi' => 'selesai',
        ]);
        Pembayaran::query()->create([
            'id_transaksi' => $trx1->id_transaksi,
            'kode_order' => 'ORD-RPT-001',
            'penyedia_pembayaran' => 'midtrans',
            'metode_pembayaran' => 'qris',
            'jumlah_dibayar' => 135000,
            'status_pembayaran' => 'lunas',
            'waktu_bayar' => Carbon::parse('2026-12-05 08:50:00', 'Asia/Jakarta'),
            'kunci_idempoten' => 'IDEMP-RPT-001',
        ]);

        // Transaksi 2: Walk-in Offline Menu dengan nama berbahaya (=SUM formula injection) (2026-12-08)
        $trx2 = Transaksi::query()->create([
            'kode_transaksi' => 'PGW-RPT-002',
            'id_pelanggan' => $pelanggan->id_pengguna,
            'id_ruangan' => $ruangan->id_ruangan,
            'sumber_transaksi' => 'walkin',
            'nama_tamu' => '=SUM(A1:A5)',
            'waktu_mulai' => Carbon::parse('2026-12-08 14:00:00', 'Asia/Jakarta'),
            'waktu_selesai' => Carbon::parse('2026-12-08 15:00:00', 'Asia/Jakarta'),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 0,
            'subtotal_menu' => 50000,
            'total_bayar' => 50000,
            'snapshot_harga' => ['tipe_pesanan' => 'menu'],
            'status_transaksi' => 'selesai',
        ]);
        Pembayaran::query()->create([
            'id_transaksi' => $trx2->id_transaksi,
            'kode_order' => 'ORD-RPT-002',
            'penyedia_pembayaran' => 'offline',
            'metode_pembayaran' => 'tunai',
            'jumlah_dibayar' => 50000,
            'status_pembayaran' => 'lunas',
            'waktu_bayar' => Carbon::parse('2026-12-08 14:05:00', 'Asia/Jakarta'),
            'kunci_idempoten' => 'IDEMP-RPT-002',
        ]);

        // Transaksi 3: Formula injection dengan spasi awal (" =CMD(...)") & placeholder "-" tidak rusak
        $trx3 = Transaksi::query()->create([
            'kode_transaksi' => 'PGW-RPT-003',
            'id_pelanggan' => $pelanggan->id_pengguna,
            'id_ruangan' => $ruangan->id_ruangan,
            'sumber_transaksi' => 'online',
            'nama_tamu' => ' =CMD("calc")',
            'waktu_mulai' => Carbon::parse('2026-12-09 10:00:00', 'Asia/Jakarta'),
            'waktu_selesai' => Carbon::parse('2026-12-09 11:00:00', 'Asia/Jakarta'),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 50000,
            'subtotal_menu' => 0,
            'total_bayar' => 50000,
            'snapshot_harga' => ['tarif' => 50000],
            'status_transaksi' => 'selesai',
        ]);
        Pembayaran::query()->create([
            'id_transaksi' => $trx3->id_transaksi,
            'kode_order' => 'ORD-RPT-003',
            'penyedia_pembayaran' => 'midtrans',
            'metode_pembayaran' => 'qris',
            'jumlah_dibayar' => 50000,
            'status_pembayaran' => 'lunas',
            'waktu_bayar' => Carbon::parse('2026-12-09 10:05:00', 'Asia/Jakarta'),
            'kunci_idempoten' => 'IDEMP-RPT-003',
        ]);

        // 1. Export PDF (semua data)
        $pdfRes = $this->actingAs($finance)->get(route('finance.reports.export.pdf'));
        $pdfRes->assertOk();
        $pdfRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('attachment; filename="laporan-keuangan-finance-', (string) $pdfRes->headers->get('Content-Disposition'));
        $pdfBinary = $pdfRes->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfBinary);
        $this->assertStringContainsString('%%EOF', $pdfBinary);
        $this->assertGreaterThan(1500, strlen($pdfBinary));

        // 2. Export PDF (filter tanggal kosong -> tetap PDF valid)
        $emptyPdfRes = $this->actingAs($finance)->get(route('finance.reports.export.pdf', [
            'date_start' => '2025-01-01',
            'date_end' => '2025-01-31',
        ]));
        $emptyPdfRes->assertOk();
        $this->assertStringStartsWith('%PDF-', $emptyPdfRes->getContent());

        // 3. Export Excel (.xlsx) untuk seluruh data & verifikasi struktur XML internal
        $xlsxRes = $this->actingAs($finance)->get(route('finance.reports.export.excel'));
        $xlsxRes->assertOk();
        $xlsxRes->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('.xlsx"', (string) $xlsxRes->headers->get('Content-Disposition'));

        $xlsxBinary = $xlsxRes->getContent();
        $this->assertStringStartsWith("PK\x03\x04", $xlsxBinary);

        $entries = $this->extractZipEntries($xlsxBinary);
        $this->assertArrayHasKey('[Content_Types].xml', $entries);
        $this->assertArrayHasKey('xl/workbook.xml', $entries);
        $this->assertArrayHasKey('xl/styles.xml', $entries);
        $this->assertArrayHasKey('xl/worksheets/sheet1.xml', $entries);

        // Pastikan setiap XML valid secara sintaks
        foreach ($entries as $name => $xmlString) {
            $parsed = simplexml_load_string($xmlString);
            $this->assertNotFalse($parsed, "XML entry {$name} failed to parse.");
        }

        $sheetXml = $entries['xl/worksheets/sheet1.xml'];
        $this->assertStringContainsString('PGW-RPT-001', $sheetXml);
        $this->assertStringContainsString('PGW-RPT-002', $sheetXml);
        $this->assertStringContainsString('PGW-RPT-003', $sheetXml);
        $this->assertStringContainsString('&apos;=SUM(A1:A5)', $sheetXml); // Formula injection sanitized & XML-escaped!
        $this->assertStringContainsString('&apos; =CMD(&quot;calc&quot;)', $sheetXml); // Leading-whitespace formula injection sanitized!
        $this->assertStringContainsString('<v>150000</v>', $sheetXml); // Booking (100k + 50k)
        $this->assertStringContainsString('<v>35000</v>', $sheetXml);  // Food online
        $this->assertStringContainsString('<v>50000</v>', $sheetXml);  // Food offline (walkin)
        $this->assertStringContainsString('<v>235000</v>', $sheetXml); // Total (135k + 50k + 50k)

        // Pastikan placeholder "-" tunggal pada layanan ekspor tidak diubah menjadi "'-"
        $standaloneXlsx = app(FinanceReportExportService::class)->buildExcelBinary([
            'periodLabel' => 'Periode Uji',
            'exportedAt' => '10 Des 2026',
            'filterSummary' => 'Semua Data',
            'incomeSummary' => ['booking' => 0, 'food_online' => 0, 'food_offline' => 0, 'total' => 0],
            'incomes' => [[
                'code' => 'PGW-DASH',
                'room' => '-',
                'buyer' => 'Tamu',
                'method' => '-',
                'date_label' => '-',
                'amount' => 0,
            ]],
        ]);
        $dashEntries = $this->extractZipEntries($standaloneXlsx);
        $this->assertStringContainsString('>-<', $dashEntries['xl/worksheets/sheet1.xml']);
        $this->assertStringNotContainsString('&apos;-<', $dashEntries['xl/worksheets/sheet1.xml']);

        // 4. Export Excel dengan filter tanggal (hanya transaksi 2026-12-08)
        $filteredXlsx = $this->actingAs($finance)->get(route('finance.reports.export.excel', [
            'date_start' => '2026-12-07',
            'date_end' => '2026-12-08',
        ]));
        $filteredXlsx->assertOk();
        $filteredEntries = $this->extractZipEntries($filteredXlsx->getContent());
        $filteredSheet = $filteredEntries['xl/worksheets/sheet1.xml'];
        $this->assertStringNotContainsString('PGW-RPT-001', $filteredSheet);
        $this->assertStringContainsString('PGW-RPT-002', $filteredSheet);

        // 5. Rentang tanggal terbalik -> ditolak validasi
        $this->actingAs($finance)
            ->getJson(route('finance.reports.export.excel', [
                'date_start' => '2026-12-10',
                'date_end' => '2026-12-01',
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('date_end');

        $this->assertDatabaseHas('log_audit', [
            'id_pelaku' => $finance->id_pengguna,
            'aksi' => 'ekspor_laporan_pdf',
            'modul' => 'laporan_keuangan',
        ]);
        $this->assertDatabaseHas('log_audit', [
            'id_pelaku' => $finance->id_pengguna,
            'aksi' => 'ekspor_laporan_excel',
            'modul' => 'laporan_keuangan',
        ]);
    }

    public function test_non_finance_roles_cannot_access_refund_decisions_or_report_exports(): void
    {
        $pelanggan = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create();
        ['refund' => $refund] = $this->createRefundFixture($pelanggan, kodeSuffix: 'AUTH1');

        foreach ([Pengguna::PERAN_PELANGGAN, Pengguna::PERAN_ADMIN, Pengguna::PERAN_KASIR, Pengguna::PERAN_OWNER] as $role) {
            $user = Pengguna::factory()->peran($role)->create();

            $this->flushSession()->actingAs($user)->patchJson(route('finance.refunds.approve', $refund))->assertStatus(403);
            $this->flushSession()->actingAs($user)->patchJson(route('finance.refunds.reject', $refund), ['alasan_ditolak' => 'Test'])->assertStatus(403);
            $this->flushSession()->actingAs($user)->get(route('finance.transactions.export.pdf'))->assertStatus(403);
            $this->flushSession()->actingAs($user)->get(route('finance.transactions.export.excel'))->assertStatus(403);

            if ($role !== Pengguna::PERAN_OWNER) {
                $this->flushSession()->actingAs($user)->get(route('finance.reports.export.pdf'))->assertStatus(403);
                $this->flushSession()->actingAs($user)->get(route('finance.reports.export.excel'))->assertStatus(403);
            }
        }
    }

    public function test_finance_can_view_polished_transactions_and_export_pdf_and_xlsx(): void
    {
        $finance = Pengguna::factory()->peran(Pengguna::PERAN_FINANCE)->create();
        $pelanggan = Pengguna::factory()->peran(Pengguna::PERAN_PELANGGAN)->create(['nama' => 'Siti Rahma']);
        $ruangan = $this->createRuangan('Chill Corner', 'chill-corner-tx');

        $trxPaid = Transaksi::query()->create([
            'kode_transaksi' => 'PGW-HIST-001',
            'id_pelanggan' => $pelanggan->id_pengguna,
            'id_ruangan' => $ruangan->id_ruangan,
            'sumber_transaksi' => 'online',
            'nama_tamu' => 'Siti Rahma',
            'waktu_mulai' => Carbon::parse('2026-12-10 10:00:00', 'Asia/Jakarta'),
            'waktu_selesai' => Carbon::parse('2026-12-10 12:00:00', 'Asia/Jakarta'),
            'jumlah_orang' => 2,
            'subtotal_ruangan' => 120000,
            'subtotal_menu' => 0,
            'total_bayar' => 120000,
            'snapshot_harga' => ['tarif' => 60000],
            'status_transaksi' => 'terkonfirmasi',
        ]);
        Pembayaran::query()->create([
            'id_transaksi' => $trxPaid->id_transaksi,
            'kode_order' => 'ORD-HIST-001',
            'penyedia_pembayaran' => 'midtrans',
            'metode_pembayaran' => 'qris',
            'jumlah_dibayar' => 120000,
            'status_pembayaran' => 'lunas',
            'waktu_bayar' => Carbon::parse('2026-12-10 09:50:00', 'Asia/Jakarta'),
            'kunci_idempoten' => 'IDEMP-HIST-001',
        ]);

        Transaksi::query()->create([
            'kode_transaksi' => 'PGW-HIST-002',
            'id_pelanggan' => $pelanggan->id_pengguna,
            'id_ruangan' => $ruangan->id_ruangan,
            'sumber_transaksi' => 'online',
            'nama_tamu' => '=HYPERLINK("http://evil")',
            'waktu_mulai' => Carbon::parse('2026-12-11 13:00:00', 'Asia/Jakarta'),
            'waktu_selesai' => Carbon::parse('2026-12-11 14:00:00', 'Asia/Jakarta'),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 60000,
            'subtotal_menu' => 0,
            'total_bayar' => 60000,
            'snapshot_harga' => ['tarif' => 60000],
            'status_transaksi' => 'menunggu_pembayaran',
        ]);

        $page = $this->actingAs($finance)->get(route('finance.transactions'));
        $page->assertOk()
            ->assertSee('Riwayat Transaksi Finance')
            ->assertSee('PGW-HIST-001')
            ->assertSee('finance\/transaksi\/export\/pdf', false)
            ->assertSee('finance\/transaksi\/export\/excel', false)
            ->assertDontSee('window.print()', false);

        // Export PDF dengan filter status (alias lama 'terkonfirmasi' tetap valid & 'selesai' mencakup check_out/no_show/telah_disajikan)
        $pdfRes = $this->actingAs($finance)->get(route('finance.transactions.export.pdf', [
            'status' => 'terkonfirmasi',
        ]));
        $pdfRes->assertOk();
        $pdfRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('riwayat-transaksi-finance-', (string) $pdfRes->headers->get('Content-Disposition'));
        $pdfBinary = (string) $pdfRes->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfBinary);
        $this->assertGreaterThan(1500, strlen($pdfBinary));

        // Filter status standar 'booked' & 'menunggu_pembayaran'
        $this->actingAs($finance)
            ->get(route('finance.transactions.export.excel', ['status' => 'booked']))
            ->assertOk();
        $this->actingAs($finance)
            ->get(route('finance.transactions.export.excel', ['status' => 'selesai']))
            ->assertOk();

        // Export Excel (.xlsx) semua transaksi & verifikasi XML + formula injection neutralization
        $xlsxRes = $this->actingAs($finance)->get(route('finance.transactions.export.excel'));
        $xlsxRes->assertOk();
        $xlsxRes->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $entries = $this->extractZipEntries((string) $xlsxRes->getContent());
        foreach (['[Content_Types].xml', 'xl/workbook.xml', 'xl/styles.xml', 'xl/worksheets/sheet1.xml'] as $part) {
            $this->assertArrayHasKey($part, $entries);
            $this->assertNotFalse(simplexml_load_string($entries[$part]), "Invalid XML on {$part}");
        }
        $sheetXml = $entries['xl/worksheets/sheet1.xml'];
        $this->assertStringContainsString('PGW-HIST-001', $sheetXml);
        $this->assertStringContainsString('PGW-HIST-002', $sheetXml);
        $this->assertStringContainsString('&apos;=HYPERLINK', $sheetXml);
        $this->assertStringContainsString('orientation="landscape"', $sheetXml);
        $this->assertStringContainsString('wrapText="1"', $entries['xl/styles.xml']);

        // Validasi filter status tidak valid -> 422
        $this->actingAs($finance)
            ->getJson(route('finance.transactions.export.pdf', ['status' => 'status_ngawur']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        $this->assertDatabaseHas('log_audit', [
            'id_pelaku' => $finance->id_pengguna,
            'aksi' => 'ekspor_riwayat_transaksi_pdf',
            'modul' => 'riwayat_transaksi',
        ]);
        $this->assertDatabaseHas('log_audit', [
            'id_pelaku' => $finance->id_pengguna,
            'aksi' => 'ekspor_riwayat_transaksi_excel',
            'modul' => 'riwayat_transaksi',
        ]);
    }

    /**
     * Ekstrak seluruh entri dari arsip PKZIP biner (method DEFLATE) untuk verifikasi integritas .xlsx.
     *
     * @return array<string, string>
     */
    private function extractZipEntries(string $binary): array
    {
        $entries = [];
        $offset = 0;
        $length = strlen($binary);

        while ($offset + 30 <= $length) {
            $sig = substr($binary, $offset, 4);
            if ($sig !== "PK\x03\x04") {
                break;
            }

            $header = unpack('Vsig/vver/vflag/vmethod/vmtime/vmdate/Vcrc/Vcsize/Vusize/vnamelen/vextralen', substr($binary, $offset, 30));
            $nameStart = $offset + 30;
            $name = substr($binary, $nameStart, $header['namelen']);
            $dataStart = $nameStart + $header['namelen'] + $header['extralen'];
            $compressed = substr($binary, $dataStart, $header['csize']);
            $content = $header['method'] === 8 ? gzinflate($compressed) : $compressed;

            $this->assertNotFalse($content, "Failed to inflate ZIP entry {$name}");
            $this->assertSame($header['usize'], strlen($content), "Size mismatch for {$name}");
            $this->assertSame($header['crc'] & 0xFFFFFFFF, crc32($content) & 0xFFFFFFFF, "CRC mismatch for {$name}");

            $entries[$name] = $content;
            $offset = $dataStart + $header['csize'];
        }

        return $entries;
    }
}
