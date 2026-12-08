# Sprint 3.1 — Impor data, katalog, dan pencarian

## Menjalankan perubahan

Gunakan PHP sesuai versi yang tercantum di Composer dan PostgreSQL yang sudah dipakai aplikasi. Pastikan ekstensi `zip`, `dom`, dan `xmlreader` tersedia. Pada Laragon, aktifkan ZIP di PHP yang dipakai web server dan restart Laragon. Untuk CLI Windows yang menyediakan DLL tetapi belum mengaktifkannya, jalankan PHP dengan `-d extension=zip`.

```bash
composer install
php artisan migrate
npm ci
npm run build
```

Pada Railway, gunakan Dockerfile proyek dan koneksi PostgreSQL yang persisten. Ekstensi ZIP dipasang di tahap Composer dan runtime. Jalankan migrasi inkremental sesuai alur deploy yang ada. Tidak ada variabel lingkungan baru. Pertahankan cache yang dapat diakses oleh instance yang menangani upload dan konfirmasi, misalnya konfigurasi cache PostgreSQL yang sudah ada. Konfigurasi dan migrasi foto lama mengikuti [panduan Cloudinary](CLOUDINARY-KATALOG.md).

## Admin

Buka **Admin → Impor data**, pilih modul, lalu unduh CSV atau XLSX. Shortcut juga tersedia pada halaman kategori, produk, batch, template, dan Pengajuan Custom & FAQ.

| Template | Identitas | Dependensi atau catatan |
| --- | --- | --- |
| Kategori | Nama | Siapkan sebelum produk |
| Produk | Kode impor | Referensi nama kategori persis |
| Varian produk | Kode produk + nama varian | Produk harus sudah tersedia |
| Batch pre-order | Kode batch | Batch baru wajib menyertakan satu produk aktif |
| Produk dalam batch | Kode batch + kode produk | Untuk menambah anggota; relasi terpakai dilindungi saat memperbarui |
| Template kustom | Kode template | Template baru wajib menyertakan satu kolom awal |
| Kolom kustom | Kode kolom | Template sudah tersedia, maksimal 30 kolom |
| FAQ | Kode FAQ | Nilai aktif 0 untuk menyembunyikan |

Di Excel atau Google Sheets, buka atau unggah template XLSX secara privat. Isi tab **Data Import** mulai baris kedua. Gunakan tab **Panduan Pengisian** untuk aturan dan contoh, serta **Referensi Data** untuk kode dari database. Unduh ulang sebagai XLSX atau ekspor tab Data Import sebagai CSV UTF-8. Untuk CSV, panduan kolom tersedia di bawah form upload. Pertahankan seluruh nama header, gunakan desimal dengan titik, tanggal YYYY-MM-DD, boolean 1/0, dan tempel sebagai nilai. Gunakan peran akses spreadsheet yang sesuai dengan data internal katalog.

Unggah maksimal 2 MB dan 300 baris. Preview menampilkan validasi per baris dan dapat mengekspor laporan masalah CSV. Pilih strategi **Buat data baru saja**, **Lewati duplikat**, atau **Buat baru dan perbarui data lama**. Baris invalid membatalkan seluruh penyimpanan. Pada mode lewati, baris lama dan pengulangan identitas dilewati. Pada mode perbarui, kode identitas menentukan target dan pengulangan dalam file harus diperbaiki. Riwayat merekam hasil konfirmasi. Percobaan yang dihentikan saat validasi tetap terlihat pada preview.

Produk baru tanpa foto memakai placeholder katalog. Unggah foto melalui halaman edit produk untuk menggunakan provider gambar yang sudah dikonfigurasi. Impor katalog tidak mengunduh URL gambar, menerima lampiran pelanggan, atau menyentuh foto yang sudah ada.

## Customer

Katalog menyediakan Grid, Daftar, dan Ringkas dengan 12, 24, 36, atau 48 produk per halaman. Preferensi bertahan dalam sesi browser dan ikut dibawa di tautan katalog. Pencarian di samping **Semua Produk** memakai nama, deskripsi, kategori, dan nama varian dari katalog publik. Mode dapat diubah di halaman yang sama. Pencarian, pengurutan, filter, dan jumlah produk memiliki paginasi server.

Pencarian di header mencari fitur dan halaman. Gunakan Ctrl+K atau Cmd+K untuk fokus, panah untuk memilih, Enter untuk membuka, dan Escape untuk menutup. Hasil FAQ aktif membuka pertanyaan yang cocok. Hasil akun hanya muncul untuk pelanggan yang masuk. Halaman hasil penuh tersedia melalui Enter ketika belum memilih saran.

## Perubahan teknis

- `CatalogImportController`, `CatalogImportSchema`, `CatalogImportFile`, dan `CatalogImport` menangani alur impor, skema per modul, parser, dan penyimpanan atomik.
- Migrasi menambahkan kode unik `kode_import` ke produk, batch, template, kolom kustom, dan FAQ. Data lama diberi kode dan data yang dibuat melalui CRUD memperoleh kode secara otomatis. Tabel `riwayat_import` menyimpan hasil konfirmasi. Tidak ada perubahan ke tabel transaksi.
- Database menerima perubahan dalam satu transaksi. Konfirmasi membandingkan preview terbaru dengan snapshot, dan menggunakan penguncian PostgreSQL untuk menyerialkan konfirmasi impor.
- Batas ukuran arsip, jenis file, ukuran sel, dan jumlah baris membatasi input. Formula Excel ditolak, output CSV yang mengandung awalan formula dinetralkan, dan preview kedaluwarsa setelah 30 menit serta terikat pada admin pemilik.
- `ProductController`, `CatalogNavigation`, toolbar, dan komponen kartu menggunakan query katalog yang sama untuk ketiga mode. `WebsiteSearchController` memakai daftar route yang diizinkan dan FAQ aktif, tanpa mengindeks transaksi atau data privat.
- `Sprint31Test` menguji alur impor dan pencarian. Jalankan suite dengan `php artisan test` memakai database PostgreSQL khusus pengujian.

## Verifikasi lokal

Build Vite dan image Docker berhasil. Edge memeriksa Grid, Daftar, dan Ringkas pada lebar 375, 768, 1024, dan 1440 px, navigasi Global Search dengan keyboard, serta impor CSV dari upload sampai riwayat hasil. XLSX juga diuji melalui HTTP pada suite PHPUnit. Excel dan Google Sheets dapat menggunakan template XLSX, tetapi keduanya belum diuji langsung dalam sesi ini. Template menyediakan lembar nilai referensi. Dropdown validasi Excel dan tautan Google Sheets yang di-host tidak disertakan.

Audit Composer melaporkan 33 advisory produksi pada tujuh paket yang versinya sudah sama sebelum sprint ini. Prioritaskan pembaruan dependency tersebut sebelum deployment publik. Deployment Railway belum dijalankan pada sprint ini.
