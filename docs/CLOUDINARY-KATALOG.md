# Penyimpanan gambar katalog TemanAmerta

TemanAmerta memakai SDK resmi `cloudinary/cloudinary_php` yang dikunci pada 3.3.0. Foto utama tetap dikelola dari form Produk yang sudah ada. Form itu mendukung unggah, pratinjau, penggantian, dan penghapusan. Setiap produk memiliki satu foto utama sesuai struktur katalog saat ini.

| Pengaturan | Pengembangan lokal | Railway |
| --- | --- | --- |
| `CATALOG_IMAGE_PROVIDER` | `local` secara default | `cloudinary` |
| `CLOUDINARY_URL` | Kosong ketika memakai lokal | Isi nilai `cloudinary://API_KEY:API_SECRET@CLOUD_NAME` pada Variables layanan Laravel |
| `APP_ENV` | `local` | `production` |
| `APP_DEBUG` | Sesuai kebutuhan pengembangan | `false` |

Salin konfigurasi API dari **Cloudinary Console → Settings → API Keys** pada lingkungan Cloudinary yang sesuai. Simpan nilainya pada environment server atau rahasia Railway. Paket frontend hanya menerima URL publik yang dihasilkan untuk setiap gambar. [Pengaturan kredensial Cloudinary](https://cloudinary.com/documentation/developer_onboarding_faq_find_credentials)

## Menjalankan lokal

```powershell
composer install
php artisan migrate
npm run build
```

Untuk Docker Compose lokal, variabel yang sama dapat diisi di `.env`. Jalankan `docker compose up -d --build` lalu `docker compose exec app php artisan migrate`. Gunakan satu lingkungan Cloudinary uji jika ingin mencoba provider cloud di komputer lokal.

## Menyalin foto lama

Jalankan perintah dari host atau container yang dapat membaca gambar di disk Laravel `public` dan terhubung ke database target.

```powershell
php artisan katalog:migrasi-foto --dry-run
php artisan katalog:migrasi-foto --produk=123
php artisan katalog:migrasi-foto
```

Dry run memeriksa file tanpa unggahan. Proses menyalin JPEG, PNG dan WebP yang memenuhi batas unggahan. File yang hilang, SVG lama, atau format lain dilaporkan sebagai dilewati dan tetap menggunakan jalur lokal. Untuk migrasi SVG lama, siapkan foto pengganti berformat raster dari aset yang telah diperiksa. Perintah dapat diulang karena hanya mengambil produk yang belum memiliki public ID. File asli tetap tersimpan setelah berhasil. Jika foto diganti melalui admin ketika migrasi berjalan, hasil unggahan migrasi dibersihkan dan perubahan admin dipertahankan.

## Menyiapkan Railway

1. Gunakan Dockerfile proyek dan koneksi PostgreSQL dari variabel layanan. Atur `APP_KEY` dan `APP_URL` sesuai aplikasi Railway.
2. Tambahkan `CATALOG_IMAGE_PROVIDER=cloudinary` dan `CLOUDINARY_URL` pada layanan web. Masukkan rahasia secara langsung pada tab Variables. [Variabel Railway](https://docs.railway.com/variables)
3. Atur pre-deploy command `php artisan migrate --force`. Migrasi ini hanya memperbarui skema PostgreSQL. [Pre-deploy Railway](https://docs.railway.com/deployments/pre-deploy-command)
4. Pasang volume persisten pada `/var/www/html/storage/app` di layanan web untuk berkas pelanggan privat dan foto lokal yang masih dirujuk. Bila foto lama berada di mesin lain, pindahkan isinya ke volume atau migrasikan dari lingkungan yang memiliki file dan database target sebelum mengandalkan Railway. Perintah migrasi gambar membaca volume saat runtime. [Volume Railway](https://docs.railway.com/volumes)
5. Uji unggah produk, katalog, detail, keranjang, serta penghapusan gambar pada staging dengan kredensial Cloudinary. Periksa secara terpisah bahwa foto ulasan tersembunyi hanya bisa dibuka oleh pemilik atau admin.

## Penyimpanan dan kegagalan

Migrasi `add_cloudinary_to_produk` menambahkan public ID unik dan secure URL. Jalur lokal `gambar` tetap didukung. Cloudinary membatasi resolusi unggah hingga 1.800 px. URL katalog menerapkan `c_limit`, `q_auto`, dan `f_auto` dengan ukuran menurut penempatan. Bingkai CSS 1:1 tetap menggunakan `object-contain`.

File baru disimpan sebelum referensi database diperbarui. Bila transaksi database gagal, aplikasi mencoba menghapus unggahan baru. Foto lama dibersihkan setelah penyimpanan database berhasil dan setelah dicek bahwa aset tidak lagi dirujuk produk lain. Gangguan pada penghapusan remote dicatat lewat log aplikasi dengan public ID. Penghapusan tersebut dapat diperiksa di Media Library.

Penyimpanan Cloudinary ini berlaku untuk gambar katalog yang memang bersifat publik. Berkas personalisasi, bukti pembayaran, lampiran, dan foto ulasan tetap memakai disk privat. Foto ulasan disajikan lewat rute yang memeriksa status publikasi dan izin, dengan header `private, no-store`. Docker mengecualikan isi direktori privat dari image.

Integrasi lokal dan skenario Cloudinary dengan klien yang disimulasikan diuji melalui PHPUnit. Panggilan API Cloudinary nyata dan deployment Railway perlu kredensial serta lingkungan staging.
