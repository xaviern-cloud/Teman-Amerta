<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\ItemPesanan;
use App\Models\Kategori;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BestSellerAndReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_and_catalog_show_best_sellers_and_track_views(): void
    {
        $customer = Pengguna::factory()->customer()->create();
        $category = Kategori::create(['nama' => 'Atribut']);

        $lessSold = Produk::create([
            'nama' => 'Produk A Biasa',
            'deskripsi' => 'Produk biasa',
            'status' => 'AKTIF',
            'harga_dasar' => 15000,
            'ketersediaan_dasar' => 50,
            'id_kategori' => $category->id_kategori,
        ]);
        $topSold = Produk::create([
            'nama' => 'Produk B Terlaris',
            'deskripsi' => 'Produk paling laku',
            'status' => 'AKTIF',
            'harga_dasar' => 25000,
            'ketersediaan_dasar' => 50,
            'id_kategori' => $category->id_kategori,
        ]);

        $batch = Batch::create([
            'nama' => 'Batch Uji',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(5),
            'status' => 'ACTIVE',
        ]);
        $bpA = $batch->batchProduk()->create(['id_produk' => $lessSold->id_produk, 'kuota' => 50, 'ketersediaan' => true]);
        $bpB = $batch->batchProduk()->create(['id_produk' => $topSold->id_produk, 'kuota' => 50, 'ketersediaan' => true]);

        $order = Pesanan::create([
            'kode_pesanan' => 'TA-BEST-01',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 115000,
            'status' => 'SELESAI',
            'id_pengguna' => $customer->id_pengguna,
        ]);
        Pembayaran::create([
            'id_pesanan' => $order->getKey(),
            'status' => 'TERVERIFIKASI',
            'nominal_pembayaran' => $order->total_pembayaran,
            'jenis_pembayaran' => 'LUNAS',
            'bukti_pembayaran' => 'test.png',
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $lessSold->nama,
            'jumlah' => 1,
            'harga_satuan' => 15000,
            'subtotal' => 15000,
            'id_pesanan' => $order->id_pesanan,
            'id_batch_produk' => $bpA->id_batch_produk,
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $topSold->nama,
            'jumlah' => 4,
            'harga_satuan' => 25000,
            'subtotal' => 100000,
            'id_pesanan' => $order->id_pesanan,
            'id_batch_produk' => $bpB->id_batch_produk,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Produk terlaris')
            ->assertSee('4 terjual');

        $this->get(route('pages.catalog.index', ['urut' => 'terlaris']))
            ->assertOk()
            ->assertSeeInOrder(['Produk B Terlaris', 'Produk A Biasa']);

        $this->get(route('pages.catalog.show', $topSold))->assertOk();
        $this->assertSame(1, (int) $topSold->fresh()->views_count);
    }

    public function test_only_owner_of_completed_order_can_submit_feedback_and_it_shows_on_product_page(): void
    {
        $owner = Pengguna::factory()->customer()->create(['nama' => 'Maba Pembeli']);
        $other = Pengguna::factory()->customer()->create();
        $category = Kategori::create(['nama' => 'Pakaian']);
        $product = Produk::create([
            'nama' => 'Kemeja Uji Feedback',
            'deskripsi' => 'Kemeja adem',
            'status' => 'AKTIF',
            'harga_dasar' => 64000,
            'ketersediaan_dasar' => 20,
            'id_kategori' => $category->id_kategori,
        ]);
        $batch = Batch::create([
            'nama' => 'Batch Feedback',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(5),
            'status' => 'ACTIVE',
        ]);
        $bp = $batch->batchProduk()->create(['id_produk' => $product->id_produk, 'kuota' => 20, 'ketersediaan' => true]);

        $activeOrder = Pesanan::create([
            'kode_pesanan' => 'TA-REV-WIP',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 64000,
            'status' => 'DIPROSES',
            'id_pengguna' => $owner->id_pengguna,
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $product->nama,
            'jumlah' => 1,
            'harga_satuan' => 64000,
            'subtotal' => 64000,
            'id_pesanan' => $activeOrder->id_pesanan,
            'id_batch_produk' => $bp->id_batch_produk,
        ]);

        // Pesanan belum SELESAI ditolak.
        $this->actingAs($owner)
            ->post(route('orders.reviews.store', $activeOrder), [
                'id_produk' => $product->id_produk,
                'rating' => 5,
                'komentar' => 'Belum selesai',
            ])
            ->assertSessionHasErrors(['ulasan']);

        $completedOrder = Pesanan::create([
            'kode_pesanan' => 'TA-REV-DONE',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 64000,
            'status' => 'SELESAI',
            'id_pengguna' => $owner->id_pengguna,
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $product->nama,
            'jumlah' => 1,
            'harga_satuan' => 64000,
            'subtotal' => 64000,
            'id_pesanan' => $completedOrder->id_pesanan,
            'id_batch_produk' => $bp->id_batch_produk,
        ]);

        Pembayaran::create([
            'id_pesanan' => $completedOrder->getKey(),
            'status' => 'TERVERIFIKASI',
            'nominal_pembayaran' => $completedOrder->total_pembayaran,
            'jenis_pembayaran' => 'LUNAS',
            'bukti_pembayaran' => 'test.png',
        ]);

        // Bukan pemilik -> 404.
        $this->actingAs($other)
            ->post(route('orders.reviews.store', $completedOrder), [
                'id_produk' => $product->id_produk,
                'rating' => 1,
            ])
            ->assertNotFound();

        // Pemilik pesanan selesai -> tersimpan & tampil di halaman produk.
        $this->actingAs($owner)
            ->post(route('orders.reviews.store', $completedOrder), [
                'id_produk' => $product->id_produk,
                'rating' => 5,
                'komentar' => 'Jahitan rapi dan ukuran pas!',
            ])
            ->assertRedirect(route('orders.mine.show', $completedOrder))
            ->assertSessionHas('success');

        $this->get(route('pages.catalog.show', $product))
            ->assertOk()
            ->assertSee('Pembelian terverifikasi')
            ->assertSee('Jahitan rapi dan ukuran pas!')
            ->assertSee('5,0');
    }

    public function test_catalog_photo_placeholder_and_seeded_svg_rendering(): void
    {
        $category = Kategori::create(['nama' => 'Atribut']);
        $noPhoto = Produk::create([
            'nama' => 'Produk Tanpa Foto',
            'deskripsi' => 'Tanpa foto',
            'status' => 'AKTIF',
            'harga_dasar' => 10000,
            'ketersediaan_dasar' => 10,
            'id_kategori' => $category->id_kategori,
        ]);

        $this->get(route('pages.catalog.show', $noPhoto))
            ->assertOk()
            ->assertSee('Foto belum tersedia');

        Storage::fake('public');
        Storage::disk('public')->put('products/test-item.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');
        $noPhoto->update(['gambar' => 'products/test-item.svg']);

        $this->get(route('pages.catalog.photo', $noPhoto))->assertOk();
    }
}
