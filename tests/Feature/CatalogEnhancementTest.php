<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\BatchProduk;
use App\Models\ItemPesanan;
use App\Models\Kategori;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Services\ProductAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogEnhancementTest extends TestCase
{
    use RefreshDatabase;

    private function listing(string $name, ?Batch $batch = null): BatchProduk
    {
        $category = Kategori::firstOrCreate(['nama' => 'Perlengkapan']);
        $product = Produk::create([
            'nama' => $name, 'status' => 'AKTIF', 'deskripsi' => $name,
            'harga_dasar' => 1000, 'ketersediaan_dasar' => 50, 'id_kategori' => $category->getKey(),
        ]);
        $batch ??= Batch::create([
            'nama' => 'Batch Demo', 'status' => 'ACTIVE',
            'tanggal_mulai' => now()->subDay(), 'tanggal_selesai' => now()->addDay(),
        ]);

        return $batch->batchProduk()->create(['id_produk' => $product->getKey(), 'kuota' => 100, 'ketersediaan' => true]);
    }

    private function order(BatchProduk $link, Pengguna $customer, string $status, int $quantity, int $payments = 1, ?string $refund = null, array $variants = []): Pesanan
    {
        $order = Pesanan::create([
            'id_pengguna' => $customer->getKey(), 'kode_pesanan' => fake()->unique()->uuid(),
            'tanggal_pesanan' => now(), 'status' => $status, 'total_pembayaran' => 1000 * $quantity, 'status_refund' => $refund,
        ]);
        foreach ($variants ?: [null] as $variant) {
            ItemPesanan::create([
                'id_pesanan' => $order->getKey(), 'id_batch_produk' => $link->getKey(), 'id_varian' => $variant,
                'nama_produk_transaksi' => $link->produk->nama, 'jumlah' => $quantity, 'harga_satuan' => 1000,
                'subtotal' => 1000 * $quantity,
            ]);
        }
        for ($i = 0; $i < $payments; $i++) {
            Pembayaran::create([
                'id_pesanan' => $order->getKey(), 'status' => 'TERVERIFIKASI',
                'nominal_pembayaran' => $order->total_pembayaran, 'jenis_pembayaran' => 'LUNAS',
                'bukti_pembayaran' => 'test.png',
            ]);
        }

        return $order;
    }

    public function test_best_sellers_use_completed_paid_lines_and_rank_the_parent_product(): void
    {
        $this->withoutVite();
        $first = $this->listing('Produk Dua Varian');
        $second = $this->listing('Produk Berikutnya', $first->batch);
        $customer = Pengguna::factory()->customer()->create();
        $variants = $first->produk->varian()->createMany([
            ['nama' => 'A', 'harga' => 1000, 'ketersediaan' => 12],
            ['nama' => 'B', 'harga' => 1200, 'ketersediaan' => 12],
        ])->modelKeys();

        $valid = $this->order($first, $customer, 'SELESAI', 3, 2, null, $variants);
        $this->order($second, $customer, 'SELESAI', 4);
        $this->order($second, $customer, 'SELESAI', 8, 0);
        $this->order($second, $customer, 'SELESAI', 8, 1, 'SUDAH DIKEMBALIKAN');
        foreach (['DIBATALKAN', 'KEDALUWARSA', 'MENUNGGU PEMBAYARAN'] as $status) {
            $this->order($second, $customer, $status, 8);
        }

        $this->get(route('home'))->assertOk()->assertViewHas('bestSellers', fn ($products) =>
            $products->pluck('id_produk')->all() === [$first->id_produk, $second->id_produk]
            && $products->pluck('unit_terjual')->map(fn ($quantity) => (int) $quantity)->all() === [6, 4]);
        $this->get(route('pages.catalog.index'))->assertOk()
            ->assertSee('6 terjual')->assertSee('Harga mulai')->assertSee('Batch Demo')->assertSee('Foto belum tersedia');
        $first->update(['ketersediaan' => false]);
        $this->get(route('home'))->assertViewHas('bestSellers', fn ($products) => $products->modelKeys() === [$second->id_produk]);

        $analytics = app(ProductAnalytics::class);
        $analytics->recordPurchase($valid);
        $analytics->recordPurchase($valid);
        $this->assertDatabaseCount('aktivitas_produk', 2);
        $this->assertDatabaseHas('aktivitas_produk', [
            'id_produk' => $first->id_produk, 'id_pengguna' => $customer->getKey(), 'jenis' => 'PURCHASE', 'jumlah' => 3,
        ]);
    }

    public function test_views_deduplicate_and_only_successful_customer_cart_actions_are_recorded(): void
    {
        $this->freezeTime();
        $this->withoutVite();
        $link = $this->listing('Pin Aktivitas');
        $product = $link->produk;
        $this->get(route('home'))->assertSee('Belum ada produk tersedia dengan penjualan selesai.');
        $response = $this->get(route('pages.catalog.show', $product))->assertOk();
        $cookie = config('session.cookie');
        $this->withUnencryptedCookie($cookie, $response->getCookie($cookie, false)->getValue())
            ->get(route('pages.catalog.show', $product))->assertOk();
        $this->assertDatabaseCount('aktivitas_produk', 1);
        $this->assertDatabaseHas('aktivitas_produk', ['id_pengguna' => null, 'jenis' => 'PRODUCT_VIEW']);

        $customer = Pengguna::factory()->customer()->create();
        $this->actingAs($customer)->post(route('cart.items.store'), ['id_batch_produk' => $link->getKey(), 'jumlah' => 99])->assertSessionHasErrors();
        $this->assertDatabaseCount('aktivitas_produk', 1);
        $payload = ['id_batch_produk' => $link->getKey(), 'jumlah' => 2];
        $this->post(route('cart.items.store'), $payload)->assertRedirect(route('cart.index'));
        $this->assertDatabaseHas('aktivitas_produk', ['id_pengguna' => $customer->getKey(), 'jenis' => 'ADD_TO_CART', 'jumlah' => 2]);

        $this->get(route('admin.produk.analytics'))->assertForbidden();
        $this->actingAs(Pengguna::factory()->admin()->create());
        $this->get(route('pages.catalog.show', $product))->assertOk();
        $this->post(route('cart.items.store'), $payload)->assertRedirect(route('cart.index'));
        $this->assertDatabaseCount('aktivitas_produk', 2);
        $this->get(route('admin.produk.analytics', ['periode' => '7']))->assertOk()
            ->assertSee('Pin Aktivitas')->assertSee('Belum ada data untuk periode ini.')
            ->assertViewHas('metrics', fn ($metrics) => (int) $metrics['Tampilan produk'] === 1 && (int) $metrics['Penambahan ke keranjang'] === 1);
    }
}
