# Teman-Amerta

Aplikasi web pre-order perlengkapan dan atribut kegiatan kampus (PKKMB AMERTA & fakultas) berbasis **Laravel** dan **PostgreSQL**.

- **Branch penilaian / integrasi utama:** `develop2`
- **Dokumentasi ERD & Kamus Transaksi (finalisasi C14):** [docs/ERD_DAN_KAMUS_TRANSAKSI.md](docs/ERD_DAN_KAMUS_TRANSAKSI.md)
- **Catatan setup ringkas:** [README_SETUP_TEMANAMERTA.md](README_SETUP_TEMANAMERTA.md)
- **Ulasan, feedback, dan moderasi:** [Sprint 2](docs/SPRINT-2-ULASAN.md)
- **Penyimpanan gambar katalog dan konfigurasi Railway:** [Cloudinary](docs/CLOUDINARY-KATALOG.md)
- **Impor CSV/XLSX, tampilan katalog, dan pencarian global:** [Sprint 3.1](docs/SPRINT-3.1.md)

---

## 1. Identitas Tim & Pembagian Kerja Aktual

> Pemetaan peran mengikuti pekerjaan yang terintegrasi di develop2.

| Nama | NIM | Peran | Master / Transaksi | Bagian yang Dikerjakan (Tugas Nyata & Bukti) |
| --- | --- | --- | --- | --- |
| Bariq | `434251082` | Anggota 1 (Ketua) | **M1**, **T1**, **T2** | Pengelolaan repository/branch, autentikasi & RBAC (`roles` + `pengguna.role_id` pada `A03`/`A07`), **M1** Produk & Template Kustom, **T1** Checkout atomik, **T2** Unggah bukti (`pembayaran.diunggah_oleh` pada `A10`). |
| Safa | `434251087` | Anggota 2 | **M2**, **T3**, **T4** | **M2** Kategori, **T3** Verifikasi pembayaran, **T4** Penjadwalan & serah terima, tampilan Guest/Customer. |
| Awan | `434251092` | Anggota 3 | **M3**, **T5**, Rekap, Docker | **M3** Batch (`BatchController`, `BatchCrudTest`, `BatchIndexTest`), **T5** Pembatalan & Refund (`refund_dicatat_oleh` FK, `RefundRecordTest`, `RefundBranchesTest`), Rekap Query Builder (`Admin\OrderController@recap`, `BatchRecapControllerTest`), `DemoScenariosSeeder`, Suite QA (`QaIntegrationSuiteTest`), ERD & Dokumentasi, serta konfigurasi Docker (`Dockerfile`, `compose.yaml`). |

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

## 4. Matriks Hak Akses (Lampiran A — Guest / Customer / Admin)

Keterangan sel: **C** (*create*), **R** (*read*), **U** (*update*), **D** (*delete*), **`-`** (tidak ada akses; Guest dialihkan ke `/login`, Customer ditolak dengan `403` pada `/admin/*` dan `404` pada transaksi milik pelanggan lain).

| Fitur | Guest | Customer (Role 2) | Admin (Role 1) |
| --- | --- | --- | --- |
| **M1** Produk & Template Kustom | R (katalog publik) | R (katalog publik) | C R U D |
| **M2** Kategori | R (daftar kategori) | R (daftar kategori) | C R U D |
| **M3** Batch Pre-Order | R (info batch aktif) | R (info batch aktif) | C R U D |
| **T1** Keranjang & Checkout | - | C R U D (miliknya) | R |
| **T2** Unggah Bukti Pembayaran | - | C R (miliknya) | R (unduh bukti privat) |
| **T3** Verifikasi Pembayaran & Pengaturan Metode | - | R (status miliknya) | R U |
| **T4** Penjadwalan & Serah Terima | - | R (jadwal miliknya) | R U |
| **T5** Pembatalan & Refund | - | R (miliknya) | R U |
| **Laporan Rekap & Ekspor** | - | - | R |

Mekanisme kontrol akses pada [routes/web.php](routes/web.php) dan [IsAdmin.php](app/Http/Middleware/IsAdmin.php):
- **Publik:** Dapat diakses tanpa login.
- **Pemilik (`auth` + cek `id_pengguna`):** Pelanggan hanya dapat mengakses data miliknya sendiri; akses ke keranjang atau pesanan milik pengguna lain mengembalikan `404` (`abort_unless`) agar tidak membocorkan keberadaan ID pesanan.
- **Admin (`auth` + `IsAdmin`):** Memeriksa `Pengguna::isAdmin()` melalui relasi `role_id` (`roles.kode = 'ADMIN'`) dengan fallback kolom `peran`; akses non-admin ke `/admin/*` ditolak dengan `403`, sedangkan Guest dialihkan ke `/login`.

| Modul / Fitur | Rute Baca & Tulis | Guest | Customer | Admin | Cakupan Entitlement |
| --- | --- | --- | --- | --- | --- |
| **Katalog & Panduan (Publik)** | `GET /`, `GET /katalog`, `GET /katalog/{produk}`, `GET /katalog/{produk}/foto`, `GET /panduan_buku_fakultas`, `GET /panduan_buku_fakultas/{templateKustom}/pdf` | Ya | Ya | Ya | **Publik** (baca saja). |
| **Lacak Pesanan Publik** | `GET /pesanan`, `GET /lacak_pesanan`, `POST /lacak_pesanan` (`throttle:10,1`) | Ya | Ya | Ya | **Publik** berdasarkan `kode_pesanan` acak. |
| **Autentikasi** | `GET/POST /login`, `GET/POST /register`, `POST /logout` | Login/Register: Ya; Logout: Redirect | Logout: Ya; Login/Register: Redirect | Logout: Ya; Login/Register: Redirect | Middleware `guest` & `auth`. |
| **Profil & Akun** | `GET/PATCH/DELETE /profile`, `PUT /profile/password` | Redirect `/login` | Ya (akun sendiri) | Ya (akun sendiri) | **Pemilik** (`Auth::user()`). |
| **T1 — Keranjang & Checkout** | `GET /cart`, `POST /cart/items`, `PATCH /cart/items/{item}`, `DELETE /cart/items/{item}`, `GET/POST /checkout`, `GET /checkout/success/{pesanan}` | Redirect `/login` | Ya (milik sendiri; milik orang lain → `404`) | Ya (milik sendiri) | **Pemilik** (`id_pengguna`). |
| **T2 — Riwayat & Unggah Bukti** | `GET /akun/pesanan`, `GET /akun/pesanan/{pesanan}`, `POST /pesanan/{pesanan}/pembayaran` | Redirect `/login` | Ya (milik sendiri; milik orang lain → `404`) | Ya (milik sendiri) | **Pemilik** (`pesanan.id_pengguna`); mencatat `pembayaran.diunggah_oleh`. |
| **M1 — Master Produk & Template** | `GET/POST /admin/produk*`, `PUT/PATCH/DELETE /admin/produk/{produk}`, `GET/POST/PUT/DELETE /admin/template-kustom*` | Redirect `/login` | Ditolak (`403`) | Ya | **Admin** (`IsAdmin`). |
| **M2 — Master Kategori** | `GET /admin/kategori`, `POST /admin/kategori`, `PUT/PATCH/DELETE /admin/kategori/{kategori}` | Redirect `/login` | Ditolak (`403`) | Ya | **Admin** (`IsAdmin`). |
| **M3 — Master Batch** | `GET/POST /admin/batch*`, `PUT/DELETE /admin/batch/{batch}` | Redirect `/login` | Ditolak (`403`) | Ya | **Admin** (`IsAdmin`). |
| **T3 — Verifikasi Pembayaran** | `GET /admin/pembayaran`, `PATCH /admin/pembayaran/{pembayaran}/verifikasi`, `PATCH /admin/pembayaran/{pembayaran}/tolak`, `GET /admin/pembayaran/{pembayaran}/bukti`, `GET /admin/pesanan/dokumen-kustom/{nilai}` | Redirect `/login` | Ditolak (`403`) | Ya | **Admin** (`IsAdmin`); berkas bukti disimpan di disk privat `local`. |
| **T4 — Daftar Pesanan & Serah Terima** | `GET /admin/pesanan`, `GET /admin/pesanan/{pesanan}`, `PATCH /admin/pesanan/{pesanan}/status` | Redirect `/login` | Ditolak (`403`) | Ya | **Admin** (`IsAdmin`). Pelanggan melihat jadwal pada `/akun/pesanan/{pesanan}`. |
| **T5 — Pembatalan & Refund** | `PATCH /admin/pesanan/{pesanan}/refund` (dan status `DIBATALKAN` via `/admin/pesanan/{pesanan}/status`) | Redirect `/login` | Ditolak (`403`) | Ya | **Admin** (`IsAdmin`); mencatat `refund_dicatat_oleh` & `refund_dicatat_pada`. |
| **Laporan — Rekap & Ekspor** | `GET /admin/pesanan/rekap`, `GET /admin/pesanan/export` | Redirect `/login` | Ditolak (`403`) | Ya | **Admin** (`IsAdmin`). |
| **Admin Dashboard & Daftar Pengguna** | `GET /admin/dashboard`, `GET /admin/pengguna` | Redirect `/login` | Ditolak (`403`) | Ya | **Admin** (`IsAdmin`). |

---

### Ringkasan aksi per peran

| Fitur | Guest | Customer | Admin |
| --- | --- | --- | --- |
| M1 Produk, M2 Kategori, M3 Batch | R informasi publik di katalog | R informasi publik di katalog | C/R/U/D master |
| T1 Checkout | — | C/R milik sendiri | C/R milik sendiri dan R daftar pesanan |
| T2 Unggah pembayaran | — | C bukti dan R status sendiri | C bukti sendiri dan R bukti untuk verifikasi |
| T3 Verifikasi | R status melalui kode lacak | R status | R/U keputusan |
| T4 Serah terima | R status melalui kode lacak | R jadwal sendiri | R/U jadwal dan serah terima |
| T5 Pembatalan dan refund | R status pesanan melalui kode lacak | R rincian sendiri | R/U pembatalan dan refund |
| Rekap per batch | — | — | R |
| Pengaturan metode transfer | — | — | R/U |

C berarti membuat, R melihat, U mengubah dan D menghapus. Hak baca publik lewat kode lacak hanya mencakup ringkasan yang ditampilkan.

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

### Alternatif Menjalankan dengan Docker (Opsional)

Repositori menyediakan [Dockerfile](Dockerfile), [compose.yaml](compose.yaml), dan [.dockerignore](.dockerignore) (berisi service `app`, `db` PostgreSQL 16, dan `scheduler` untuk `pesanan:expire`):

```bash
docker compose up -d --build
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force
```

Aplikasi dapat diakses pada `http://localhost:8000` (pastikan port `8000` dan `5432` lokal tidak sedang bentrok).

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

### Latihan demo tim

Pada 1 Desember 2026, checkout `40f1f61` dengan perubahan tampilan dashboard diuji pada database PostgreSQL sementara. Instalasi Composer, build Vite, migrasi, seeder, dan login HTTP kedua role berhasil. Suite PHPUnit lulus 131 tes dengan 1.092 assertion. Beranda diperiksa pada lebar 390 dan 1.440 piksel.

Pada database demo lokal, jalankan `php artisan db:seed --class=DemoScenariosSeeder` untuk mengisi contoh checkout, pembayaran ditolak, pengambilan, refund, dan kedaluwarsa. Gunakan pesanan baru untuk simulasi checkout apabila batas pembayaran pesanan contoh sudah lewat.

| Penanggung jawab | Alur presentasi |
| --- | --- |
| Bariq | Checkout dua produk dari batch aktif. Cocokkan harga dan stok, lalu unggah bukti sebagai pelanggan. |
| Safa | Verifikasi bukti sebagai admin, tetapkan jadwal, lalu tunjukkan identitas serta waktu serah terima. Gunakan pesanan terpisah untuk penolakan. |
| Awan | Tunjukkan pembatalan berbayar, referensi refund dan rekap. Pada dataset tes dua batch, Alfa berjumlah Rp30.000 dan Beta Rp20.000. |

[Bukti pengujian QA-01 hingga QA-09](tests/Feature/QaIntegrationSuiteTest.php) dan [alur dua peran](tests/Feature/QaCombinedB12Test.php) tersedia di repositori. Pendaftaran tema dan latihan lisan dikonfirmasi oleh anggota saat penyerahan.
