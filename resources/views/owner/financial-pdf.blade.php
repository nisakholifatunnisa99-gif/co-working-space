<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan Owner — Pangrango Space</title>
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
            font-size: 10.5px;
            font-weight: bold;
            color: #1B3800;
            margin: 14px 0 6px 0;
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
            padding: 8px 9px;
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
            margin-bottom: 4px;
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
        .value-red {
            color: #dc2626;
            font-weight: bold;
        }
        .status-pill {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 10px;
            font-size: 7.5px;
            font-weight: bold;
        }
        .status-approved {
            background-color: #D7F59E;
            color: #1B3800;
        }
        .status-pending {
            background-color: #ffedd5;
            color: #c2410c;
        }
        .status-rejected {
            background-color: #fee2e2;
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
        .total-row td {
            background-color: #D7F59E !important;
            color: #1B3800;
            font-weight: bold;
            border-top: 1.5px solid #1B3800;
        }
        .empty-row td {
            text-align: center;
            color: #6b7280;
            padding: 16px;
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
    @php
        $totalIncome = (int) ($summary['total_income'] ?? 0);
        $approvedRefundTotal = (int) ($summary['approved_refund_total'] ?? 0);
        $allRefundTotal = (int) ($summary['all_refund_total'] ?? 0);
        $netIncome = (int) ($summary['net_income'] ?? ($totalIncome - $approvedRefundTotal));
        $txCount = count($transactions);
        $refundCount = count($refunds);
        $pendingRefundCount = (int) ($summary['pending_refund_count'] ?? 0);
    @endphp

    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <p class="brand">Pangrango Space — Laporan Keuangan Owner</p>
                    <p class="subtitle">Ringkasan pendapatan, rincian transaksi pembayaran, dan rincian refund</p>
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

    <div class="section-title">Rekap Keuangan</div>
    <table class="summary-table">
        <tr>
            <td class="summary-cell">
                <div class="summary-card">
                    <span class="summary-label">Pemasukan Kotor</span>
                    <span class="summary-value">Rp {{ number_format($totalIncome, 0, ',', '.') }}</span>
                    <span class="summary-sub">{{ number_format($txCount, 0, ',', '.') }} transaksi lunas</span>
                </div>
            </td>
            <td class="summary-cell">
                <div class="summary-card">
                    <span class="summary-label">Refund Disetujui / Cair</span>
                    <span class="summary-value value-red">Rp {{ number_format($approvedRefundTotal, 0, ',', '.') }}</span>
                    <span class="summary-sub">{{ number_format($pendingRefundCount, 0, ',', '.') }} menunggu keputusan</span>
                </div>
            </td>
            <td class="summary-cell">
                <div class="summary-card primary">
                    <span class="summary-label">Pendapatan Bersih (Net)</span>
                    <span class="summary-value">{{ $netIncome < 0 ? '-Rp ' : 'Rp ' }}{{ number_format(abs($netIncome), 0, ',', '.') }}</span>
                    <span class="summary-sub">Pemasukan - refund cair</span>
                </div>
            </td>
            <td class="summary-cell">
                <div class="summary-card">
                    <span class="summary-label">Total Pengajuan Refund</span>
                    <span class="summary-value">Rp {{ number_format($allRefundTotal, 0, ',', '.') }}</span>
                    <span class="summary-sub">{{ number_format($refundCount, 0, ',', '.') }} total pengajuan</span>
                </div>
            </td>
        </tr>
    </table>

    <div class="section-title">Rincian Transaksi Pembayaran ({{ $txCount }} Transaksi)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 4%;">No</th>
                <th style="width: 15%;">Kode Transaksi</th>
                <th style="width: 29%;">Nama Ruangan / Pesanan</th>
                <th style="width: 15%;">Pembeli</th>
                <th style="width: 12%;">Metode Bayar</th>
                <th class="text-center" style="width: 14%;">Waktu Bayar</th>
                <th class="text-right" style="width: 11%;">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $index => $row)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td><strong>{{ $row['code'] }}</strong></td>
                    <td>{{ $row['room'] }}</td>
                    <td>{{ $row['buyer'] }}</td>
                    <td>{{ $row['method'] }}</td>
                    <td class="text-center">{{ $row['paid_at'] }}</td>
                    <td class="text-right nowrap"><strong>Rp {{ number_format((int) $row['amount'], 0, ',', '.') }}</strong></td>
                </tr>
            @empty
                <tr class="empty-row">
                    <td colspan="7">Tidak ada transaksi pembayaran yang cocok dengan filter yang dipilih.</td>
                </tr>
            @endforelse

            @if ($txCount > 0)
                <tr class="total-row">
                    <td colspan="6" class="text-right">TOTAL PEMASUKAN PEMBAYARAN</td>
                    <td class="text-right nowrap">Rp {{ number_format($totalIncome, 0, ',', '.') }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="section-title">Rincian Refund ({{ $refundCount }} Pengajuan)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 4%;">No</th>
                <th style="width: 17%;">Kode Refund / Transaksi</th>
                <th style="width: 28%;">Nama Ruangan / Pesanan</th>
                <th style="width: 15%;">Nama Customer</th>
                <th class="text-center" style="width: 11%;">Tanggal</th>
                <th class="text-center" style="width: 12%;">Status</th>
                <th class="text-right" style="width: 13%;">Nominal Refund</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($refunds as $index => $row)
                @php
                    $statusKey = (string) ($row['status_key'] ?? '');
                    $pillClass = match ($statusKey) {
                        'disetujui', 'berhasil' => 'status-approved',
                        'ditolak', 'gagal' => 'status-rejected',
                        default => 'status-pending',
                    };
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $row['refund_code'] ?: $row['code'] }}</strong>
                        @if (!empty($row['refund_code']) && !empty($row['code']) && $row['refund_code'] !== $row['code'])
                            <br><span style="color:#6b7280; font-size:7px;">{{ $row['code'] }}</span>
                        @endif
                    </td>
                    <td>{{ $row['room'] }}</td>
                    <td>{{ $row['customer'] }}</td>
                    <td class="text-center">{{ $row['date_label'] }}</td>
                    <td class="text-center">
                        <span class="status-pill {{ $pillClass }}">{{ $row['status'] }}</span>
                    </td>
                    <td class="text-right nowrap value-red">Rp {{ number_format((int) $row['amount'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr class="empty-row">
                    <td colspan="7">Tidak ada data refund yang cocok dengan filter yang dipilih.</td>
                </tr>
            @endforelse

            @if ($refundCount > 0)
                <tr class="total-row">
                    <td colspan="6" class="text-right">TOTAL NOMINAL PENGAJUAN REFUND</td>
                    <td class="text-right nowrap">Rp {{ number_format($allRefundTotal, 0, ',', '.') }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini dihasilkan secara otomatis dari Dashboard Owner Pangrango Space pada {{ $exportedAt }}.
    </div>
</body>
</html>
