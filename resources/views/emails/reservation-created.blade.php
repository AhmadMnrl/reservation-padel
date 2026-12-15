<x-mail::message>
# Reservasi diterima

Hai {{ $reservasi->user->nama }}, reservasi lapangan kamu sudah tercatat dan menunggu pembayaran.

| Detail | Value |
|:--|:--|
| Reservasi | #{{ $reservasi->id }} |
| Lapangan | {{ $reservasi->lapangan->nama }} |
| Jadwal | {{ $reservasi->tanggal->format('d M Y') }}, {{ substr($reservasi->jam_mulai, 0, 5) }} - {{ substr($reservasi->jam_selesai, 0, 5) }} |
| Total | Rp {{ number_format($reservasi->total_harga, 0, ',', '.') }} |
| Batas pembayaran | 15 menit sejak reservasi dibuat |

Selesaikan pembayaran melalui halaman transaksi sebelum batas waktu berakhir.

<x-mail::button :url="route('transactions.show', $reservasi)">
LIHAT DAN BAYAR RESERVASI
</x-mail::button>
</x-mail::message>
