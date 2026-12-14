<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Operasional Penggunaan Ruangan — Pangrango Space</title>
    <style>
        @page {
            margin: 22px 24px 28px 24px;
        }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10px;
            color: #1f2937;
            line-height: 1.45;
            margin: 0;
        }
        .header {
            border-bottom: 2px solid #1B3800;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .brand {
            font-size: 16px;
            font-weight: bold;
            color: #1B3800;
            margin: 0;
        }
        .subtitle {
            font-size: 9px;
            color: #4b5563;
            margin: 2px 0 0 0;
        }
        .badge {
            display: inline-block;
            background-color: #D7F59E;
            color: #1B3800;
            font-weight: bold;
            font-size: 9px;
            padding: 4px 10px;
            border-radius: 12px;
        }
        .meta {
            font-size: 8.5px;
            color: #4b5563;
            margin-top: 6px;
        }
        .section-title {
            font-size: 11px;
            font-weight: bold;
            color: #1B3800;
            margin: 12px 0 6px 0;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 10px;
        }
        .summary-cell {
            width: 25%;
            padding: 0 4px;
            vertical-align: top;
        }
        .summary-cell:first-child {
            padding-left: 0;
        }
        .summary-cell:last-child {
            padding-right: 0;
        }
        .summary-card {
            border: 1px solid #d1d5db;
            border-radius: 6px;
            background-color: #F4F6EE;
            padding: 8px 10px;
        }
        .summary-card.primary {
            background-color: #1B3800;
            border-color: #1B3800;
            color: #ffffff;
        }
        .summary-label {
            font-size: 8.5px;
            color: #4b5563;
            display: block;
            margin-bottom: 4px;
        }
        .summary-card.primary .summary-label {
            color: #d1d5db;
        }
        .summary-value {
            font-size: 13px;
            font-weight: bold;
            color: #1B3800;
            display: block;
        }
        .summary-card.primary .summary-value {
            color: #94DD22;
        }
        .summary-sub {
            font-size: 7.5px;
            color: #6b7280;
            display: block;
            margin-top: 2px;
        }
        .summary-card.primary .summary-sub {
            color: #e5e7eb;
        }
        .value-green {
            color: #047857;
            font-weight: bold;
        }
        .value-red {
            color: #dc2626;
            font-weight: bold;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }
        table.data-table th {
            background-color: #1B3800;
            color: #ffffff;
            font-size: 8.5px;
            font-weight: bold;
            text-align: left;
            padding: 7px 6px;
            border: 1px solid #1B3800;
        }
        table.data-table td {
            font-size: 8.5px;
            padding: 6px;
            border: 1px solid #e5e7eb;
            vertical-align: middle;
        }
        table.data-table tbody tr {
            page-break-inside: avoid;
        }
        table.data-table tbody tr:nth-child(even) {
            background-color: #F4F6EE;
        }
        .text-right,
        table.data-table th.text-right {
            text-align: right;
        }
        .text-center,
        table.data-table th.text-center {
            text-align: center;
        }
        .nowrap {
            white-space: nowrap;
        }
        .total-row td {
            background-color: #D7F59E !important;
            color: #1B3800;
            font-weight: bold;
            border-top: 1.5px solid #1B3800;
        }
        .empty-row td {
            text-align: center;
            color: #6b7280;
            padding: 18px;
        }
        .footer {
            margin-top: 14px;
            padding-top: 8px;
            border-top: 1px solid #e5e7eb;
            font-size: 8px;
            color: #6b7280;
        }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <p class="brand">Pangrango Space — Laporan Operasional Ruangan</p>
                    <p class="subtitle">Rekap total booking, check-in, check-out, no show, dan tingkat kehadiran per ruangan</p>
                </td>
                <td class="text-right" style="vertical-align: top;">
                    <span class="badge">{{ $periodLabel }}</span>
                </td>
            </tr>
        </table>
        <div class="meta">
            <strong>Filter:</strong> {{ $filterSummary }} &nbsp;|&nbsp;
            <strong>Dicetak oleh:</strong> {{ $exportedBy }} &nbsp;|&nbsp;
            <strong>Waktu ekspor:</strong> {{ $exportedAt }}
        </div>
    </div>

    <div class="section-title">Rekap Operasional</div>
    <table class="summary-table">
        <tr>
            <td class="summary-cell">
                <div class="summary-card primary">
                    <span class="summary-label">Total Booking</span>
                    <span class="summary-value">{{ number_format((int) ($summary['booking'] ?? 0), 0, ',', '.') }}</span>
                    <span class="summary-sub">Kehadiran: {{ number_format((float) ($summary['attendance_rate'] ?? 0), 1, ',', '.') }}%</span>
                </div>
            </td>
            <td class="summary-cell">
                <div class="summary-card">
                    <span class="summary-label">Total Check-in</span>
                    <span class="summary-value value-green">{{ number_format((int) ($summary['checkin'] ?? 0), 0, ',', '.') }}</span>
                    <span class="summary-sub">Tamu hadir di lokasi</span>
                </div>
            </td>
            <td class="summary-cell">
                <div class="summary-card">
                    <span class="summary-label">Total Check-out</span>
                    <span class="summary-value">{{ number_format((int) ($summary['checkout'] ?? 0), 0, ',', '.') }}</span>
                    <span class="summary-sub">Sesi selesai</span>
                </div>
            </td>
            <td class="summary-cell">
                <div class="summary-card">
                    <span class="summary-label">Total No Show</span>
                    <span class="summary-value value-red">{{ number_format((int) ($summary['no_show'] ?? 0), 0, ',', '.') }}</span>
                    <span class="summary-sub">Tidak hadir sesuai jadwal</span>
                </div>
            </td>
        </tr>
    </table>

    <div class="section-title">Rincian Penggunaan per Ruangan ({{ count($roomReports) }} Ruangan)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 6%;">No</th>
                <th style="width: 28%;">Nama Ruangan</th>
                <th class="text-center" style="width: 16%;">Jenis</th>
                <th class="text-right" style="width: 10%;">Booking</th>
                <th class="text-right" style="width: 10%;">Check-in</th>
                <th class="text-right" style="width: 10%;">Check-out</th>
                <th class="text-right" style="width: 9%;">No Show</th>
                <th class="text-right" style="width: 11%;">Kehadiran</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($roomReports as $index => $row)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td><strong>{{ $row['room'] }}</strong></td>
                    <td class="text-center nowrap">{{ $row['type_label'] }}</td>
                    <td class="text-right nowrap"><strong>{{ number_format((int) $row['booking'], 0, ',', '.') }}</strong></td>
                    <td class="text-right nowrap value-green">{{ number_format((int) $row['checkin'], 0, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format((int) $row['checkout'], 0, ',', '.') }}</td>
                    <td class="text-right nowrap value-red">{{ number_format((int) $row['no_show'], 0, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format((float) $row['attendance_rate'], 1, ',', '.') }}%</td>
                </tr>
            @empty
                <tr class="empty-row">
                    <td colspan="8">Tidak ada data ruangan operasional yang cocok dengan filter yang dipilih.</td>
                </tr>
            @endforelse

            @if (count($roomReports) > 0)
                <tr class="total-row">
                    <td colspan="3" class="text-right">TOTAL OPERASIONAL</td>
                    <td class="text-right nowrap">{{ number_format((int) ($summary['booking'] ?? 0), 0, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format((int) ($summary['checkin'] ?? 0), 0, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format((int) ($summary['checkout'] ?? 0), 0, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format((int) ($summary['no_show'] ?? 0), 0, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format((float) ($summary['attendance_rate'] ?? 0), 1, ',', '.') }}%</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini dihasilkan secara otomatis dari Dashboard Owner Pangrango Space pada {{ $exportedAt }}.
    </div>
</body>
</html>
