<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $isAddition ? 'Penambahan Poin Reward' : 'Pengurangan Poin Reward' }} — Pangrango Space</title>
</head>
<body style="margin:0;padding:0;background-color:#F4F6EE;font-family:'Inter',Arial,Helvetica,sans-serif;color:#1B3800;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:28px 16px;background-color:#F4F6EE;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:580px;background-color:#FFFFFF;border-radius:18px;border:1px solid #D7E6BE;overflow:hidden;">
                    <tr>
                        <td style="background-color:#1B3800;padding:24px 28px;">
                            <p style="margin:0;font-size:11px;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;color:#94DD22;">
                                Pangrango Space &bull; Poin Reward
                            </p>
                            <h1 style="margin:8px 0 0;font-size:21px;font-weight:800;color:#FFFFFF;line-height:1.3;">
                                {{ $isAddition ? 'Poin Reward Anda Bertambah!' : 'Poin Reward Anda Digunakan' }}
                            </h1>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#1B3800;">
                                Halo <strong>{{ $pengguna->nama }}</strong>,
                            </p>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#475569;">
                                @if ($isAddition)
                                    Terima kasih telah bertransaksi bersama Pangrango Space. Saldo poin reward Anda baru saja bertambah dengan rincian berikut:
                                @else
                                    Kami menginformasikan bahwa saldo poin reward Anda baru saja mengalami pengurangan dengan rincian berikut:
                                @endif
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 22px;background-color:#F4F6EE;border:1px solid {{ $isAddition ? '#B8E986' : '#FECACA' }};border-radius:14px;overflow:hidden;">
                                <tr>
                                    <td align="center" style="padding:20px 20px 14px;">
                                        @if ($isAddition)
                                            <span style="display:inline-block;padding:5px 14px;border-radius:999px;background-color:#DCFCE7;border:1px solid #86EFAC;color:#166534;font-size:12px;font-weight:700;letter-spacing:0.03em;">
                                                Penambahan Poin
                                            </span>
                                        @else
                                            <span style="display:inline-block;padding:5px 14px;border-radius:999px;background-color:#FEF2F2;border:1px solid #FECACA;color:#B91C1C;font-size:12px;font-weight:700;letter-spacing:0.03em;">
                                                Pengurangan Poin
                                            </span>
                                        @endif

                                        <p style="margin:12px 0 0;font-size:32px;font-weight:800;line-height:1.15;color:{{ $isAddition ? '#1B3800' : '#B91C1C' }};">
                                            {{ $formattedDelta }} Poin
                                        </p>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:0 16px 16px;">
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#FFFFFF;border-radius:10px;border:1px solid #E2E8F0;">
                                            <tr>
                                                <td width="50%" align="center" style="padding:12px 10px;border-right:1px solid #E2E8F0;">
                                                    <p style="margin:0;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;color:#64748B;">
                                                        Saldo Sebelum
                                                    </p>
                                                    <p style="margin:4px 0 0;font-size:16px;font-weight:700;color:#475569;">
                                                        {{ number_format($saldoSebelum, 0, ',', '.') }} Poin
                                                    </p>
                                                </td>
                                                <td width="50%" align="center" style="padding:12px 10px;">
                                                    <p style="margin:0;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;color:#64748B;">
                                                        Saldo Sekarang
                                                    </p>
                                                    <p style="margin:4px 0 0;font-size:16px;font-weight:800;color:#1B3800;">
                                                        {{ number_format($saldoSesudah, 0, ',', '.') }} Poin
                                                    </p>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="8" style="font-size:13px;border-collapse:collapse;border-top:1px solid #E2E8F0;border-bottom:1px solid #E2E8F0;">
                                <tr>
                                    <td style="color:#64748B;width:40%;padding-left:0;">Jenis Mutasi</td>
                                    <td style="text-align:right;font-weight:700;color:#1B3800;padding-right:0;">{{ $jenisLabel }}</td>
                                </tr>
                                @if ($kodeTransaksi)
                                    <tr>
                                        <td style="color:#64748B;border-top:1px solid #F1F5F9;padding-left:0;">Kode Transaksi</td>
                                        <td style="text-align:right;font-weight:700;color:#1B3800;font-family:monospace;border-top:1px solid #F1F5F9;padding-right:0;">
                                            {{ $kodeTransaksi }}
                                        </td>
                                    </tr>
                                @endif
                                @if ($nomorInvoice)
                                    <tr>
                                        <td style="color:#64748B;border-top:1px solid #F1F5F9;padding-left:0;">Nomor Invoice</td>
                                        <td style="text-align:right;font-weight:600;color:#334155;border-top:1px solid #F1F5F9;padding-right:0;">
                                            {{ $nomorInvoice }}
                                        </td>
                                    </tr>
                                @endif
                                <tr>
                                    <td style="color:#64748B;border-top:1px solid #F1F5F9;padding-left:0;vertical-align:top;">Keterangan</td>
                                    <td style="text-align:right;font-weight:600;color:#334155;border-top:1px solid #F1F5F9;padding-right:0;">
                                        {{ $mutasi->keterangan }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="color:#64748B;border-top:1px solid #F1F5F9;padding-left:0;">Tanggal &amp; Waktu</td>
                                    <td style="text-align:right;font-weight:600;color:#334155;border-top:1px solid #F1F5F9;padding-right:0;">
                                        {{ $waktuWib }}
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-top:24px;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $riwayatPoinUrl }}" style="display:inline-block;padding:12px 24px;background-color:#1B3800;color:#94DD22;font-size:13px;font-weight:700;text-decoration:none;border-radius:10px;">
                                            Lihat Riwayat Poin Saya
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:20px 0 0;font-size:12px;color:#64748B;line-height:1.6;text-align:center;">
                                Jika Anda merasa tidak mengenali aktivitas poin ini, silakan hubungi tim Pangrango Space.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:16px 28px;background-color:#F4F6EE;border-top:1px solid #E2E8F0;text-align:center;font-size:11px;color:#64748B;line-height:1.5;">
                            Pangrango Space Coffee &amp; Work &bull; Graha Kartika Pratama Blok F2 No. 11, Bojong Gede, Bogor<br>
                            Email notifikasi otomatis untuk setiap penambahan dan pengurangan poin reward.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
