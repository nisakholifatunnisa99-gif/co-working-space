<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Riwayat Transaksi Finance — Pangrango Space</title>
    <style>
        @page {
            margin: 18px 22px 30px 22px;
        }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9px;
            color: #1f2937;
            line-height: 1.42;
            margin: 0;
        }
        .header {
            border-bottom: 2px solid #1B3800;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .brand {
            font-size: 15px;
            font-weight: bold;
            color: #1B3800;
            margin: 0;
        }
        .subtitle {
            font-size: 8.5px;
            color: #4b5563;
            margin: 2px 0 0 0;
        }
        .badge {
            display: inline-block;
            background-color: #D7F59E;
            color: #1B3800;
            font-weight: bold;
            font-size: 8.5px;
            padding: 4px 10px;
            border-radius: 12px;
        }
        .meta {
            font-size: 8px;
            color: #4b5563;
            margin-top: 6px;
        }
        .section-title {
            font-size: 9.5px;
            font-weight: bold;
            color: #1B3800;
            margin: 10px 0 6px 0;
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
            padding: 7px 10px;
        }
        .summary-card.primary {
            background-color: #1B3800;
            border-color: #1B3800;
            color: #ffffff;
        }
        .summary-label {
            font-size: 8px;
            color: #4b5563;
            display: block;
            margin-bottom: 3px;
        }
        .summary-card.primary .summary-label {
            color: #d1d5db;
        }
        .summary-value {
            font-size: 11px;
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
        .value-amber {
            color: #b45309;
        }
        .value-red {
            color: #b91c1c;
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
            font-size: 8px;
            font-weight: bold;
            text-align: left;
            padding: 6.5px 6px;
            border: 1px solid #1B3800;
            word-wrap: break-word;
        }
        table.data-table td {
            font-size: 8px;
            padding: 5.5px 6px;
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
        .status-pill {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 10px;
            font-size: 7.5px;
            font-weight: bold;
            white-space: nowrap;
        }
        .status-paid {
            background-color: #D7F59E;
            color: #1B3800;
        }
        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }
        .status-cancelled {
            background-color: #fee2e2;
            color: #b91c1c;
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
            margin-top: 12px;
            padding-top: 6px;
            border-top: 1px solid #e5e7eb;
            font-size: 7.5px;
            color: #6b7280;
        }
    </style>
</head>
<body>
    @php
        $summary = $summary ?? [];
        $totalCount = (int) ($summary['total_count'] ?? count($transactions));
        $paidCount = (int) ($summary['paid_count'] ?? 0);
        $paidAmount = (int) ($summary['paid_amount'] ?? 0);
        $pendingCount = (int) ($summary['pending_count'] ?? 0);
        $pendingAmount = (int) ($summary['pending_amount'] ?? 0);
        $cancelledCount = (int) ($summary['cancelled_count'] ?? 0);
        $totalAmount = (int) ($summary['total_amount'] ?? 0);
    @endphp

    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <p class="brand">Pangrango Space — Laporan Riwayat Transaksi Finance</p>
                    <p class="subtitle">Daftar lengkap transaksi booking ruangan &amp; pesanan menu pelanggan beserta status pembayarannya</p>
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

    <div class="section-title">Ringkasan Riwayat Transaksi</div>
    <table class="summary-table">
        <tr>
            <td class="summary-cell">
                <div class="summary-card">
                    <span class="summary-label">Total Transaksi</span>
                    <span class="summary-value">{{ number_format($totalCount, 0, ',', '.') }} Transaksi</span>
                    <span class="summary-sub">Total nilai: Rp {{ number_format($totalAmount, 0, ',', '.') }}</span>
                </div>
            </td>
            <td class="summary-cell">
                <div class="summary-card primary">
                    <span class="summary-label">Transaksi Terbayar / Aktif</span>
                    <span class="summary-value">Rp {{ number_format($paidAmount, 0, ',', '.') }}</span>
                    <span class="summary-sub">{{ number_format($paidCount, 0, ',', '.') }} transaksi (Booked / Check-in / Disiapkan / Selesai)</span>
                </div>
            </td>
            <td class="summary-cell">
                <div class="summary-card">
                    <span class="summary-label">Menunggu Pembayaran</span>
                    <span class="summary-value value-amber">Rp {{ number_format($pendingAmount, 0, ',', '.') }}</span>
                    <span class="summary-sub">{{ number_format($pendingCount, 0, ',', '.') }} transaksi menunggu pembayaran</span>
                </div>
            </td>
            <td class="summary-cell">
                <div class="summary-card">
                    <span class="summary-label">Batal / Kedaluwarsa / No Show</span>
                    <span class="summary-value value-red">{{ number_format($cancelledCount, 0, ',', '.') }} Transaksi</span>
                    <span class="summary-sub">Tidak masuk pemasukan terbayar</span>
                </div>
            </td>
        </tr>
    </table>

    <div class="section-title">Daftar Riwayat Transaksi ({{ $totalCount }} Transaksi)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 4%;">No</th>
                <th style="width: 14%;">Nomor Pesanan</th>
                <th style="width: 14%;">Tanggal &amp; Waktu</th>
                <th style="width: 14%;">Nama Pelanggan</th>
                <th style="width: 22%;">Nama Ruangan / Pesanan</th>
                <th style="width: 11%;">Metode Bayar</th>
                <th class="text-center" style="width: 11%;">Status</th>
                <th class="text-right" style="width: 10%;">Total Bayar</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $index => $row)
                @php
                    $statusKey = (string) ($row['status_key'] ?? '');
                    $pillClass = (string) ($row['pdf_pill_class'] ?? match (true) {
                        in_array($statusKey, ['booked', 'check_in', 'check_out', 'telah_disajikan', 'terkonfirmasi', 'checkin', 'selesai'], true) => 'status-paid',
                        in_array($statusKey, ['menunggu_pembayaran', 'disiapkan'], true) => 'status-pending',
                        default => 'status-cancelled',
                    });
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td><strong>{{ $row['code'] }}</strong></td>
                    <td>{{ $row['date_label'] }}</td>
                    <td>{{ $row['customer'] }}</td>
                    <td>{{ $row['room'] }}</td>
                    <td>{{ $row['method'] }}</td>
                    <td class="text-center">
                        <span class="status-pill {{ $pillClass }}">{{ $row['status'] }}</span>
                    </td>
                    <td class="text-right nowrap"><strong>Rp {{ number_format((int) $row['total'], 0, ',', '.') }}</strong></td>
                </tr>
            @empty
                <tr class="empty-row">
                    <td colspan="8">Tidak ada riwayat transaksi yang cocok dengan filter yang dipilih.</td>
                </tr>
            @endforelse

            @if ($totalCount > 0)
                <tr class="total-row">
                    <td colspan="7" class="text-right">TOTAL NILAI TRANSAKSI ({{ $totalCount }} TRANSAKSI)</td>
                    <td class="text-right nowrap">Rp {{ number_format($totalAmount, 0, ',', '.') }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini dihasilkan secara otomatis dari Dashboard Finance Pangrango Space pada {{ $exportedAt }}.
    </div>
</body>
</html>
