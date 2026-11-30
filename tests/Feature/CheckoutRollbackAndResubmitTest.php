<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\BatchProduk;
use App\Models\ItemKeranjang;
use App\Models\ItemPesanan;
use App\Models\Kategori;
use App\Models\Keranjang;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutRollbackAndResubmitTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_rolls_back_first_item_stock_when_second_item_is_out_of_stock(): void
    {
        $customer = Pengguna::factory()->customer()->create();
        $kategori = Kategori::create(['nama' => 'Atribut']);

        $produkValid = Produk::create([
            'nama' => 'Produk Pertama Valid',
            'deskripsi' => 'Stok cukup',
            'status' => 'AKTIF',
            'harga_dasar' => 15000,
            'ketersediaan_dasar' => 10,
            'id_kategori' => $kategori->id_kategori,
        ]);

        $produkHabis = Produk::create([
            'nama' => 'Produk Kedua Habis',
            'deskripsi' => 'Stok akan habis',
            'status' => 'AKTIF',
            'harga_dasar' => 20000,
            'ketersediaan_dasar' => 5,
            'id_kategori' => $kategori->id_kategori,
        ]);

        $batch = Batch::create([
            'nama' => 'Batch Rollback',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(7),
            'status' => 'ACTIVE',
        ]);

        $bp1 = BatchProduk::create([
            'id_batch' => $batch->id_batch,
            'id_produk' => $produkValid->id_produk,
            'kuota' => 20,
            'ketersediaan' => true,
        ]);

        $bp2 = BatchProduk::create([
            'id_batch' => $batch->id_batch,
            'id_produk' => $produkHabis->id_produk,
            'kuota' => 20,
            'ketersediaan' => true,
        ]);

        $cart = Keranjang::create(['id_pengguna' => $customer->id_pengguna]);
        ItemKeranjang::create([
            'id_keranjang' => $cart->id_keranjang,
            'id_batch_produk' => $bp1->id_batch_produk,
            'jumlah' => 2,
        ]);
        ItemKeranjang::create([
            'id_keranjang' => $cart->id_keranjang,
            'id_batch_produk' => $bp2->id_batch_produk,
            'jumlah' => 3,
        ]);

        // Simulasikan stok produk kedua berkurang sebelum checkout dikirim
        $produkHabis->update(['ketersediaan_dasar' => 1]);

        $this->actingAs($customer)
            ->from(route('checkout.show'))
            ->post(route('checkout.store'))
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors('cart');

        // Rollback transaksi: stok item pertama tetap 10, item kedua tetap 1, pesanan 0, keranjang tetap 2 item
        $this->assertSame(10, (int) $produkValid->fresh()->ketersediaan_dasar);
        $this->assertSame(1, (int) $produkHabis->fresh()->ketersediaan_dasar);
        $this->assertSame(0, Pesanan::count());
        $this->assertSame(0, ItemPesanan::count());
        $this->assertSame(2, $cart->itemKeranjang()->count());
    }

    public function test_checkout_rolls_back_when_batch_quota_limit_is_exceeded(): void
    {
        $customer = Pengguna::factory()->customer()->create();
        $kategori = Kategori::create(['nama' => 'Merchandise']);

        $produk = Produk::create([
            'nama' => 'Jaket Kuota Terbatas',
            'deskripsi' => 'Kuota batch terbatas',
            'status' => 'AKTIF',
            'harga_dasar' => 100000,
            'ketersediaan_dasar' => 10,
            'id_kategori' => $kategori->id_kategori,
        ]);

        $batch = Batch::create([
            'nama' => 'Batch Kuota',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(7),
            'status' => 'ACTIVE',
        ]);

        $bp = BatchProduk::create([
            'id_batch' => $batch->id_batch,
            'id_produk' => $produk->id_produk,
            'kuota' => 2,
            'ketersediaan' => true,
        ]);

        $cart = Keranjang::create(['id_pengguna' => $customer->id_pengguna]);
        ItemKeranjang::create([
            'id_keranjang' => $cart->id_keranjang,
            'id_batch_produk' => $bp->id_batch_produk,
            'jumlah' => 3, // melebihi kuota 2 meskipun stok fisik 10
        ]);

        $this->actingAs($customer)
            ->from(route('checkout.show'))
            ->post(route('checkout.store'))
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors('cart');

        $this->assertSame(10, (int) $produk->fresh()->ketersediaan_dasar);
        $this->assertSame(0, Pesanan::count());
        $this->assertSame(1, $cart->itemKeranjang()->count());
    }

    public function test_resubmitting_checkout_after_success_does_not_create_duplicate_order(): void
    {
        $customer = Pengguna::factory()->customer()->create();
        $kategori = Kategori::create(['nama' => 'Perlengkapan']);

        $produk = Produk::create([
            'nama' => 'Buku Panduan',
            'deskripsi' => 'Panduan',
            'status' => 'AKTIF',
            'harga_dasar' => 25000,
            'ketersediaan_dasar' => 10,
            'id_kategori' => $kategori->id_kategori,
        ]);

        $batch = Batch::create([
            'nama' => 'Batch Resubmit',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(7),
            'status' => 'ACTIVE',
        ]);

        $bp = BatchProduk::create([
            'id_batch' => $batch->id_batch,
            'id_produk' => $produk->id_produk,
            'kuota' => 10,
            'ketersediaan' => true,
        ]);

        $this->actingAs($customer)->post(route('cart.items.store'), [
            'id_batch_produk' => $bp->id_batch_produk,
            'jumlah' => 2,
        ]);

        // Submit pertama berhasil
        $this->actingAs($customer)->post(route('checkout.store'))->assertRedirect();
        $this->assertSame(1, Pesanan::count());
        $this->assertSame(1, ItemPesanan::count());
        $this->assertSame(8, (int) $produk->fresh()->ketersediaan_dasar);

        // Submit ulang keranjang yang sama ditolak tanpa membuat pesanan kedua
        $this->actingAs($customer)
            ->from(route('checkout.show'))
            ->post(route('checkout.store'))
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors('cart');

        $this->assertSame(1, Pesanan::count());
        $this->assertSame(1, ItemPesanan::count());
        $this->assertSame(8, (int) $produk->fresh()->ketersediaan_dasar);
    }
}
