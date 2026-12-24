Halo {{ $booking->customer_name }},

@if($isPaid)
Pembayaran Anda untuk Jeep Wukirsari telah terkonfirmasi.
@else
Pesanan Anda di Jeep Wukirsari berhasil dibuat.
@endif

Kode Booking: {{ $booking->booking_code }}
Paket: {{ $booking->package?->name ?? '-' }}
Tanggal: {{ $booking->trip_date ? $booking->trip_date->format('d/m/Y') : '-' }}
Sesi: {{ $booking->slot?->slot_label ?? '-' }}
Jumlah Jeep: {{ $booking->jeep_quantity }} Unit
@if($booking->remaining_amount > 0)
Sisa Bayar di Loket: Rp {{ number_format($booking->remaining_amount, 0, ',', '.') }}
@endif

@if($isPaid)
Buka & unduh E-Tiket resmi Anda di:
{{ $actionUrl }}

Mohon segera unduh E-Tiket sebagai cadangan saat tiba di basecamp.
@elseif(!empty($isCashPending))
Buka QR Check-in Kasir (BELUM LUNAS) di:
{{ $actionUrl }}

Tunjukkan QR atau kode booking ini kepada kasir basecamp. E-Tiket resmi akan dikirim otomatis setelah pembayaran diterima.
@else
Setelah pembayaran terkonfirmasi, E-Tiket resmi akan dikirim otomatis ke email ini.
@endif
