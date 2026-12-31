<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

class FinanceReportExportService
{
    /**
     * Menghasilkan file PDF biner dari data laporan keuangan Finance.
     *
     * @param  array<string, mixed>  $reportData
     */
    public function buildPdfBinary(array $reportData): string
    {
        return $this->renderLandscapePdf('finance.reports-pdf', $reportData);
    }

    /**
     * Menghasilkan file PDF biner dari data riwayat transaksi Finance.
     *
     * @param  array<string, mixed>  $reportData
     */
    public function buildTransactionsPdfBinary(array $reportData): string
    {
        return $this->renderLandscapePdf('finance.transactions-pdf', $reportData);
    }

    /**
     * Menghasilkan file Excel OpenXML (.xlsx) biner untuk laporan keuangan Finance.
     *
     * @param  array<string, mixed>  $reportData
     */
    public function buildExcelBinary(array $reportData): string
    {
        $sheetXml = $this->buildWorksheetXml($reportData);

        $files = [
            '[Content_Types].xml' => $this->contentTypesXml(),
            '_rels/.rels' => $this->rootRelsXml(),
            'xl/workbook.xml' => $this->workbookXml('Laporan Keuangan'),
            'xl/_rels/workbook.xml.rels' => $this->workbookRelsXml(),
            'xl/styles.xml' => $this->stylesXml(),
            'xl/worksheets/sheet1.xml' => $sheetXml,
        ];

        return $this->createZipBinary($files);
    }

    /**
     * Menghasilkan file Excel OpenXML (.xlsx) biner untuk riwayat transaksi Finance.
     *
     * @param  array<string, mixed>  $reportData
     */
    public function buildTransactionsExcelBinary(array $reportData): string
    {
        $sheetXml = $this->buildTransactionsWorksheetXml($reportData);

        $files = [
            '[Content_Types].xml' => $this->contentTypesXml(),
            '_rels/.rels' => $this->rootRelsXml(),
            'xl/workbook.xml' => $this->workbookXml('Riwayat Transaksi'),
            'xl/_rels/workbook.xml.rels' => $this->workbookRelsXml(),
            'xl/styles.xml' => $this->stylesXml(),
            'xl/worksheets/sheet1.xml' => $sheetXml,
        ];

        return $this->createZipBinary($files);
    }

    /**
     * @param  array<string, mixed>  $viewData
     */
    private function renderLandscapePdf(string $viewName, array $viewData): string
    {
        $html = view($viewName, $viewData)->render();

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
     * @param  array<string, mixed>  $reportData
     */
    private function buildWorksheetXml(array $reportData): string
    {
        $periodLabel = (string) ($reportData['periodLabel'] ?? 'Laporan Keuangan');
        $exportedAt = (string) ($reportData['exportedAt'] ?? now()->format('d M Y, H:i').' WIB');
        $filterSummary = (string) ($reportData['filterSummary'] ?? 'Semua Data');
        $summary = (array) ($reportData['incomeSummary'] ?? []);
        $incomes = (array) ($reportData['incomes'] ?? []);

        $booking = (int) ($summary['booking'] ?? 0);
        $foodOnline = (int) ($summary['food_online'] ?? 0);
        $foodOffline = (int) ($summary['food_offline'] ?? 0);
        $total = (int) ($summary['total'] ?? 0);

        $rows = [];
        $merges = [];

        // Row 1: Judul
        $rows[] = '<row r="1" ht="28" customHeight="1">'
            .$this->stringCell('A1', 'LAPORAN KEUANGAN FINANCE — PANGRANGO SPACE', 1)
            .'</row>';
        $merges[] = 'A1:G1';

        // Row 2: Metadata periode & filter
        $rows[] = '<row r="2" ht="20" customHeight="1">'
            .$this->stringCell('A2', "{$periodLabel} | Filter: {$filterSummary} | Diekspor: {$exportedAt}", 2)
            .'</row>';
        $merges[] = 'A2:G2';

        // Row 4: Section Rekap Pemasukan
        $rows[] = '<row r="4" ht="22" customHeight="1">'
            .$this->stringCell('A4', 'REKAP PEMASUKAN', 3)
            .$this->emptyStyledCell('B4', 3)
            .$this->emptyStyledCell('C4', 3)
            .$this->emptyStyledCell('D4', 3)
            .$this->emptyStyledCell('E4', 3)
            .$this->emptyStyledCell('F4', 3)
            .$this->emptyStyledCell('G4', 3)
            .'</row>';
        $merges[] = 'A4:G4';

        $summaryItems = [
            [5, 'Booking Ruangan', $booking, 'Pendapatan dari reservasi ruang kerja & kursi', 11, 7],
            [6, 'Pesanan Makanan Online', $foodOnline, 'Pesanan F&B melalui aplikasi / dashboard pelanggan', 11, 7],
            [7, 'Pesanan Makanan Offline', $foodOffline, 'Pesanan F&B langsung di meja kasir (POS / walk-in)', 11, 7],
            [8, 'Total Pemasukan', $total, 'Akumulasi seluruh transaksi pemasukan terverifikasi', 9, 10],
        ];

        foreach ($summaryItems as [$rowNum, $label, $val, $note, $labelStyle, $valStyle]) {
            $noteStyle = $rowNum === 8 ? 9 : 5;
            $rows[] = '<row r="'.$rowNum.'" ht="21" customHeight="1">'
                .$this->stringCell('A'.$rowNum, $label, $labelStyle)
                .$this->emptyStyledCell('B'.$rowNum, $labelStyle)
                .$this->numberCell('C'.$rowNum, $val, $valStyle)
                .$this->stringCell('D'.$rowNum, $note, $noteStyle)
                .$this->emptyStyledCell('E'.$rowNum, $noteStyle)
                .$this->emptyStyledCell('F'.$rowNum, $noteStyle)
                .$this->emptyStyledCell('G'.$rowNum, $noteStyle)
                .'</row>';
            $merges[] = "A{$rowNum}:B{$rowNum}";
            $merges[] = "D{$rowNum}:G{$rowNum}";
        }

        // Row 10: Section Rincian Transaksi
        $rows[] = '<row r="10" ht="22" customHeight="1">'
            .$this->stringCell('A10', 'RINCIAN TRANSAKSI PEMASUKAN ('.count($incomes).' TRANSAKSI)', 3)
            .$this->emptyStyledCell('B10', 3)
            .$this->emptyStyledCell('C10', 3)
            .$this->emptyStyledCell('D10', 3)
            .$this->emptyStyledCell('E10', 3)
            .$this->emptyStyledCell('F10', 3)
            .$this->emptyStyledCell('G10', 3)
            .'</row>';
        $merges[] = 'A10:G10';

        // Row 11: Table Header
        $headers = [
            'A' => 'No',
            'B' => 'Nomor Pesanan',
            'C' => 'Nama Ruangan / Pesanan',
            'D' => 'Pembeli',
            'E' => 'Metode Bayar',
            'F' => 'Tanggal Pesanan',
            'G' => 'Nominal',
        ];
        $headerCells = '';
        foreach ($headers as $col => $title) {
            $headerCells .= $this->stringCell($col.'11', $title, 4);
        }
        $rows[] = '<row r="11" ht="25" customHeight="1">'.$headerCells.'</row>';

        $currentRow = 12;
        $firstDataRow = $currentRow;

        if (count($incomes) === 0) {
            $rows[] = '<row r="'.$currentRow.'" ht="24" customHeight="1">'
                .$this->stringCell('A'.$currentRow, 'Tidak ada transaksi pemasukan pada periode/filter yang dipilih.', 12)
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
            foreach ($incomes as $index => $row) {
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
                    .$this->stringCell('F'.$currentRow, (string) ($row['date_label'] ?? '-'), $centerStyle)
                    .$this->numberCell('G'.$currentRow, (int) ($row['amount'] ?? 0), $currStyle)
                    .'</row>';
                $currentRow++;
            }

            $lastDataRow = $currentRow - 1;
            $rows[] = '<row r="'.$currentRow.'" ht="24" customHeight="1">'
                .$this->stringCell('A'.$currentRow, 'TOTAL PEMASUKAN ('.count($incomes).' Transaksi)', 9)
                .$this->emptyStyledCell('B'.$currentRow, 9)
                .$this->emptyStyledCell('C'.$currentRow, 9)
                .$this->emptyStyledCell('D'.$currentRow, 9)
                .$this->emptyStyledCell('E'.$currentRow, 9)
                .$this->emptyStyledCell('F'.$currentRow, 9)
                .$this->formulaNumberCell('G'.$currentRow, "SUM(G{$firstDataRow}:G{$lastDataRow})", $total, 10)
                .'</row>';
            $merges[] = "A{$currentRow}:F{$currentRow}";
        }

        return $this->wrapWorksheetXml(
            cols: [
                [1, 6],
                [2, 24],
                [3, 44],
                [4, 24],
                [5, 20],
                [6, 18],
                [7, 20],
            ],
            rows: $rows,
            merges: $merges
        );
    }

    /**
     * @param  array<string, mixed>  $reportData
     */
    private function buildTransactionsWorksheetXml(array $reportData): string
    {
        $periodLabel = (string) ($reportData['periodLabel'] ?? 'Riwayat Transaksi Finance');
        $exportedAt = (string) ($reportData['exportedAt'] ?? now()->format('d M Y, H:i').' WIB');
        $exportedBy = (string) ($reportData['exportedBy'] ?? 'Finance');
        $filterSummary = (string) ($reportData['filterSummary'] ?? 'Semua Data');
        $summary = (array) ($reportData['summary'] ?? []);
        $transactions = (array) ($reportData['transactions'] ?? []);

        $totalCount = (int) ($summary['total_count'] ?? count($transactions));
        $paidCount = (int) ($summary['paid_count'] ?? 0);
        $paidAmount = (int) ($summary['paid_amount'] ?? 0);
        $pendingCount = (int) ($summary['pending_count'] ?? 0);
        $pendingAmount = (int) ($summary['pending_amount'] ?? 0);
        $cancelledCount = (int) ($summary['cancelled_count'] ?? 0);
        $totalAmount = (int) ($summary['total_amount'] ?? 0);

        $rows = [];
        $merges = [];

        // Row 1: Judul
        $rows[] = '<row r="1" ht="28" customHeight="1">'
            .$this->stringCell('A1', 'LAPORAN RIWAYAT TRANSAKSI FINANCE — PANGRANGO SPACE', 1)
            .'</row>';
        $merges[] = 'A1:H1';

        // Row 2: Metadata
        $rows[] = '<row r="2" ht="20" customHeight="1">'
            .$this->stringCell('A2', "{$periodLabel} | Filter: {$filterSummary} | Dicetak: {$exportedBy} ({$exportedAt})", 2)
            .'</row>';
        $merges[] = 'A2:H2';

        // Row 4: Section Ringkasan
        $rows[] = '<row r="4" ht="22" customHeight="1">'
            .$this->stringCell('A4', 'RINGKASAN RIWAYAT TRANSAKSI', 3)
            .$this->emptyStyledCell('B4', 3)
            .$this->emptyStyledCell('C4', 3)
            .$this->emptyStyledCell('D4', 3)
            .$this->emptyStyledCell('E4', 3)
            .$this->emptyStyledCell('F4', 3)
            .$this->emptyStyledCell('G4', 3)
            .$this->emptyStyledCell('H4', 3)
            .'</row>';
        $merges[] = 'A4:H4';

        $summaryRows = [
            [5, 'Total Nilai Seluruh Transaksi', $totalAmount, "{$totalCount} transaksi sesuai filter", 11, 7, 5],
            [6, 'Transaksi Terbayar / Aktif', $paidAmount, "{$paidCount} transaksi (Booked / Check-in / Disiapkan / Selesai)", 9, 10, 9],
            [7, 'Menunggu Pembayaran', $pendingAmount, "{$pendingCount} transaksi menunggu pembayaran", 11, 7, 5],
            [8, 'Batal / Kedaluwarsa / No Show', $cancelledCount, 'Jumlah transaksi tidak selesai / dibatalkan', 11, 12, 5],
        ];

        foreach ($summaryRows as [$rowNum, $label, $val, $note, $labelStyle, $valStyle, $noteStyle]) {
            $rows[] = '<row r="'.$rowNum.'" ht="21" customHeight="1">'
                .$this->stringCell('A'.$rowNum, $label, $labelStyle)
                .$this->emptyStyledCell('B'.$rowNum, $labelStyle)
                .$this->emptyStyledCell('C'.$rowNum, $labelStyle)
                .$this->numberCell('D'.$rowNum, $val, $valStyle)
                .$this->stringCell('E'.$rowNum, $note, $noteStyle)
                .$this->emptyStyledCell('F'.$rowNum, $noteStyle)
                .$this->emptyStyledCell('G'.$rowNum, $noteStyle)
                .$this->emptyStyledCell('H'.$rowNum, $noteStyle)
                .'</row>';
            $merges[] = "A{$rowNum}:C{$rowNum}";
            $merges[] = "E{$rowNum}:H{$rowNum}";
        }

        // Row 10: Section Daftar Transaksi
        $rows[] = '<row r="10" ht="22" customHeight="1">'
            .$this->stringCell('A10', 'DAFTAR RIWAYAT TRANSAKSI ('.$totalCount.' TRANSAKSI)', 3)
            .$this->emptyStyledCell('B10', 3)
            .$this->emptyStyledCell('C10', 3)
            .$this->emptyStyledCell('D10', 3)
            .$this->emptyStyledCell('E10', 3)
            .$this->emptyStyledCell('F10', 3)
            .$this->emptyStyledCell('G10', 3)
            .$this->emptyStyledCell('H10', 3)
            .'</row>';
        $merges[] = 'A10:H10';

        // Row 11: Table Header
        $headers = [
            'A' => 'No',
            'B' => 'Nomor Pesanan',
            'C' => 'Tanggal & Waktu',
            'D' => 'Nama Pelanggan',
            'E' => 'Nama Ruangan / Pesanan',
            'F' => 'Metode Bayar',
            'G' => 'Status',
            'H' => 'Total Bayar',
        ];
        $headerCells = '';
        foreach ($headers as $col => $title) {
            $headerCells .= $this->stringCell($col.'11', $title, 4);
        }
        $rows[] = '<row r="11" ht="25" customHeight="1">'.$headerCells.'</row>';

        $currentRow = 12;
        $firstDataRow = $currentRow;

        if ($totalCount === 0) {
            $rows[] = '<row r="'.$currentRow.'" ht="24" customHeight="1">'
                .$this->stringCell('A'.$currentRow, 'Tidak ada riwayat transaksi yang cocok dengan filter yang dipilih.', 12)
                .$this->emptyStyledCell('B'.$currentRow, 12)
                .$this->emptyStyledCell('C'.$currentRow, 12)
                .$this->emptyStyledCell('D'.$currentRow, 12)
                .$this->emptyStyledCell('E'.$currentRow, 12)
                .$this->emptyStyledCell('F'.$currentRow, 12)
                .$this->emptyStyledCell('G'.$currentRow, 12)
                .$this->emptyStyledCell('H'.$currentRow, 12)
                .'</row>';
            $merges[] = "A{$currentRow}:H{$currentRow}";
        } else {
            foreach ($transactions as $index => $row) {
                $isStriped = ($index % 2) === 1;
                $textStyle = $isStriped ? 6 : 5;
                $centerStyle = $isStriped ? 13 : 12;
                $currStyle = $isStriped ? 8 : 7;

                $statusKey = (string) ($row['status_key'] ?? '');
                $statusStyle = isset($row['excel_style'])
                    ? (int) $row['excel_style']
                    : match (true) {
                        in_array($statusKey, ['booked', 'check_in', 'check_out', 'telah_disajikan', 'terkonfirmasi', 'checkin', 'selesai'], true) => 14,
                        in_array($statusKey, ['menunggu_pembayaran', 'disiapkan'], true) => 15,
                        default => 16,
                    };

                $roomText = (string) ($row['room'] ?? '-');
                $customerText = (string) ($row['customer'] ?? '-');
                $methodText = (string) ($row['method'] ?? '-');
                $rowHeight = $this->estimateRowHeight([
                    [$roomText, 40],
                    [$customerText, 22],
                    [$methodText, 18],
                ]);

                $rows[] = '<row r="'.$currentRow.'" ht="'.$rowHeight.'" customHeight="1">'
                    .$this->numberCell('A'.$currentRow, $index + 1, $centerStyle)
                    .$this->stringCell('B'.$currentRow, (string) ($row['code'] ?? '-'), $textStyle)
                    .$this->stringCell('C'.$currentRow, (string) ($row['date_label'] ?? '-'), $centerStyle)
                    .$this->stringCell('D'.$currentRow, $customerText, $textStyle)
                    .$this->stringCell('E'.$currentRow, $roomText, $textStyle)
                    .$this->stringCell('F'.$currentRow, $methodText, $textStyle)
                    .$this->stringCell('G'.$currentRow, (string) ($row['status'] ?? '-'), $statusStyle)
                    .$this->numberCell('H'.$currentRow, (int) ($row['total'] ?? 0), $currStyle)
                    .'</row>';
                $currentRow++;
            }

            $lastDataRow = $currentRow - 1;
            $rows[] = '<row r="'.$currentRow.'" ht="24" customHeight="1">'
                .$this->stringCell('A'.$currentRow, 'TOTAL NILAI TRANSAKSI ('.$totalCount.' Transaksi)', 9)
                .$this->emptyStyledCell('B'.$currentRow, 9)
                .$this->emptyStyledCell('C'.$currentRow, 9)
                .$this->emptyStyledCell('D'.$currentRow, 9)
                .$this->emptyStyledCell('E'.$currentRow, 9)
                .$this->emptyStyledCell('F'.$currentRow, 9)
                .$this->emptyStyledCell('G'.$currentRow, 9)
                .$this->formulaNumberCell('H'.$currentRow, "SUM(H{$firstDataRow}:H{$lastDataRow})", $totalAmount, 10)
                .'</row>';
            $merges[] = "A{$currentRow}:G{$currentRow}";
        }

        return $this->wrapWorksheetXml(
            cols: [
                [1, 6],
                [2, 23],
                [3, 22],
                [4, 24],
                [5, 42],
                [6, 19],
                [7, 17],
                [8, 19],
            ],
            rows: $rows,
            merges: $merges
        );
    }

    /**
     * @param  list<array{0: int, 1: int}>  $cols
     * @param  list<string>  $rows
     * @param  list<string>  $merges
     */
    private function wrapWorksheetXml(array $cols, array $rows, array $merges): string
    {
        $colXml = implode('', array_map(
            static fn (array $col): string => '<col min="'.$col[0].'" max="'.$col[0].'" width="'.$col[1].'" customWidth="1"/>',
            $cols
        ));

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
            .'<cols>'.$colXml.'</cols>'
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

    private function workbookXml(string $sheetName = 'Laporan Keuangan'): string
    {
        $escapedName = htmlspecialchars(mb_substr($sheetName, 0, 31), ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'
            .'<sheet name="'.$escapedName.'" sheetId="1" r:id="rId1"/>'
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
            .'<fonts count="8">'
            .'<font><sz val="10"/><color rgb="FF1F2937"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><color rgb="FF1B3800"/><name val="Calibri"/></font>'
            .'<font><sz val="10"/><color rgb="FF555555"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FF1B3800"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="9"/><color rgb="FF1B3800"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="9"/><color rgb="FF92400E"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="9"/><color rgb="FFB91C1C"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="8">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF1B3800"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFD7F59E"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF4F6EE"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFE9F9D2"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/><bgColor indexed="64"/></patternFill></fill>'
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
            .'<cellXfs count="17">'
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
            .'<xf numFmtId="0" fontId="5" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="6" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="7" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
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

            // Local file header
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

            // Central directory header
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

        // End of central directory record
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
