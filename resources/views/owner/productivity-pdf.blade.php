<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Produktivitas Akun — Pangrango Space</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #1f2937; font-size: 9px; margin: 0; }
        h1 { margin: 0; font-size: 15px; color: #1B3800; }
        .meta { margin-top: 4px; color: #555; font-size: 8.5px; }
        .summary { margin-top: 12px; width: 100%; border-collapse: collapse; }
        .summary td { border: 1px solid #d1d5db; padding: 6px 8px; }
        .summary .label { background: #F4F6EE; font-weight: bold; color: #1B3800; width: 20%; }
        .section-title { margin: 14px 0 6px; font-size: 10px; font-weight: bold; color: #1B3800; background: #D7F59E; padding: 5px 8px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #1B3800; color: #fff; text-align: left; padding: 6px; font-size: 8px; }
        td { border: 1px solid #d1d5db; padding: 5px 6px; vertical-align: top; font-size: 8px; }
        tr:nth-child(even) td { background: #F8FAF4; }
        .center { text-align: center; }
        .muted { color: #6b7280; }
        .footer { margin-top: 12px; color: #6b7280; font-size: 7.5px; line-height: 1.5; }
    </style>
</head>
<body>
    <h1>LAPORAN PRODUKTIVITAS AKUN — PANGRANGO SPACE</h1>
    <div class="meta">
        Periode: {{ $periodLabel ?? 'Semua Data' }} · Filter: {{ $filterSummary ?? 'Semua Akun Staf' }}<br>
        Dicetak: {{ $exportedBy ?? 'Owner' }} ({{ $exportedAt ?? now()->format('d M Y, H:i').' WIB' }})
    </div>

    @php $summary = $summary ?? []; @endphp
    <table class="summary">
        <tr>
            <td class="label">Total Akun Staf</td>
            <td>{{ $summary['total_accounts'] ?? 0 }}</td>
            <td class="label">Akun dengan Aktivitas</td>
            <td>{{ $summary['active_accounts'] ?? 0 }}</td>
            <td class="label">Total Aktivitas</td>
            <td>{{ $summary['total_activities'] ?? 0 }}</td>
        </tr>
        <tr>
            <td class="label">Total Waktu Aktif</td>
            <td>{{ $summary['total_active_label'] ?? '0m' }}</td>
            <td class="label">Rata-rata per Akun</td>
            <td>{{ $summary['avg_active_label'] ?? '0m' }}</td>
            <td class="label">Produktif / Cukup / Kurang / Tidak Aktif</td>
            <td>
                {{ $summary['status_counts']['produktif'] ?? 0 }} /
                {{ $summary['status_counts']['cukup'] ?? 0 }} /
                {{ $summary['status_counts']['kurang'] ?? 0 }} /
                {{ $summary['status_counts']['tidak_aktif'] ?? 0 }}
            </td>
        </tr>
    </table>

    <div class="section-title">RINCIAN PRODUKTIVITAS PER AKUN</div>
    <table>
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 15%;">Nama Akun</th>
                <th style="width: 18%;">Email</th>
                <th style="width: 8%;">Role</th>
                <th style="width: 13%;">Mulai Aktif</th>
                <th style="width: 13%;">Terakhir Aktif</th>
                <th style="width: 9%;" class="center">Total Waktu Aktif</th>
                <th style="width: 12%;" class="center">Status Produktivitas</th>
                <th style="width: 8%;" class="center">Aktivitas</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows ?? [] as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td><strong>{{ $row['nama'] }}</strong><br><span class="muted">Akun: {{ $row['status_akun'] }}</span></td>
                    <td>{{ $row['email'] }}</td>
                    <td>{{ $row['role'] }}</td>
                    <td>{{ $row['mulai_aktif'] }}</td>
                    <td>{{ $row['terakhir_aktif'] }}</td>
                    <td class="center"><strong>{{ $row['total_waktu_aktif'] }}</strong></td>
                    <td class="center">{{ $row['status_produktivitas'] }}</td>
                    <td class="center">{{ $row['activity_count'] }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="center">Tidak ada akun staf yang cocok dengan filter yang dipilih.</td></tr>
            @endforelse
        </tbody>
    </table>

    @php
        $printed = 0;
    @endphp
    <div class="section-title">DETAIL AKTIVITAS (SUMBER: log_audit)</div>
    <table>
        <thead>
            <tr>
                <th style="width: 15%;">Nama Akun</th>
                <th style="width: 14%;">Waktu</th>
                <th style="width: 13%;">Aksi</th>
                <th style="width: 14%;">Modul</th>
                <th style="width: 44%;">Detail</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows ?? [] as $row)
                @foreach ($row['activities'] ?? [] as $activity)
                    @if ($printed >= 120)
                        @break
                    @endif
                    @php $printed++; @endphp
                    <tr>
                        <td>{{ $row['nama'] }}</td>
                        <td>{{ $activity['waktu'] }} WIB</td>
                        <td>{{ $activity['aksi'] }}</td>
                        <td>{{ $activity['modul'] }}</td>
                        <td>{{ $activity['detail'] }}</td>
                    </tr>
                @endforeach
            @endforeach
            @if ($printed === 0)
                <tr><td colspan="5" class="center">Belum ada aktivitas tercatat pada periode ini.</td></tr>
            @endif
        </tbody>
    </table>

    <div class="footer">
        {{ $activitySourceNote ?? '' }}<br>
        @foreach ($statusLegend ?? [] as $legend)
            {{ $legend['label'] }}: {{ $legend['rule'] }} &nbsp;
        @endforeach
    </div>
</body>
</html>
