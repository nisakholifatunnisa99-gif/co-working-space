<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

class OwnerFinancialReportExportService
{
    /**
     * Menghasilkan file PDF biner dari data laporan keuangan Owner (Transaksi & Refund).
     *
     * @param  array<string, mixed>  $reportData
     */
    public function buildPdfBinary(array $reportData): string
    {
        $html = view('owner.financial-pdf', $reportData)->render();

        $options = new Options;
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $width = $canvas->get_width();
        $height = $canvas->get_height();
        $canvas->page_text($width - 115, $height - 20, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, 7.5, [0.42, 0.45, 0.50]);

        return $dompdf->output();
    }

    /**
     * Menghasilkan file Excel OpenXML (.xlsx) biner tanpa bergantung pada ekstensi ext-zip.
     *
     * @param  array<string, mixed>  $reportData
     */
    public function buildExcelBinary(array $reportData): string
    {
        $sheetXml = $this->buildWorksheetXml($reportData);

        $files = [
            '[Content_Types].xml' => $this->contentTypesXml(),
            '_rels/.rels' => $this->rootRelsXml(),
            'xl/workbook.xml' => $this->workbookXml(),
            'xl/_rels/workbook.xml.rels' => $this->workbookRelsXml(),
            'xl/styles.xml' => $this->stylesXml(),
            'xl/worksheets/sheet1.xml' => $sheetXml,
        ];

        return $this->createZipBinary($files);
    }

    /**
     * @param  array<string, mixed>  $reportData
     */
    private function buildWorksheetXml(array $reportData): string
    {
        $periodLabel = (string) ($reportData['periodLabel'] ?? 'Laporan Keuangan Owner');
        $exportedAt = (string) ($reportData['exportedAt'] ?? now()->format('d M Y, H:i').' WIB');
        $exportedBy = (string) ($reportData['exportedBy'] ?? 'Owner');
        $filterSummary = (string) ($reportData['filterSummary'] ?? 'Semua Data');
        $summary = (array) ($reportData['summary'] ?? []);
        $transactions = (array) ($reportData['transactions'] ?? []);
        $refunds = (array) ($reportData['refunds'] ?? []);

        $totalIncome = (int) ($summary['total_income'] ?? 0);
        $approvedRefundTotal = (int) ($summary['approved_refund_total'] ?? 0);
        $allRefundTotal = (int) ($summary['all_refund_total'] ?? 0);
        $netIncome = (int) ($summary['net_income'] ?? ($totalIncome - $approvedRefundTotal));
        $txCount = count($transactions);
        $refundCount = count($refunds);
        $pendingRefundCount = (int) ($summary['pending_refund_count'] ?? 0);

        $rows = [];
        $merges = [];

        // Row 1: Judul
        $rows[] = '<row r="1" ht="28" customHeight="1">'
            .$this->stringCell('A1', 'LAPORAN KEUANGAN OWNER — PANGRANGO SPACE', 1)
            .'</row>';
        $merges[] = 'A1:G1';

        // Row 2: Metadata
        $rows[] = '<row r="2" ht="20" customHeight="1">'
            .$this->stringCell('A2', "{$periodLabel} | Filter: {$filterSummary} | Dicetak: {$exportedBy} ({$exportedAt})", 2)
            .'</row>';
        $merges[] = 'A2:G2';

        // Row 4: Section Rekap Keuangan (rata penuh A4:G4 agar sejajar dengan tabel rincian)
        $rows[] = '<row r="4" ht="22" customHeight="1">'
            .$this->stringCell('A4', 'REKAP KEUANGAN', 3)
            .$this->emptyStyledCell('B4', 3)
            .$this->emptyStyledCell('C4', 3)
            .$this->emptyStyledCell('D4', 3)
            .$this->emptyStyledCell('E4', 3)
            .$this->emptyStyledCell('F4', 3)
            .$this->emptyStyledCell('G4', 3)
            .'</row>';
        $merges[] = 'A4:G4';

        $rows[] = '<row r="5" ht="21" customHeight="1">'
            .$this->stringCell('A5', 'Total Pemasukan Kotor ('.$txCount.' Transaksi)', 11)
            .$this->emptyStyledCell('B5', 11)
            .$this->numberCell('C5', $totalIncome, 7)
            .$this->stringCell('D5', $txCount.' transaksi pembayaran lunas / terverifikasi', 5)
            .$this->emptyStyledCell('E5', 5)
            .$this->emptyStyledCell('F5', 5)
            .$this->emptyStyledCell('G5', 5)
            .'</row>';
        $merges[] = 'A5:B5';
        $merges[] = 'D5:G5';

        $rows[] = '<row r="6" ht="21" customHeight="1">'
            .$this->stringCell('A6', 'Total Refund Disetujui / Cair', 11)
            .$this->emptyStyledCell('B6', 11)
            .$this->numberCell('C6', $approvedRefundTotal, 14)
            .$this->stringCell('D6', $pendingRefundCount.' pengajuan refund masih menunggu keputusan', 5)
            .$this->emptyStyledCell('E6', 5)
            .$this->emptyStyledCell('F6', 5)
            .$this->emptyStyledCell('G6', 5)
            .'</row>';
        $merges[] = 'A6:B6';
        $merges[] = 'D6:G6';

        $rows[] = '<row r="7" ht="22" customHeight="1">'
            .$this->stringCell('A7', 'Pendapatan Bersih (Net)', 9)
            .$this->emptyStyledCell('B7', 9)
            .$this->formulaNumberCell('C7', 'C5-C6', $netIncome, 10)
            .$this->stringCell('D7', 'Pemasukan kotor dikurangi refund disetujui / cair', 9)
            .$this->emptyStyledCell('E7', 9)
            .$this->emptyStyledCell('F7', 9)
            .$this->emptyStyledCell('G7', 9)
            .'</row>';
        $merges[] = 'A7:B7';
        $merges[] = 'D7:G7';

        $rows[] = '<row r="8" ht="21" customHeight="1">'
            .$this->stringCell('A8', 'Total Pengajuan Refund ('.$refundCount.' Data)', 11)
            .$this->emptyStyledCell('B8', 11)
            .$this->numberCell('C8', $allRefundTotal, 7)
            .$this->stringCell('D8', 'Akumulasi nominal seluruh pengajuan refund (semua status)', 5)
            .$this->emptyStyledCell('E8', 5)
            .$this->emptyStyledCell('F8', 5)
            .$this->emptyStyledCell('G8', 5)
            .'</row>';
        $merges[] = 'A8:B8';
        $merges[] = 'D8:G8';

        // Section 2: Rincian Transaksi Pembayaran
        $currentRow = 10;
        $rows[] = '<row r="'.$currentRow.'" ht="22" customHeight="1">'
            .$this->stringCell('A'.$currentRow, 'RINCIAN TRANSAKSI PEMBAYARAN ('.$txCount.' TRANSAKSI)', 3)
            .$this->emptyStyledCell('B'.$currentRow, 3)
            .$this->emptyStyledCell('C'.$currentRow, 3)
            .$this->emptyStyledCell('D'.$currentRow, 3)
            .$this->emptyStyledCell('E'.$currentRow, 3)
            .$this->emptyStyledCell('F'.$currentRow, 3)
            .$this->emptyStyledCell('G'.$currentRow, 3)
            .'</row>';
        $merges[] = "A{$currentRow}:G{$currentRow}";
        $currentRow++;

        $txHeaders = [
            'A' => 'No',
            'B' => 'Kode Transaksi',
            'C' => 'Nama Ruangan / Pesanan',
            'D' => 'Pembeli',
            'E' => 'Metode Bayar',
            'F' => 'Waktu Bayar',
            'G' => 'Nominal',
        ];
        $headerCells = '';
        foreach ($txHeaders as $col => $title) {
            $headerCells .= $this->stringCell($col.$currentRow, $title, 4);
        }
        $rows[] = '<row r="'.$currentRow.'" ht="25" customHeight="1">'.$headerCells.'</row>';
        $currentRow++;

        $firstTxRow = $currentRow;
        if ($txCount === 0) {
            $rows[] = '<row r="'.$currentRow.'" ht="24" customHeight="1">'
                .$this->stringCell('A'.$currentRow, 'Tidak ada transaksi pembayaran yang cocok dengan filter yang dipilih.', 12)
                .$this->emptyStyledCell('B'.$currentRow, 12)
                .$this->emptyStyledCell('C'.$currentRow, 12)
                .$this->emptyStyledCell('D'.$currentRow, 12)
                .$this->emptyStyledCell('E'.$currentRow, 12)
                .$this->emptyStyledCell('F'.$currentRow, 12)
                .$this->emptyStyledCell('G'.$currentRow, 12)
                .'</row>';
            $merges[] = "A{$currentRow}:G{$currentRow}";
            $currentRow++;
        } else {
            foreach ($transactions as $index => $row) {
                $isStriped = ($index % 2) === 1;
                $textStyle = $isStriped ? 6 : 5;
                $centerStyle = $isStriped ? 13 : 12;
                $currStyle = $isStriped ? 8 : 7;

                $roomText = (string) ($row['room'] ?? '-');
                $buyerText = (string) ($row['buyer'] ?? '-');
                $methodText = (string) ($row['method'] ?? '-');
                $rowHeight = $this->estimateRowHeight([
                    [$roomText, 40],
                    [$buyerText, 22],
                    [$methodText, 18],
                ]);

                $rows[] = '<row r="'.$currentRow.'" ht="'.$rowHeight.'" customHeight="1">'
                    .$this->numberCell('A'.$currentRow, $index + 1, $centerStyle)
                    .$this->stringCell('B'.$currentRow, (string) ($row['code'] ?? '-'), $textStyle)
                    .$this->stringCell('C'.$currentRow, $roomText, $textStyle)
                    .$this->stringCell('D'.$currentRow, $buyerText, $textStyle)
                    .$this->stringCell('E'.$currentRow, $methodText, $textStyle)
                    .$this->stringCell('F'.$currentRow, (string) ($row['paid_at'] ?? '-'), $centerStyle)
                    .$this->numberCell('G'.$currentRow, (int) ($row['amount'] ?? 0), $currStyle)
                    .'</row>';
                $currentRow++;
            }

            $lastTxRow = $currentRow - 1;
            $rows[] = '<row r="'.$currentRow.'" ht="24" customHeight="1">'
                .$this->stringCell('A'.$currentRow, 'TOTAL TRANSAKSI PEMBAYARAN ('.$txCount.' Transaksi)', 9)
                .$this->emptyStyledCell('B'.$currentRow, 9)
                .$this->emptyStyledCell('C'.$currentRow, 9)
                .$this->emptyStyledCell('D'.$currentRow, 9)
                .$this->emptyStyledCell('E'.$currentRow, 9)
                .$this->emptyStyledCell('F'.$currentRow, 9)
                .$this->formulaNumberCell('G'.$currentRow, "SUM(G{$firstTxRow}:G{$lastTxRow})", $totalIncome, 10)
                .'</row>';
            $merges[] = "A{$currentRow}:F{$currentRow}";
            $currentRow++;
        }

        // Blank separator row before Refund section
        $currentRow++;

        // Section 3: Rincian Refund
        $rows[] = '<row r="'.$currentRow.'" ht="22" customHeight="1">'
            .$this->stringCell('A'.$currentRow, 'RINCIAN REFUND ('.$refundCount.' PENGAJUAN)', 3)
            .$this->emptyStyledCell('B'.$currentRow, 3)
            .$this->emptyStyledCell('C'.$currentRow, 3)
            .$this->emptyStyledCell('D'.$currentRow, 3)
            .$this->emptyStyledCell('E'.$currentRow, 3)
            .$this->emptyStyledCell('F'.$currentRow, 3)
            .$this->emptyStyledCell('G'.$currentRow, 3)
            .'</row>';
        $merges[] = "A{$currentRow}:G{$currentRow}";
        $currentRow++;

        $refundHeaders = [
            'A' => 'No',
            'B' => 'Kode Refund / Transaksi',
            'C' => 'Nama Ruangan / Pesanan',
            'D' => 'Nama Customer',
            'E' => 'Tanggal Pengajuan',
            'F' => 'Status Refund',
            'G' => 'Nominal Refund',
        ];
        $refundHeaderCells = '';
        foreach ($refundHeaders as $col => $title) {
            $refundHeaderCells .= $this->stringCell($col.$currentRow, $title, 4);
        }
        $rows[] = '<row r="'.$currentRow.'" ht="25" customHeight="1">'.$refundHeaderCells.'</row>';
        $currentRow++;

        $firstRefundRow = $currentRow;
        if ($refundCount === 0) {
            $rows[] = '<row r="'.$currentRow.'" ht="24" customHeight="1">'
                .$this->stringCell('A'.$currentRow, 'Tidak ada data refund yang cocok dengan filter yang dipilih.', 12)
                .$this->emptyStyledCell('B'.$currentRow, 12)
                .$this->emptyStyledCell('C'.$currentRow, 12)
                .$this->emptyStyledCell('D'.$currentRow, 12)
                .$this->emptyStyledCell('E'.$currentRow, 12)
                .$this->emptyStyledCell('F'.$currentRow, 12)
                .$this->emptyStyledCell('G'.$currentRow, 12)
                .'</row>';
            $merges[] = "A{$currentRow}:G{$currentRow}";
        } else {
            foreach ($refunds as $index => $row) {
                $isStriped = ($index % 2) === 1;
                $textStyle = $isStriped ? 6 : 5;
                $centerStyle = $isStriped ? 13 : 12;
                $refundCurrStyle = $isStriped ? 18 : 14;

                $statusKey = (string) ($row['status_key'] ?? '');
                $statusStyle = match ($statusKey) {
                    'disetujui', 'berhasil' => 15,
                    'ditolak', 'gagal' => 17,
                    default => 16,
                };

                $refundCode = trim((string) ($row['refund_code'] ?? ''));
                $txCode = trim((string) ($row['code'] ?? ''));
                $combinedCode = ($refundCode !== '' && $txCode !== '')
                    ? "{$refundCode} ({$txCode})"
                    : ($refundCode !== '' ? $refundCode : ($txCode !== '' ? $txCode : '-'));

                $roomText = (string) ($row['room'] ?? '-');
                $customerText = (string) ($row['customer'] ?? '-');
                $rowHeight = $this->estimateRowHeight([
                    [$combinedCode, 24],
                    [$roomText, 40],
                    [$customerText, 22],
                ]);

                $rows[] = '<row r="'.$currentRow.'" ht="'.$rowHeight.'" customHeight="1">'
                    .$this->numberCell('A'.$currentRow, $index + 1, $centerStyle)
                    .$this->stringCell('B'.$currentRow, $combinedCode, $textStyle)
                    .$this->stringCell('C'.$currentRow, $roomText, $textStyle)
                    .$this->stringCell('D'.$currentRow, $customerText, $textStyle)
                    .$this->stringCell('E'.$currentRow, (string) ($row['date_label'] ?? '-'), $centerStyle)
                    .$this->stringCell('F'.$currentRow, (string) ($row['status'] ?? '-'), $statusStyle)
                    .$this->numberCell('G'.$currentRow, (int) ($row['amount'] ?? 0), $refundCurrStyle)
                    .'</row>';
                $currentRow++;
            }

            $lastRefundRow = $currentRow - 1;
            $rows[] = '<row r="'.$currentRow.'" ht="24" customHeight="1">'
                .$this->stringCell('A'.$currentRow, 'TOTAL NOMINAL PENGAJUAN REFUND ('.$refundCount.' Data)', 9)
                .$this->emptyStyledCell('B'.$currentRow, 9)
                .$this->emptyStyledCell('C'.$currentRow, 9)
                .$this->emptyStyledCell('D'.$currentRow, 9)
                .$this->emptyStyledCell('E'.$currentRow, 9)
                .$this->emptyStyledCell('F'.$currentRow, 9)
                .$this->formulaNumberCell('G'.$currentRow, "SUM(G{$firstRefundRow}:G{$lastRefundRow})", $allRefundTotal, 10)
                .'</row>';
            $merges[] = "A{$currentRow}:F{$currentRow}";
        }

        $mergeXml = '';
        if ($merges !== []) {
            $mergeTags = array_map(
                static fn (string $ref): string => '<mergeCell ref="'.$ref.'"/>',
                $merges
            );
            $mergeXml = '<mergeCells count="'.count($merges).'">'.implode('', $mergeTags).'</mergeCells>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            .'<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            .'<cols>'
            .'<col min="1" max="1" width="6" customWidth="1"/>'
            .'<col min="2" max="2" width="26" customWidth="1"/>'
            .'<col min="3" max="3" width="44" customWidth="1"/>'
            .'<col min="4" max="4" width="24" customWidth="1"/>'
            .'<col min="5" max="5" width="20" customWidth="1"/>'
            .'<col min="6" max="6" width="23" customWidth="1"/>'
            .'<col min="7" max="7" width="20" customWidth="1"/>'
            .'</cols>'
            .'<sheetData>'.implode('', $rows).'</sheetData>'
            .$mergeXml
            .'<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.2" footer="0.2"/>'
            .'<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            .'</worksheet>';
    }

    /**
     * @param  list<array{0: string, 1: int}>  $cells
     */
    private function estimateRowHeight(array $cells): int
    {
        $maxLines = 1;
        foreach ($cells as [$text, $charsPerLine]) {
            $len = mb_strlen(trim($text));
            if ($len > 0 && $charsPerLine > 0) {
                $lines = (int) ceil($len / $charsPerLine);
                if ($lines > $maxLines) {
                    $maxLines = $lines;
                }
            }
        }

        return max(22, min(90, ($maxLines * 15) + 8));
    }

    private function stringCell(string $ref, string $value, int $styleIndex): string
    {
        $sanitized = $this->sanitizeSpreadsheetText($value);
        $escaped = htmlspecialchars($sanitized, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<c r="'.$ref.'" t="inlineStr" s="'.$styleIndex.'"><is><t xml:space="preserve">'.$escaped.'</t></is></c>';
    }

    private function emptyStyledCell(string $ref, int $styleIndex): string
    {
        return '<c r="'.$ref.'" s="'.$styleIndex.'"/>';
    }

    private function numberCell(string $ref, int|float $value, int $styleIndex): string
    {
        return '<c r="'.$ref.'" s="'.$styleIndex.'"><v>'.$value.'</v></c>';
    }

    private function formulaNumberCell(string $ref, string $formula, int|float $cachedValue, int $styleIndex): string
    {
        $escapedFormula = htmlspecialchars($formula, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<c r="'.$ref.'" s="'.$styleIndex.'"><f>'.$escapedFormula.'</f><v>'.$cachedValue.'</v></c>';
    }

    /**
     * Cegah Excel Formula Injection (DDE) dan hapus karakter kontrol XML yang tidak valid.
     */
    private function sanitizeSpreadsheetText(string $value): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? '';
        if ($clean === '' || $clean === '-') {
            return $clean;
        }

        $trimmedLeft = ltrim($clean, " \t\r\n");
        $firstChar = $clean[0];
        $firstNonSpace = $trimmedLeft !== '' ? $trimmedLeft[0] : '';

        if (
            in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)
            || in_array($firstNonSpace, ['=', '+', '-', '@'], true)
        ) {
            return "'".$clean;
        }

        return $clean;
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'
            .'<sheet name="Laporan Keuangan Owner" sheetId="1" r:id="rId1"/>'
            .'</sheets>'
            .'</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1">'
            .'<numFmt numFmtId="164" formatCode="&quot;Rp &quot;#,##0;&quot;-Rp &quot;#,##0;&quot;Rp &quot;0"/>'
            .'</numFmts>'
            .'<fonts count="9">'
            .'<font><sz val="10"/><color rgb="FF1F2937"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><color rgb="FF1B3800"/><name val="Calibri"/></font>'
            .'<font><sz val="10"/><color rgb="FF555555"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FF1B3800"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FFDC2626"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="9"/><color rgb="FF1B3800"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="9"/><color rgb="FFC2410C"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="9"/><color rgb="FFB91C1C"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="8">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF1B3800"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFD7F59E"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF4F6EE"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFE9F9D2"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFFEDD5"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border>'
            .'<left style="thin"><color rgb="FFD1D5DB"/></left>'
            .'<right style="thin"><color rgb="FFD1D5DB"/></right>'
            .'<top style="thin"><color rgb="FFD1D5DB"/></top>'
            .'<bottom style="thin"><color rgb="FFD1D5DB"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="19">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="4" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="164" fontId="3" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="164" fontId="5" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="6" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="7" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="8" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="5" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'</cellXfs>'
            .'</styleSheet>';
    }

    /**
     * Membuat arsip PKZIP (DEFLATE) valid langsung di memori menggunakan zlib.
     *
     * @param  array<string, string>  $files
     */
    private function createZipBinary(array $files): string
    {
        $localData = '';
        $centralDir = '';
        $offset = 0;
        $count = 0;

        $now = getdate();
        $dosTime = (($now['hours'] << 11) | ($now['minutes'] << 5) | ($now['seconds'] >> 1)) & 0xFFFF;
        $dosDate = ((max(1980, $now['year']) - 1980) << 9) | ($now['mon'] << 5) | $now['mday'];

        foreach ($files as $filename => $content) {
            $name = str_replace('\\', '/', $filename);
            $nameLen = strlen($name);
            $uncompressedSize = strlen($content);
            $crc = crc32($content) & 0xFFFFFFFF;
            $compressed = gzdeflate($content, 6);
            $compressedSize = strlen($compressed);

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50,
                20,
                0,
                8,
                $dosTime,
                $dosDate,
                $crc,
                $compressedSize,
                $uncompressedSize,
                $nameLen,
                0
            );
            $localData .= $localHeader.$name.$compressed;

            $centralDir .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0,
                8,
                $dosTime,
                $dosDate,
                $crc,
                $compressedSize,
                $uncompressedSize,
                $nameLen,
                0,
                0,
                0,
                0,
                0,
                $offset
            ).$name;

            $offset += strlen($localHeader) + $nameLen + $compressedSize;
            $count++;
        }

        $eocd = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            $count,
            $count,
            strlen($centralDir),
            $offset,
            0
        );

        return $localData.$centralDir.$eocd;
    }
}
