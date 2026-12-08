# Setup TemanAmerta

Taruh file `composer.json`, `composer.lock`, `package.json`, `.env.example`, dan `.gitignore` di root project Laravel (folder yang sama dengan `artisan`).

## Environment minimum project saat ini
- PHP: ^8.3
- Laravel: ^13.17
- Composer: 2.x
- Node.js: gunakan versi yang kompatibel dengan Vite 8; samakan versi antar anggota tim
- npm: samakan versi mayor antar anggota tim
- Database: **PostgreSQL 16+** (konfigurasi `.env.example` sudah diarahkan ke `pgsql` port `5432`; pastikan ekstensi PHP `pdo_pgsql` aktif). Lihat panduan lengkap di [README.md](README.md).

## Setelah clone repository

```bash
composer install
npm install
```

Windows:
```bat
copy .env.example .env
```

macOS/Linux:
```bash
cp .env.example .env
```

Lanjutkan:
```bash
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan storage:link
npm run dev
php artisan serve
```

Untuk membuat akun pelanggan demo dan membuka batch uji beli aktif tanpa menjalankan ulang seluruh seeder:
```bash
php artisan db:seed --class=Sprint6CustomerSeeder
```

## Catatan penting
- `.env` jangan di-commit.
- `composer.lock` harus di-commit.
- `package-lock.json` harus di-commit setelah `npm install` berhasil dijalankan pada project.
- `vendor/` dan `node_modules/` jangan di-commit.

## Checkout dan simulasi pembayaran

Jalankan `php artisan migrate` untuk menambah batas pembayaran dan tujuan transfer pada pesanan. Pada lingkungan lokal, checkout memakai Bank Simulasi Amerta jika rekening resmi belum diisi. Gunakan gambar contoh saat mengunggah bukti simulasi.

Durasi reservasi mengikuti `PAYMENT_RESERVATION_MINUTES` (default 30). Untuk pembayaran resmi, isi `PAYMENT_BANK`, `PAYMENT_ACCOUNT`, dan `PAYMENT_RECIPIENT` di konfigurasi lingkungan. Pesanan menyimpan tujuan pembayaran dan batas waktunya saat dibuat.

Laravel menjadwalkan `pesanan:expire` setiap menit. Di server, aktifkan Laravel Scheduler (`php artisan schedule:run` setiap menit). Di Laragon, akses katalog atau pesanan juga memproses reservasi yang sudah lewat waktu.
