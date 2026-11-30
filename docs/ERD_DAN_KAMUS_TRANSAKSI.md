# Draf ERD dan Kamus Transaksi Awal — Teman-Amerta

> **Status dokumen:** Draf awal (**C08**) berdasarkan skema migrasi dan model aktual pada branch `fitur/batch-refund-dan-rekap` (per `30 November 2026`). Akan difinalkan pada **C14** setelah integrasi `A03`, `A10`, `B05`, dan `B08` masuk ke `develop2`.

---

## 1. Entity Relationship Diagram (ERD Aktual)

```mermaid
erDiagram
    pengguna {
        int id_pengguna PK
        string nama
        string email UK
        string password
        string peran "Gap A03: string, belum FK ke roles"
        string no_hp
        string remember_token
    }

    kategori {
        int id_kategori PK
        string nama UK
        text deskripsi
    }

    produk {
        int id_produk PK
        int id_kategori FK "RESTRICT"
        string nama
        text deskripsi
        string gambar
        string status
        decimal harga_dasar
        int ketersediaan_dasar
    }

    varian_produk {
        int id_varian PK
        int id_produk FK "CASCADE"
        string nama
        decimal harga
        int ketersediaan
    }

    template_kustom {
        int id_template_kustom PK
        int id_produk FK "CASCADE"
        string nama_template
        string jenis_template
        string fakultas
        smallint tahun
        string guidebook
        string status
    }

    kolom_kustom {
        int id_kolom_kustom PK
        int id_template_kustom FK "CASCADE"
        string nama_kolom
        string tipe_masukan
        boolean wajib
        string aturan_validasi
        smallint urutan_tampil
        jsonb opsi_pilihan
    }

    batch {
        int id_batch PK
        string nama
        timestamp tanggal_mulai
        timestamp tanggal_selesai
        string status
    }

    batch_produk {
        int id_batch_produk PK
        int id_batch FK "CASCADE"
        int id_produk FK "CASCADE"
        int kuota
        boolean ketersediaan
    }

    keranjang {
        int id_keranjang PK
        int id_pengguna FK,UK "CASCADE"
    }

    item_keranjang {
        int id_item_keranjang PK
        int id_keranjang FK "CASCADE"
        int id_varian FK "nullable, RESTRICT"
        int id_batch_produk FK "RESTRICT"
        int id_template_kustom FK "nullable, SET NULL"
        int jumlah
    }

    nilai_kustom_item_keranjang {
        int id_nilai_kustom_keranjang PK
        int id_item_keranjang FK "CASCADE"
        int id_kolom_kustom FK "CASCADE"
        smallint nomor_unit
        text nilai_teks
        string referensi_berkas
    }

    pesanan {
        int id_pesanan PK
        int id_pengguna FK "RESTRICT"
        string kode_pesanan UK
        timestamp tanggal_pesanan
        decimal total_pembayaran
        string status
        timestamp batas_pembayaran
        json tujuan_pembayaran
        string lokasi_ambil "T4: jadwal"
        timestamp mulai_ambil "T4: jadwal"
        timestamp akhir_ambil "T4: jadwal"
        string kontak_ambil "T4: jadwal"
        text alasan_batal "T5"
        string status_refund "T5"
        decimal nominal_refund "T5"
        string referensi_refund "T5"
        timestamp refund_dicatat_pada "T5"
        int refund_dicatat_oleh FK "T5 C05: SET NULL"
    }

    item_pesanan {
        int id_item_pesanan PK
        int id_pesanan FK "CASCADE"
        int id_batch_produk FK "RESTRICT"
        int id_varian FK "nullable, RESTRICT"
        int id_template_kustom FK "nullable, SET NULL"
        string nama_produk_transaksi
        string nama_varian_transaksi
        int jumlah
        decimal harga_satuan
        decimal subtotal
    }

    nilai_kustom_pesanan {
        int id_nilai_kustom_pesanan PK
        int id_item_pesanan FK "CASCADE"
        int id_kolom_kustom FK "RESTRICT"
        smallint nomor_unit
        string nama_kolom_transaksi
        text nilai_teks
        string referensi_berkas
        string tipe_masukan_transaksi
    }

    pembayaran {
        int id_pembayaran PK
        int id_pesanan FK "CASCADE"
        string bukti_pembayaran
        string status
        string jenis_pembayaran
        decimal nominal_pembayaran
        timestamp diunggah_pada
        timestamp diverifikasi_pada
        text catatan_verifikasi
    }

    kategori ||--o{ produk : "id_kategori"
    produk ||--o{ varian_produk : "id_produk"
    produk ||--o{ template_kustom : "id_produk"
    template_kustom ||--o{ kolom_kustom : "id_template_kustom"
    batch ||--o{ batch_produk : "id_batch"
    produk ||--o{ batch_produk : "id_produk"

    pengguna ||--o| keranjang : "id_pengguna"
    keranjang ||--o{ item_keranjang : "id_keranjang"
    batch_produk ||--o{ item_keranjang : "id_batch_produk"
    varian_produk ||--o{ item_keranjang : "id_varian"
    template_kustom ||--o{ item_keranjang : "id_template_kustom"
    item_keranjang ||--o{ nilai_kustom_item_keranjang : "id_item_keranjang"
    kolom_kustom ||--o{ nilai_kustom_item_keranjang : "id_kolom_kustom"

    pengguna ||--o{ pesanan : "id_pengguna (pemesan)"
    pengguna |o--o{ pesanan : "refund_dicatat_oleh (T5)"
    pesanan ||--o{ item_pesanan : "id_pesanan"
    batch_produk ||--o{ item_pesanan : "id_batch_produk"
    varian_produk ||--o{ item_pesanan : "id_varian"
    template_kustom ||--o{ item_pesanan : "id_template_kustom"
    item_pesanan ||--o{ nilai_kustom_pesanan : "id_item_pesanan"
    kolom_kustom ||--o{ nilai_kustom_pesanan : "id_kolom_kustom"

    pesanan ||--o{ pembayaran : "id_pesanan"
```

---

## 2. Pemetaan Master (M1–M3) dan Transaksi (T1–T5)

| Kode | Proses / Modul | Tabel Utama | FK Langsung Aktual | Rujukan Master melalui Detail | Lokasi Pencatatan & Keterangan |
| --- | --- | --- | --- | --- | --- |
| **M1** | Master Produk | `produk`, `varian_produk`, `template_kustom`, `kolom_kustom` | `produk.id_kategori` → `kategori`; `varian_produk.id_produk` → `produk`; `template_kustom.id_produk` → `produk`; `kolom_kustom.id_template_kustom` → `template_kustom` | — | Data master katalog dan konfigurasi varian/field kustom. |
| **M2** | Master Kategori | `kategori` | — | — | Induk pengelompokan `produk` (`ON DELETE RESTRICT`). |
| **M3** | Master Batch | `batch`, `batch_produk` | `batch_produk.id_batch` → `batch`; `batch_produk.id_produk` → `produk` | — | Periode pre-order (`UPCOMING`/`ACTIVE`/`CLOSED`) dan kuota produk per batch. |
| **T1** | Checkout Pesanan | `pesanan`, `item_pesanan`, `nilai_kustom_pesanan` | `pesanan.id_pengguna` → `pengguna`; `item_pesanan.id_pesanan` → `pesanan`; `item_pesanan.id_batch_produk` → `batch_produk`; `item_pesanan.id_varian` → `varian_produk`; `item_pesanan.id_template_kustom` → `template_kustom` | `pesanan` → `item_pesanan` → `batch_produk` → `batch` & `produk` → `kategori` | Header menyimpan kode, waktu (`tanggal_pesanan`), total, pemilik, dan batas bayar; detail menyimpan snapshot harga & kuantitas. |
| **T2** | Unggah Bukti Pembayaran | `pembayaran` | `pembayaran.id_pesanan` → `pesanan` | `pembayaran` → `pesanan` → `item_pesanan` → `batch_produk` → `batch` & `produk` | Menyimpan path file privat, nominal, `diunggah_pada`, status `MENUNGGU VERIFIKASI`. *(Gap: belum ada FK pengunggah → A10).* |
| **T3** | Verifikasi Pembayaran | `pembayaran`, `pesanan` | `pembayaran.id_pesanan` → `pesanan` | Sama seperti T2 | Memperbarui `pembayaran.status` (`TERVERIFIKASI`/`DITOLAK`), `diverifikasi_pada`, `catatan_verifikasi`, dan `pesanan.status`. *(Gap: belum ada FK pemeriksa → B05).* |
| **T4** | Penjadwalan & Serah Terima | `pesanan` | `pesanan.id_pengguna` → `pengguna` (pemilik) | `pesanan` → `item_pesanan` → `batch_produk` → `batch` & `produk` | **Dicatat langsung pada tabel `pesanan`:** `lokasi_ambil`, `mulai_ambil`, `akhir_ambil`, `kontak_ambil`, dan `status` (`SIAP DIAMBIL` → `SELESAI`). *(Gap: belum ada FK petugas & waktu realisasi serah terima → B08).* |
| **T5** | Pembatalan & Refund | `pesanan` | `pesanan.id_pengguna` → `pengguna`; `pesanan.refund_dicatat_oleh` → `pengguna` | `pesanan` → `item_pesanan` → `batch_produk` → `batch` & `produk` | **Dicatat langsung pada tabel `pesanan`:** `alasan_batal`, `status_refund`, `nominal_refund`, `referensi_refund`, `refund_dicatat_pada`, dan `refund_dicatat_oleh` (FK ditambahkan di C05). |

---

## 3. Penelusuran Satu Pembayaran sampai ke Batch dan Produk

Untuk menelusuri satu baris `pembayaran` (mis. `id_pembayaran = P`) hingga ke master `batch`, `produk`, dan `kategori`:

1. `pembayaran.id_pesanan` → **`pesanan.id_pesanan`** *(mengetahui kode pesanan, pemesan `id_pengguna`, status pesanan, serta catatan T4/T5).*
2. `pesanan.id_pesanan` ← **`item_pesanan.id_pesanan`** *(satu pesanan dapat memiliki lebih dari satu baris detail).*
3. `item_pesanan.id_batch_produk` → **`batch_produk.id_batch_produk`** *(jembatan alokasi kuota master).*
4. Dari `batch_produk`:
   - `batch_produk.id_batch` → **`batch.id_batch`** *(periode dan status batch).*
   - `batch_produk.id_produk` → **`produk.id_produk`** → **`kategori.id_kategori`** *(identitas produk & kategori master).*
   - *(Opsional bila bervarian)* `item_pesanan.id_varian` → **`varian_produk.id_varian`**.

> **Catatan arsitektur (untuk klarifikasi dosen lewat ketua):** `pembayaran`, `T4`, dan `T5` tidak memiliki FK langsung ke `batch` atau `produk` karena satu pesanan dapat berisi item lintas batch/produk (relasi M:N melalui `item_pesanan` → `batch_produk`). Jika rubrik dosen mewajibkan FK langsung per proses, ketua (**A**) perlu meminta klarifikasi dosen dan mencatat keputusannya sebelum finalisasi **C14**.

---

## 4. Rancangan Role/Aktor & Gap yang Belum Terintegrasi

| No | Gap / Ketidaksesuaian | Kondisi Saat Ini | Pemilik & Target Tugas |
| --- | --- | --- | --- |
| 1 | Normalisasi role pengguna | `pengguna.peran` berupa kolom string (`ADMIN`/`CUSTOMER`), belum ada tabel `roles` & FK role. | **A03** (Anggota 1) |
| 2 | Aktor pengunggah bukti (T2) | `pembayaran` belum menyimpan FK pengunggah ke `pengguna.id_pengguna`. | **A10** (Anggota 1) |
| 3 | Aktor pemeriksa pembayaran (T3) | `pembayaran` belum menyimpan FK admin pemeriksa ke `pengguna.id_pengguna`. | **B05** (Anggota 2) |
| 4 | Aktor & waktu realisasi serah terima (T4) | `pesanan` baru menyimpan jadwal (`lokasi_ambil`, `mulai_ambil`, `akhir_ambil`, `kontak_ambil`), belum ada kolom/FK petugas penyerah dan timestamp aktual saat `SELESAI`. | **B08** (Anggota 2) |
| 5 | *(Sudah ditutup di C05)* Aktor pencatat refund (T5) | `pesanan.refund_dicatat_oleh` kini memiliki FK valid ke `pengguna.id_pengguna` (`ON DELETE SET NULL`). | **C05** (Anggota 3) — selesai |
