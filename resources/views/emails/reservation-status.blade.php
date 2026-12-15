<x-mail::message>
@if ($status === 'disetujui')
# Reservasi disetujui

Hai {{ $reservasi->user->nama }}, reservasi kamu sudah disetujui oleh admin MILL PADEL.
@else
# Reservasi kedaluwarsa

Hai {{ $reservasi->user->nama }}, reservasi kamu kedaluwarsa karena batas waktu pembayaran 15 menit telah berakhir.

@if ($reservasi->pembayaran?->status === 'paid')
Pembayaran tercatat setelah batas waktu reservasi berakhir. Reservasi tetap kedaluwarsa dan perlu rekonsiliasi manual. Silakan hubungi admin dengan menyertakan nomor reservasi.
@else
Jika masih ingin bermain pada jadwal tersebut, silakan buat reservasi baru dan selesaikan pembayaran sebelum batas waktunya.
@endif
@endif

| Detail | Value |
|:--|:--|
| Reservasi | #{{ $reservasi->id }} |
| Lapangan | {{ $reservasi->lapangan->nama }} |
| Jadwal | {{ $reservasi->tanggal->format('d M Y') }}, {{ substr($reservasi->jam_mulai, 0, 5) }} - {{ substr($reservasi->jam_selesai, 0, 5) }} |
| Total | Rp {{ number_format($reservasi->total_harga, 0, ',', '.') }} |

<x-mail::button :url="route('transactions.show', $reservasi)">
LIHAT DETAIL RESERVASI
</x-mail::button>
</x-mail::message>
