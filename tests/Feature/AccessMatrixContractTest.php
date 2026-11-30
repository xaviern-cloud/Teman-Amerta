<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\BatchProduk;
use App\Models\ItemPesanan;
use App\Models\Kategori;
use App\Models\KolomKustom;
use App\Models\NilaiKustomPesanan;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\TemplateKustom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccessMatrixContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_http_access_matrix_for_guest_owner_second_customer_and_admin(): void
    {
        Storage::fake('local');

        $admin = Pengguna::factory()->admin()->create();
        $owner = Pengguna::factory()->customer()->create();
        $otherCustomer = Pengguna::factory()->customer()->create();

        $kategori = Kategori::create(['nama' => 'Kategori Uji']);
        $produk = Produk::create([
            'nama' => 'Produk Uji Akses',
            'deskripsi' => 'Deskripsi',
            'status' => 'AKTIF',
            'harga_dasar' => 15000,
            'ketersediaan_dasar' => 10,
            'id_kategori' => $kategori->id_kategori,
        ]);
        $batch = Batch::create([
            'nama' => 'Batch Uji Akses',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(7),
            'status' => 'ACTIVE',
        ]);
        $batchProduk = BatchProduk::create([
            'id_batch' => $batch->id_batch,
            'id_produk' => $produk->id_produk,
            'kuota' => 10,
            'ketersediaan' => true,
        ]);

        $order = Pesanan::create([
            'kode_pesanan' => 'TA-AKSES001',
            'status' => Pesanan::WAITING,
            'total_pembayaran' => 15000,
            'tanggal_pesanan' => now(),
            'batas_pembayaran' => now()->addHour(),
            'tujuan_pembayaran' => [
                'demo' => true,
                'bank' => 'BCA',
                'account' => '1234567890',
                'recipient' => 'TemanAmerta',
            ],
            'id_pengguna' => $owner->id_pengguna,
        ]);

        $item = ItemPesanan::create([
            'id_pesanan' => $order->id_pesanan,
            'id_batch_produk' => $batchProduk->id_batch_produk,
            'nama_produk_transaksi' => $produk->nama,
            'harga_satuan' => 15000,
            'jumlah' => 1,
            'subtotal' => 15000,
        ]);

        $proofPath = UploadedFile::fake()->image('bukti.jpg')->store('payment-proofs', 'local');
        $pembayaran = Pembayaran::create([
            'bukti_pembayaran' => $proofPath,
            'status' => 'MENUNGGU VERIFIKASI',
            'jenis_pembayaran' => 'LUNAS',
            'nominal_pembayaran' => 15000,
            'id_pesanan' => $order->id_pesanan,
            'diunggah_pada' => now(),
        ]);

        $template = TemplateKustom::create([
            'id_produk' => $produk->id_produk,
            'nama_template' => 'Template Uji',
            'jenis_template' => 'CUSTOM',
            'tahun' => 2026,
            'status' => 'AKTIF',
        ]);
        $kolom = KolomKustom::create([
            'id_template_kustom' => $template->id_template_kustom,
            'nama_kolom' => 'Berkas',
            'tipe_masukan' => 'FILE',
            'wajib' => false,
            'urutan_tampil' => 1,
        ]);
        $docPath = UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf')->store('custom-docs', 'local');
        $nilai = NilaiKustomPesanan::create([
            'id_item_pesanan' => $item->id_item_pesanan,
            'id_kolom_kustom' => $kolom->id_kolom_kustom,
            'nomor_unit' => 1,
            'nama_kolom_transaksi' => 'Berkas',
            'tipe_masukan_transaksi' => 'FILE',
            'nilai_teks' => null,
            'referensi_berkas' => $docPath,
        ]);

        // 1. Publik / lacak berkode: dapat diakses semua peran
        $this->get(route('home'))->assertOk();
        $this->get(route('pages.catalog.index'))->assertOk();
        $this->post(route('orders.track'), ['kode_pesanan' => $order->kode_pesanan])->assertOk();

        // 2. Guest ke rute pemilik & admin -> redirect login (302)
        $this->get(route('orders.mine'))->assertRedirect(route('login'));
        $this->get(route('orders.mine.show', $order))->assertRedirect(route('login'));
        $this->post(route('orders.payment.resubmit', $order))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.pembayaran.bukti', $pembayaran))->assertRedirect(route('login'));
        $this->get(route('admin.pesanan.dokumen-kustom', $nilai))->assertRedirect(route('login'));
        $this->get(route('admin.pesanan.export'))->assertRedirect(route('login'));

        // 3. Pemilik (Customer 1): boleh akses pesanan sendiri, ditolak 403 di area admin & dokumen admin
        $this->actingAs($owner);
        $this->get(route('orders.mine'))->assertOk();
        $this->get(route('orders.mine.show', $order))->assertOk();
        $this->get(route('checkout.success', $order))->assertRedirect(route('orders.mine.show', $order));
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->post(route('admin.produk.store'), [])->assertForbidden();
        $this->post(route('admin.kategori.store'), [])->assertForbidden();
        $this->post(route('admin.batch.store'), [])->assertForbidden();
        $this->patch(route('admin.pembayaran.approve', $pembayaran))->assertForbidden();
        $this->patch(route('admin.pesanan.status', $order))->assertForbidden();
        $this->patch(route('admin.pesanan.refund', $order))->assertForbidden();
        $this->get(route('admin.pesanan.export'))->assertForbidden();
        $this->get(route('admin.pembayaran.bukti', $pembayaran))->assertForbidden();
        $this->get(route('admin.pesanan.dokumen-kustom', $nilai))->assertForbidden();

        // 4. Pelanggan kedua (lintas pemilik): 404 pada detail/sukses/unggah milik Customer 1, 403 di admin
        $this->actingAs($otherCustomer);
        $this->get(route('orders.mine.show', $order))->assertNotFound();
        $this->get(route('checkout.success', $order))->assertNotFound();
        $this->post(route('orders.payment.resubmit', $order), [
            'payment_proof' => UploadedFile::fake()->image('palsu.jpg'),
        ])->assertNotFound();
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('admin.pembayaran.bukti', $pembayaran))->assertForbidden();

        // 5. Admin: dapat mengakses dashboard, master, laporan/ekspor, dan unduhan dokumen privat
        $this->actingAs($admin);
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.produk.index'))->assertOk();
        $this->get(route('admin.kategori.index'))->assertOk();
        $this->get(route('admin.batch.index'))->assertOk();
        $this->get(route('admin.pembayaran.index'))->assertOk();
        $this->get(route('admin.pesanan.index'))->assertOk();
        $this->get(route('admin.pesanan.export'))->assertOk();
        $this->get(route('admin.pembayaran.bukti', $pembayaran))->assertOk();
        $this->get(route('admin.pesanan.dokumen-kustom', $nilai))->assertOk();
    }
}
