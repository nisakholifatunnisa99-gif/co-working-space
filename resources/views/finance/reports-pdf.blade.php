<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan Finance — Pangrango Space</title>
    <style>
        @page {
            margin: 18px 22px 30px 22px;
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
        .summary-card.total {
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
        .summary-card.total .summary-label {
            color: #d1d5db;
        }
        .summary-value {
            font-size: 11.5px;
            font-weight: bold;
            color: #1B3800;
        }
        .summary-card.total .summary-value {
            color: #94DD22;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 4px;
        }
        table.data-table thead {
            display: table-header-group;
        }
        table.data-table th {
            background-color: #1B3800;
            color: #ffffff;
            font-size: 8.5px;
            font-weight: bold;
            text-align: left;
            padding: 7px 6px;
            border: 1px solid #1B3800;
            word-wrap: break-word;
        }
        table.data-table td {
            font-size: 8.5px;
            padding: 6px;
            border: 1px solid #e5e7eb;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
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
                    <p class="brand">Pangrango Space — Laporan Keuangan Finance</p>
                    <p class="subtitle">Rekap pemasukan berdasarkan kanal &amp; rincian transaksi pemasukan</p>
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

    <div class="section-title">Rekap Pemasukan</div>
    <table class="summary-table">
        <tr>
            <td class="summary-cell">
                <div class="summary-card">
                    <span class="summary-label">Booking Ruangan</span>
                    <span class="summary-value">Rp {{ number_format((int) ($incomeSummary['booking'] ?? 0), 0, ',', '.') }}</span>
                </div>
            </td>
            <td class="summary-cell">
                <div class="summary-card">
                    <span class="summary-label">Pesanan Makanan Online</span>
                    <span class="summary-value">Rp {{ number_format((int) ($incomeSummary['food_online'] ?? 0), 0, ',', '.') }}</span>
                </div>
            </td>
            <td class="summary-cell">
                <div class="summary-card">
                    <span class="summary-label">Pesanan Makanan Offline</span>
                    <span class="summary-value">Rp {{ number_format((int) ($incomeSummary['food_offline'] ?? 0), 0, ',', '.') }}</span>
                </div>
            </td>
            <td class="summary-cell">
                <div class="summary-card total">
                    <span class="summary-label">Total Pemasukan</span>
                    <span class="summary-value">Rp {{ number_format((int) ($incomeSummary['total'] ?? 0), 0, ',', '.') }}</span>
                </div>
            </td>
        </tr>
    </table>

    <div class="section-title">Rincian Transaksi Pemasukan ({{ count($incomes) }} Transaksi)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 4%;">No</th>
                <th style="width: 15%;">Kode Transaksi</th>
                <th style="width: 31%;">Nama Ruangan / Pesanan</th>
                <th style="width: 16%;">Pembeli</th>
                <th style="width: 12%;">Metode Bayar</th>
                <th class="text-center" style="width: 10%;">Tanggal</th>
                <th class="text-right" style="width: 12%;">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($incomes as $index => $row)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="nowrap">{{ $row['code'] }}</td>
                    <td>{{ $row['room'] }}</td>
                    <td>{{ $row['buyer'] }}</td>
                    <td>{{ $row['method'] }}</td>
                    <td class="text-center nowrap">{{ $row['date_label'] }}</td>
                    <td class="text-right nowrap">Rp {{ number_format((int) $row['amount'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr class="empty-row">
                    <td colspan="7">Tidak ada transaksi pemasukan yang cocok dengan filter yang dipilih.</td>
                </tr>
            @endforelse

            @if (count($incomes) > 0)
                <tr class="total-row">
                    <td colspan="6" class="text-right">TOTAL PEMASUKAN</td>
                    <td class="text-right nowrap">Rp {{ number_format((int) ($incomeSummary['total'] ?? 0), 0, ',', '.') }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini dihasilkan secara otomatis dari Dashboard Finance Pangrango Space pada {{ $exportedAt }}.
    </div>
</body>
</html>
