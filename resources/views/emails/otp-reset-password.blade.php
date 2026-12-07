<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kode OTP Reset Password — Pangrango Space</title>
</head>
<body style="margin:0;padding:24px;background-color:#F7F9F5;font-family:'Inter',Arial,sans-serif;color:#333333;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;margin:0 auto;background:#FFFFFF;border-radius:16px;border:1px solid #E2E8F0;overflow:hidden;">
        <tr>
            <td style="background-color:#1B3800;padding:24px 28px;">
                <p style="margin:0;color:#94DD22;font-size:12px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;">
                    Pangrango Space &bull; Coffee &amp; Work
                </p>
                <h1 style="margin:8px 0 0;color:#FFFFFF;font-size:20px;font-weight:800;">
                    Verifikasi Reset Password
                </h1>
            </td>
        </tr>
        <tr>
            <td style="padding:28px;">
                <p style="margin:0 0 12px;font-size:14px;line-height:1.6;">
                    Halo <strong>{{ $pengguna->nama }}</strong>,
                </p>
                <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#475569;">
                    Kami menerima permintaan pengaturan ulang password untuk akun Pangrango Space Anda. Masukkan kode OTP 6 digit berikut pada halaman verifikasi:
                </p>

                <div style="margin:24px 0;padding:18px;background-color:#F4F6EE;border:2px dashed #94DD22;border-radius:12px;text-align:center;">
                    <span style="display:inline-block;font-size:32px;font-weight:800;letter-spacing:0.35em;color:#1B3800;font-family:monospace;">
                        {{ $otpCode }}
                    </span>
                </div>

                <p style="margin:0 0 8px;font-size:13px;line-height:1.6;color:#475569;">
                    &bull; Kode ini hanya berlaku selama <strong>{{ $ttlMinutes }} menit</strong>.
                </p>
                <p style="margin:0 0 8px;font-size:13px;line-height:1.6;color:#475569;">
                    &bull; Kode akan hangus otomatis setelah <strong>5 kali</strong> percobaan salah atau jika Anda meminta kode baru.
                </p>
                <p style="margin:0 0 20px;font-size:13px;line-height:1.6;color:#475569;">
                    &bull; Jangan pernah membagikan kode OTP ini kepada siapa pun, termasuk pihak yang mengaku staf Pangrango Space.
                </p>

                <p style="margin:0;font-size:12px;color:#64748B;">
                    Jika Anda tidak merasa mengajukan reset password, abaikan email ini. Password akun Anda tetap aman.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
