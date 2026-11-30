# Teman-Amerta

Aplikasi web pre-order perlengkapan dan atribut kegiatan kampus (PKKMB AMERTA & fakultas) berbasis **Laravel** dan **PostgreSQL**.

- **Branch penilaian / integrasi utama:** `develop2`
- **Dokumentasi ERD & Kamus Transaksi (draf awal):** [docs/ERD_DAN_KAMUS_TRANSAKSI.md](docs/ERD_DAN_KAMUS_TRANSAKSI.md)
- **Catatan setup ringkas:** [README_SETUP_TEMANAMERTA.md](README_SETUP_TEMANAMERTA.md)

---

## 1. Identitas Tim & Pembagian Kerja (Usulan)

> Nama lengkap/NIM dan kontribusi aktual akan disahkan dan difinalkan pada tahap penutupan (**C14**).

| Peran | Nama | NIM | Fokus Modul |
| --- | --- | --- | --- |
| Anggota 1 (Ketua) | Bariq | `[Belum diisi]` | Autentikasi & RBAC (`Pengguna`), **M1** Produk, **T1** Checkout, **T2** Unggah bukti |
| Anggota 2 | Safa | `[Belum diisi]` | **M2** Kategori, **T3** Verifikasi pembayaran, **T4** Serah terima, tampilan Guest/Customer |
| Anggota 3 | Awan | `[Belum diisi]` | **M3** Batch, **T5** Refund, Rekap per Batch, Pengujian PostgreSQL & Dokumentasi |

---

## 2. Versi Dependensi & Syarat Lokal

Berdasarkan [composer.json](composer.json) dan [package.json](package.json):

- **PHP:** `^8.3` (aktifkan ekstensi `pdo_pgsql` dan `pgsql`)
- **Laravel Framework:** `^13.17`
- **PHPUnit:** `^12.5.12`
- **Composer:** `2.x`
- **Database:** PostgreSQL `16+`
- **Frontend Build:** Node.js & npm yang kompatibel dengan Vite `^8.0.0`, Tailwind CSS `^3.1.0`, `@tailwindcss/vite` `^4.0.0`, Alpine.js `^3.4.2`

---

## 3. Pemetaan Master (M1–M3) dan Transaksi (T1–T5)

| Kode | Modul / Proses | Endpoint / Controller Utama | Keterangan |
| --- | --- | --- | --- |
| **M1** | Master Produk & Varian | `Admin\ProductController` (`/admin/produk`) | Kelola produk, kategori, harga dasar, stok/varian, gambar, dan template kustom. |
| **M2** | Master Kategori | `Admin\CategoryController` (`/admin/kategori`) | Kelola kategori produk dengan proteksi hapus jika masih dipakai produk. |
| **M3** | Master Batch | `Admin\BatchController` (`/admin/batch`) | Kelola periode batch (`UPCOMING`/`ACTIVE`/`CLOSED`), pencarian, dan kuota produk per batch. |
| **T1** | Checkout Pesanan | `CheckoutController` (`/checkout`) | Reservasi kuota & stok atomik, snapshot `item_pesanan`, batas waktu bayar. |
| **T2** | Unggah Bukti Pembayaran | `PaymentController` (`/pesanan/{pesanan}/pembayaran`) | Unggah bukti transfer privat (`local` disk), termasuk unggah ulang setelah penolakan. |
| **T3** | Verifikasi Pembayaran | `Admin\PaymentVerificationController` (`/admin/pembayaran`) | Setujui (`DIPROSES`) atau tolak dengan alasan (`PEMBAYARAN DITOLAK` + lepas stok). |
| **T4** | Serah Terima / Pengambilan | `Admin\OrderController` (`/admin/pesanan/{pesanan}/status`) | Penjadwalan lokasi/waktu ambil (`SIAP DIAMBIL`) dan konfirmasi selesai (`SELESAI`). |
| **T5** | Pembatalan & Refund | `Admin\OrderController` (`/admin/pesanan/{pesanan}/refund`) | Pembatalan pesanan, pelepasan stok, dan pencatatan status/nominal/referensi refund. |
| **Rekap** | Rekap Penjualan per Batch | `Admin\OrderController@recap` (`/admin/pesanan/rekap`) | Agregasi Query Builder unit & subtotal snapshot pesanan berbayar aktif (`DIPROSES`, `SIAP DIAMBIL`, `SELESAI`). |

---

## 4. Matriks Akses (Draf Awal — Finalisasi setelah A07)

| Peran | Rute yang Dapat Diakses | Batasan |
| --- | --- | --- |
| **Guest** (belum login) | `/`, `/katalog`, `/katalog/{produk}`, `/panduan_buku_fakultas`, `/lacak_pesanan` (`GET`/`POST`), `/login`, `/register` | Rute akun (`/cart`, `/checkout`, `/akun/pesanan`, `/profile`) dan `/admin/*` dialihkan ke `/login`. |
| **Customer** (`peran = CUSTOMER`) | Semua rute publik + `/cart`, `/checkout`, `/akun/pesanan`, `/akun/pesanan/{pesanan}`, `/pesanan/{pesanan}/pembayaran`, `/profile`, `/logout` | Hanya dapat melihat/mengunggah pada pesanan miliknya; akses `/admin/*` ditolak dengan `403`. |
| **Admin** (`peran = ADMIN`) | `/admin/dashboard`, `/admin/kategori`, `/admin/produk`, `/admin/batch`, `/admin/template-kustom`, `/admin/pesanan`, `/admin/pesanan/rekap`, `/admin/pesanan/export`, `/admin/pembayaran`, `/admin/pengguna` | Dilindungi middleware `auth` + `IsAdmin` ([IsAdmin.php](app/Http/Middleware/IsAdmin.php)). |

---

## 5. Instalasi dari Checkout Bersih (PostgreSQL)

1. **Clone dan masuk ke branch kerja / penilaian:**
   ```bash
   git clone https://github.com/xaviern-cloud/Teman-Amerta.git
   cd Teman-Amerta
   git checkout develop2
   ```
2. **Pasang dependensi PHP dan Node.js:**
   ```bash
   composer install
   npm install
   ```
3. **Siapkan database PostgreSQL kosong:**
   Buat dua database terpisah di PostgreSQL lokal:
   - `teman_amerta` — untuk aplikasi/demo lokal
   - `teman_amerta_test` — khusus pengujian PHPUnit (terpisah dari data demo)
4. **Konfigurasi environment:**
   Salin `.env.example` menjadi `.env` (jangan commit `.env`):
   ```bash
   # Windows (Command Prompt / PowerShell)
   copy .env.example .env
   ```
   Pastikan bagian database pada `.env` sesuai PostgreSQL lokal Anda:
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=teman_amerta
   DB_USERNAME=postgres
   DB_PASSWORD=your_local_password
   ```
5. **Generate key, jalankan migrasi, seeder, dan storage link:**
   ```bash
   php artisan key:generate
   php artisan migrate
   php artisan db:seed
   php artisan storage:link
   ```
   > `php artisan db:seed` menjalankan [DatabaseSeeder.php](database/seeders/DatabaseSeeder.php) (`TemanAmertaSeeder` + `Sprint6CustomerSeeder`). Untuk menyegarkan akun pelanggan demo dan batch uji aktif tanpa menjalankan seluruh seeder:
   > `php artisan db:seed --class=Sprint6CustomerSeeder` *(hanya berjalan di lingkungan non-production)*.
6. **Bangun aset frontend dan jalankan server lokal:**
   ```bash
   npm run build
   php artisan serve
   ```
   *(Untuk pengembangan dengan hot-reload aset, jalankan `npm run dev` pada terminal terpisah.)*

---

## 6. Akun Demo & Cara Mengakses Fitur

Setelah menjalankan `php artisan db:seed`:

| Role | Email | Password | Tujuan Setelah Login |
| --- | --- | --- | --- |
| **Admin** | `Admin123@temanamerta.test` | `admin123` | `/admin/dashboard` |
| **Customer** | `pelanggan.sprint6@temanamerta.test` | `AmertaPelanggan#2026` | `/katalog` |

- **Data demo awal:** `Sprint2CatalogSeeder` mengisi 4 kategori (`Pakaian`, `Atribut`, `Penugasan AMERTA`, `Penugasan Fakultas`) dan 17 produk aktif; `Sprint6CustomerSeeder` membuka `Batch Demo Pembelian Sprint 6` (`ACTIVE` selama 30 hari).
- **Simulasi transfer lokal:** Jika `PAYMENT_BANK`, `PAYMENT_ACCOUNT`, dan `PAYMENT_RECIPIENT` di `.env` dikosongkan, checkout otomatis memakai **Bank Simulasi Amerta** (`DEMO-AMERTA-001`) dengan batas waktu `PAYMENT_RESERVATION_MINUTES=30` menit. Pelanggan dapat mengunggah gambar contoh (`.jpg`/`.png`/`.webp`, maks 5 MB) melalui halaman detail pesanan (`/akun/pesanan/{pesanan}`), lalu Admin memverifikasi pada `/admin/pembayaran` atau `/admin/pesanan/{pesanan}`.
- **Kedaluwarsa reservasi:** Command `pesanan:expire` dijadwalkan setiap menit di [routes/console.php](routes/console.php) dan juga dijalankan otomatis oleh middleware [ExpireLocalReservations.php](app/Http/Middleware/ExpireLocalReservations.php) saat akses lokal.

---

## 7. Pengujian Terisolasi (PostgreSQL)

Konfigurasi [phpunit.xml](phpunit.xml) diarahkan ke `DB_CONNECTION=pgsql` dan `DB_DATABASE=teman_amerta_test` agar pengujian tidak menyentuh database demo `teman_amerta`.

```bash
php artisan test
```
