<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Booking Terkonfirmasi — {{ $transaksi->kode_transaksi }}</title>
</head>
<body style="margin:0;padding:24px;background-color:#F7F9F5;font-family:'Inter',Arial,sans-serif;color:#333333;">
    @php
        $mulaiWib = $transaksi->waktu_mulai?->copy()->timezone('Asia/Jakarta');
        $selesaiWib = $transaksi->waktu_selesai?->copy()->timezone('Asia/Jakarta');
        $seatCodes = $transaksi->detailKursi->map(fn ($dk) => $dk->kursi?->kode_kursi)->filter()->implode(', ');
    @endphp
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background:#FFFFFF;border-radius:16px;border:1px solid #E2E8F0;overflow:hidden;">
        <tr>
            <td style="background-color:#1B3800;padding:24px 28px;">
                <p style="margin:0;color:#94DD22;font-size:12px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;">
                    Pangrango Space &bull; Coffee &amp; Work
                </p>
                <h1 style="margin:8px 0 0;color:#FFFFFF;font-size:20px;font-weight:800;">
                    Booking Anda Terkonfirmasi!
                </h1>
            </td>
        </tr>
        <tr>
            <td style="padding:28px;">
                <p style="margin:0 0 14px;font-size:14px;line-height:1.6;">
                    Halo <strong>{{ $transaksi->nama_tamu ?? $transaksi->pelanggan?->nama }}</strong>,
                </p>
                <p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#475569;">
                    Pembayaran Anda telah kami terima. Tunjukkan kode booking / QR E-Ticket berikut kepada kasir saat tiba di lokasi untuk proses check-in.
                </p>

                <div style="margin:20px 0;padding:18px;background-color:#F4F6EE;border:2px dashed #94DD22;border-radius:12px;text-align:center;">
                    <p style="margin:0 0 6px;font-size:11px;font-weight:700;color:#5b8e09;text-transform:uppercase;letter-spacing:0.08em;">
                        Kode E-Ticket / QR Check-in
                    </p>
                    <p style="margin:0;font-size:24px;font-weight:800;letter-spacing:0.12em;color:#1B3800;font-family:monospace;">
                        {{ $transaksi->kode_transaksi }}
                    </p>
                    @if ($transaksi->nomor_invoice)
                        <p style="margin:6px 0 0;font-size:12px;color:#475569;">
                            Invoice: <strong>{{ $transaksi->nomor_invoice }}</strong>
                        </p>
                    @endif
                </div>

                <table role="presentation" width="100%" cellspacing="0" cellpadding="6" style="font-size:13px;border-collapse:collapse;">
                    <tr>
                        <td style="color:#64748B;">Ruangan</td>
                        <td style="text-align:right;font-weight:700;color:#1B3800;">{{ $transaksi->ruangan?->nama_ruangan }}</td>
                    </tr>
                    <tr>
                        <td style="color:#64748B;">Tanggal &amp; Jam</td>
                        <td style="text-align:right;font-weight:700;color:#1B3800;">
                            {{ $mulaiWib?->format('d M Y, H:i') }} – {{ $selesaiWib?->format('H:i') }} WIB
                        </td>
                    </tr>
                    @if ($seatCodes !== '')
                        <tr>
                            <td style="color:#64748B;">Kursi</td>
                            <td style="text-align:right;font-weight:700;color:#1B3800;">{{ $seatCodes }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td style="color:#64748B;">Total Dibayar</td>
                        <td style="text-align:right;font-weight:800;color:#1B3800;">
                            Rp{{ number_format((int) $transaksi->total_bayar, 0, ',', '.') }}
                        </td>
                    </tr>
                </table>

                <p style="margin:20px 0 0;font-size:12px;color:#64748B;line-height:1.6;">
                    Check-in dibuka mulai 30 menit sebelum jadwal mulai. Anda juga dapat mencetak struk &amp; QR Code langsung dari Dashboard Pelanggan.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
