<x-mail::message>
# Pembayaran berhasil

Hai {{ $reservasi->user->nama }}, pembayaran kamu sudah terverifikasi. Reservasi menunggu persetujuan admin.

| Detail | Value |
|:--|:--|
| Reservasi | #{{ $reservasi->id }} |
| Lapangan | {{ $reservasi->lapangan->nama }} |
| Jadwal | {{ $reservasi->tanggal->format('d M Y') }}, {{ substr($reservasi->jam_mulai, 0, 5) }} - {{ substr($reservasi->jam_selesai, 0, 5) }} |
| Total | Rp {{ number_format($reservasi->total_harga, 0, ',', '.') }} |
| Pembayaran | Berhasil |
| Status reservasi | Menunggu persetujuan admin |

<x-mail::button :url="route('transactions.show', $reservasi)">
LIHAT DETAIL RESERVASI
</x-mail::button>
</x-mail::message>
