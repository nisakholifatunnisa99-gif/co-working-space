<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

class OperationalReportExportService
{
    /**
     * Menghasilkan file PDF biner dari data laporan operasional Owner.
     *
     * @param  array<string, mixed>  $reportData
     */
    public function buildPdfBinary(array $reportData): string
    {
        $html = view('owner.operational-pdf', $reportData)->render();

        $options = new Options;
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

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
    protected function buildWorksheetXml(array $reportData): string
    {
        $periodLabel = (string) ($reportData['periodLabel'] ?? 'Laporan Operasional');
        $exportedAt = (string) ($reportData['exportedAt'] ?? now()->format('d M Y, H:i').' WIB');
        $exportedBy = (string) ($reportData['exportedBy'] ?? 'Owner');
        $filterSummary = (string) ($reportData['filterSummary'] ?? 'Semua Data');
        $summary = (array) ($reportData['summary'] ?? []);
        $roomReports = (array) ($reportData['roomReports'] ?? []);

        $totalBooking = (int) ($summary['booking'] ?? 0);
        $totalCheckin = (int) ($summary['checkin'] ?? 0);
        $totalCheckout = (int) ($summary['checkout'] ?? 0);
        $totalNoShow = (int) ($summary['no_show'] ?? 0);
        $attendanceRatio = $totalBooking > 0 ? round($totalCheckin / $totalBooking, 4) : 0.0;

        $rows = [];
        $merges = [];

        // Row 1: Judul
        $rows[] = '<row r="1" ht="26" customHeight="1">'
            .$this->stringCell('A1', 'LAPORAN OPERASIONAL PENGGUNAAN RUANGAN — PANGRANGO SPACE', 1)
            .'</row>';
        $merges[] = 'A1:H1';

        // Row 2: Metadata periode, filter, pencetak
        $rows[] = '<row r="2" ht="19" customHeight="1">'
            .$this->stringCell('A2', "{$periodLabel} | Filter: {$filterSummary} | Dicetak: {$exportedBy} ({$exportedAt})", 2)
            .'</row>';
        $merges[] = 'A2:H2';

        // Row 4: Section Rekap Operasional
        $rows[] = '<row r="4" ht="22" customHeight="1">'
            .$this->stringCell('A4', 'REKAP OPERASIONAL', 3)
            .$this->emptyStyledCell('B4', 3)
            .$this->emptyStyledCell('C4', 3)
            .'</row>';
        $merges[] = 'A4:C4';

        $summaryItems = [
            [5, 'Total Booking', $totalBooking, 11, 7],
            [6, 'Total Check-in', $totalCheckin, 11, 7],
            [7, 'Total Check-out', $totalCheckout, 11, 7],
            [8, 'Total No Show', $totalNoShow, 11, 7],
        ];

        foreach ($summaryItems as [$rowNum, $label, $val, $labelStyle, $valStyle]) {
            $rows[] = '<row r="'.$rowNum.'" ht="20" customHeight="1">'
                .$this->stringCell('A'.$rowNum, $label, $labelStyle)
                .$this->emptyStyledCell('B'.$rowNum, $labelStyle)
                .$this->numberCell('C'.$rowNum, $val, $valStyle)
                .'</row>';
            $merges[] = "A{$rowNum}:B{$rowNum}";
        }

        // Row 9: Tingkat Kehadiran (%)
        $rows[] = '<row r="9" ht="21" customHeight="1">'
            .$this->stringCell('A9', 'Tingkat Kehadiran (Check-in / Booking)', 9)
            .$this->emptyStyledCell('B9', 9)
            .$this->formulaNumberCell('C9', 'IF(C5>0,C6/C5,0)', $attendanceRatio, 15)
            .'</row>';
        $merges[] = 'A9:B9';

        // Row 11: Section Rincian per Ruangan
        $rows[] = '<row r="11" ht="22" customHeight="1">'
            .$this->stringCell('A11', 'RINCIAN PENGGUNAAN PER RUANGAN', 3)
            .$this->emptyStyledCell('B11', 3)
            .$this->emptyStyledCell('C11', 3)
            .$this->emptyStyledCell('D11', 3)
            .$this->emptyStyledCell('E11', 3)
            .$this->emptyStyledCell('F11', 3)
            .$this->emptyStyledCell('G11', 3)
            .$this->emptyStyledCell('H11', 3)
            .'</row>';
        $merges[] = 'A11:H11';

        // Row 12: Header Tabel
        $headers = [
            'A' => 'No',
            'B' => 'Nama Ruangan',
            'C' => 'Jenis Ruangan',
            'D' => 'Total Booking',
            'E' => 'Check-in',
            'F' => 'Check-out',
            'G' => 'No Show',
            'H' => 'Kehadiran (%)',
        ];
        $headerCells = '';
        foreach ($headers as $col => $title) {
            $headerCells .= $this->stringCell($col.'12', $title, 4);
        }
        $rows[] = '<row r="12" ht="24" customHeight="1">'.$headerCells.'</row>';

        $currentRow = 13;
        $firstDataRow = $currentRow;

        if (count($roomReports) === 0) {
            $rows[] = '<row r="'.$currentRow.'" ht="22" customHeight="1">'
                .$this->stringCell('A'.$currentRow, 'Tidak ada data ruangan operasional yang cocok dengan filter yang dipilih.', 12)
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
            foreach ($roomReports as $index => $row) {
                $isStriped = ($index % 2) === 1;
                $textStyle = $isStriped ? 6 : 5;
                $centerStyle = $isStriped ? 13 : 12;
                $numStyle = $isStriped ? 8 : 7;
                $pctStyle = $isStriped ? 14 : 16;

                $booking = (int) ($row['booking'] ?? 0);
                $checkin = (int) ($row['checkin'] ?? 0);
                $checkout = (int) ($row['checkout'] ?? 0);
                $noShow = (int) ($row['no_show'] ?? 0);
                $rowRatio = $booking > 0 ? round($checkin / $booking, 4) : 0.0;

                $rows[] = '<row r="'.$currentRow.'" ht="20" customHeight="1">'
                    .$this->numberCell('A'.$currentRow, $index + 1, $centerStyle)
                    .$this->stringCell('B'.$currentRow, (string) ($row['room'] ?? '-'), $textStyle)
                    .$this->stringCell('C'.$currentRow, (string) ($row['type_label'] ?? '-'), $centerStyle)
                    .$this->numberCell('D'.$currentRow, $booking, $numStyle)
                    .$this->numberCell('E'.$currentRow, $checkin, $numStyle)
                    .$this->numberCell('F'.$currentRow, $checkout, $numStyle)
                    .$this->numberCell('G'.$currentRow, $noShow, $numStyle)
                    .$this->formulaNumberCell('H'.$currentRow, "IF(D{$currentRow}>0,E{$currentRow}/D{$currentRow},0)", $rowRatio, $pctStyle)
                    .'</row>';
                $currentRow++;
            }

            $lastDataRow = $currentRow - 1;
            $rows[] = '<row r="'.$currentRow.'" ht="23" customHeight="1">'
                .$this->stringCell('A'.$currentRow, 'TOTAL OPERASIONAL ('.count($roomReports).' Ruangan)', 9)
                .$this->emptyStyledCell('B'.$currentRow, 9)
                .$this->emptyStyledCell('C'.$currentRow, 9)
                .$this->formulaNumberCell('D'.$currentRow, "SUM(D{$firstDataRow}:D{$lastDataRow})", $totalBooking, 10)
                .$this->formulaNumberCell('E'.$currentRow, "SUM(E{$firstDataRow}:E{$lastDataRow})", $totalCheckin, 10)
                .$this->formulaNumberCell('F'.$currentRow, "SUM(F{$firstDataRow}:F{$lastDataRow})", $totalCheckout, 10)
                .$this->formulaNumberCell('G'.$currentRow, "SUM(G{$firstDataRow}:G{$lastDataRow})", $totalNoShow, 10)
                .$this->formulaNumberCell('H'.$currentRow, "IF(D{$currentRow}>0,E{$currentRow}/D{$currentRow},0)", $attendanceRatio, 15)
                .'</row>';
            $merges[] = "A{$currentRow}:C{$currentRow}";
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
            .'<cols>'
            .'<col min="1" max="1" width="7" customWidth="1"/>'
            .'<col min="2" max="2" width="32" customWidth="1"/>'
            .'<col min="3" max="3" width="20" customWidth="1"/>'
            .'<col min="4" max="4" width="16" customWidth="1"/>'
            .'<col min="5" max="5" width="14" customWidth="1"/>'
            .'<col min="6" max="6" width="14" customWidth="1"/>'
            .'<col min="7" max="7" width="14" customWidth="1"/>'
            .'<col min="8" max="8" width="16" customWidth="1"/>'
            .'</cols>'
            .'<sheetData>'.implode('', $rows).'</sheetData>'
            .$mergeXml
            .'</worksheet>';
    }

    protected function stringCell(string $ref, string $value, int $styleIndex): string
    {
        $sanitized = $this->sanitizeSpreadsheetText($value);
        $escaped = htmlspecialchars($sanitized, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<c r="'.$ref.'" t="inlineStr" s="'.$styleIndex.'"><is><t xml:space="preserve">'.$escaped.'</t></is></c>';
    }

    protected function emptyStyledCell(string $ref, int $styleIndex): string
    {
        return '<c r="'.$ref.'" s="'.$styleIndex.'"/>';
    }

    protected function numberCell(string $ref, int|float $value, int $styleIndex): string
    {
        return '<c r="'.$ref.'" s="'.$styleIndex.'"><v>'.$value.'</v></c>';
    }

    protected function formulaNumberCell(string $ref, string $formula, int|float $cachedValue, int $styleIndex): string
    {
        $escapedFormula = htmlspecialchars($formula, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<c r="'.$ref.'" s="'.$styleIndex.'"><f>'.$escapedFormula.'</f><v>'.$cachedValue.'</v></c>';
    }

    /**
     * Cegah Excel Formula Injection (DDE) dan hapus karakter kontrol XML yang tidak valid.
     */
    protected function sanitizeSpreadsheetText(string $value): string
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

    protected function contentTypesXml(): string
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

    protected function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    protected function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'
            .'<sheet name="Laporan Operasional" sheetId="1" r:id="rId1"/>'
            .'</sheets>'
            .'</workbook>';
    }

    protected function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    protected function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="2">'
            .'<numFmt numFmtId="164" formatCode="#,##0"/>'
            .'<numFmt numFmtId="165" formatCode="0.0%"/>'
            .'</numFmts>'
            .'<fonts count="5">'
            .'<font><sz val="10"/><color rgb="FF1F2937"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><color rgb="FF1B3800"/><name val="Calibri"/></font>'
            .'<font><sz val="10"/><color rgb="FF555555"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FF1B3800"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="5">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF1B3800"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFD7F59E"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF4F6EE"/><bgColor indexed="64"/></patternFill></fill>'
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
            // 0: default
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1: title
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            // 2: subtitle
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            // 3: section bar
            .'<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            // 4: table header
            .'<xf numFmtId="0" fontId="4" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 5: body text white
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            // 6: body text striped
            .'<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            // 7: body number white
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 8: body number striped
            .'<xf numFmtId="164" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 9: total label
            .'<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            // 10: total integer
            .'<xf numFmtId="164" fontId="3" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 11: summary label
            .'<xf numFmtId="0" fontId="3" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            // 12: body centered white
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 13: body centered striped
            .'<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 14: body percent striped
            .'<xf numFmtId="165" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 15: total percent
            .'<xf numFmtId="165" fontId="3" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 16: body percent white
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'</cellXfs>'
            .'</styleSheet>';
    }

    /**
     * Membuat arsip PKZIP (DEFLATE) valid langsung di memori menggunakan zlib.
     *
     * @param  array<string, string>  $files
     */
    protected function createZipBinary(array $files): string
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
