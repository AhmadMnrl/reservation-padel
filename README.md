# MILL PADEL

MILL PADEL adalah platform reservasi lapangan padel dalam satu repository
Laravel dengan React, TypeScript, Inertia.js, Vite, Tailwind CSS, MySQL,
autentikasi sesi Laravel, Midtrans Snap Sandbox, queue, dan scheduler.

Seluruh antarmuka pengguna menggunakan Bahasa Indonesia. Area admin memakai
layout terpisah dari area pemain.

Dokumen ini menjadi panduan instalasi, operasional, dan dokumentasi teknis
proyek. Bagian **Bahan laporan skripsi** berisi fakta implementasi serta
kerangka yang dapat dikembangkan; bagian tersebut bukan pengganti validasi
metodologi, pengujian pengguna, atau persetujuan pembimbing.

## Ringkasan proyek

| Aspek | Keterangan |
|---|---|
| Nama aplikasi | MILL PADEL |
| Jenis aplikasi | Aplikasi web reservasi lapangan padel |
| Pola arsitektur | Monolit Laravel dengan antarmuka React melalui Inertia.js |
| Aktor | Tamu, pemain, admin, dan layanan pembayaran Midtrans |
| Zona waktu aplikasi | `Asia/Jakarta` |
| Status integrasi pembayaran | Midtrans Snap Sandbox secara default |
| Data operasional | Pengguna, lapangan, reservasi, pembayaran, dan jadwal tutup global |

### Tujuan dan ruang lingkup sistem

Sistem menyediakan alur dari penemuan lapangan, pemilihan slot, pencatatan
reservasi, pembayaran, hingga persetujuan reservasi oleh admin. Sistem juga
menyediakan pengelolaan lapangan, hari tutup, status reservasi, serta ringkasan
operasional.

Di luar ruang lingkup implementasi saat ini:

- Pengembalian dana yang diproses admin melalui aplikasi.
- Kalender tutup berbeda untuk masing-masing lapangan (tanggal tutup berlaku
  untuk semua lapangan).
- Pembayaran produksi, sebelum kredensial dan konfigurasi Midtrans produksi
  disediakan dan diuji.
- Notifikasi SMS/WhatsApp.
- Aplikasi native Android/iOS.

## 1. Teknologi dan arsitektur

| Area | Teknologi |
|---|---|
| Backend | Laravel 12, PHP 8.2+ |
| Frontend | React, TypeScript, Inertia.js |
| Styling | Tailwind CSS dan CSS design system MILL PADEL |
| Build | Vite |
| Database | MySQL/MariaDB |
| Authentication | Laravel session authentication |
| Pembayaran | Midtrans Snap Sandbox |
| Queue | Laravel database queue |
| Scheduler | Laravel Scheduler |
| Email | Laravel Mail, Resend API, SMTP, atau log mailer |

```mermaid
flowchart LR
    Browser[Browser React + Inertia] --> Laravel[Laravel Web Routes]
    Laravel --> Auth[Session Auth + Role Middleware]
    Laravel --> Booking[Booking Service]
    Booking --> DB[(MySQL / MariaDB)]
    Laravel --> Midtrans[Midtrans Snap]
    Midtrans --> Webhook[Payment Webhook]
    Webhook --> DB
    Laravel --> Queue[(jobs)]
    Queue --> Mail[Email provider]
    Laravel --> Mail
    Scheduler[Laravel Scheduler] --> DB
```

## 2. Fitur yang tersedia

### Pemain

- Landing page premium dan responsif.
- Registrasi, login, logout, dan dashboard pemain.
- Daftar lapangan dan detail lapangan.
- Pemilihan tanggal, durasi, lapangan, serta slot mulai yang tersedia.
- Jadwal tutup global yang diatur admin untuk semua lapangan saat hari libur atau kendala.
- Penyaringan slot berdasarkan waktu WIB saat ini.
- Booking 1-3 jam, termasuk booking lintas tengah malam.
- Perhitungan harga di server berdasarkan harga lapangan.
- Pembayaran Midtrans Snap.
- Riwayat dan detail transaksi, termasuk identitas pemesan, jadwal, metode,
  nominal, dan waktu pembayaran.
- Pembatalan reservasi yang belum dibayar.
- Status pembayaran dan reservasi yang diperbarui melalui webhook.
- Verifikasi alamat email sebelum akses fitur pemain; tautan verifikasi dikirim
  melalui email dan dibatasi waktu.
- Email sambutan setelah verifikasi, konfirmasi reservasi, dan pembayaran
  berhasil diproses melalui queue.
- Email pemberitahuan saat admin menyetujui reservasi dan saat reservasi
  kedaluwarsa karena batas waktu pembayaran.
- Password registrasi minimal 7 karakter dan wajib mengandung setidaknya satu
  angka.
- Dashboard berisi reservasi mendatang dan total jam bermain yang telah selesai.

### Admin

- Redirect login langsung ke dashboard admin.
- Layout control room dengan sidebar khusus.
- CRUD lapangan.
- Validasi create/update lapangan: nama wajib dan unik (maksimal 120 karakter),
  harga rupiah bulat 0-9.999.999.999, serta status aktif/nonaktif. Hasil
  berhasil dan kesalahan validasi ditampilkan sebagai notifikasi pada area admin.
- Daftar reservasi dengan jadwal, detail metode/waktu pembayaran, filter, dan persetujuan manual.
- Email status reservasi dikirim ke pemain setelah persetujuan admin berhasil.
- Pengaturan hari tutup untuk semua lapangan; tanggal tersebut tidak menerima booking.
- Dashboard statistik operasional.
- Laporan pendapatan dan jumlah reservasi.
- Tidak dapat membuka area pemain, membuat booking pemain, atau membayar transaksi.
- Pembayaran diverifikasi Midtrans; reservasi yang sudah dibayar menunggu persetujuan admin.

## 3. Aktor dan hak akses

| Fitur | Tamu | Pemain | Admin |
|---|:---:|:---:|:---:|
| Landing, daftar lapangan, detail lapangan | Ya | Ya | Dialihkan ke admin |
| Login dan register | Ya | Tidak | Tidak |
| Dashboard pemain | Tidak | Ya | Tidak |
| Melihat ketersediaan | Tidak | Ya | Tidak |
| Membuat reservasi | Tidak | Ya | Tidak |
| Membayar transaksi | Tidak | Ya | Tidak |
| Melihat transaksi milik sendiri | Tidak | Ya | Tidak |
| CRUD lapangan | Tidak | Tidak | Ya |
| Melihat dan menyetujui reservasi | Tidak | Tidak | Ya |
| Mengatur jadwal tutup | Tidak | Tidak | Ya |
| Laporan admin | Tidak | Tidak | Ya |
| Logout | Tidak | Ya | Ya |

```mermaid
flowchart TD
    Guest[Tamu] --> Public[Landing / Courts / Auth]
    Player[Pemain] --> PlayerArea[Dashboard / Booking / Transactions]
    Admin[Admin] --> AdminArea[Admin Dashboard / Courts / Schedules / Reservations / Reports]
    Admin -. ditolak .-> PlayerArea
    Player -. ditolak .-> AdminArea
```

## 4. Use case diagram

```mermaid
flowchart LR
    Guest((Tamu))
    Player((Pemain))
    Admin((Admin))
    Midtrans((Midtrans))
    
    Guest --> UC1[Melihat landing dan lapangan]
    Guest --> UC2[Registrasi / login]
    Player --> UC3[Melihat slot tersedia]
    Player --> UC4[Membuat reservasi]
    Player --> UC5[Membayar dengan Snap]
    Player --> UC6[Melihat riwayat transaksi]
    Player --> UC7[Membatalkan reservasi pending]
    Admin --> UC8[Mengelola lapangan]
    Admin --> UC9[Memantau reservasi]
    Admin --> UC10[Melihat laporan]
    Admin --> UC12[Menyetujui reservasi]
    Admin --> UC13[Mengatur jadwal tutup]
    Midtrans --> UC11[Mengirim notifikasi pembayaran]
    UC5 -. menghasilkan .-> Midtrans
    UC11 -. memverifikasi pembayaran .-> UC5
```

## 5. ERD

```mermaid
erDiagram
    USERS ||--o{ RESERVASI : membuat
    LAPANGAN ||--o{ RESERVASI : memiliki
    RESERVASI ||--|| PEMBAYARAN : memiliki

    USERS {
        bigint id PK
        string nama
        string email UK
        string password
        string role
        datetime email_verified_at
    }
    LAPANGAN {
        bigint id PK
        string nama
        decimal harga_per_jam
        string status
    }
    RESERVASI {
        bigint id PK
        bigint user_id FK
        bigint lapangan_id FK
        date tanggal
        time jam_mulai
        time jam_selesai
        decimal total_harga
        string status
        datetime expires_at
    }
    PEMBAYARAN {
        bigint id PK
        bigint reservasi_id FK UK
        decimal amount
        string status
        string payment_method
        string payment_gateway_id
        datetime paid_at
    }
    JADWAL_TUTUP {
        bigint id PK
        date tanggal UK
        string catatan
    }
```

`jadwal_tutup` adalah kalender penutupan global. Tabel ini tidak memiliki
`lapangan_id`; satu record menutup seluruh lapangan pada tanggal tersebut.
Relasi pembayaran ke reservasi adalah satu-ke-satu melalui
`pembayaran.reservasi_id` yang unik.

### Kamus data inti

| Entitas | Atribut penting | Keterangan |
|---|---|---|
| `users` | `nama`, `email`, `password`, `role` | Identitas akun; role yang dipakai aplikasi adalah `user` dan `admin`. |
| `lapangan` | `nama`, `harga_per_jam`, `status` | Harga dihitung dalam rupiah; status lapangan `aktif` atau `nonaktif`. |
| `reservasi` | `user_id`, `lapangan_id`, `tanggal`, `jam_mulai`, `jam_selesai`, `total_harga`, `status`, `expires_at` | Menyimpan pemesan, jadwal dan total yang dihitung server. |
| `pembayaran` | `reservasi_id`, `amount`, `status`, `payment_method`, `payment_gateway_id`, `paid_at` | Satu pembayaran per reservasi; menyimpan hasil verifikasi gateway. |
| `jadwal_tutup` | `tanggal`, `catatan` | Tanggal unik yang menutup semua lapangan. |
| `jobs` | payload antrean | Menyimpan pekerjaan email saat queue menggunakan driver database. |
| `sessions` | sesi login | Menyimpan sesi saat driver session menggunakan database. |

Foreign key `reservasi.user_id` dihapus ketika pengguna dihapus, sedangkan
lapangan yang masih memiliki reservasi tidak dapat dihapus. Penghapusan
reservasi akan menghapus pembayaran terkait. Detail skema yang menjadi sumber
utama tetap berada pada file migrasi di `database/migrations`.

## 6. Status dan aturan bisnis

### Status reservasi

| Status | Arti |
|---|---|
| `pending_payment` | Reservasi dibuat dan menunggu pembayaran selama 15 menit |
| `menunggu_persetujuan` | Pembayaran berhasil; menunggu admin menyetujui jadwal |
| `disetujui` | Reservasi sudah disetujui admin setelah pembayaran terverifikasi; email status disetujui masuk queue |
| `selesai` | Waktu bermain telah berakhir dan scheduler sudah memprosesnya |
| `expired` | Batas pembayaran berakhir; email status kedaluwarsa masuk queue |
| `dibatalkan` | Reservasi dibatalkan atau pembayaran ditolak |

### Status pembayaran

| Status | Arti |
|---|---|
| `pending` | Belum ada pembayaran terverifikasi |
| `paid` | Settlement atau capture yang diterima sudah diverifikasi |
| `expired` | Pembayaran melewati batas waktu |
| `failed` | Pembayaran ditolak atau dibatalkan |
| `refunded` | Notifikasi refund terverifikasi diterima |

Aturan penting:

- Password baru saat registrasi minimal 7 karakter dan mengandung setidaknya
  satu angka. Password admin yang dibuat dengan `app:create-admin` tetap
  memakai aturan lebih kuat: minimal 12 karakter, huruf besar/kecil, angka,
  dan simbol. Aturan registrasi tidak mengubah password akun yang sudah ada.
- Email pemain harus diverifikasi sebelum mengakses fitur pemain. Route admin
  hanya memerlukan login dan role admin, bukan verifikasi email.
- Harga selalu dihitung ulang di backend.
- Booking menggunakan database transaction dan `lockForUpdate()` pada lapangan.
- Overlap dicek dalam transaction yang sama.
- Reservasi aktif adalah `disetujui`, `menunggu_persetujuan`, atau
  `pending_payment` yang `expires_at` masih di masa depan.
- Admin mengatur tanggal libur secara manual untuk semua lapangan. Tanggal
  dengan reservasi aktif tidak dapat ditutup; booking pada tanggal tutup atau
  booking yang jadwalnya mencapai tanggal tutup tidak tersedia.
- Reservasi lama yang beririsan dengan tanggal tutup tidak dibatalkan otomatis.
  Konfliknya ditampilkan kepada admin agar dapat ditindaklanjuti dengan pemain.
- Pembayaran terverifikasi tidak otomatis menyetujui reservasi. Admin menyetujui
  reservasi dari halaman admin setelah pembayaran berhasil. Setelah transisi
  berhasil ke `disetujui`, sistem mengantrekan email pemberitahuan kepada pemain.
- Reservasi yang berubah ke `expired` karena scheduler, akses transaksi setelah
  deadline, atau notifikasi Midtrans `expire` mengantrekan email kedaluwarsa.
  Transisi berulang tidak mengirim email status kedaluwarsa berulang.
- Jika settlement Midtrans tiba setelah deadline, pembayaran tercatat `paid`
  tetapi reservasi tetap `expired`; sistem mengirim email kedaluwarsa yang
  meminta pemain menghubungi admin untuk rekonsiliasi manual.
- Setelah Snap menyatakan pembayaran berhasil, server memeriksa status transaksi
  langsung ke Midtrans dan mencocokkan ID transaksi, order, serta nominal.
  Webhook Midtrans tetap dipakai sebagai jalur utama dan fallback.
- Durasi boleh melewati tengah malam. Contoh `12/11 23:00` selama 3 jam
  menjadi `12/11 23:00 - 13/11 02:00`.
- Jika hari berikutnya ditutup, slot yang jadwalnya mencapai hari tutup
  disembunyikan; admin tidak dapat menutup tanggal yang masih memiliki reservasi aktif.
- Harga lapangan menggunakan nominal rupiah bulat karena Midtrans Snap menerima
  jumlah transaksi rupiah dalam bilangan bulat.
- Masa berlaku transaksi Midtrans diatur mengikuti batas reservasi 15 menit.
  Validasi server tetap menegakkan deadline aplikasi. Jika Midtrans mengirim
  settlement untuk reservasi yang sudah kedaluwarsa atau dibatalkan, aplikasi
  tidak mengaktifkan kembali slot tersebut; kasus ini dicatat di log dan perlu
  rekonsiliasi manual.
- Jam mulai harus berada pada 07:00-23:00.
- Pada hari berjalan, slot yang jam mulainya lebih kecil dari jam saat ini
  tidak ditampilkan. Pemeriksaan implementasi berbasis jam (bukan menit),
  sehingga slot pada jam berjalan masih dapat muncul.
- Slot 23:00 untuk durasi 1 jam tersedia sampai 00:00 selama tanggal berikutnya
  tidak ditutup.
- Webhook pembayaran memverifikasi signature Midtrans, ID reservasi pada
  `order_id`, dan nominal. Status `settlement`, serta `capture` dengan
  `fraud_status=accept`, menandai pembayaran berhasil. Callback browser tidak
  langsung mengubah status pembayaran.
- Jalur `sync-status` meminta status langsung ke API Midtrans setelah callback
  Snap, lalu memeriksa `transaction_id`, ID reservasi pada `order_id`, dan
  nominal sebelum memakai pembaruan status yang sama. Jalur ini bukan webhook
  dan hanya dapat dipanggil pemilik reservasi.
- Pemrosesan notifikasi sukses idempotent: notifikasi sukses berulang tidak
  mengirim email pembayaran sukses berulang untuk pembayaran yang sudah `paid`.
- Browser callback, finish redirect, dan status popup tidak mengubah status
  pembayaran secara langsung.

## 7. Flowchart booking dan pembayaran

```mermaid
flowchart TD
    A[Pemain memilih tanggal dan durasi] --> B[Server memuat lapangan dan slot]
    B --> C{Slot tersedia?}
    C -- Tidak --> D[Tampilkan slot kosong]
    C -- Ya --> E[Pemain memilih lapangan dan jam]
    E --> F[Booking Service membuka transaction]
    F --> G[Lock baris lapangan]
    G --> H{Overlap atau aturan waktu gagal?}
    H -- Ya --> I[Kembalikan validation error]
    H -- Tidak --> J[Simpan pending_payment + pembayaran pending]
    J --> K[Generate Snap token]
    K --> L[Popup Midtrans]
    J --> X[Deadline pembayaran terlewati]
    X --> Y[Reservasi dan pembayaran expired]
    Y --> Z[Queue email status kedaluwarsa]
    L --> M{Webhook valid?}
    M -- Tidak --> N[Tolak dan catat error]
    M -- Ya, settlement --> O[Payment paid]
    O --> P[Reservasi menunggu persetujuan admin]
    P --> Q[Admin menyetujui reservasi]
    Q --> R[Queue email reservasi disetujui]
    R --> S[Scheduler mengubah menjadi selesai setelah waktu berakhir]
```

## 8. Sequence diagram pembayaran

```mermaid
sequenceDiagram
    actor Pemain
    participant UI as React / Inertia
    participant App as Laravel
    participant DB as Database
    participant Midtrans
    participant Queue as Queue

    Pemain->>UI: Klik Lanjut ke pembayaran
    UI->>App: POST /transactions/{id}/pay
    App->>DB: Validasi pemilik dan status pending
    App->>Midtrans: Minta Snap token
    Midtrans-->>App: Snap token
    App-->>UI: Redirect + snap_token
    UI->>Midtrans: Buka Snap
    Pemain->>Midtrans: Selesaikan pembayaran
    Midtrans-->>UI: Callback success/pending/error
    Midtrans->>App: POST /midtrans/notification
    App->>App: Verifikasi signature dan jumlah
    App->>DB: Transaction + lock payment
    App->>DB: paid + menunggu_persetujuan
    App->>Queue: Queue PaymentSuccessMail
    App-->>Midtrans: 200 OK
    Admin->>App: Setujui reservasi secara manual
    App->>DB: Status reservasi disetujui
    App->>Queue: Queue ReservationStatusMail disetujui
    UI->>App: GET /transactions/{id}/status
    App-->>UI: Status terbaru
```

## 9. Sequence diagram booking anti-double-booking

```mermaid
sequenceDiagram
    actor Pemain
    participant App as Laravel
    participant DB as MySQL / MariaDB

    Pemain->>App: POST /booking
    App->>DB: BEGIN
    App->>DB: SELECT lapangan FOR UPDATE
    App->>DB: Cari reservasi aktif yang overlap
    alt Ada konflik
        App->>DB: ROLLBACK
        App-->>Pemain: Validation error slot
    else Tidak ada konflik
        App->>DB: INSERT reservasi pending_payment
        App->>DB: INSERT pembayaran pending
        App->>DB: COMMIT
        App-->>Pemain: Detail transaksi
    end
```

## 10. Scheduler dan queue

Scheduler terdaftar pada bootstrap Laravel dan dijalankan setiap menit untuk:

- Mengubah reservasi `pending_payment` yang melewati `expires_at` menjadi
  `expired` dan mengubah pembayaran terkait dari `pending` menjadi `expired`,
  lalu mengantrekan email kedaluwarsa satu kali.
- Mengubah reservasi yang sudah disetujui admin menjadi `selesai` setelah waktu bermain
  berakhir, termasuk booking lintas tengah malam.

```powershell
php artisan schedule:work
```

Jalankan queue untuk:

- Email sambutan setelah verifikasi email.
- Konfirmasi booking dan pembayaran berhasil.
- Pemberitahuan reservasi disetujui dan kedaluwarsa.

```powershell
php artisan queue:work
```

## 11. Instalasi Windows

### Prasyarat

- PHP 8.2 atau lebih baru.
- Composer 2.
- Node.js dan NPM.
- MySQL atau MariaDB.
- Kredensial Midtrans Sandbox untuk alur pembayaran end-to-end.
- Konfigurasi Resend API atau SMTP jika email sungguhan ingin dikirim. Default
  `.env.example` menggunakan mailer `log`, sehingga email dicatat ke log dan
  tidak terkirim ke inbox.

### Setup

1. Pastikan PHP, Composer, Node.js/NPM, dan MySQL/MariaDB tersedia di `PATH`.
2. Buat database MySQL kosong bernama `padel_space` (atau nama lain yang
   selanjutnya disetel pada `.env`).
3. Buat `.env` dari template jika belum tersedia, lalu pasang dependensi:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
composer install
npm ci
```

4. Isi konfigurasi `.env` untuk aplikasi, database, Midtrans, dan mail.
5. Siapkan key aplikasi, skema database, data demo, lalu build aset:

```powershell
php artisan key:generate
php artisan migrate --seed
npm run build
```

Perintah `if` mempertahankan `.env` yang sudah ada agar konfigurasi lokal
tidak tertimpa. `migrate --seed` menggunakan `DatabaseSeeder` untuk membuat
akun demo dan data lapangan.

Contoh konfigurasi penting:

```env
APP_URL=http://localhost:8000
APP_LOCALE=id
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=padel_space
DB_USERNAME=root
DB_PASSWORD=

MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_IS_SANITIZED=true
MIDTRANS_IS_3DS=true
```

### Menjalankan aplikasi

Terminal 1:

```powershell
php artisan serve --host=0.0.0.0 --port=8000
```

Terminal 2:

```powershell
npm run dev
```

Terminal 3:

```powershell
php artisan queue:work
```

Terminal 4:

```powershell
php artisan schedule:work
```

Untuk production atau preview hasil build, jalankan `npm run build` dan
gunakan web server yang menunjuk ke folder `public`.

## 12. Konfigurasi Midtrans Sandbox

Endpoint webhook:

```text
POST /midtrans/notification
```

URL notifikasi harus berupa URL publik:

```text
https://domain-publik-anda/midtrans/notification
```

`localhost` tidak dapat diakses oleh server Midtrans. Untuk testing lokal,
gunakan tunnel publik seperti ngrok, atau deploy ke environment staging.
Jika menggunakan ngrok gratis, URL dapat berubah setiap kali tunnel dimulai.

Endpoint webhook dikecualikan dari CSRF Laravel karena dipanggil server
Midtrans. Keamanannya tetap menggunakan signature key, kecocokan order ID,
dan kecocokan gross amount.

## 13. Email

Alamat email saat registrasi diverifikasi dengan tautan bertanda tangan.
Pengecekan format saja tidak membuktikan inbox dimiliki pengguna; email yang
belum diverifikasi tidak dapat membuka dashboard pemain, membuat booking,
atau mengakses transaksi.
Pengguna lama dengan `email_verified_at` kosong juga perlu login, lalu meminta
tautan verifikasi ulang dari halaman verifikasi.

Email sambutan, konfirmasi reservasi, pembayaran berhasil, persetujuan
reservasi, dan kedaluwarsa menggunakan queue. Notifikasi verifikasi email
dikirim langsung dari service web saat registrasi atau permintaan kirim ulang.
`.env.example` sengaja memakai `MAIL_MAILER=log` untuk development,
sehingga email hanya masuk ke log dan **tidak dikirim ke inbox**. Untuk
production, isi konfigurasi provider email pada environment hosting. Contoh
berikut hanya untuk SMTP; Railway Free/Trial/Hobby harus memakai HTTPS API
seperti Resend:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.provider-anda
MAIL_PORT=587
MAIL_USERNAME=akun-smtp-anda
MAIL_PASSWORD=password-smtp-anda
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=alamat-terverifikasi@domain-anda
MAIL_FROM_NAME="MILL PADEL"
```

Jangan commit kredensial tersebut. Alamat pengirim/domain harus diverifikasi
oleh provider. Email verifikasi dikirim langsung saat registrasi; email
sambutan, konfirmasi booking, pembayaran berhasil, persetujuan, dan
kedaluwarsa diproses oleh queue worker.
Dengan `QUEUE_CONNECTION=database`, worker harus berjalan terus-menerus agar
email antrean terkirim:

```powershell
php artisan queue:work --sleep=3 --tries=3 --timeout=60
```

### Mengaktifkan email di Railway

1. Deploy versi kode terbaru ke service web Railway.
2. Periksa batasan paket Railway sebelum memilih konfigurasi email: paket
   Free, Trial, dan Hobby memblokir koneksi SMTP keluar. Pada paket tersebut,
   gunakan provider transactional email melalui HTTPS API (Railway
   merekomendasikan Resend); jangan gunakan contoh Gmail SMTP di bawah. SMTP
   tersedia mulai paket Pro. Setelah upgrade ke Pro, redeploy service agar
   perubahan jaringan berlaku. Lihat [dokumentasi outbound networking
   Railway](https://docs.railway.com/networking/outbound-networking).
3. Dukungan transport Resend dan dependensi `resend/resend-php` sudah tercatat
   di `composer.json`/`composer.lock`. Untuk memakai Resend, buat API key dari
   menu **API Keys** di [resend.com/api-keys](https://resend.com/api-keys),
   lalu verifikasi domain/alamat pengirim. Simpan key sebagai secret dan jangan
   tempelkan di source code, README, atau chat. Atur variabel berikut pada
   service web **dan** worker Railway:

   ```env
   MAIL_MAILER=resend
   RESEND_API_KEY=re_...
   MAIL_FROM_ADDRESS=alamat-yang-sudah-diverifikasi
   MAIL_FROM_NAME="MILL PADEL"
   ```

   Isi `RESEND_API_KEY` di Railway dengan key yang dibuat di dashboard Resend;
   jangan commit nilainya. Pastikan `APP_URL` menunjuk ke URL HTTPS aplikasi
   yang aktif dan kedua service memakai `APP_KEY` serta database yang sama.
4. Jika paket Railway Pro dan memilih SMTP, atur variabel `MAIL_*` sesuai
   provider. Untuk Gmail, gunakan App Password (akun harus mengaktifkan
   2-Step Verification), bukan password login Gmail. Contoh variabel Gmail
   ada di bawah.
5. Buat service Railway kedua dari repository dan branch yang sama untuk
   worker. Berikan worker konfigurasi environment yang sama dengan service
   web, khususnya `APP_KEY`, koneksi database, `APP_URL`, `QUEUE_CONNECTION`,
   dan variabel provider email (`MAIL_*` serta `RESEND_API_KEY` bila memakai
   Resend). Atur **Start Command** service worker menjadi:

   ```sh
   php artisan queue:work --sleep=3 --tries=3 --timeout=60
   ```

   Jangan mengganti Start Command service web dengan perintah worker; web
   tetap menjalankan aplikasi HTTP. Worker harus berjalan terus-menerus agar
   email sambutan, konfirmasi reservasi, email status persetujuan/kedaluwarsa,
   dan email pembayaran diproses.
6. Redeploy/restart service web dan worker setelah mengubah variabel. Coba
   registrasi dengan inbox yang dapat diakses, klik tautan verifikasi, lalu
   lakukan booking untuk menguji email konfirmasi.
7. Jika email verifikasi tidak terkirim, periksa log service web untuk
   kesalahan koneksi/provider. Jika email antrean tidak terkirim, periksa log
   worker dan antrean `jobs`/`failed_jobs`; gunakan `php artisan queue:failed`
   untuk melihat job gagal. Setelah memperbaiki penyebabnya, job dapat dicoba ulang
   dengan `php artisan queue:retry all`.

Kolom `users.email_verified_at` dan tabel queue `jobs`/`failed_jobs` sudah
disediakan oleh migration proyek. Deploy migration pending dengan
`php artisan migrate --force` bila belum dijalankan; jangan gunakan
`migrate:fresh` pada database production.

Contoh konfigurasi SMTP untuk development lokal atau Railway Pro dengan Gmail
App Password:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=alamat-gmail-anda
MAIL_PASSWORD=app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=alamat-gmail-anda
MAIL_FROM_NAME="MILL PADEL"
```

Untuk alamat seperti `no-reply@padel.space`, domain harus dimiliki dan
diverifikasi pada provider email yang digunakan. Jangan commit `.env`, SMTP
password, atau Resend API key.

## 14. Route utama

### Public dan autentikasi

| Method | URI | Fungsi |
|---|---|---|
| GET | `/` | Landing page |
| GET | `/courts` | Daftar lapangan |
| GET | `/courts/{lapangan}` | Detail lapangan |
| GET, POST | `/login` | Form dan proses login; POST dibatasi middleware throttle |
| GET, POST | `/register` | Form dan proses registrasi; password minimal 7 karakter dan mengandung angka |
| POST | `/logout` | Logout (memerlukan autentikasi) |

### Pemain

| Method | URI | Fungsi |
|---|---|---|
| GET | `/email/verify` | Halaman pemberitahuan verifikasi untuk pemain |
| GET | `/email/verify/{id}/{hash}` | Memverifikasi email melalui tautan bertanda tangan |
| POST | `/email/verification-notification` | Mengirim ulang tautan verifikasi |
| GET | `/dashboard` | Dashboard pemain |
| GET | `/booking` | Form booking |
| POST | `/booking` | Membuat reservasi |
| GET | `/availability` | Slot lapangan tersedia |
| GET | `/transactions` | Riwayat transaksi |
| GET | `/transactions/{id}` | Detail transaksi |
| POST | `/transactions/{id}/pay` | Membuat Snap token |
| GET | `/transactions/{id}/status` | Cek status pembayaran |
| POST | `/transactions/{id}/sync-status` | Sinkronkan status dari API Midtrans setelah callback Snap |
| POST | `/reservations/{id}/cancel` | Membatalkan reservasi |

### Admin

| Method | URI | Fungsi |
|---|---|---|
| GET | `/admin/dashboard` | Dashboard admin |
| GET | `/admin/courts` | Daftar lapangan |
| POST | `/admin/courts` | Tambah lapangan |
| PUT | `/admin/courts/{id}` | Perbarui lapangan |
| DELETE | `/admin/courts/{id}` | Hapus lapangan |
| GET | `/admin/reservations` | Daftar reservasi |
| POST | `/admin/reservations/{id}/approve` | Menyetujui reservasi yang sudah dibayar |
| GET | `/admin/schedules` | Melihat tanggal tutup global |
| POST | `/admin/schedules` | Menutup semua lapangan pada satu tanggal |
| DELETE | `/admin/schedules/{id}` | Membuka kembali jadwal lapangan |
| GET | `/admin/reports` | Laporan |

### Integrasi

| Method | URI | Fungsi |
|---|---|---|
| POST | `/midtrans/notification` | Webhook pembayaran Midtrans |

Daftar ini merangkum route aplikasi; untuk melihat seluruh route bernama dan
middleware aktif dari instalasi lokal, jalankan `php artisan route:list`.

### Contoh kontrak request

Ketersediaan memerlukan sesi pemain yang login:

```http
GET /availability?tanggal=2026-12-20&durasi=2
Accept: application/json
```

Respons berisi array `courts`; tiap objek memuat `id`, `nama`,
`harga_per_jam`, `slots` (daftar jam mulai `HH:mm`), dan `closed`.

Pembuatan reservasi menerima `lapangan_id` (integer), `tanggal` (`YYYY-MM-DD`),
`jam_mulai` (`HH:mm`), dan `durasi` (1, 2, atau 3). Harga tidak diterima dari
klien dan dihitung dari record lapangan di database.

Pengecekan status mengembalikan `reservation_status` dan `payment_status`.
Sinkronisasi status menerima `transaction_id` dari hasil Snap dan mengembalikan
kedua field status tersebut setelah pemeriksaan ke Midtrans.

## 15. Akun development

Seeder idempotent membuat:

```text
Admin  : admin@padel.space / AdminTest123!
Pemain : player@padel.space / PlayerTest123!
```

Seeder juga membuat tiga record lapangan demo. Data fixture tersebut hanya
untuk development; seeder melewati pembuatan data demo pada environment
production. Kredensial di atas hanya untuk development dan harus diganti atau
dihapus sebelum deployment. Akun admin dan pemain yang dibuat seeder langsung
ditandai terverifikasi agar dapat dipakai untuk testing tanpa mengirim email
verifikasi. Akun pemain biasa yang dibuat lewat registrasi tetap wajib
memverifikasi email. Pembuatan admin production tetap menggunakan
`php artisan app:create-admin`, bukan akun fixture.

## 16. Testing dan verifikasi

```powershell
npm run build
php artisan test
```

Pengujian feature yang tersedia mencakup:

- Autentikasi dan redirect role.
- Pembatasan akses admin dan pemain.
- Detail relasi reservasi, lapangan, pengguna, dan pembayaran.
- Seeder akun admin/pemain development dengan email terverifikasi untuk testing.
- Perhitungan harga backend.
- Availability dan overlap.
- Booking lintas tengah malam.
- Pencegahan double booking.
- Kepemilikan transaksi.
- Verifikasi signature webhook.
- Idempotensi settlement.
- Persetujuan reservasi manual setelah pembayaran terverifikasi.
- Email status setelah admin menyetujui reservasi.
- Jadwal tutup global dan pencegahan booking pada hari tutup.
- Status pembayaran.
- Dashboard metric.
- Registrasi, verifikasi tautan email, resend verifikasi, dan email sambutan.
- Validasi password registrasi minimal 7 karakter dan setidaknya satu angka.
- Pengiriman email konfirmasi booking dan kedaluwarsa, termasuk idempotensi
  notifikasi expiration yang berulang.

Test otomatis menggunakan SQLite agar cepat. Validasi concurrency produksi
tetap harus dilakukan pada MySQL/MariaDB karena perilaku row locking SQLite
tidak identik dengan database produksi.

## 17. Batasan dan catatan deployment

- Webhook Midtrans harus menggunakan URL publik yang dapat diakses Midtrans.
- Queue worker wajib aktif agar email queued diproses.
- Email persetujuan dan kedaluwarsa dikirim hanya ketika status reservasi
  benar-benar berubah; notifikasi expired berulang tidak mengantrekan email
  status yang sama kembali.
- Scheduler wajib aktif agar expiration dan status `selesai` berjalan otomatis.
- Jangan gunakan data demo pada production. `DatabaseSeeder` melewati pembuatan
  akun/lapangan demo pada environment production dan menampilkan peringatan;
  buat akun admin dengan `php artisan app:create-admin`.
- Buat akun admin production secara terpisah dengan kredensial unik yang kuat;
  jangan memakai akun development atau menyimpan password di repository.
- Credential Midtrans, SMTP, App Password, Resend API key, dan `.env` tidak
  boleh di-commit.
- Refund belum memiliki flow manual admin; notifikasi refund Midtrans yang
  valid dicatat sebagai `refunded`.
- Status pembayaran tidak boleh diubah manual dari browser atau dashboard.

## 18. Alur rinci untuk dokumentasi teknis

### Alur pemain

1. Tamu membuka landing page atau katalog lapangan aktif.
2. Tamu membuat akun. Backend memvalidasi nama, email unik, serta password
   (minimal 7 karakter dan satu angka), menyimpan password dalam bentuk hash,
   mengirim tautan verifikasi, lalu membuat sesi login. Pemain harus
   memverifikasi email sebelum menggunakan fitur pemain; email sambutan
   diantrekan setelah verifikasi berhasil.
3. Pemain membuka formulir booking, memilih tanggal, durasi 1-3 jam, lapangan,
   dan jam mulai dari slot yang tersedia.
4. Antarmuka meminta ketersediaan dari `GET /availability`. Server hanya
   mengembalikan lapangan aktif dan slot yang tidak berbenturan dengan jadwal
   aktif atau tanggal tutup.
5. Pemain mengirim `POST /booking`. Server memvalidasi input, menghitung harga
   dengan harga per jam pada database, memeriksa tanggal tutup dan overlap,
   lalu menyimpan reservasi beserta pembayaran `pending` dalam transaksi DB.
   Email konfirmasi booking diantrekan setelah reservasi berhasil dibuat.
6. Pemain diarahkan ke detail transaksi dan meminta Snap token. Snap dibuka
   dari browser untuk menyelesaikan pembayaran.
7. Midtrans mengirim notifikasi server-ke-server. Server memvalidasi signature,
   kecocokan order dan nominal sebelum mencatat status. Jika pembayaran sukses,
   reservasi berpindah ke `menunggu_persetujuan` dan email pembayaran berhasil
   diantrekan.
8. Pemain dapat melihat status terkini. Jika callback Snap memuat
   `transaction_id`, antarmuka dapat meminta sinkronisasi server ke server
   melalui `POST /transactions/{id}/sync-status`.
9. Admin meninjau dan menyetujui reservasi yang sudah dibayar. Status
   `disetujui` memicu email pemberitahuan. Setelah waktu bermain berakhir,
   scheduler mengubah statusnya menjadi `selesai`.
10. Jika batas pembayaran 15 menit berakhir sebelum pembayaran tercatat,
    scheduler atau notifikasi Midtrans mengubah reservasi menjadi `expired`
    dan mengantrekan email kedaluwarsa. Settlement terlambat tidak mengaktifkan
    kembali reservasi; pemain diminta menghubungi admin untuk rekonsiliasi.

### Alur admin

1. Admin login dan diarahkan ke dashboard admin.
2. Admin mengelola lapangan aktif/nonaktif, harga per jam, reservasi dan laporan.
3. Admin dapat menyetujui reservasi hanya jika status reservasi
   `menunggu_persetujuan` dan pembayaran `paid`. Setelah perubahan status
   berhasil, email persetujuan diantrekan kepada pemain.
4. Admin membuat jadwal tutup global. Sistem menolak penutupan jika ada
   reservasi aktif yang jatuh pada tanggal tersebut, termasuk reservasi malam
   sebelumnya yang melewati tengah malam.
5. Admin dapat membuka kembali tanggal tutup dengan menghapus record jadwal.

### Batas kepercayaan pembayaran

Browser dianggap sebagai klien yang tidak dipercaya untuk menentukan status
pembayaran. Redirect sukses, callback popup, maupun nilai yang dikirim dari
browser bukan bukti pembayaran. Bukti yang diterima aplikasi berasal dari
notifikasi Midtrans dengan signature yang sah, atau hasil query status langsung
ke API Midtrans yang dicocokkan dengan reservasi lokal.

## 19. Struktur kode

```text
app/
  Http/Controllers/       Controller HTTP untuk pemain, admin, auth, webhook
  Http/Middleware/        Pembatasan role dan data Inertia bersama
  Mail/                   Email verifikasi, sambutan, booking, pembayaran, dan status reservasi
  Models/                 Model Eloquent dan relasi data
  Services/Booking/       Validasi ketersediaan dan pembuatan reservasi
  Services/Payment/       Midtrans dan pembaruan status pembayaran
bootstrap/app.php         Route, middleware, pengecualian CSRF, scheduler
config/services.php       Pemetaan konfigurasi Midtrans dari environment
database/migrations/      Riwayat pembentukan/perubahan skema
database/seeders/         Akun dan data awal development
resources/js/pages/       Halaman React/Inertia pemain, auth, dan admin
resources/js/components/  Komponen UI bersama
resources/views/emails/   Template email
routes/web.php            Definisi route web
tests/Feature/            Pengujian alur HTTP dan aturan bisnis
```

## 20. Bahan laporan skripsi

### Fakta implementasi yang dapat dijadikan bahan

- **Objek sistem:** aplikasi web reservasi lapangan padel MILL PADEL.
- **Masalah operasional yang ditangani sistem:** pencatatan reservasi slot,
  pengecekan konflik jadwal, pengelolaan tanggal tutup, pencatatan status
  pembayaran, dan persetujuan reservasi. Rumusan masalah formal harus
  disesuaikan dengan kondisi objek penelitian yang benar-benar diamati.
- **Pengguna sistem:** tamu, pemain yang telah login, admin, dan Midtrans
  sebagai layanan eksternal pembayaran.
- **Teknologi implementasi:** Laravel 12/PHP 8.2+, React 19, TypeScript,
  Inertia.js, Vite, Tailwind CSS 4, MySQL/MariaDB, dan Midtrans Snap.
- **Metode konsistensi booking:** transaksi database, penguncian baris lapangan
  (`lockForUpdate`), dan pemeriksaan interval reservasi aktif.
- **Metode verifikasi pembayaran:** validasi signature notifikasi, kecocokan
  order dan jumlah, serta query status ke Midtrans setelah callback Snap.
- **Kebijakan akun:** pemain harus memverifikasi email sebelum memakai fitur
  pemain; password registrasi minimal 7 karakter dan mengandung angka. Route
  admin memerlukan autentikasi dan role admin, tidak mewajibkan verifikasi
  email; pembuatan admin production memakai aturan password yang lebih kuat.
- **Notifikasi email:** email dikirim untuk verifikasi, sambutan setelah
  verifikasi, konfirmasi booking, pembayaran berhasil, persetujuan admin, dan
  status kedaluwarsa. Mailable yang memakai queue memerlukan worker aktif dan
  provider email yang benar.
- **Metode pengujian yang tersedia di repository:** PHPUnit melalui
  `php artisan test`, menggunakan SQLite in-memory berdasarkan `phpunit.xml`.
- **Batas generalisasi pengujian:** SQLite bukan pengganti pengujian lock
  konkurensi pada MySQL/MariaDB. Jangan menyimpulkan performa, usability, atau
  keberhasilan pengguna tanpa eksperimen dan data yang benar-benar dilakukan.

### Usulan judul (sesuaikan dengan arahan kampus)

> Rancang Bangun Sistem Informasi Reservasi Lapangan Padel Berbasis Web dengan
> Integrasi Pembayaran Midtrans pada MILL PADEL

Judul harus diselaraskan dengan kontribusi yang diuji, pedoman penulisan,
objek penelitian, dan arahan dosen pembimbing. Jangan menyatakan sistem telah
diterapkan pada bisnis nyata bila itu belum terjadi.

### Kerangka isi laporan

| Bab | Isi yang dapat dikembangkan dari sistem | Data yang perlu dilengkapi peneliti |
|---|---|---|
| I. Pendahuluan | Latar belakang reservasi, identifikasi masalah, rumusan masalah, batasan, tujuan, manfaat | Kondisi lapangan, hasil wawancara/observasi, data masalah, sitasi ilmiah, persetujuan objek |
| II. Tinjauan pustaka | Sistem informasi, reservasi, padel, aplikasi web, Laravel, Inertia/React, basis data, payment gateway, pengujian | Referensi ilmiah terbaru, definisi bersumber, studi terkait, kerangka pemikiran |
| III. Metodologi | Metode pengembangan yang benar-benar dipakai, analisis kebutuhan, perancangan, implementasi, skenario pengujian | Nama metode, alasan pemilihan, tahapan, instrumen, responden, lokasi/waktu, rumus evaluasi |
| IV. Hasil dan pembahasan | Arsitektur, aktor/use case, ERD, alur booking dan pembayaran, implementasi UI, hasil uji | Screenshot aktual, konfigurasi lingkungan uji, tabel hasil, bukti Midtrans sandbox, analisis hasil |
| V. Kesimpulan dan saran | Jawaban atas rumusan masalah berdasarkan hasil pengujian dan batasan | Kesimpulan terukur, keterbatasan yang benar-benar ditemukan, rekomendasi lanjutan |

Diagram pada README adalah gambaran implementasi saat ini dan dapat menjadi
bahan awal untuk menggambar ulang diagram formal. Sesuaikan notasi, label,
penomoran gambar/tabel, dan standar kampus. Hasil pengujian README tidak
mencakup wawancara, survei, atau pengujian usability.

### Kandidat skenario black-box

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| TC-01 | Pemain mendaftar dengan email valid dan unik | Akun dibuat belum terverifikasi, notifikasi verifikasi dikirim, pemain diarahkan ke halaman verifikasi |
| TC-02 | Login dengan kredensial tidak valid | Login ditolak dengan pesan kesalahan |
| TC-03 | Pemain memesan slot kosong | Reservasi dan pembayaran pending tersimpan, harga dihitung server |
| TC-04 | Pemain mencoba slot yang overlap | Booking ditolak dan reservasi kedua tidak tersimpan |
| TC-05 | Booking pada tanggal tutup | Booking ditolak untuk semua lapangan |
| TC-06 | Booking melewati tengah malam | Waktu selesai dan pemeriksaan konflik mencakup hari berikutnya |
| TC-07 | Admin mencoba menyetujui pembayaran pending | Permintaan ditolak |
| TC-08 | Webhook dengan signature salah | Permintaan ditolak |
| TC-09 | Webhook settlement yang valid dikirim dua kali | Pembayaran paid, reservasi menunggu persetujuan, email tidak diduplikasi |
| TC-10 | Pengguna membuka transaksi milik pengguna lain | Akses ditolak |
| TC-11 | Admin menutup tanggal yang memiliki booking aktif | Tanggal tidak ditutup dan konflik dilaporkan |
| TC-12 | Scheduler memproses reservasi lewat waktu | Pending yang kedaluwarsa menjadi expired, pembayaran ikut expired, dan email kedaluwarsa masuk queue; reservasi disetujui yang selesai menjadi selesai |
| TC-13 | Pemain belum memverifikasi email membuka booking | Pemain diarahkan ke halaman verifikasi dan booking tidak dibuat |
| TC-14 | Pemain membuka tautan verifikasi bertanda tangan yang valid | Email ditandai terverifikasi dan email sambutan masuk antrean |
| TC-15 | Pemain berhasil membuat reservasi | Email konfirmasi reservasi masuk antrean |
| TC-16 | Admin menyetujui reservasi paid | Status menjadi disetujui dan email persetujuan masuk queue satu kali |
| TC-17 | Midtrans mengirim status expire berulang | Status reservasi expired dan email kedaluwarsa tidak diduplikasi |
| TC-18 | Pemain mendaftar dengan password terlalu pendek atau tanpa angka | Registrasi ditolak dengan error validasi password |
| TC-19 | Pemain mendaftar dengan password 7 karakter yang mengandung angka | Registrasi lolos validasi password |
| TC-20 | Settlement tiba setelah reservasi lebih dulu expired | Pembayaran tercatat paid, reservasi tetap expired, dan email rekonsiliasi dikirim satu kali |

Tabel tersebut merupakan **skenario yang bisa diuji**, bukan hasil uji.
Masukkan hasil aktual (berhasil/gagal), tanggal, versi aplikasi, konfigurasi,
dan bukti setelah pengujian dilakukan.

## 21. Prompt untuk Claude Code

Jalankan Claude Code dari folder root proyek dengan perintah:

```powershell
claude
```

Setelah sesi interaktif terbuka, salin prompt berikut. Jika perintah `claude`
belum dikenali, instal dan konfigurasi Claude Code sesuai dokumentasi resmi
Anthropic terlebih dahulu. Jangan memasukkan `.env`, kredensial Midtrans,
password, data pelanggan, atau rahasia lain ke prompt.

```text
Saya sedang menyusun laporan skripsi tentang aplikasi MILL PADEL pada
repository yang sedang terbuka. Baca README.md dan source code yang relevan
(routes, controllers, middleware, models, migrations, services, React pages,
dan tests) sebelum menulis.

Tugas:
1. Buat draf laporan Bab I sampai Bab V dalam Bahasa Indonesia formal.
2. Dasarkan setiap pernyataan implementasi hanya pada kode dan dokumentasi
   repository. Jangan mengarang wawancara, kondisi bisnis, responden, hasil
   uji, angka performa, sitasi, atau klaim penerapan.
3. Tandai fakta yang belum ada dengan [PERLU DATA PENELITI: ...] dan pertanyaan
   yang harus saya jawab. Jangan mengisi placeholder dengan asumsi.
4. Bedakan fitur yang benar-benar ada, batasan sistem, usulan pengembangan,
   skenario pengujian, dan hasil pengujian aktual. Skenario bukan hasil.
5. Jelaskan aktor/otorisasi, arsitektur, ERD, alur booking, pencegahan
   double-booking, alur Midtrans webhook dan sync-status, status reservasi,
   scheduler/queue, serta batasan SQLite untuk menguji konkurensi.
6. Buat matriks kebutuhan fungsional dan nonfungsional yang diturunkan dari
   source; cantumkan cara verifikasi yang dapat dilakukan. Jangan klaim
   nonfungsional telah terpenuhi tanpa hasil ukur.
7. Buat tabel black-box berisi ID, prasyarat, langkah/input, hasil yang
   diharapkan, hasil aktual [belum diuji], dan status [belum diuji].
8. Beri penanda sumber berupa path file dan nama class/method untuk fakta
   teknis. Jangan mengarang nomor halaman atau format sitasi.
9. Akhiri dengan daftar data yang wajib saya kumpulkan sendiri dari objek
   penelitian dan daftar inkonsistensi/risiko dokumentasi yang ditemukan.

Mulai dengan ringkasan temuan dan daftar placeholder yang belum terjawab.
Setelah itu tulis draf bab secara bertahap. Jangan mengubah file atau kode
repository tanpa persetujuan saya. Jangan membaca atau menyalin isi file
rahasia seperti .env.
```

Periksa setiap draf Claude terhadap kode, pedoman kampus, dan masukan
pembimbing. Claude dapat membantu menyusun tulisan, tetapi tidak menggantikan
pengumpulan data penelitian, verifikasi hasil, atau sitasi sumber ilmiah.

## 22. Checklist deployment production

1. Siapkan server dengan PHP 8.2+, ekstensi PHP yang dibutuhkan Laravel dan
   `pdo_mysql`, Composer, Node.js/NPM untuk build, serta MySQL/MariaDB.
2. Deploy kode dan siapkan `.env` production di luar version control. Atur
   `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, `APP_KEY` yang
   aman, `APP_TIMEZONE=Asia/Jakarta`, database production, konfigurasi email
   yang sesuai dengan batasan provider/platform, serta
   kredensial Midtrans production yang benar. Aktifkan cookie HTTPS dengan
   `SESSION_SECURE_COOKIE=true`.
3. Pastikan document root web server menunjuk hanya ke folder `public`.
   Berikan hak tulis yang diperlukan pada `storage` dan `bootstrap/cache`;
   jangan membuat `.env`, `vendor`, atau source repository dapat diakses web.
4. Pasang dependensi, build frontend, migrasikan database, dan aktifkan cache
   konfigurasi:

   ```sh
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   php artisan migrate --force
   php artisan storage:link
   php artisan optimize
   ```

   Cadangkan database sebelum migrasi. Jangan gunakan `migrate:fresh` pada
   production. Seeder demo hanya untuk development; pada production seeder
   melewati data demo dan menampilkan peringatan.
5. Buat akun admin production dengan perintah interaktif berikut. Password
   diminta secara tersembunyi, divalidasi (minimal 12 karakter, huruf besar/
   kecil, angka, simbol), dan tidak perlu ditulis sebagai argumen shell:

   ```sh
   php artisan app:create-admin
   ```

   Verifikasi login, akses role, reservasi, pembayaran Midtrans pada
   environment yang sesuai, email, dan halaman error sebelum membuka layanan.
6. Jalankan queue worker sebagai service persisten (misalnya Supervisor):

   ```sh
   php artisan queue:work --sleep=3 --tries=3 --timeout=60
   ```

   Restart worker setelah deploy dengan `php artisan queue:restart`.
7. Daftarkan scheduler setiap menit pada cron server:

   ```cron
   * * * * * cd /path/aplikasi && php artisan schedule:run >> /dev/null 2>&1
   ```

8. Daftarkan URL publik HTTPS `/midtrans/notification` pada konfigurasi
   notifikasi Midtrans. Simpan dan rotasi credential melalui environment
   hosting, bukan file kode. Siapkan backup database, pemantauan log, serta
   prosedur rollback.

Sesuaikan service manager, web server, dan path perintah dengan provider
hosting. Periksa environment production dengan data uji yang aman sebelum
menerima transaksi nyata.

### Railway dengan `php artisan serve`

- Build command harus memasang dependensi PHP dan membuat aset frontend:

  ```sh
  composer install --no-dev --optimize-autoloader
  npm ci
  npm run build
  ```

- Jalankan migrasi terhadap database Railway sebelum aplikasi menerima
  request. Gunakan pre-deploy/release command bila tersedia:

  ```sh
  php artisan migrate --force
  ```

- Jika provider tidak menyediakan release command, start command dapat
  menjalankan migrasi sebelum web server:

  ```sh
  php artisan migrate --force && php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
  ```

  Atur `PORT` sesuai port yang diberikan Railway. Jangan memakai output
  `php artisan migrate:status` dari komputer lokal sebagai bukti migrasi
  database Railway; jalankan pemeriksaan dari shell/runtime yang memakai
  environment dan koneksi database Railway.

### Troubleshooting HTTP 419 pada sinkronisasi pembayaran

`POST /transactions/{id}/sync-status` adalah route web terautentikasi dan
memerlukan sesi serta token CSRF yang valid; jangan mengecualikannya dari
middleware CSRF. Jika route mengembalikan 419 pada hosting:

- Pastikan browser mengirim cookie sesi dan header `X-CSRF-TOKEN`; lakukan hard
  refresh setelah perubahan domain atau konfigurasi sesi.
- Pastikan semua instance aplikasi memakai `APP_KEY` yang sama dan konsisten,
  `SESSION_DRIVER=database` (atau penyimpanan sesi bersama), serta database sesi
  yang sama. Rotasi `APP_KEY` dapat membuat sesi lama tidak berlaku.
- Untuk domain production HTTPS, set `SESSION_SECURE_COOKIE=true`. Biarkan
  `SESSION_DOMAIN` kosong kecuali memang perlu berbagi sesi lintas subdomain;
  jika diisi, nilainya harus berupa domain cookie yang benar, bukan URL dengan
  skema atau path.
- Setelah mengubah environment, bersihkan cache konfigurasi lalu bangun ulang:
  `php artisan optimize:clear` dan `php artisan config:cache`.

Pesan `Network Error` dari asset Snap dapat berasal dari request Snap di
browser dan tidak dengan sendirinya membuktikan pembayaran gagal. Verifikasi
status melalui webhook Midtrans dan endpoint status aplikasi; jangan meminta
pemain membayar ulang hanya berdasarkan pesan console browser.
