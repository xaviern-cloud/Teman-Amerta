# Sprint 2 · Ulasan pembeli dan feedback layanan

## Audit dan lingkup

Sebelumnya ulasan disimpan per produk dalam satu pesanan dan kelayakan memeriksa status pesanan. Kartu, Produk Terlaris, aktivitas produk, serta analitik Sprint 1 tetap menggunakan alur katalog yang sama. Ringkasan rating sekarang hanya mengambil ulasan publik yang masih memenuhi aturan pembelian. Produk Terlaris tetap dihitung dari penjualan.

## Aturan dan alur

Pelanggan membuka pesanan selesai dari riwayat, lalu memberi rating 1–5 pada masing-masing item. Pesanan harus dimiliki akun pelanggan, berstatus `SELESAI`, memiliki bukti terverifikasi, dan tanpa status refund. Identitas produk diambil dari item pesanan. Satu baris item memiliki satu ulasan, meski kuantitasnya lebih dari satu. Pelanggan dapat mengedit atau menghapus ulasannya. Mengirim ulang mengubah ulasan pada item yang sama. Pengeditan ulasan tersembunyi tetap mempertahankan status moderasinya.

Ulasan terverifikasi langsung dapat dipublikasikan. Halaman detail produk menampilkan distribusi, filter bintang/foto, urutan, dan pagination. Pembeli dapat memilih anonim. Nama publik dibatasi ke nama depan. Foto JPEG, PNG dan WebP diperiksa jenis, ukuran, dan resolusinya, lalu dikodekan ulang menjadi WebP untuk membuang metadata. Akses foto melalui server mengikuti aturan publikasi. Hanya pemilik atau admin yang bisa mengakses foto ulasan tersembunyi.

Feedback layanan tersedia di detail pesanan yang memenuhi syarat. Penilaian keseluruhan diwajibkan, sedangkan aspek pemesanan, pelayanan, pengerjaan, pembayaran dan pengambilan bersifat opsional. Satu pesanan memiliki satu feedback privat, dengan histori di akun pelanggan. Setelah pelanggan mengubah isi feedback, status kembali menjadi Terkirim agar admin bisa meninjau versi baru. Perubahan ini tidak berpengaruh pada rating produk.

Admin menggunakan **Pengalaman pelanggan** untuk melihat ringkasan, moderasi ulasan, dan tindak lanjut feedback. Moderasi wajib memakai alasan pelanggaran atau pemulihan, mencatat moderator serta waktu, dan tidak mengubah isi atau skor pelanggan. Peringkat produk tertinggi dan terendah membutuhkan sekurangnya tiga ulasan publik terverifikasi. Statistik layanan dihitung terpisah dari rating produk.

## Dampak basis data dan dokumen UAS

| Bagian | Tambahan |
| --- | --- |
| SRS | Tambahkan kebutuhan rating 1–5, kelayakan ulasan berdasarkan item terverifikasi, akses privat feedback, dan audit moderasi. Gunakan nomor lanjutan setelah memeriksa SRS resmi. |
| User Flow dan Use Case | Pelanggan dari riwayat ke detail pesanan lalu ulasan atau feedback. Admin membaca ulasan, menyembunyikan atau memulihkan, lalu menangani feedback pelanggan. |
| CDM | Item pesanan memiliki paling banyak satu ulasan. Pesanan memiliki paling banyak satu feedback. Satu ulasan dapat memiliki banyak peristiwa moderasi. |
| LDM | Ulasan terhubung ke item, pembeli, produk dan pesanan. Feedback terhubung ke pesanan dan pelanggan ditentukan melalui relasi itu. Moderasi menghubungkan ulasan dan akun admin. |
| PDM | Migrasi incremental menambah FK item dan kunci unik, status, metadata moderasi, soft delete, serta pengecekan rating 1–5. Tabel feedback memiliki FK pesanan unik. Tabel audit moderasi memiliki indeks berdasarkan ulasan dan waktu. |

Data ulasan lama tetap disimpan. Migrasi otomatis menghubungkan ulasan lama ke item hanya jika ada satu kecocokan yang jelas. Ulasan lama yang ambigu atau pembeliannya tidak memenuhi aturan baru masih dapat dibaca di admin, dengan data publik mengikuti aturan verifikasi baru. Constraint rating ulasan ditambahkan sebagai `NOT VALID` agar migrasi tidak menghapus atau mengubah data historis. Constraint tetap diterapkan pada data baru dan pada baris yang diperbarui.

Jalankan `php artisan migrate` sebelum membuka tampilan baru. Gunakan database PostgreSQL khusus pengujian untuk menjalankan PHPUnit.
