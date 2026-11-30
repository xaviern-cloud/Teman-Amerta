# ERD Final dan Kamus Transaksi — Teman-Amerta

> **Status dokumen:** Finalisasi **C14 + B05/B08** berdasarkan skema migrasi gabungan pada branch `develop2` (per `30 November 2026`). Seluruh integrasi aktor (`A03`/`A07`, `A10`, `B05`, `B08`, dan `C05`) telah masuk ke `develop2`.

---

## 1. Entity Relationship Diagram (ERD Aktual)

```mermaid
erDiagram
    payment_settings {
        bigint id PK
        string bank
        string account
        string recipient
        text instructions
        int updated_by FK
        timestamp created_at
        timestamp updated_at
    }
    pengguna |o--o{ payment_settings : "updated_by"
    roles {
        bigint id PK
        string kode UK
        string nama
        timestamp created_at
        timestamp updated_at
    }

    pengguna {
        int id_pengguna PK
        bigint role_id FK "RESTRICT -> roles.id (A03/A07)"
        string nama
        string email UK
        string password
        string peran "Fallback kompatibilitas"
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
        timestamp diserahkan_pada "T4 B08: realisasi"
        int diserahkan_oleh FK "T4 B08: SET NULL"
        text alasan_batal "T5"
        timestamp dibatalkan_pada "B08"
        int dibatalkan_oleh FK "B08: SET NULL"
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
        int diunggah_oleh FK "T2 A10: SET NULL"
        string bukti_pembayaran
        string status
        string jenis_pembayaran
        decimal nominal_pembayaran
        timestamp diunggah_pada
        timestamp diverifikasi_pada
        int diverifikasi_oleh FK "T3 B05: SET NULL"
        text catatan_verifikasi
    }

    roles ||--o{ pengguna : "role_id"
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
    pengguna |o--o{ pesanan : "diserahkan_oleh (T4)"
    pengguna |o--o{ pesanan : "dibatalkan_oleh (B08)"
    pengguna |o--o{ pesanan : "refund_dicatat_oleh (T5)"
    pesanan ||--o{ item_pesanan : "id_pesanan"
    batch_produk ||--o{ item_pesanan : "id_batch_produk"
    varian_produk ||--o{ item_pesanan : "id_varian"
    template_kustom ||--o{ item_pesanan : "id_template_kustom"
    item_pesanan ||--o{ nilai_kustom_pesanan : "id_item_pesanan"
    kolom_kustom ||--o{ nilai_kustom_pesanan : "id_kolom_kustom"

    pesanan ||--o{ pembayaran : "id_pesanan"
    pengguna |o--o{ pembayaran : "diunggah_oleh (T2)"
    pengguna |o--o{ pembayaran : "diverifikasi_oleh (T3)"
```

---

## 2. Pemetaan Master (M1–M3) dan Transaksi (T1–T5)

| Kode | Proses / Modul | Tabel Utama | Aktor & Timestamp | FK Langsung Aktual | Rujukan Master melalui Detail | Lokasi Pencatatan & Keterangan |
| --- | --- | --- | --- | --- | --- | --- |
| **M1** | Master Produk | `produk`, `varian_produk`, `template_kustom`, `kolom_kustom` | Admin (`IsAdmin`), tanpa kolom timestamp khusus pada tabel master | `produk.id_kategori` → `kategori`; `varian_produk.id_produk` → `produk`; `template_kustom.id_produk` → `produk`; `kolom_kustom.id_template_kustom` → `template_kustom` | — | Data master katalog dan konfigurasi varian/field kustom. |
| **M2** | Master Kategori | `kategori` | Admin (`IsAdmin`) | — | — | Induk pengelompokan `produk` (`ON DELETE RESTRICT`). |
| **M3** | Master Batch | `batch`, `batch_produk` | Admin (`IsAdmin`), rentang `tanggal_mulai`–`tanggal_selesai` | `batch_produk.id_batch` → `batch`; `batch_produk.id_produk` → `produk` | — | Periode pre-order (`UPCOMING`/`ACTIVE`/`CLOSED`) dan kuota produk per batch. |
| **T1** | Checkout Pesanan | `pesanan`, `item_pesanan`, `nilai_kustom_pesanan` | Aktor: `pesanan.id_pengguna` → `pengguna`; Waktu: `tanggal_pesanan`, `batas_pembayaran` | `pesanan.id_pengguna` → `pengguna`; `item_pesanan.id_pesanan` → `pesanan`; `item_pesanan.id_batch_produk` → `batch_produk`; `item_pesanan.id_varian` → `varian_produk`; `item_pesanan.id_template_kustom` → `template_kustom` | `pesanan` → `item_pesanan` → `batch_produk` → `batch` & `produk` → `kategori` | Header menyimpan kode, waktu, total, pemilik, dan batas bayar; detail menyimpan snapshot harga & kuantitas. |
| **T2** | Unggah Bukti Pembayaran | `pembayaran` | Aktor: `pembayaran.diunggah_oleh` → `pengguna` (**A10**); Waktu: `diunggah_pada` | `pembayaran.id_pesanan` → `pesanan`; `pembayaran.diunggah_oleh` → `pengguna` (`SET NULL`) | `pembayaran` → `pesanan` → `item_pesanan` → `batch_produk` → `batch` & `produk` | Menyimpan path file privat (`local` disk), nominal, dan status `MENUNGGU VERIFIKASI`. |
| **T3** | Verifikasi Pembayaran | `pembayaran`, `pesanan` | Aktor: `pembayaran.diverifikasi_oleh` → `pengguna` (**B05**); Waktu: `diverifikasi_pada` | `pembayaran.id_pesanan` → `pesanan`; `pembayaran.diverifikasi_oleh` → `pengguna` (`SET NULL`) | Sama seperti T2 | Memperbarui `pembayaran.status` (`TERVERIFIKASI`/`DITOLAK`), `diverifikasi_pada`, `diverifikasi_oleh`, `catatan_verifikasi`, dan `pesanan.status`. |
| **T4** | Penjadwalan & Serah Terima | `pesanan` | Aktor: `pesanan.diserahkan_oleh` → `pengguna` (**B08**); Waktu jadwal: `mulai_ambil`–`akhir_ambil`; Realisasi: `diserahkan_pada` | `pesanan.id_pengguna` → `pengguna` (pemilik); `pesanan.diserahkan_oleh` → `pengguna` (`SET NULL`) | `pesanan` → `item_pesanan` → `batch_produk` → `batch` & `produk` | **Dicatat langsung pada tabel `pesanan`:** jadwal (`lokasi_ambil`, `mulai_ambil`, `akhir_ambil`, `kontak_ambil`) dipisah dari realisasi (`diserahkan_pada`, `diserahkan_oleh`) saat status `SELESAI`. |
| **T5** | Pembatalan & Refund | `pesanan` | Aktor: `pesanan.refund_dicatat_oleh` → `pengguna` (**C05**); Waktu: `refund_dicatat_pada` | `pesanan.id_pengguna` → `pengguna`; `pesanan.refund_dicatat_oleh` → `pengguna` (`SET NULL`) | `pesanan` → `item_pesanan` → `batch_produk` → `batch` & `produk` | **Dicatat langsung pada tabel `pesanan`:** `alasan_batal`, `status_refund`, `nominal_refund`, `referensi_refund`, `refund_dicatat_pada`, dan `refund_dicatat_oleh`. |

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

> **Catatan arsitektur & interpretasi penilaian (FK & 403/404):**
> 1. **FK tidak langsung untuk multi-item:** `pembayaran`, T4, dan T5 tidak memiliki FK langsung ke `batch` atau `produk` karena satu pesanan dapat berisi item lintas batch/produk (relasi M:N melalui `item_pesanan` → `batch_produk`).
> 2. **Kode respons `404` vs `403`:** Akses `/admin/*` oleh non-admin mengembalikan **`403`** melalui middleware `IsAdmin`, sedangkan akses `Customer` terhadap pesanan/keranjang milik pelanggan lain mengembalikan **`404`** (`abort_unless`) agar tidak membocorkan keberadaan ID pesanan milik pengguna lain. Jika rubrik dosen mewajibkan `403` atau FK langsung per proses, lampirkan konfirmasi dosen melalui ketua tim.

---

## 4. Status Integrasi Role/Aktor & Gap Terbuka

| No | Item / Gap | Kondisi Aktual | Status & Pemilik |
| --- | --- | --- | --- |
| 1 | Normalisasi role pengguna | Tabel `roles` (`ADMIN`, `CUSTOMER`) telah dibuat dan dihubungkan via `pengguna.role_id` (`ON DELETE RESTRICT`). | **Selesai** — `A03` / `A07` (Anggota 1) |
| 2 | Aktor pengunggah bukti (T2) | `pembayaran.diunggah_oleh` memiliki FK valid ke `pengguna.id_pengguna` (`ON DELETE SET NULL`). | **Selesai** — `A10` (Anggota 1) |
| 3 | Aktor pemeriksa pembayaran (T3) | `pembayaran.diverifikasi_oleh` memiliki FK valid ke `pengguna.id_pengguna` (`ON DELETE SET NULL`). | **Selesai** — `B05` (Anggota 2) |
| 4 | Aktor & waktu realisasi serah terima (T4) | `pesanan.diserahkan_oleh` (`ON DELETE SET NULL`) dan `pesanan.diserahkan_pada` (serta `dibatalkan_oleh`/`dibatalkan_pada`) memisahkan jadwal dari realisasi `SELESAI`. | **Selesai** — `B08` (Anggota 2) |
| 5 | Aktor pencatat refund (T5) | `pesanan.refund_dicatat_oleh` memiliki FK valid ke `pengguna.id_pengguna` (`ON DELETE SET NULL`) dengan remediasi data historis. | **Selesai** — `C05` (Anggota 3) |
