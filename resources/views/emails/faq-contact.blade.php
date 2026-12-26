<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Baru dari Halaman FAQ — Pangrango Space</title>
</head>
<body style="margin:0;padding:0;background-color:#F4F6EE;font-family:Inter,Arial,Helvetica,sans-serif;color:#1B3800;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:28px 16px;background-color:#F4F6EE;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background-color:#FFFFFF;border-radius:20px;border:1px solid #C3E69A;overflow:hidden;">
                    <tr>
                        <td style="background-color:#1B3800;padding:24px 28px;">
                            <p style="margin:0;font-size:11px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:#94DD22;">
                                Pangrango Space · Form Kontak FAQ
                            </p>
                            <h1 style="margin:6px 0 0;font-size:20px;font-weight:800;color:#FFFFFF;line-height:1.3;">
                                Pesan Pengunjung Baru
                            </h1>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:24px 28px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F8FAF4;border:1px solid #E2E8F0;border-radius:14px;padding:16px;">
                                <tr>
                                    <td style="padding:4px 0;font-size:12px;color:#64748B;width:120px;">Nama Pengirim</td>
                                    <td style="padding:4px 0;font-size:13px;font-weight:700;color:#1B3800;">{{ $senderName }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:4px 0;font-size:12px;color:#64748B;">Email Pengirim</td>
                                    <td style="padding:4px 0;font-size:13px;font-weight:600;color:#1B3800;">
                                        <a href="mailto:{{ $senderEmail }}" style="color:#1B3800;">{{ $senderEmail }}</a>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:4px 0;font-size:12px;color:#64748B;">Subjek</td>
                                    <td style="padding:4px 0;font-size:13px;font-weight:700;color:#1B3800;">{{ $subjectLine }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:4px 0;font-size:12px;color:#64748B;">Waktu Kirim</td>
                                    <td style="padding:4px 0;font-size:12px;color:#475569;">{{ $sentAtWib }}</td>
                                </tr>
                            </table>

                            <div style="margin-top:20px;">
                                <p style="margin:0 0 8px;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:#64748B;">
                                    Isi Pesan
                                </p>
                                <div style="padding:16px;border-left:3px solid #94DD22;background-color:#FFFFFF;border-top:1px solid #E2E8F0;border-right:1px solid #E2E8F0;border-bottom:1px solid #E2E8F0;border-radius:0 12px 12px 0;font-size:13px;line-height:1.7;color:#334155;white-space:pre-line;">{{ $messageBody }}</div>
                            </div>

                            <p style="margin:22px 0 0;font-size:12px;color:#64748B;line-height:1.6;">
                                Klik tombol <strong>Balas (Reply)</strong> di aplikasi email Anda untuk membalas langsung ke <strong>{{ $senderEmail }}</strong>.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:16px 28px;background-color:#F4F6EE;border-top:1px solid #E2E8F0;text-align:center;font-size:11px;color:#64748B;">
                            Pangrango Space Coffee &amp; Work · Graha Kartika Pratama Blok F2 No. 11, Bojong Gede, Bogor
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
