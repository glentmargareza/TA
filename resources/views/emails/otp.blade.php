<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kode Verifikasi OTP</title>
</head>
<body style="margin:0; padding:0; background-color:#F7F7F2; font-family:'Segoe UI', Roboto, Arial, sans-serif; color:#19231A;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F7F7F2; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:480px; background-color:#FFFFFF; border:1px solid #E2EAE3; border-radius:20px; overflow:hidden;">
                    <tr>
                        <td style="background-color:#1E3F20; padding:24px 28px; text-align:center;">
                            @php
                                $logoPath = public_path('img/logo-email.png');
                                $logoSrc = (isset($message) && file_exists($logoPath))
                                    ? $message->embed($logoPath)
                                    : asset('img/logo-email.png');
                            @endphp
                            <div style="display:inline-block; background-color:#FFFFFF; border-radius:12px; padding:6px 8px; margin-bottom:10px;">
                                <img src="{{ $logoSrc }}" alt="Logo Jeep Wukirsari" width="48" style="display:block; width:48px; height:auto; border:0;">
                            </div>
                            <h1 style="margin:0; font-size:20px; font-weight:800; color:#FFFFFF; letter-spacing:-0.01em;">Jeep Wukirsari Adventure</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px 28px;">
                            <p style="margin:0 0 12px 0; font-size:15px; line-height:1.5; color:#19231A;">
                                Halo <strong>{{ $name }}</strong>,
                            </p>
                            <p style="margin:0 0 24px 0; font-size:14px; line-height:1.6; color:#526054;">
                                Gunakan kode verifikasi (OTP) berikut untuk menyelesaikan pendaftaran atau masuk ke akun Anda:
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 24px 0;">
                                <tr>
                                    <td align="center" style="background-color:#E8EFE9; border:2px dashed #1E3F20; border-radius:16px; padding:22px 16px;">
                                        <span style="display:inline-block; font-family:'Courier New', Courier, monospace; font-size:40px; font-weight:900; letter-spacing:0.28em; color:#1E3F20; line-height:1.2; user-select:all; -webkit-user-select:all; -moz-user-select:all;">{{ $code }}</span>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 10px 0; font-size:13px; line-height:1.6; color:#526054; text-align:center;">
                                Kode ini berlaku selama <strong style="color:#19231A;">{{ $minutes }} menit</strong>.
                            </p>
                            <p style="margin:0; font-size:12px; line-height:1.6; color:#8A3429; background-color:#FEF2F2; border:1px solid #FECACA; border-radius:10px; padding:12px 14px; text-align:center;">
                                <strong>Penting:</strong> Jangan bagikan kode ini kepada siapa pun, termasuk pihak yang mengaku dari Jeep Wukirsari.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 28px; background-color:#F7F7F2; border-top:1px solid #E2EAE3; text-align:center;">
                            <p style="margin:0; font-size:12px; color:#526054;">
                                Basecamp Jeep Wukirsari &middot; Cangkringan, Sleman, D.I. Yogyakarta
                            </p>
                            <p style="margin:6px 0 0 0; font-size:11px; color:#5C6B5F;">
                                Jika Anda tidak merasa melakukan permintaan ini, abaikan saja email ini.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
