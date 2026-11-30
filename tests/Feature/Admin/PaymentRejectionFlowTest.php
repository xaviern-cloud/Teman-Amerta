<?php

namespace Tests\Feature\Admin;

use App\Models\Batch;
use App\Models\BatchProduk;
use App\Models\ItemKeranjang;
use App\Models\ItemPesanan;
use App\Models\Kategori;
use App\Models\Keranjang;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * B07 – Penolakan pembayaran & pengajuan bukti baru
 *
 * Target verifikasi:
 * 1. Reject wajib alasan min 5 karakter (terlalu pendek ditolak)
 * 2. Reject menyimpan admin + waktu
 * 3. Stok kembali tepat satu kali setelah reject
 * 4. Reject kedua kali → 422
 * 5. Bukti baru (resubmit) → ID berbeda, bukti lama tetap DITOLAK
 * 6. Admin hanya bisa memutuskan bukti terbaru yang pending
 * 7. Approve bukti lama (bukan terbaru) → 422
 */
class PaymentRejectionFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function buatAdmin(string $suffix = 'b07'): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Admin '.$suffix,
            'email' => "admin_{$suffix}@test.local",
            'password' => bcrypt('password'),
            'peran' => 'ADMIN',
            'no_hp' => '0810000'.str_pad(substr($suffix, 0, 4), 4, '0'),
        ]);
    }

    private function buatPelanggan(string $suffix = 'b07'): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Pelanggan '.$suffix,
            'email' => "pelanggan_{$suffix}@test.local",
            'password' => bcrypt('password'),
            'peran' => 'CUSTOMER',
            'no_hp' => '0819999'.str_pad(substr($suffix, 0, 4), 4, '0'),
        ]);
    }

    /**
     * Buat kategori, produk dengan ketersediaan_dasar, batch, batch_produk,
     * pesanan, item_pesanan dan pembayaran MENUNGGU VERIFIKASI.
     * Simulasi post-checkout: stok sudah berkurang.
     */
    private function buatSkenarioLengkap(Pengguna $pelanggan, int $stokAwal = 10, int $jumlahBeli = 2): array
    {
        $kategori = Kategori::create(['nama' => 'Kat B07 '.uniqid()]);
        $produk = Produk::create([
            'nama' => 'Produk B07 '.uniqid(),
            'deskripsi' => 'Produk uji stok',
            'harga_dasar' => 50000,
            'ketersediaan_dasar' => $stokAwal - $jumlahBeli,  // sudah dikurangi saat checkout
            'status' => 'AKTIF',
            'id_kategori' => $kategori->id_kategori,
        ]);
        $batch = Batch::create([
            'nama' => 'Batch B07',
            'status' => 'ACTIVE',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addMonth(),
        ]);
        $batchProduk = BatchProduk::create([
            'id_produk' => $produk->id_produk,
            'id_batch' => $batch->id_batch,
            'ketersediaan' => true,
            'kuota' => 100,
        ]);

        $pesanan = Pesanan::create([
            'kode_pesanan' => 'TST-B07-'.uniqid(),
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 50000 * $jumlahBeli,
            'status' => 'MENUNGGU VERIFIKASI',
            'id_pengguna' => $pelanggan->id_pengguna,
            'batas_pembayaran' => now()->addDay(),
            'tujuan_pembayaran' => json_encode(['bank' => 'BCA', 'nomor' => '1234567890']),
        ]);

        ItemPesanan::create([
            'nama_produk_transaksi' => $produk->nama,
            'harga_satuan' => 50000,
            'jumlah' => $jumlahBeli,
            'subtotal' => 50000 * $jumlahBeli,
            'id_pesanan' => $pesanan->id_pesanan,
            'id_batch_produk' => $batchProduk->id_batch_produk,
        ]);

        $pembayaran = Pembayaran::create([
            'bukti_pembayaran' => 'bukti/b07-awal.jpg',
            'status' => 'MENUNGGU VERIFIKASI',
            'jenis_pembayaran' => 'TRANSFER',
            'nominal_pembayaran' => 50000 * $jumlahBeli,
            'id_pesanan' => $pesanan->id_pesanan,
            'diunggah_pada' => now(),
        ]);

        return [$pesanan, $pembayaran, $produk, $kategori, $batch, $batchProduk];
    }

    // ── 1. Reject wajib alasan minimal 5 karakter ────────────────────────────

    public function test_reject_alasan_terlalu_pendek_gagal(): void
    {
        $admin = $this->buatAdmin('pendek');
        $pelanggan = $this->buatPelanggan('pendek');
        [$pesanan, $pembayaran] = $this->buatSkenarioLengkap($pelanggan);

        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.reject', $pembayaran), [
                'catatan_verifikasi' => 'No',  // < 5 karakter
            ])
            ->assertSessionHasErrors('catatan_verifikasi');

        $pembayaran->refresh();
        $this->assertSame('MENUNGGU VERIFIKASI', $pembayaran->status);
    }

    public function test_reject_alasan_kosong_gagal(): void
    {
        $admin = $this->buatAdmin('kosong');
        $pelanggan = $this->buatPelanggan('kosong');
        [$pesanan, $pembayaran] = $this->buatSkenarioLengkap($pelanggan);

        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.reject', $pembayaran), [
                'catatan_verifikasi' => '',
            ])
            ->assertSessionHasErrors('catatan_verifikasi');

        $pembayaran->refresh();
        $this->assertSame('MENUNGGU VERIFIKASI', $pembayaran->status);
    }

    // ── 2. Reject sukses menyimpan admin + waktu ─────────────────────────────

    public function test_reject_menyimpan_admin_dan_waktu(): void
    {
        $admin = $this->buatAdmin('simpan');
        $pelanggan = $this->buatPelanggan('simpan');
        [$pesanan, $pembayaran] = $this->buatSkenarioLengkap($pelanggan);

        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.reject', $pembayaran), [
                'catatan_verifikasi' => 'Nominal tidak sesuai, harap unggah ulang.',
            ])
            ->assertRedirect();

        $pembayaran->refresh();
        $this->assertSame('DITOLAK', $pembayaran->status);
        $this->assertSame($admin->id_pengguna, (int) $pembayaran->diverifikasi_oleh);
        $this->assertNotNull($pembayaran->diverifikasi_pada);
        $this->assertSame('Nominal tidak sesuai, harap unggah ulang.', $pembayaran->catatan_verifikasi);

        // Pesanan berubah ke PEMBAYARAN DITOLAK
        $pesanan->refresh();
        $this->assertSame('PEMBAYARAN DITOLAK', $pesanan->status);
    }

    // ── 3. Stok kembali tepat satu kali setelah reject ───────────────────────

    public function test_stok_kembali_satu_kali_setelah_reject(): void
    {
        $admin = $this->buatAdmin('stok');
        $pelanggan = $this->buatPelanggan('stok');
        $stokAwal = 10;
        $jumlahBeli = 3;
        [$pesanan, $pembayaran, $produk] = $this->buatSkenarioLengkap($pelanggan, $stokAwal, $jumlahBeli);

        // Stok post-checkout
        $stokSetelahCheckout = $produk->fresh()->ketersediaan_dasar;
        $this->assertSame($stokAwal - $jumlahBeli, (int) $stokSetelahCheckout);

        // Reject → stok harus kembali
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.reject', $pembayaran), [
                'catatan_verifikasi' => 'Bukti tidak terbaca, foto ulang.',
            ]);

        $stokSetelahReject = $produk->fresh()->ketersediaan_dasar;
        $this->assertSame($stokAwal, (int) $stokSetelahReject);  // kembali ke awal
    }

    // ── 4. Reject kedua kali → 422, stok tidak bertambah lagi ────────────────

    public function test_reject_kedua_kali_abort_422_stok_tidak_bertambah(): void
    {
        $admin = $this->buatAdmin('rejdua');
        $pelanggan = $this->buatPelanggan('rejdua');
        $stokAwal = 10;
        $jumlahBeli = 2;
        [$pesanan, $pembayaran, $produk] = $this->buatSkenarioLengkap($pelanggan, $stokAwal, $jumlahBeli);

        // Reject pertama
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.reject', $pembayaran), [
                'catatan_verifikasi' => 'Bukti pertama tidak sesuai.',
            ]);

        $stokSetelahReject1 = (int) $produk->fresh()->ketersediaan_dasar;
        $this->assertSame($stokAwal, $stokSetelahReject1);

        // Reject kedua → 422
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.reject', $pembayaran), [
                'catatan_verifikasi' => 'Coba reject kedua kali.',
            ])
            ->assertStatus(422);

        // Stok tidak bertambah lagi
        $stokSetelahReject2 = (int) $produk->fresh()->ketersediaan_dasar;
        $this->assertSame($stokAwal, $stokSetelahReject2);
    }

    // ── 5. Bukti baru punya ID berbeda, bukti lama tetap DITOLAK ─────────────

    public function test_bukti_baru_id_berbeda_lama_tetap_ditolak(): void
    {
        $admin = $this->buatAdmin('bukti');
        $pelanggan = $this->buatPelanggan('bukti');
        [$pesanan, $pembayaranLama] = $this->buatSkenarioLengkap($pelanggan);

        // Reject bukti pertama
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.reject', $pembayaranLama), [
                'catatan_verifikasi' => 'Nominal salah, unggah ulang.',
            ]);

        // Simulasi resubmit: pelanggan kirim bukti baru
        $pesanan->refresh();
        $pesanan->update(['status' => 'MENUNGGU VERIFIKASI']);
        $pembayaranBaru = Pembayaran::create([
            'bukti_pembayaran' => 'bukti/b07-baru.jpg',
            'status' => 'MENUNGGU VERIFIKASI',
            'jenis_pembayaran' => 'LUNAS',
            'nominal_pembayaran' => 100000,
            'id_pesanan' => $pesanan->id_pesanan,
            'diunggah_pada' => now(),
        ]);

        // Verifikasi: ID berbeda
        $this->assertNotSame($pembayaranLama->id_pembayaran, $pembayaranBaru->id_pembayaran);

        // Verifikasi: bukti lama tetap DITOLAK
        $pembayaranLama->refresh();
        $this->assertSame('DITOLAK', $pembayaranLama->status);

        // Verifikasi: bukti baru MENUNGGU VERIFIKASI
        $pembayaranBaru->refresh();
        $this->assertSame('MENUNGGU VERIFIKASI', $pembayaranBaru->status);

        // Verifikasi: total pembayaran di pesanan = 2 record
        $totalRecords = Pembayaran::where('id_pesanan', $pesanan->id_pesanan)->count();
        $this->assertSame(2, $totalRecords);
    }

    // ── 6. Admin hanya bisa memutuskan bukti terbaru yang pending ─────────────

    public function test_approve_bukti_lama_bukan_terbaru_abort_422(): void
    {
        $admin = $this->buatAdmin('lama');
        $pelanggan = $this->buatPelanggan('lama');
        [$pesanan, $pembayaranLama] = $this->buatSkenarioLengkap($pelanggan);

        // Reject bukti pertama
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.reject', $pembayaranLama), [
                'catatan_verifikasi' => 'Foto buram, harap unggah kembali.',
            ]);

        // Simulasi resubmit
        $pesanan->refresh();
        $pesanan->update(['status' => 'MENUNGGU VERIFIKASI']);
        $pembayaranBaru = Pembayaran::create([
            'bukti_pembayaran' => 'bukti/b07-baru2.jpg',
            'status' => 'MENUNGGU VERIFIKASI',
            'jenis_pembayaran' => 'LUNAS',
            'nominal_pembayaran' => 100000,
            'id_pesanan' => $pesanan->id_pesanan,
            'diunggah_pada' => now(),
        ]);

        // Coba approve bukti lama (sudah DITOLAK) → 422
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.approve', $pembayaranLama), [
                'catatan_verifikasi' => 'Coba approve bukti lama.',
            ])
            ->assertStatus(422);

        // Bukti lama tetap DITOLAK
        $pembayaranLama->refresh();
        $this->assertSame('DITOLAK', $pembayaranLama->status);

        // Bukti baru tetap MENUNGGU VERIFIKASI
        $pembayaranBaru->refresh();
        $this->assertSame('MENUNGGU VERIFIKASI', $pembayaranBaru->status);
    }

    // ── 7. Approve bukti terbaru setelah reject bukti lama → berhasil ────────

    public function test_approve_bukti_terbaru_setelah_reject_berhasil(): void
    {
        $admin = $this->buatAdmin('flow');
        $pelanggan = $this->buatPelanggan('flow');
        [$pesanan, $pembayaranLama] = $this->buatSkenarioLengkap($pelanggan);

        // Reject bukti pertama
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.reject', $pembayaranLama), [
                'catatan_verifikasi' => 'Nominal tidak cocok.',
            ]);

        // Simulasi resubmit: status pesanan kembali ke MENUNGGU VERIFIKASI
        $pesanan->refresh();
        $pesanan->update(['status' => 'MENUNGGU VERIFIKASI']);
        $pembayaranBaru = Pembayaran::create([
            'bukti_pembayaran' => 'bukti/b07-flow.jpg',
            'status' => 'MENUNGGU VERIFIKASI',
            'jenis_pembayaran' => 'LUNAS',
            'nominal_pembayaran' => $pesanan->total_pembayaran,
            'id_pesanan' => $pesanan->id_pesanan,
            'diunggah_pada' => now(),
        ]);

        // Pastikan data konsisten sebelum approve
        $pesanan->refresh();
        $this->assertSame('MENUNGGU VERIFIKASI', $pesanan->status);
        $this->assertSame('MENUNGGU VERIFIKASI', $pembayaranBaru->fresh()->status);

        // Approve bukti terbaru → sukses
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.approve', $pembayaranBaru), [
                'catatan_verifikasi' => 'Bukti kedua sesuai.',
            ])
            ->assertRedirect();

        $pembayaranBaru->refresh();
        $pesanan->refresh();
        $this->assertSame('TERVERIFIKASI', $pembayaranBaru->status);
        $this->assertSame('DIPROSES', $pesanan->status);
        $this->assertSame($admin->id_pengguna, (int) $pembayaranBaru->diverifikasi_oleh);

        // Bukti lama tetap DITOLAK
        $pembayaranLama->refresh();
        $this->assertSame('DITOLAK', $pembayaranLama->status);
    }

    // ── 8. Stok dilacak: checkout → reject → kembali ─────────────────────────

    public function test_stok_dilacak_checkout_reject_kembali(): void
    {
        $admin = $this->buatAdmin('lacak');
        $pelanggan = $this->buatPelanggan('lacak');
        $stokAwal = 20;
        $jumlahBeli = 5;

        [$pesanan, $pembayaran, $produk] = $this->buatSkenarioLengkap($pelanggan, $stokAwal, $jumlahBeli);

        // Catat stok setelah checkout
        $stokCheckout = (int) $produk->fresh()->ketersediaan_dasar;
        $this->assertSame($stokAwal - $jumlahBeli, $stokCheckout, 'Stok setelah checkout');

        // Reject → stok kembali
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.reject', $pembayaran), [
                'catatan_verifikasi' => 'Transfer ke rekening yang salah.',
            ]);

        $stokReject = (int) $produk->fresh()->ketersediaan_dasar;
        $this->assertSame($stokAwal, $stokReject, 'Stok setelah penolakan');
    }

    // ── 9. Alur aktual end-to-end: checkout → unggah → tolak → resubmit → antrean baru ──

    public function test_alur_aktual_checkout_reject_resubmit_memisahkan_riwayat_dan_mengembalikan_stok(): void
    {
        Storage::fake('local');

        $admin = $this->buatAdmin('e2e');
        $pelanggan = $this->buatPelanggan('e2e');
        $stokAwal = 15;
        $jumlahBeli = 3;

        $kategori = Kategori::create(['nama' => 'Kat E2E '.uniqid()]);
        $produk = Produk::create([
            'nama' => 'Produk E2E '.uniqid(),
            'deskripsi' => 'Produk uji alur aktual',
            'harga_dasar' => 50000,
            'ketersediaan_dasar' => $stokAwal,
            'status' => 'AKTIF',
            'id_kategori' => $kategori->id_kategori,
        ]);
        $batch = Batch::create([
            'nama' => 'Batch E2E',
            'status' => 'ACTIVE',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addMonth(),
        ]);
        $batchProduk = BatchProduk::create([
            'id_produk' => $produk->id_produk,
            'id_batch' => $batch->id_batch,
            'ketersediaan' => true,
            'kuota' => 50,
        ]);

        $keranjang = Keranjang::create(['id_pengguna' => $pelanggan->id_pengguna]);
        ItemKeranjang::create([
            'jumlah' => $jumlahBeli,
            'id_keranjang' => $keranjang->id_keranjang,
            'id_batch_produk' => $batchProduk->id_batch_produk,
        ]);

        // 1. Stok sebelum checkout
        $this->assertSame($stokAwal, (int) $produk->fresh()->ketersediaan_dasar);

        // 2. Checkout aktual
        $this->actingAs($pelanggan)
            ->post(route('checkout.store'))
            ->assertRedirect();

        $pesanan = Pesanan::where('id_pengguna', $pelanggan->id_pengguna)->latest('id_pesanan')->firstOrFail();
        $this->assertSame($stokAwal - $jumlahBeli, (int) $produk->fresh()->ketersediaan_dasar);

        // 3. Unggah bukti pertama
        $this->actingAs($pelanggan)
            ->post(route('orders.payment.resubmit', $pesanan), [
                'payment_proof' => UploadedFile::fake()->image('bukti-pertama.jpg'),
            ])
            ->assertRedirect();

        $buktiLama = Pembayaran::where('id_pesanan', $pesanan->id_pesanan)->latest('id_pembayaran')->firstOrFail();
        $this->assertSame('MENUNGGU VERIFIKASI', $buktiLama->status);

        // 4. Tolak bukti pertama oleh admin
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.reject', $buktiLama), [
                'catatan_verifikasi' => 'Nominal transfer kurang jelas, silakan unggah ulang.',
            ])
            ->assertRedirect();

        $buktiLama->refresh();
        $pesanan->refresh();
        $this->assertSame('DITOLAK', $buktiLama->status);
        $this->assertSame('PEMBAYARAN DITOLAK', $pesanan->status);
        $this->assertSame($admin->id_pengguna, (int) $buktiLama->diverifikasi_oleh);
        $this->assertNotNull($buktiLama->diverifikasi_pada);
        $this->assertSame($stokAwal, (int) $produk->fresh()->ketersediaan_dasar);

        // 5. Pelanggan ajukan bukti pengganti melalui rute resubmit aktual
        $this->actingAs($pelanggan)
            ->post(route('orders.payment.resubmit', $pesanan), [
                'payment_proof' => UploadedFile::fake()->image('bukti-pengganti.jpg'),
            ])
            ->assertRedirect();

        $buktiBaru = Pembayaran::where('id_pesanan', $pesanan->id_pesanan)->latest('id_pembayaran')->firstOrFail();
        $this->assertNotSame($buktiLama->id_pembayaran, $buktiBaru->id_pembayaran);
        $this->assertSame('DITOLAK', $buktiLama->fresh()->status);
        $this->assertSame('MENUNGGU VERIFIKASI', $buktiBaru->status);
        $this->assertSame('MENUNGGU VERIFIKASI', $pesanan->fresh()->status);
        $this->assertSame($stokAwal - $jumlahBeli, (int) $produk->fresh()->ketersediaan_dasar);

        // Bukti baru masuk antrean pemeriksaan admin
        $this->actingAs($admin)
            ->get(route('admin.pembayaran.index'))
            ->assertOk()
            ->assertSee($pesanan->kode_pesanan);

        // Percobaan memproses bukti lama ditolak (422)
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.approve', $buktiLama), [
                'catatan_verifikasi' => 'Mencoba setujui bukti lama.',
            ])
            ->assertStatus(422);

        // Admin hanya bisa memutuskan bukti terbaru
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.approve', $buktiBaru), [
                'catatan_verifikasi' => 'Bukti pengganti valid.',
            ])
            ->assertRedirect();

        $this->assertSame('TERVERIFIKASI', $buktiBaru->fresh()->status);
        $this->assertSame('DITOLAK', $buktiLama->fresh()->status);
        $this->assertSame('DIPROSES', $pesanan->fresh()->status);
    }
}
