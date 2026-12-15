<x-mail::message>
# Selamat datang di MILL PADEL, {{ $user->nama }}

Akun kamu sudah aktif. Siap memilih lapangan dan memulai permainan?

<x-mail::button :url="route('login')">
MASUK KE MILL PADEL
</x-mail::button>

Selamat bermain,<br>
MILL PADEL
</x-mail::message>
