<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Ekspor PDF & Excel (.xlsx) untuk Laporan Produktivitas Akun.
 * Memanfaatkan writer OpenXML ringan dari OperationalReportExportService.
 */
class ProductivityReportExportService extends OperationalReportExportService
{
    private const DETAIL_EXPORT_LIMIT = 400;

    /**
     * @param  array<string, mixed>  $reportData
     */
    public function buildPdfBinary(array $reportData): string
    {
        $html = view('owner.productivity-pdf', $reportData)->render();

        $options = new Options;
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * @param  array<string, mixed>  $reportData
     */
    public function buildExcelBinary(array $reportData): string
    {
        $files = [
            '[Content_Types].xml' => $this->contentTypesXml(),
            '_rels/.rels' => $this->rootRelsXml(),
            'xl/workbook.xml' => $this->workbookXml(),
            'xl/_rels/workbook.xml.rels' => $this->workbookRelsXml(),
            'xl/styles.xml' => $this->stylesXml(),
            'xl/worksheets/sheet1.xml' => $this->buildWorksheetXml($reportData),
        ];

        return $this->createZipBinary($files);
    }

    /**
     * @param  array<string, mixed>  $reportData
     */
    protected function buildWorksheetXml(array $reportData): string
    {
        $periodLabel = (string) ($reportData['periodLabel'] ?? 'Semua Data');
        $filterSummary = (string) ($reportData['filterSummary'] ?? 'Semua Akun Staf');
        $exportedAt = (string) ($reportData['exportedAt'] ?? now()->format('d M Y, H:i').' WIB');
        $exportedBy = (string) ($reportData['exportedBy'] ?? 'Owner');
        $summary = (array) ($reportData['summary'] ?? []);
        $rows = $reportData['rows'] ?? [];

        $totalAccounts = (int) ($summary['total_accounts'] ?? 0);
        $activeAccounts = (int) ($summary['active_accounts'] ?? 0);
        $totalActivities = (int) ($summary['total_activities'] ?? 0);
        $totalActiveLabel = (string) ($summary['total_active_label'] ?? '0m');
        $avgActiveLabel = (string) ($summary['avg_active_label'] ?? '0m');

        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];
        $lastCol = 'J';
        $xmlRows = [];
        $merges = [];

        $xmlRows[] = '<row r="1" ht="26" customHeight="1">'
            .$this->stringCell('A1', 'LAPORAN PRODUKTIVITAS AKUN — PANGRANGO SPACE', 1).'</row>';
        $merges[] = "A1:{$lastCol}1";

        $xmlRows[] = '<row r="2" ht="19" customHeight="1">'
            .$this->stringCell('A2', "Periode: {$periodLabel} | Filter: {$filterSummary} | Dicetak: {$exportedBy} ({$exportedAt})", 2)
            .'</row>';
        $merges[] = "A2:{$lastCol}2";

        $xmlRows[] = '<row r="4" ht="22" customHeight="1">'
            .$this->stringCell('A4', 'REKAP PRODUKTIVITAS', 3)
            .$this->emptyStyledCell('B4', 3)
            .$this->emptyStyledCell('C4', 3).'</row>';
        $merges[] = 'A4:C4';

        $summaryItems = [
            [5, 'Total Akun Staf', (string) $totalAccounts],
            [6, 'Akun dengan Aktivitas', (string) $activeAccounts],
            [7, 'Total Aktivitas (log_audit)', (string) $totalActivities],
            [8, 'Total Waktu Aktif', $totalActiveLabel],
            [9, 'Rata-rata Waktu Aktif per Akun', $avgActiveLabel],
        ];
        foreach ($summaryItems as [$rowNum, $label, $val]) {
            $xmlRows[] = '<row r="'.$rowNum.'" ht="20" customHeight="1">'
                .$this->stringCell('A'.$rowNum, $label, 11)
                .$this->emptyStyledCell('B'.$rowNum, 11)
                .$this->stringCell('C'.$rowNum, $val, 11)
                .'</row>';
            $merges[] = "A{$rowNum}:B{$rowNum}";
        }

        $xmlRows[] = '<row r="11" ht="22" customHeight="1">'
            .implode('', array_map(fn (string $c): string => $this->emptyStyledCell($c.'11', 3), $cols))
            .'</row>';
        $xmlRows[count($xmlRows) - 1] = '<row r="11" ht="22" customHeight="1">'
            .$this->stringCell('A11', 'RINCIAN PRODUKTIVITAS PER AKUN', 3)
            .implode('', array_map(fn (string $c): string => $this->emptyStyledCell($c.'11', 3), array_slice($cols, 1)))
            .'</row>';
        $merges[] = "A11:{$lastCol}11";

        $headers = [
            'No', 'Nama Akun', 'Email', 'Role', 'Mulai Aktif', 'Terakhir Aktif',
            'Total Waktu Aktif', 'Status Produktivitas', 'Jumlah Aktivitas', 'Status Akun',
        ];
        $headerCells = '';
        foreach ($cols as $idx => $col) {
            $headerCells .= $this->stringCell($col.'12', $headers[$idx], 4);
        }
        $xmlRows[] = '<row r="12" ht="24" customHeight="1">'.$headerCells.'</row>';

        $currentRow = 13;
        $firstDataRow = $currentRow;

        if ($rows === []) {
            $cells = $this->stringCell('A'.$currentRow, 'Tidak ada akun staf yang cocok dengan filter yang dipilih.', 12);
            foreach (array_slice($cols, 1) as $col) {
                $cells .= $this->emptyStyledCell($col.$currentRow, 12);
            }
            $xmlRows[] = '<row r="'.$currentRow.'" ht="22" customHeight="1">'.$cells.'</row>';
            $merges[] = "A{$currentRow}:{$lastCol}{$currentRow}";
            $currentRow++;
        } else {
            foreach ($rows as $index => $row) {
                $striped = ($index % 2) === 1;
                $textStyle = $striped ? 6 : 5;
                $centerStyle = $striped ? 13 : 12;
                $numStyle = $striped ? 8 : 7;

                $xmlRows[] = '<row r="'.$currentRow.'" ht="20" customHeight="1">'
                    .$this->numberCell('A'.$currentRow, $index + 1, $centerStyle)
                    .$this->stringCell('B'.$currentRow, (string) ($row['nama'] ?? '-'), $textStyle)
                    .$this->stringCell('C'.$currentRow, (string) ($row['email'] ?? '-'), $textStyle)
                    .$this->stringCell('D'.$currentRow, (string) ($row['role'] ?? '-'), $centerStyle)
                    .$this->stringCell('E'.$currentRow, (string) ($row['mulai_aktif'] ?? '-'), $centerStyle)
                    .$this->stringCell('F'.$currentRow, (string) ($row['terakhir_aktif'] ?? '-'), $centerStyle)
                    .$this->stringCell('G'.$currentRow, (string) ($row['total_waktu_aktif'] ?? '0m'), $centerStyle)
                    .$this->stringCell('H'.$currentRow, (string) ($row['status_produktivitas'] ?? '-'), $centerStyle)
                    .$this->numberCell('I'.$currentRow, (int) ($row['activity_count'] ?? 0), $numStyle)
                    .$this->stringCell('J'.$currentRow, (string) ($row['status_akun'] ?? '-'), $centerStyle)
                    .'</row>';
                $currentRow++;
            }

            $lastDataRow = $currentRow - 1;
            $cells = $this->stringCell('A'.$currentRow, 'TOTAL ('.count($rows).' Akun)', 9);
            foreach (['B', 'C', 'D', 'E', 'F', 'G', 'H', 'J'] as $col) {
                $cells .= $this->emptyStyledCell($col.$currentRow, 9);
            }
            $cells .= $this->formulaNumberCell(
                'I'.$currentRow,
                "SUM(I{$firstDataRow}:I{$lastDataRow})",
                $totalActivities,
                10
            );
            $xmlRows[] = '<row r="'.$currentRow.'" ht="23" customHeight="1">'.$cells.'</row>';
            $merges[] = "A{$currentRow}:H{$currentRow}";
            $currentRow += 2;
        }

        // Detail Aktivitas dari log_audit
        $detailHeaderRow = $currentRow;
        $xmlRows[] = '<row r="'.$detailHeaderRow.'" ht="22" customHeight="1">'
            .$this->stringCell('A'.$detailHeaderRow, 'DETAIL AKTIVITAS (SUMBER: log_audit)', 3)
            .implode('', array_map(fn (string $c): string => $this->emptyStyledCell($c.$detailHeaderRow, 3), array_slice($cols, 1)))
            .'</row>';
        $merges[] = "A{$detailHeaderRow}:{$lastCol}{$detailHeaderRow}";

        $detailCols = ['A', 'B', 'C', 'D', 'E', 'F'];
        $detailHeaders = ['Nama Akun', 'Email', 'Waktu', 'Aksi', 'Modul', 'Detail Aktivitas'];
        $detailHeaderCells = '';
        foreach ($detailCols as $idx => $col) {
            $detailHeaderCells .= $this->stringCell($col.($detailHeaderRow + 1), $detailHeaders[$idx], 4);
        }
        $xmlRows[] = '<row r="'.($detailHeaderRow + 1).'" ht="24" customHeight="1">'.$detailHeaderCells.'</row>';

        $detailRow = $detailHeaderRow + 2;
        $printed = 0;
        foreach ($rows as $row) {
            foreach ((array) ($row['activities'] ?? []) as $activity) {
                if ($printed >= self::DETAIL_EXPORT_LIMIT) {
                    break 2;
                }
                $striped = ($printed % 2) === 1;
                $textStyle = $striped ? 6 : 5;
                $xmlRows[] = '<row r="'.$detailRow.'" ht="20" customHeight="1">'
                    .$this->stringCell('A'.$detailRow, (string) ($row['nama'] ?? '-'), $textStyle)
                    .$this->stringCell('B'.$detailRow, (string) ($row['email'] ?? '-'), $textStyle)
                    .$this->stringCell('C'.$detailRow, (string) ($activity['waktu'] ?? '-'), $textStyle)
                    .$this->stringCell('D'.$detailRow, (string) ($activity['aksi'] ?? '-'), $textStyle)
                    .$this->stringCell('E'.$detailRow, (string) ($activity['modul'] ?? '-'), $textStyle)
                    .$this->stringCell('F'.$detailRow, (string) ($activity['detail'] ?? '-'), $textStyle)
                    .'</row>';
                $detailRow++;
                $printed++;
            }
        }

        if ($printed === 0) {
            $xmlRows[] = '<row r="'.$detailRow.'" ht="22" customHeight="1">'
                .$this->stringCell('A'.$detailRow, 'Belum ada aktivitas tercatat pada periode ini.', 12)
                .'</row>';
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
            .'<col min="2" max="2" width="26" customWidth="1"/>'
            .'<col min="3" max="3" width="34" customWidth="1"/>'
            .'<col min="4" max="4" width="15" customWidth="1"/>'
            .'<col min="5" max="5" width="20" customWidth="1"/>'
            .'<col min="6" max="6" width="20" customWidth="1"/>'
            .'<col min="7" max="7" width="18" customWidth="1"/>'
            .'<col min="8" max="8" width="20" customWidth="1"/>'
            .'<col min="9" max="9" width="17" customWidth="1"/>'
            .'<col min="10" max="10" width="13" customWidth="1"/>'
            .'</cols>'
            .'<sheetData>'.implode('', $xmlRows).'</sheetData>'
            .$mergeXml
            .'</worksheet>';
    }
}
