<?php

namespace Tests\Feature\Owner;

use App\Models\CheckInOut;
use App\Models\LogAudit;
use App\Models\Pengguna;
use App\Models\Ruangan;
use App\Models\Transaksi;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use SimpleXMLElement;
use Tests\TestCase;

class OwnerOperationalReportExportTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $owner;

    private Pengguna $admin;

    private Pengguna $customer;

    private Ruangan $privateSpace;

    private Ruangan $sharedSpot;

    protected function setUp(): void
    {
        parent::setUp();

        // Freeze test clock during OP-002's active check-in slot (13:00-15:00 WIB)
        // so real auto-checkout runs without prematurely closing the active fixture.
        Carbon::setTestNow(Carbon::parse('2026-12-08 14:00:00', 'Asia/Jakarta'));

        $this->seed(DatabaseSeeder::class);
        $this->owner = Pengguna::query()->where('email', 'owner@pangrangoweb.id')->firstOrFail();
        $this->admin = Pengguna::query()->where('email', 'admin@pangrangoweb.id')->firstOrFail();
        $this->customer = Pengguna::query()->where('email', 'pelanggan@pangrangoweb.id')->firstOrFail();
        $this->privateSpace = Ruangan::query()->where('slug', 'private-space')->firstOrFail();
        $this->sharedSpot = Ruangan::query()->where('slug', 'shared-spot')->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_owner_operational_report_page_and_role_guards(): void
    {
        $this->seedOperationalTransactions();

        $response = $this->actingAs($this->owner)->get(route('owner.operational'));
        $response->assertOk();
        $response->assertSee('Laporan Operasional Penggunaan Ruangan');
        $response->assertSee('Private Space');
        $response->assertSee('Shared Spot');
        $response->assertSee('owner\/laporan-operasional\/export\/pdf', false);
        $response->assertSee('owner\/laporan-operasional\/export\/excel', false);

        // Non-owner roles are forbidden
        foreach ([$this->admin, $this->customer] as $nonOwner) {
            $this->actingAs($nonOwner)->get(route('owner.operational'))->assertForbidden();
            $this->actingAs($nonOwner)->get(route('owner.operational.export.pdf'))->assertForbidden();
            $this->actingAs($nonOwner)->get(route('owner.operational.export.excel'))->assertForbidden();
        }
    }

    public function test_owner_can_export_operational_report_to_pdf_with_filters_and_audit(): void
    {
        $this->seedOperationalTransactions();

        $response = $this->actingAs($this->owner)->get(route('owner.operational.export.pdf', [
            'search' => 'Private Space',
            'date_start' => '2026-12-01',
            'date_end' => '2026-12-15',
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('attachment;', $disposition);
        $this->assertStringContainsString('laporan-operasional-owner-', $disposition);
        $this->assertStringEndsWith('.pdf"', $disposition);

        $binary = (string) $response->getContent();
        $this->assertStringStartsWith('%PDF-', $binary);
        $this->assertGreaterThan(1500, strlen($binary));

        $audit = LogAudit::query()
            ->where('aksi', 'ekspor_laporan_operasional_pdf')
            ->where('modul', 'laporan_operasional')
            ->latest('id_log_audit')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame('pdf', $audit->nilai_baru['format'] ?? null);
        $this->assertSame('Private Space', $audit->nilai_baru['search'] ?? null);
        $this->assertSame(1, (int) ($audit->nilai_baru['jumlah_ruangan'] ?? 0));
        // Private Space has 3 valid bookings in Dec 1-15 (selesai, checkin, no_show); excludes dibatalkan & Nov booking
        $this->assertSame(3, (int) ($audit->nilai_baru['total_booking'] ?? 0));
    }

    public function test_owner_can_export_operational_report_to_excel_xlsx_with_valid_xml_and_accurate_counts(): void
    {
        $this->seedOperationalTransactions();

        $response = $this->actingAs($this->owner)->get(route('owner.operational.export.excel', [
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
        $this->assertStringContainsString('laporan-operasional-owner-', $disposition);
        $this->assertStringEndsWith('.xlsx"', $disposition);

        $binary = (string) $response->getContent();
        $this->assertStringStartsWith("PK\x03\x04", $binary);

        $entries = $this->extractZipEntries($binary);
        $this->assertArrayHasKey('[Content_Types].xml', $entries);
        $this->assertArrayHasKey('_rels/.rels', $entries);
        $this->assertArrayHasKey('xl/workbook.xml', $entries);
        $this->assertArrayHasKey('xl/_rels/workbook.xml.rels', $entries);
        $this->assertArrayHasKey('xl/styles.xml', $entries);
        $this->assertArrayHasKey('xl/worksheets/sheet1.xml', $entries);

        // Validate all XML files parse cleanly
        foreach ($entries as $name => $xml) {
            $parsed = simplexml_load_string($xml);
            $this->assertInstanceOf(SimpleXMLElement::class, $parsed, "XML tidak valid pada {$name}");
        }

        $sheetXml = $entries['xl/worksheets/sheet1.xml'];
        $this->assertStringContainsString('LAPORAN OPERASIONAL PENGGUNAAN RUANGAN', $sheetXml);
        $this->assertStringContainsString('Private Space', $sheetXml);
        $this->assertStringContainsString('Shared Spot', $sheetXml);
        $this->assertStringContainsString('SUM(D13:D15)', $sheetXml);
        $this->assertStringContainsString('IF(C5&gt;0,C6/C5,0)', $sheetXml);

        // Dec 1-15 totals:
        // Private Space: 3 bookings (1 selesai -> checkin+checkout, 1 checkin -> checkin, 1 no_show -> no_show)
        // Shared Spot: 1 booking (1 terkonfirmasi -> booking only)
        // Chill Corner: 0 bookings
        // Total: booking=4, checkin=2, checkout=1, no_show=1
        $this->assertStringContainsString('<c r="C5" s="7"><v>4</v></c>', $sheetXml);
        $this->assertStringContainsString('<c r="C6" s="7"><v>2</v></c>', $sheetXml);
        $this->assertStringContainsString('<c r="C7" s="7"><v>1</v></c>', $sheetXml);
        $this->assertStringContainsString('<c r="C8" s="7"><v>1</v></c>', $sheetXml);

        $audit = LogAudit::query()
            ->where('aksi', 'ekspor_laporan_operasional_excel')
            ->where('modul', 'laporan_operasional')
            ->latest('id_log_audit')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame('xlsx', $audit->nilai_baru['format'] ?? null);
        $this->assertSame(4, (int) ($audit->nilai_baru['total_booking'] ?? 0));
    }

    public function test_excel_export_neutralizes_formula_injection_and_handles_empty_results(): void
    {
        Ruangan::query()->create([
            'nama_ruangan' => ' =CMD("calc")',
            'slug' => 'cmd-calc-room',
            'deskripsi' => 'Uji sanitasi formula',
            'jenis_ruangan' => 'private',
            'kapasitas' => 2,
            'harga_ruangan' => 50000,
            'status_persetujuan' => 'disetujui',
            'id_pengaju' => $this->admin->id_pengguna,
            'status_aktif' => true,
            'versi' => 1,
        ]);

        $excelResp = $this->actingAs($this->owner)->get(route('owner.operational.export.excel', [
            'search' => 'CMD',
        ]));
        $excelResp->assertOk();
        $entries = $this->extractZipEntries((string) $excelResp->getContent());
        $sheetXml = $entries['xl/worksheets/sheet1.xml'];
        $this->assertStringContainsString('&apos; =CMD(&quot;calc&quot;)', $sheetXml);

        // Empty search result succeeds cleanly for both PDF & Excel
        $emptyPdf = $this->actingAs($this->owner)->get(route('owner.operational.export.pdf', [
            'search' => 'RuanganTidakAdaSamaSekali999',
        ]));
        $emptyPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $emptyPdf->getContent());

        $emptyExcel = $this->actingAs($this->owner)->get(route('owner.operational.export.excel', [
            'search' => 'RuanganTidakAdaSamaSekali999',
        ]));
        $emptyExcel->assertOk();
        $emptyEntries = $this->extractZipEntries((string) $emptyExcel->getContent());
        $this->assertStringContainsString(
            'Tidak ada data ruangan operasional yang cocok dengan filter yang dipilih.',
            $emptyEntries['xl/worksheets/sheet1.xml']
        );
    }

    public function test_invalid_or_non_scalar_export_filters_return_422_instead_of_500(): void
    {
        $this->actingAs($this->owner)
            ->getJson(route('owner.operational.export.pdf', [
                'date_start' => '2026-12-20',
                'date_end' => '2026-12-10',
            ]))
            ->assertStatus(422);

        $this->actingAs($this->owner)
            ->getJson(route('owner.operational.export.excel', [
                'date_start' => 'invalid-date',
            ]))
            ->assertStatus(422);

        $this->actingAs($this->owner)
            ->getJson(route('owner.operational.export.excel').'?search[]=bad')
            ->assertStatus(422);
    }

    private function seedOperationalTransactions(): void
    {
        $kasir = Pengguna::query()->where('email', 'kasir@pangrangoweb.id')->firstOrFail();

        // 1. Private Space — selesai (with check-in & check-out) on 2026-12-05
        $trxSelesai = $this->createRoomTransaction($this->privateSpace, 'OP-001', 'selesai', '2026-12-05 10:00:00');
        CheckInOut::query()->create([
            'id_transaksi' => $trxSelesai->id_transaksi,
            'waktu_check_in' => Carbon::parse('2026-12-05 10:05:00', 'Asia/Jakarta'),
            'waktu_check_out' => Carbon::parse('2026-12-05 12:00:00', 'Asia/Jakarta'),
            'id_kasir_check_in' => $kasir->id_pengguna,
            'id_kasir_check_out' => $kasir->id_pengguna,
        ]);

        // 2. Private Space — checkin on 2026-12-08
        $trxCheckin = $this->createRoomTransaction($this->privateSpace, 'OP-002', 'checkin', '2026-12-08 13:00:00');
        CheckInOut::query()->create([
            'id_transaksi' => $trxCheckin->id_transaksi,
            'waktu_check_in' => Carbon::parse('2026-12-08 13:03:00', 'Asia/Jakarta'),
            'waktu_check_out' => null,
            'id_kasir_check_in' => $kasir->id_pengguna,
            'id_kasir_check_out' => null,
        ]);

        // 3. Private Space — no_show on 2026-12-10
        $this->createRoomTransaction($this->privateSpace, 'OP-003', 'no_show', '2026-12-10 09:00:00');

        // 4. Private Space — dibatalkan on 2026-12-10 (MUST BE EXCLUDED)
        $this->createRoomTransaction($this->privateSpace, 'OP-004', 'dibatalkan', '2026-12-10 14:00:00');

        // 5. Private Space — selesai on 2026-11-20 (OUTSIDE Dec 1-15 filter)
        $this->createRoomTransaction($this->privateSpace, 'OP-005', 'selesai', '2026-11-20 10:00:00');

        // 6. Shared Spot — terkonfirmasi on 2026-12-12 (booking only, not yet checked in)
        $this->createRoomTransaction($this->sharedSpot, 'OP-006', 'terkonfirmasi', '2026-12-12 15:00:00');

        // 7. Menu-only order (subtotal_ruangan = 0, tipe_pesanan = 'menu') on 2026-12-12 (MUST BE EXCLUDED)
        $menuTime = Carbon::parse('2026-12-12 16:00:00', 'Asia/Jakarta');
        Transaksi::query()->create([
            'kode_transaksi' => 'MNU-OP-999',
            'nomor_invoice' => 'INV-OP-999',
            'id_pelanggan' => $this->customer->id_pengguna,
            'id_ruangan' => $this->sharedSpot->id_ruangan,
            'sumber_transaksi' => 'online',
            'nama_tamu' => $this->customer->nama,
            'waktu_mulai' => $menuTime,
            'waktu_selesai' => $menuTime->copy()->addHour(),
            'jumlah_orang' => 1,
            'subtotal_ruangan' => 0,
            'subtotal_menu' => 35000,
            'total_bayar' => 35000,
            'snapshot_harga' => ['tipe_pesanan' => 'menu'],
            'status_transaksi' => 'selesai',
        ]);
    }

    private function createRoomTransaction(Ruangan $room, string $code, string $status, string $startWib): Transaksi
    {
        $start = Carbon::parse($startWib, 'Asia/Jakarta');

        return Transaksi::query()->create([
            'kode_transaksi' => $code,
            'nomor_invoice' => 'INV-'.$code,
            'id_pelanggan' => $this->customer->id_pengguna,
            'id_ruangan' => $room->id_ruangan,
            'sumber_transaksi' => 'online',
            'nama_tamu' => $this->customer->nama,
            'waktu_mulai' => $start,
            'waktu_selesai' => $start->copy()->addHours(2),
            'jumlah_orang' => 2,
            'subtotal_ruangan' => $room->harga_ruangan * 2,
            'subtotal_menu' => 0,
            'total_bayar' => $room->harga_ruangan * 2,
            'snapshot_harga' => ['source' => 'test'],
            'status_transaksi' => $status,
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
