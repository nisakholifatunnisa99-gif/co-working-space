<?php

namespace Tests\Feature\Owner;

use App\Models\LogAudit;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Refund;
use App\Models\Ruangan;
use App\Models\Transaksi;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use SimpleXMLElement;
use Tests\TestCase;

class OwnerFinancialReportExportTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $owner;

    private Pengguna $finance;

    private Pengguna $admin;

    private Pengguna $customer;

    private Ruangan $privateSpace;

    private Ruangan $sharedSpot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        $this->owner = Pengguna::query()->where('email', 'owner@pangrangoweb.id')->firstOrFail();
        $this->finance = Pengguna::query()->where('email', 'finance@pangrangoweb.id')->firstOrFail();
        $this->admin = Pengguna::query()->where('email', 'admin@pangrangoweb.id')->firstOrFail();
        $this->customer = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $this->privateSpace = Ruangan::query()->where('slug', 'private-space')->firstOrFail();
        $this->sharedSpot = Ruangan::query()->where('slug', 'shared-spot')->firstOrFail();
    }

    public function test_owner_financial_report_page_and_role_guards(): void
    {
        $this->seedFinancialFixtures();

        $response = $this->actingAs($this->owner)->get(route('owner.financial'));
        $response->assertOk();
        $response->assertSee('Laporan Keuangan Owner');
        $response->assertSee('FIN-001');
        $response->assertSee('RF-FIN1');
        $response->assertSee('owner\/laporan-keuangan\/export\/pdf', false);
        $response->assertSee('owner\/laporan-keuangan\/export\/excel', false);

        // Non-owner roles (including finance, admin, customer) are forbidden from Owner financial report routes
        foreach ([$this->finance, $this->admin, $this->customer] as $nonOwner) {
            $this->actingAs($nonOwner)->get(route('owner.financial'))->assertForbidden();
            $this->actingAs($nonOwner)->get(route('owner.financial.export.pdf'))->assertForbidden();
            $this->actingAs($nonOwner)->get(route('owner.financial.export.excel'))->assertForbidden();
        }
    }

    public function test_owner_can_export_financial_report_to_pdf_with_filters_and_audit(): void
    {
        $this->seedFinancialFixtures();

        $response = $this->actingAs($this->owner)->get(route('owner.financial.export.pdf', [
            'date_start' => '2026-12-01',
            'date_end' => '2026-12-15',
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('attachment;', $disposition);
        $this->assertStringContainsString('laporan-keuangan-owner-', $disposition);
        $this->assertStringEndsWith('.pdf"', $disposition);

        $binary = (string) $response->getContent();
        $this->assertStringStartsWith('%PDF-', $binary);
        $this->assertGreaterThan(1500, strlen($binary));

        // Dec 1-15 paid transactions: FIN-001 (400.000) + FIN-002 (150.000) = 550.000
        // Dec 1-15 refunds: RF-FIN1 (disetujui, 180.000) + RF-FIN2 (diajukan, 90.000)
        // Approved refund total = 180.000; net income = 550.000 - 180.000 = 370.000
        $audit = LogAudit::query()
            ->where('aksi', 'ekspor_laporan_keuangan_owner_pdf')
            ->where('modul', 'laporan_keuangan')
            ->latest('id_log_audit')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame('pdf', $audit->nilai_baru['format'] ?? null);
        $this->assertSame(2, (int) ($audit->nilai_baru['jumlah_transaksi'] ?? 0));
        $this->assertSame(2, (int) ($audit->nilai_baru['jumlah_refund'] ?? 0));
        $this->assertSame(550000, (int) ($audit->nilai_baru['total_pemasukan'] ?? 0));
        $this->assertSame(180000, (int) ($audit->nilai_baru['total_refund_disetujui'] ?? 0));
        $this->assertSame(370000, (int) ($audit->nilai_baru['pendapatan_bersih'] ?? 0));
    }

    public function test_owner_can_export_financial_report_to_excel_xlsx_with_valid_xml_and_accurate_totals(): void
    {
        $this->seedFinancialFixtures();

        $response = $this->actingAs($this->owner)->get(route('owner.financial.export.excel', [
            'date_start' => '2026-12-01',
            'date_end' => '2026-12-15',
        ]));

        $response->assertOk();
        $response->assertHeader(
            'Content-Type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );
        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('attachment;', $disposition);
        $this->assertStringContainsString('laporan-keuangan-owner-', $disposition);
        $this->assertStringEndsWith('.xlsx"', $disposition);

        $binary = (string) $response->getContent();
        $this->assertStringStartsWith("PK\x03\x04", $binary);

        $entries = $this->extractZipEntries($binary);
        foreach (['[Content_Types].xml', '_rels/.rels', 'xl/workbook.xml', 'xl/_rels/workbook.xml.rels', 'xl/styles.xml', 'xl/worksheets/sheet1.xml'] as $part) {
            $this->assertArrayHasKey($part, $entries);
            $parsed = simplexml_load_string($entries[$part]);
            $this->assertInstanceOf(SimpleXMLElement::class, $parsed, "XML tidak valid pada {$part}");
        }

        $sheetXml = $entries['xl/worksheets/sheet1.xml'];
        $this->assertStringContainsString('LAPORAN KEUANGAN OWNER — PANGRANGO SPACE', $sheetXml);
        $this->assertStringContainsString('FIN-001', $sheetXml);
        $this->assertStringContainsString('FIN-002', $sheetXml);
        $this->assertStringNotContainsString('FIN-NOV', $sheetXml);
        $this->assertStringNotContainsString('FIN-UNPAID', $sheetXml);
        $this->assertStringContainsString('RF-FIN1 (FIN-001)', $sheetXml);
        $this->assertStringContainsString('RF-FIN2 (FIN-002)', $sheetXml);

        // KPI cells: C5 = 550000, C6 = 180000 (red currency style 14), C7 = formula C5-C6 (370000), C8 = 270000
        $this->assertStringContainsString('<c r="C5" s="7"><v>550000</v></c>', $sheetXml);
        $this->assertStringContainsString('<c r="C6" s="14"><v>180000</v></c>', $sheetXml);
        $this->assertStringContainsString('<c r="C7" s="10"><f>C5-C6</f><v>370000</v></c>', $sheetXml);
        $this->assertStringContainsString('<c r="C8" s="7"><v>270000</v></c>', $sheetXml);
        // Layout & print polish assertions
        $this->assertStringContainsString('<mergeCell ref="A4:G4"/>', $sheetXml);
        $this->assertStringContainsString('orientation="landscape"', $sheetXml);
        $this->assertStringContainsString('fitToPage="1"', $sheetXml);
        $this->assertStringContainsString('wrapText="1"', $entries['xl/styles.xml']);
        // Transaction total formula & Refund total formula
        $this->assertStringContainsString('SUM(G12:G13)', $sheetXml);
        $this->assertStringContainsString('SUM(G18:G19)', $sheetXml);

        $audit = LogAudit::query()
            ->where('aksi', 'ekspor_laporan_keuangan_owner_excel')
            ->where('modul', 'laporan_keuangan')
            ->latest('id_log_audit')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame('xlsx', $audit->nilai_baru['format'] ?? null);
        $this->assertSame(550000, (int) ($audit->nilai_baru['total_pemasukan'] ?? 0));
        $this->assertSame(370000, (int) ($audit->nilai_baru['pendapatan_bersih'] ?? 0));
    }

    public function test_excel_export_neutralizes_formula_injection_and_handles_empty_results(): void
    {
        $paidAt = Carbon::parse('2026-12-10 10:00:00', 'Asia/Jakarta');
        $trx = Transaksi::query()->create([
            'kode_transaksi' => 'FIN-INJ1',
            'nomor_invoice' => 'INV-FIN-INJ1',
            'id_pelanggan' => $this->customer->id_pengguna,
            'id_ruangan' => $this->privateSpace->id_ruangan,
            'sumber_transaksi' => 'online',
            'nama_tamu' => ' =CMD("calc")',
            'waktu_mulai' => $paidAt,
            'waktu_selesai' => $paidAt->copy()->addHours(2),
            'jumlah_orang' => 2,
            'subtotal_ruangan' => 200000,
            'subtotal_menu' => 0,
            'total_bayar' => 200000,
            'snapshot_harga' => ['tarif' => 100000],
            'status_transaksi' => 'selesai',
        ]);

        Pembayaran::query()->create([
            'id_transaksi' => $trx->id_transaksi,
            'kode_order' => 'ORD-FIN-INJ1',
            'penyedia_pembayaran' => 'midtrans',
            'metode_pembayaran' => 'qris',
            'jumlah_dibayar' => 200000,
            'status_pembayaran' => 'lunas',
            'waktu_bayar' => $paidAt,
            'kunci_idempoten' => 'IDEMP-FIN-INJ1',
        ]);

        $excelResp = $this->actingAs($this->owner)->get(route('owner.financial.export.excel', [
            'search' => 'FIN-INJ1',
        ]));
        $excelResp->assertOk();
        $entries = $this->extractZipEntries((string) $excelResp->getContent());
        $this->assertStringContainsString('&apos; =CMD(&quot;calc&quot;)', $entries['xl/worksheets/sheet1.xml']);

        // Empty search results succeed cleanly for both PDF & Excel
        $emptyPdf = $this->actingAs($this->owner)->get(route('owner.financial.export.pdf', [
            'search' => 'TidakAdaTransaksi99999',
        ]));
        $emptyPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $emptyPdf->getContent());

        $emptyExcel = $this->actingAs($this->owner)->get(route('owner.financial.export.excel', [
            'search' => 'TidakAdaTransaksi99999',
        ]));
        $emptyExcel->assertOk();
        $emptyEntries = $this->extractZipEntries((string) $emptyExcel->getContent());
        $this->assertStringContainsString('Tidak ada transaksi pembayaran yang cocok dengan filter yang dipilih.', $emptyEntries['xl/worksheets/sheet1.xml']);
        $this->assertStringContainsString('Tidak ada data refund yang cocok dengan filter yang dipilih.', $emptyEntries['xl/worksheets/sheet1.xml']);
    }

    public function test_invalid_or_non_scalar_export_filters_return_422_instead_of_500(): void
    {
        $this->actingAs($this->owner)
            ->getJson(route('owner.financial.export.pdf', [
                'date_start' => '2026-12-20',
                'date_end' => '2026-12-10',
            ]))
            ->assertStatus(422);

        $this->actingAs($this->owner)
            ->getJson(route('owner.financial.export.excel', [
                'date_start' => '2026/12/01',
            ]))
            ->assertStatus(422);

        $this->actingAs($this->owner)
            ->getJson(route('owner.financial.export.excel').'?search[]=bad')
            ->assertStatus(422);
    }

    private function seedFinancialFixtures(): void
    {
        // 1. Paid booking in Dec 2026 (400.000) + Approved refund (180.000)
        $t1Date = Carbon::parse('2026-12-05 09:30:00', 'Asia/Jakarta');
        $trx1 = Transaksi::query()->create([
            'kode_transaksi' => 'FIN-001',
            'nomor_invoice' => 'INV-FIN-001',
            'id_pelanggan' => $this->customer->id_pengguna,
            'id_ruangan' => $this->privateSpace->id_ruangan,
            'sumber_transaksi' => 'online',
            'nama_tamu' => 'Dina Aulia',
            'waktu_mulai' => $t1Date->copy()->addHours(2),
            'waktu_selesai' => $t1Date->copy()->addHours(4),
            'jumlah_orang' => 4,
            'subtotal_ruangan' => 400000,
            'subtotal_menu' => 0,
            'total_bayar' => 400000,
            'snapshot_harga' => ['tarif' => 200000],
            'status_transaksi' => 'selesai',
        ]);
        $pay1 = Pembayaran::query()->create([
            'id_transaksi' => $trx1->id_transaksi,
            'kode_order' => 'ORD-FIN-001',
            'penyedia_pembayaran' => 'midtrans',
            'metode_pembayaran' => 'qris',
            'jumlah_dibayar' => 400000,
            'status_pembayaran' => 'lunas',
            'waktu_bayar' => $t1Date,
            'kunci_idempoten' => 'IDEMP-FIN-001',
        ]);
        Refund::query()->create([
            'kode_refund' => 'RF-FIN1',
            'id_transaksi' => $trx1->id_transaksi,
            'id_pembayaran' => $pay1->id_pembayaran,
            'id_pengaju' => $this->customer->id_pengguna,
            'id_pemeriksa' => $this->finance->id_pengguna,
            'metode_refund' => 'transfer',
            'no_rekening_tujuan' => 'BCA 1234567890',
            'alasan_refund' => 'Perubahan jadwal rapat',
            'nominal_kotor' => 200000,
            'potongan_admin' => 20000,
            'total_dana_refund' => 180000,
            'status_refund' => 'disetujui',
            'waktu_diajukan' => Carbon::parse('2026-12-06 11:00:00', 'Asia/Jakarta'),
            'waktu_diputuskan' => Carbon::parse('2026-12-06 14:00:00', 'Asia/Jakarta'),
        ]);

        // 2. Paid booking in Dec 2026 (150.000) + Pending refund (90.000 — should NOT reduce net income yet)
        $t2Date = Carbon::parse('2026-12-10 14:15:00', 'Asia/Jakarta');
        $trx2 = Transaksi::query()->create([
            'kode_transaksi' => 'FIN-002',
            'nomor_invoice' => 'INV-FIN-002',
            'id_pelanggan' => $this->customer->id_pengguna,
            'id_ruangan' => $this->sharedSpot->id_ruangan,
            'sumber_transaksi' => 'online',
            'nama_tamu' => 'Bima Putra',
            'waktu_mulai' => $t2Date->copy()->addHours(1),
            'waktu_selesai' => $t2Date->copy()->addHours(4),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 150000,
            'subtotal_menu' => 0,
            'total_bayar' => 150000,
            'snapshot_harga' => ['tarif' => 50000],
            'status_transaksi' => 'terkonfirmasi',
        ]);
        $pay2 = Pembayaran::query()->create([
            'id_transaksi' => $trx2->id_transaksi,
            'kode_order' => 'ORD-FIN-002',
            'penyedia_pembayaran' => 'midtrans',
            'metode_pembayaran' => 'kartu_bank',
            'jumlah_dibayar' => 150000,
            'status_pembayaran' => 'lunas',
            'waktu_bayar' => $t2Date,
            'kunci_idempoten' => 'IDEMP-FIN-002',
        ]);
        Refund::query()->create([
            'kode_refund' => 'RF-FIN2',
            'id_transaksi' => $trx2->id_transaksi,
            'id_pembayaran' => $pay2->id_pembayaran,
            'id_pengaju' => $this->customer->id_pengguna,
            'metode_refund' => 'transfer',
            'no_rekening_tujuan' => 'Mandiri 9876543210',
            'alasan_refund' => 'Batal datang',
            'nominal_kotor' => 100000,
            'potongan_admin' => 10000,
            'total_dana_refund' => 90000,
            'status_refund' => 'diajukan',
            'waktu_diajukan' => Carbon::parse('2026-12-11 08:00:00', 'Asia/Jakarta'),
        ]);

        // 3. Paid booking in Nov 2026 (OUTSIDE Dec 1-15 filter)
        $tNov = Carbon::parse('2026-11-20 10:00:00', 'Asia/Jakarta');
        $trxNov = Transaksi::query()->create([
            'kode_transaksi' => 'FIN-NOV',
            'nomor_invoice' => 'INV-FIN-NOV',
            'id_pelanggan' => $this->customer->id_pengguna,
            'id_ruangan' => $this->privateSpace->id_ruangan,
            'sumber_transaksi' => 'online',
            'nama_tamu' => 'Citra Lama',
            'waktu_mulai' => $tNov,
            'waktu_selesai' => $tNov->copy()->addHours(2),
            'jumlah_orang' => 3,
            'subtotal_ruangan' => 300000,
            'subtotal_menu' => 0,
            'total_bayar' => 300000,
            'snapshot_harga' => ['tarif' => 150000],
            'status_transaksi' => 'selesai',
        ]);
        Pembayaran::query()->create([
            'id_transaksi' => $trxNov->id_transaksi,
            'kode_order' => 'ORD-FIN-NOV',
            'penyedia_pembayaran' => 'midtrans',
            'metode_pembayaran' => 'qris',
            'jumlah_dibayar' => 300000,
            'status_pembayaran' => 'lunas',
            'waktu_bayar' => $tNov,
            'kunci_idempoten' => 'IDEMP-FIN-NOV',
        ]);

        // 4. Unpaid/cancelled transaction in Dec 2026 (MUST BE EXCLUDED)
        $tUnpaid = Carbon::parse('2026-12-12 09:00:00', 'Asia/Jakarta');
        Transaksi::query()->create([
            'kode_transaksi' => 'FIN-UNPAID',
            'nomor_invoice' => 'INV-FIN-UNPAID',
            'id_pelanggan' => $this->customer->id_pengguna,
            'id_ruangan' => $this->privateSpace->id_ruangan,
            'sumber_transaksi' => 'online',
            'nama_tamu' => 'Belum Bayar',
            'waktu_mulai' => $tUnpaid,
            'waktu_selesai' => $tUnpaid->copy()->addHours(2),
            'jumlah_orang' => 2,
            'subtotal_ruangan' => 500000,
            'subtotal_menu' => 0,
            'total_bayar' => 500000,
            'snapshot_harga' => ['tarif' => 250000],
            'status_transaksi' => 'dibatalkan',
        ]);
    }

    /**
     * Ekstrak seluruh entri dari biner PKZIP (.xlsx) menggunakan zlib tanpa ext-zip.
     *
     * @return array<string, string>
     */
    private function extractZipEntries(string $binary): array
    {
        $entries = [];
        $offset = 0;
        $len = strlen($binary);

        while ($offset + 30 <= $len) {
            $sig = unpack('V', substr($binary, $offset, 4))[1];
            if ($sig !== 0x04034B50) {
                break;
            }

            $header = unpack('vver/vflag/vmethod/vmtime/vmdate/Vcrc/Vcsize/Vusize/vnamelen/vextralen', substr($binary, $offset + 4, 26));
            $nameOffset = $offset + 30;
            $name = substr($binary, $nameOffset, $header['namelen']);
            $dataOffset = $nameOffset + $header['namelen'] + $header['extralen'];
            $compressed = substr($binary, $dataOffset, $header['csize']);
            $content = $header['method'] === 8 ? gzinflate($compressed) : $compressed;

            $entries[$name] = (string) $content;
            $offset = $dataOffset + $header['csize'];
        }

        return $entries;
    }
}
