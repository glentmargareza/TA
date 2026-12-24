<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $isPaid ? 'E-Tiket Resmi' : 'Ringkasan Pesanan' }} {{ $booking->booking_code }}</title>
</head>
<body style="margin:0; padding:0; background-color:#F7F7F2; font-family:'Segoe UI', Roboto, Arial, sans-serif; color:#19231A;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F7F7F2; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:500px; background-color:#FFFFFF; border:1px solid #E2EAE3; border-radius:20px; overflow:hidden;">
                    <tr>
                        <td style="background-color:#1E3F20; padding:24px 28px; text-align:center;">
                            @php
                                $logoPath = public_path('img/logo-email.png');
                                if (!file_exists($logoPath)) {
                                    $logoPath = base_path('backup-images/img/logo.png');
                                }
                                $logoSrc = (isset($message) && file_exists($logoPath))
                                    ? $message->embed($logoPath)
                                    : asset('img/logo-email.png');
                            @endphp
                            <div style="display:inline-block; background-color:#FFFFFF; border-radius:12px; padding:6px 8px; margin-bottom:10px;">
                                <img src="{{ $logoSrc }}" alt="Logo Jeep Wukirsari" width="48" style="display:block; width:48px; height:auto; border:0;">
                            </div>
                            <h1 style="margin:0; font-size:20px; font-weight:800; color:#FFFFFF;">Jeep Wukirsari Adventure</h1>
                            <p style="margin:6px 0 0 0; font-size:12px; color:#E8EFE9;">{{ $isPaid ? 'E-Tiket Wisata Resmi' : 'Ringkasan Pemesanan' }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 10px 0; font-size:15px; color:#19231A;">Halo <strong>{{ $booking->customer_name }}</strong>,</p>
                            <p style="margin:0 0 20px 0; font-size:14px; line-height:1.6; color:#526054;">
                                @if($isPaid)
                                    Pembayaran Anda telah terkonfirmasi. Simpan email ini atau buka tautan di bawah untuk menampilkan &amp; mengunduh E-Tiket Anda.
                                @elseif(!empty($isCashPending))
                                    Pilihan bayar tunai di loket tercatat (<strong>BELUM LUNAS</strong>). Simpan email ini dan buka tautan di bawah untuk menampilkan <strong>QR Check-in Kasir</strong> saat tiba di basecamp.
                                @else
                                    Pesanan Anda berhasil dibuat. Simpan email ini agar Anda dapat mengakses pesanan kapan saja.
                                @endif
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#E8EFE9; border-radius:14px; padding:16px; margin-bottom:20px;">
                                <tr>
                                    <td align="center">
                                        <span style="display:block; font-size:11px; color:#526054; text-transform:uppercase; letter-spacing:0.12em;">Kode Booking</span>
                                        <span style="display:block; font-family:'Courier New', Courier, monospace; font-size:26px; font-weight:900; letter-spacing:0.15em; color:#1E3F20; margin-top:4px;">{{ $booking->booking_code }}</span>
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="font-size:13px; color:#19231A; border-collapse:collapse; margin-bottom:24px;">
                                <tr>
                                    <td style="padding:8px 0; border-bottom:1px solid #E2EAE3; color:#526054;">Paket Wisata</td>
                                    <td style="padding:8px 0; border-bottom:1px solid #E2EAE3; text-align:right; font-weight:700;">{{ $booking->package?->name ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0; border-bottom:1px solid #E2EAE3; color:#526054;">Tanggal Trip</td>
                                    <td style="padding:8px 0; border-bottom:1px solid #E2EAE3; text-align:right; font-weight:700;">{{ $booking->trip_date ? $booking->trip_date->format('d/m/Y') : '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0; border-bottom:1px solid #E2EAE3; color:#526054;">Sesi Waktu</td>
                                    <td style="padding:8px 0; border-bottom:1px solid #E2EAE3; text-align:right; font-weight:700;">{{ $booking->slot?->slot_label ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0; border-bottom:1px solid #E2EAE3; color:#526054;">Jumlah Jeep</td>
                                    <td style="padding:8px 0; border-bottom:1px solid #E2EAE3; text-align:right; font-weight:700;">{{ $booking->jeep_quantity }} Unit</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0; border-bottom:1px solid #E2EAE3; color:#526054;">Status</td>
                                    <td style="padding:8px 0; border-bottom:1px solid #E2EAE3; text-align:right; font-weight:700; color:#1E3F20;">
                                        @if($booking->booking_status === 'FULL_PAID') LUNAS
                                        @elseif($booking->booking_status === 'DP_PAID') DP TERBAYAR
                                        @else MENUNGGU PEMBAYARAN
                                        @endif
                                    </td>
                                </tr>
                                @if($booking->remaining_amount > 0)
                                <tr>
                                    <td style="padding:8px 0; color:#526054;">Sisa Bayar di Loket</td>
                                    <td style="padding:8px 0; text-align:right; font-weight:700; color:#B45309;">Rp {{ number_format($booking->remaining_amount, 0, ',', '.') }}</td>
                                </tr>
                                @endif
                            </table>

                            @if($isPaid)
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:16px;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $actionUrl }}" style="display:inline-block; background-color:#1E3F20; color:#FFFFFF; text-decoration:none; font-weight:700; font-size:14px; padding:13px 26px; border-radius:999px;">
                                            Buka &amp; Unduh E-Tiket
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:0; font-size:12px; color:#526054; text-align:center; line-height:1.6;">
                                Mohon segera <strong>unduh (download) E-Tiket</strong> sebagai cadangan saat tiba di basecamp.
                            </p>
                            @elseif(!empty($isCashPending))
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:16px;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $actionUrl }}" style="display:inline-block; background-color:#1E3F20; color:#FFFFFF; text-decoration:none; font-weight:700; font-size:14px; padding:13px 26px; border-radius:999px;">
                                            Buka QR Check-in Kasir
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:0; font-size:12px; color:#526054; text-align:center; line-height:1.6;">
                                @if($booking->lock_expires_at)
                                    Batas waktu bayar tunai: <strong>{{ $booking->lock_expires_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</strong>.
                                @endif
                                E-Tiket resmi akan dikirim otomatis setelah kasir menerima pembayaran.
                            </p>
                            @else
                            <p style="margin:0; font-size:12px; color:#526054; text-align:center; line-height:1.6;">
                                Setelah pembayaran selesai, E-Tiket resmi beserta tautan unduhan akan otomatis dikirim ulang ke email ini.
                            </p>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 28px; background-color:#F7F7F2; border-top:1px solid #E2EAE3; text-align:center;">
                            <p style="margin:0; font-size:12px; color:#526054;">Basecamp Jeep Wukirsari &middot; Cangkringan, Sleman, D.I. Yogyakarta</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
