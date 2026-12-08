# Sprint 1 · Katalog TemanAmerta

Katalog menggunakan foto produk yang sudah tersedia, dengan bingkai persegi pada kartu dan proporsi asli foto dipertahankan. Foto yang tidak tersedia atau gagal dimuat digantikan placeholder. Halaman detail dan dua kartu awal katalog memuat gambar lebih awal. Gambar lain dimuat saat mendekati viewport. Admin dapat mengunggah JPEG, PNG, atau WebP melalui validasi gambar yang sudah ada, dengan batas 4 MB. Foto lama tetap digunakan dan tidak dikonversi massal.

Kartu katalog menampilkan harga pilihan atau harga mulai sesuai varian, status produk, satu batch yang sedang dibuka, sisa unit yang dibatasi stok serta kuota batch, dukungan kustomisasi, dan jumlah terjual. Kartu tetap membuka detail saat stok atau kuota habis agar pelanggan dapat melihat informasinya.

## Penjualan dan aktivitas

- **Produk terlaris.** Empat produk aktif dengan batch yang sedang dibuka, stok dan kuota tersedia, diurutkan dari jumlah unit terjual. ID produk menentukan urutan ketika jumlah sama. Penjualan berasal dari detail pesanan berstatus `SELESAI` dengan pembayaran `TERVERIFIKASI` dan tanpa status refund. Varian dikelompokkan melalui relasi batch–produk. Keberadaan pembayaran diperiksa satu kali per pesanan sebagai syarat, sehingga lebih dari satu bukti tidak menggandakan unit. Penjualan yang memenuhi syarat sebelum sprint tetap dihitung.
- **PRODUCT_VIEW.** Detail produk aktif mencatat satu kunjungan per sesi, produk, dan jendela 30 menit. Jendela bersifat tetap. PostgreSQL menolak kunci ganda, termasuk saat permintaan datang bersamaan. Sesi mentah dan alamat IP tidak disimpan.
- **ADD_TO_CART.** Dicatat bersamaan dengan baris keranjang setelah produk, batch, varian dan jumlah lolos validasi. Percobaan gagal tidak menghasilkan catatan.
- **PURCHASE.** Dicatat saat serah terima menyelesaikan pesanan yang memenuhi syarat penjualan. Setiap detail pesanan hanya memiliki satu kejadian pembelian. Kunjungan dan penambahan ke keranjang dari admin, serta kejadian pembelian dengan admin sebagai pemesan, tidak tercatat sebagai aktivitas pembeli.
- **Analitik.** Buka Produk → Lihat analitik produk di panel admin. Pilih 7 hari, 30 hari atau semua waktu. Penjualan menggunakan waktu serah terima, dengan tanggal pesanan sebagai acuan untuk data lama. Peringkat tampilan menggunakan acara kunjungan. Rasio konversi belum ditampilkan karena belum ada pengaitan kunjungan, keranjang, dan pesanan dalam satu rangkaian pembelian yang terukur.

Migrasi `2026_12_08_000000_create_aktivitas_produk_table.php` menambah tabel `aktivitas_produk`, FK ke produk/pengguna/detail pesanan, constraint unik untuk kunjungan dan pembelian, indeks periode menurut jenis, serta indeks yang mendukung pencarian baris batch dan pembayaran. Jalankan `docker compose up -d --build` lalu `docker compose exec app php artisan migrate` pada lingkungan Docker yang akan dipakai. Untuk Laragon gunakan `php artisan migrate` dan `npm run build`.
