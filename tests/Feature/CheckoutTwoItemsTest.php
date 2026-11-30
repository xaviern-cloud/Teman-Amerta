<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\BatchProduk;
use App\Models\Kategori;
use App\Models\Keranjang;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTwoItemsTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_two_items_creates_one_header_two_details_updates_stock_and_empties_cart(): void
    {
        $customer = Pengguna::factory()->customer()->create();
        $kategori = Kategori::create(['nama' => 'Atribut Amerta']);

        $produkA = Produk::create([
            'nama' => 'Pin Amerta',
            'deskripsi' => 'Pin resmi',
            'status' => 'AKTIF',
            'harga_dasar' => 15000,
            'ketersediaan_dasar' => 10,
            'id_kategori' => $kategori->id_kategori,
        ]);

        $produkB = Produk::create([
            'nama' => 'Lanyard Amerta',
            'deskripsi' => 'Lanyard resmi',
            'status' => 'AKTIF',
            'harga_dasar' => 20000,
            'ketersediaan_dasar' => 8,
            'id_kategori' => $kategori->id_kategori,
        ]);

        $batch = Batch::create([
            'nama' => 'Batch Uji T1',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(14),
            'status' => 'ACTIVE',
        ]);

        $bpA = BatchProduk::create([
            'id_batch' => $batch->id_batch,
            'id_produk' => $produkA->id_produk,
            'kuota' => 10,
            'ketersediaan' => true,
        ]);

        $bpB = BatchProduk::create([
            'id_batch' => $batch->id_batch,
            'id_produk' => $produkB->id_produk,
            'kuota' => 8,
            'ketersediaan' => true,
        ]);

        // Tambah 2 x Rp15.000 dan 1 x Rp20.000 ke keranjang
        $this->actingAs($customer)
            ->post(route('cart.items.store'), [
                'id_batch_produk' => $bpA->id_batch_produk,
                'jumlah' => 2,
            ])
            ->assertRedirect();

        $this->actingAs($customer)
            ->post(route('cart.items.store'), [
                'id_batch_produk' => $bpB->id_batch_produk,
                'jumlah' => 1,
            ])
            ->assertRedirect();

        // Checkout
        $response = $this->actingAs($customer)->post(route('checkout.store'));
        $order = Pesanan::with(['itemPesanan.batchProduk.batch', 'itemPesanan.batchProduk.produk'])->firstOrFail();

        $response->assertRedirect(route('orders.mine.show', $order));

        // 1 header, 1 pemilik, waktu tercatat, total Rp50.000
        $this->assertSame(1, Pesanan::count());
        $this->assertSame($customer->id_pengguna, $order->id_pengguna);
        $this->assertSame(Pesanan::WAITING, $order->status);
        $this->assertNotNull($order->tanggal_pesanan);
        $this->assertNotNull($order->batas_pembayaran);
        $this->assertEquals(50000.00, (float) $order->total_pembayaran);

        // 2 detail, total 3 unit, subtotal cocok dengan header, relasi ke master lewat batch_produk
        $this->assertCount(2, $order->itemPesanan);
        $this->assertSame(3, (int) $order->itemPesanan->sum('jumlah'));
        $this->assertEquals((float) $order->total_pembayaran, (float) $order->itemPesanan->sum('subtotal'));

        $detailA = $order->itemPesanan->firstWhere('id_batch_produk', $bpA->id_batch_produk);
        $detailB = $order->itemPesanan->firstWhere('id_batch_produk', $bpB->id_batch_produk);

        $this->assertNotNull($detailA);
        $this->assertSame(2, (int) $detailA->jumlah);
        $this->assertEquals(15000.00, (float) $detailA->harga_satuan);
        $this->assertEquals(30000.00, (float) $detailA->subtotal);
        $this->assertSame($produkA->id_produk, $detailA->batchProduk->produk->id_produk);
        $this->assertSame($batch->id_batch, $detailA->batchProduk->batch->id_batch);

        $this->assertNotNull($detailB);
        $this->assertSame(1, (int) $detailB->jumlah);
        $this->assertEquals(20000.00, (float) $detailB->harga_satuan);
        $this->assertEquals(20000.00, (float) $detailB->subtotal);
        $this->assertSame($produkB->id_produk, $detailB->batchProduk->produk->id_produk);
        $this->assertSame($batch->id_batch, $detailB->batchProduk->batch->id_batch);

        // Stok fisik berkurang: A 10 -> 8, B 8 -> 7
        $this->assertSame(8, (int) $produkA->fresh()->ketersediaan_dasar);
        $this->assertSame(7, (int) $produkB->fresh()->ketersediaan_dasar);

        // Sisa kuota berkurang: A 10 -> 8, B 8 -> 7
        $katalogBpA = BatchProduk::untukKatalog()->findOrFail($bpA->id_batch_produk);
        $katalogBpB = BatchProduk::untukKatalog()->findOrFail($bpB->id_batch_produk);
        $this->assertSame(8, $katalogBpA->sisaKuota());
        $this->assertSame(7, $katalogBpB->sisaKuota());

        // Keranjang kosong setelah checkout
        $cart = Keranjang::where('id_pengguna', $customer->id_pengguna)->firstOrFail();
        $this->assertSame(0, $cart->itemKeranjang()->count());
    }
}
