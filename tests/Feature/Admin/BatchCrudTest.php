<?php

namespace Tests\Feature\Admin;

use App\Models\Batch;
use App\Models\BatchProduk;
use App\Models\ItemKeranjang;
use App\Models\ItemPesanan;
use App\Models\Kategori;
use App\Models\Keranjang;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use Database\Seeders\Sprint2CatalogSeeder;
use Database\Seeders\Sprint6CustomerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BatchCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_customer_cannot_access_batch_crud_endpoints(): void
    {
        $customer = $this->createUser('CUSTOMER', 'customer@example.test');
        $product = $this->createProduct('Produk Uji');
        $batch = Batch::create([
            'nama' => 'Batch Awal',
            'tanggal_mulai' => '2026-11-01 00:00:00',
            'tanggal_selesai' => '2026-11-10 00:00:00',
            'status' => 'UPCOMING',
        ]);

        $payload = [
            'nama' => 'Batch Baru',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_selesai' => '2026-11-05',
            'status' => 'ACTIVE',
            'products' => [
                $product->id_produk => ['included' => '1', 'kuota' => 10, 'ketersediaan' => '1'],
            ],
        ];

        $this->get(route('admin.batch.create'))->assertRedirect(route('login'));
        $this->post(route('admin.batch.store'), $payload)->assertRedirect(route('login'));
        $this->get(route('admin.batch.edit', $batch))->assertRedirect(route('login'));
        $this->put(route('admin.batch.update', $batch), $payload)->assertRedirect(route('login'));
        $this->delete(route('admin.batch.destroy', $batch))->assertRedirect(route('login'));

        $this->actingAs($customer)->get(route('admin.batch.create'))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.batch.store'), $payload)->assertForbidden();
        $this->actingAs($customer)->get(route('admin.batch.edit', $batch))->assertForbidden();
        $this->actingAs($customer)->put(route('admin.batch.update', $batch), $payload)->assertForbidden();
        $this->actingAs($customer)->delete(route('admin.batch.destroy', $batch))->assertForbidden();

        $this->assertDatabaseCount('batch', 1);
    }

    public function test_admin_can_create_view_and_edit_batch_with_active_products(): void
    {
        $admin = $this->createUser('ADMIN');
        $activeA = $this->createProduct('Jaket Himpunan');
        $activeB = $this->createProduct('Topi Fakultas');
        $inactive = $this->createProduct('Produk Arsip', 'NONAKTIF');

        $createPage = $this->actingAs($admin)->get(route('admin.batch.create'));
        $createPage->assertOk();
        $createPage->assertSee('_token');
        $createPage->assertSee($activeA->nama);
        $createPage->assertDontSee($inactive->nama);

        $storeResponse = $this->actingAs($admin)->post(route('admin.batch.store'), [
            'nama' => 'Batch Pre-order November',
            'tanggal_mulai' => '2026-11-05',
            'tanggal_selesai' => '2026-11-05',
            'status' => 'ACTIVE',
            'products' => [
                $activeA->id_produk => ['included' => '1', 'kuota' => 25, 'ketersediaan' => '1'],
                $activeB->id_produk => ['included' => '1', 'kuota' => 15],
            ],
        ]);

        $storeResponse->assertRedirect(route('admin.batch.index'));
        $storeResponse->assertSessionHas('success');

        $batch = Batch::query()->where('nama', 'Batch Pre-order November')->firstOrFail();
        $this->assertSame('ACTIVE', $batch->status);
        $this->assertDatabaseHas('batch_produk', [
            'id_batch' => $batch->id_batch,
            'id_produk' => $activeA->id_produk,
            'kuota' => 25,
            'ketersediaan' => true,
        ]);
        $this->assertDatabaseHas('batch_produk', [
            'id_batch' => $batch->id_batch,
            'id_produk' => $activeB->id_produk,
            'kuota' => 15,
            'ketersediaan' => false,
        ]);

        $indexPage = $this->actingAs($admin)->get(route('admin.batch.index'));
        $indexPage->assertSee('Batch Pre-order November');
        $indexPage->assertSee('2 produk');
        $indexPage->assertSee($activeA->nama);

        $editPage = $this->actingAs($admin)->get(route('admin.batch.edit', $batch));
        $editPage->assertOk();
        $editPage->assertSee('name="_method" value="PUT"', false);
        $editPage->assertSee('Batch Pre-order November');
    }

    public function test_validation_rejects_end_date_before_start_date_zero_quota_and_empty_products(): void
    {
        $admin = $this->createUser('ADMIN');
        $active = $this->createProduct('Buku Panduan');
        $inactive = $this->createProduct('Produk Nonaktif', 'NONAKTIF');

        $badDates = $this->actingAs($admin)
            ->from(route('admin.batch.create'))
            ->post(route('admin.batch.store'), [
                'nama' => 'Batch Tanggal Terbalik',
                'tanggal_mulai' => '2026-11-20',
                'tanggal_selesai' => '2026-11-10',
                'status' => 'UPCOMING',
                'products' => [
                    $active->id_produk => ['included' => '1', 'kuota' => 10, 'ketersediaan' => '1'],
                ],
            ]);

        $badDates->assertRedirect(route('admin.batch.create'));
        $badDates->assertSessionHasErrors(['tanggal_selesai']);

        $zeroQuota = $this->actingAs($admin)
            ->from(route('admin.batch.create'))
            ->post(route('admin.batch.store'), [
                'nama' => 'Batch Kuota Nol',
                'tanggal_mulai' => '2026-11-10',
                'tanggal_selesai' => '2026-11-20',
                'status' => 'UPCOMING',
                'products' => [
                    $active->id_produk => ['included' => '1', 'kuota' => 0, 'ketersediaan' => '1'],
                ],
            ]);

        $zeroQuota->assertRedirect(route('admin.batch.create'));
        $zeroQuota->assertSessionHasErrors(["products.{$active->id_produk}.kuota"]);

        $emptyProductsArray = $this->actingAs($admin)
            ->from(route('admin.batch.create'))
            ->post(route('admin.batch.store'), [
                'nama' => 'Batch Tanpa Produk Array',
                'tanggal_mulai' => '2026-11-10',
                'tanggal_selesai' => '2026-11-20',
                'status' => 'UPCOMING',
                'products' => [],
            ]);

        $emptyProductsArray->assertRedirect(route('admin.batch.create'));
        $emptyProductsArray->assertSessionHasErrors(['products']);

        $noIncludedProducts = $this->actingAs($admin)
            ->from(route('admin.batch.create'))
            ->post(route('admin.batch.store'), [
                'nama' => 'Batch Tanpa Produk Dipilih',
                'tanggal_mulai' => '2026-11-10',
                'tanggal_selesai' => '2026-11-20',
                'status' => 'UPCOMING',
                'products' => [
                    $active->id_produk => ['kuota' => 10, 'ketersediaan' => '1'],
                ],
            ]);

        $noIncludedProducts->assertRedirect(route('admin.batch.create'));
        $noIncludedProducts->assertSessionHasErrors(['products']);

        $inactiveProduct = $this->actingAs($admin)
            ->from(route('admin.batch.create'))
            ->post(route('admin.batch.store'), [
                'nama' => 'Batch Produk Nonaktif',
                'tanggal_mulai' => '2026-11-10',
                'tanggal_selesai' => '2026-11-20',
                'status' => 'UPCOMING',
                'products' => [
                    $inactive->id_produk => ['included' => '1', 'kuota' => 10, 'ketersediaan' => '1'],
                ],
            ]);

        $inactiveProduct->assertRedirect(route('admin.batch.create'));
        $inactiveProduct->assertSessionHasErrors(['products']);

        $this->assertDatabaseCount('batch', 0);
    }

    public function test_admin_can_update_and_delete_free_batch_including_detaching_unused_product(): void
    {
        $admin = $this->createUser('ADMIN');
        $productA = $this->createProduct('Produk Bebas A');
        $productB = $this->createProduct('Produk Bebas B');
        $productC = $this->createProduct('Produk Bebas C');

        $batch = Batch::create([
            'nama' => 'Batch Bebas Lama',
            'tanggal_mulai' => '2026-11-01 00:00:00',
            'tanggal_selesai' => '2026-11-10 00:00:00',
            'status' => 'UPCOMING',
        ]);
        $batch->batchProduk()->createMany([
            ['id_produk' => $productA->id_produk, 'kuota' => 10, 'ketersediaan' => true],
            ['id_produk' => $productB->id_produk, 'kuota' => 20, 'ketersediaan' => true],
        ]);

        $updateResponse = $this->actingAs($admin)->put(route('admin.batch.update', $batch), [
            'nama' => 'Batch Bebas Revisi',
            'tanggal_mulai' => '2026-11-02',
            'tanggal_selesai' => '2026-11-15',
            'status' => 'ACTIVE',
            'products' => [
                $productA->id_produk => ['included' => '1', 'kuota' => 35],
                $productC->id_produk => ['included' => '1', 'kuota' => 12, 'ketersediaan' => '1'],
            ],
        ]);

        $updateResponse->assertRedirect(route('admin.batch.index'));
        $updateResponse->assertSessionHas('success');

        $batch->refresh();
        $this->assertSame('Batch Bebas Revisi', $batch->nama);
        $this->assertSame('ACTIVE', $batch->status);
        $this->assertDatabaseHas('batch_produk', [
            'id_batch' => $batch->id_batch,
            'id_produk' => $productA->id_produk,
            'kuota' => 35,
            'ketersediaan' => false,
        ]);
        $this->assertDatabaseMissing('batch_produk', [
            'id_batch' => $batch->id_batch,
            'id_produk' => $productB->id_produk,
        ]);
        $this->assertDatabaseHas('batch_produk', [
            'id_batch' => $batch->id_batch,
            'id_produk' => $productC->id_produk,
            'kuota' => 12,
            'ketersediaan' => true,
        ]);

        $deleteResponse = $this->actingAs($admin)->delete(route('admin.batch.destroy', $batch));

        $deleteResponse->assertRedirect(route('admin.batch.index'));
        $deleteResponse->assertSessionHas('success');
        $this->assertDatabaseMissing('batch', ['id_batch' => $batch->id_batch]);
        $this->assertDatabaseCount('batch_produk', 0);
    }

    public function test_guard_blocks_detaching_product_or_deleting_batch_used_in_cart(): void
    {
        $admin = $this->createUser('ADMIN', 'admin-cart@example.test');
        $customer = $this->createUser('CUSTOMER', 'buyer-cart@example.test');
        $usedProduct = $this->createProduct('Lanyard Panitia');
        $freeProduct = $this->createProduct('Stiker Paket');

        $batch = Batch::create([
            'nama' => 'Batch Keranjang Aktif',
            'tanggal_mulai' => '2026-11-01 00:00:00',
            'tanggal_selesai' => '2026-11-20 00:00:00',
            'status' => 'ACTIVE',
        ]);
        $usedLink = $batch->batchProduk()->create([
            'id_produk' => $usedProduct->id_produk,
            'kuota' => 30,
            'ketersediaan' => true,
        ]);
        $batch->batchProduk()->create([
            'id_produk' => $freeProduct->id_produk,
            'kuota' => 30,
            'ketersediaan' => true,
        ]);

        $cart = Keranjang::create(['id_pengguna' => $customer->id_pengguna]);
        ItemKeranjang::create([
            'id_keranjang' => $cart->id_keranjang,
            'id_batch_produk' => $usedLink->id_batch_produk,
            'jumlah' => 2,
        ]);

        $detachResponse = $this->actingAs($admin)
            ->from(route('admin.batch.edit', $batch))
            ->put(route('admin.batch.update', $batch), [
                'nama' => 'Batch Keranjang Berubah',
                'tanggal_mulai' => '2026-11-01',
                'tanggal_selesai' => '2026-11-20',
                'status' => 'ACTIVE',
                'products' => [
                    $freeProduct->id_produk => ['included' => '1', 'kuota' => 30, 'ketersediaan' => '1'],
                ],
            ]);

        $detachResponse->assertRedirect(route('admin.batch.edit', $batch));
        $detachResponse->assertSessionHasErrors(['products']);
        $this->assertSame('Batch Keranjang Aktif', $batch->fresh()->nama);
        $this->assertModelExists($usedLink);

        $deleteResponse = $this->actingAs($admin)
            ->from(route('admin.batch.index'))
            ->delete(route('admin.batch.destroy', $batch));

        $deleteResponse->assertRedirect(route('admin.batch.index'));
        $deleteResponse->assertSessionHas('error', 'Batch tidak dapat dihapus karena produknya sudah masuk keranjang atau pesanan.');
        $this->assertModelExists($batch);
        $this->assertModelExists($usedLink);
    }

    public function test_guard_blocks_detaching_product_or_deleting_batch_used_in_order(): void
    {
        $admin = $this->createUser('ADMIN', 'admin-order@example.test');
        $customer = $this->createUser('CUSTOMER', 'buyer-order@example.test');
        $orderedProduct = $this->createProduct('Kaos Putih');
        $freeProduct = $this->createProduct('Pin Amerta');

        $batch = Batch::create([
            'nama' => 'Batch Pesanan Terpakai',
            'tanggal_mulai' => '2026-11-01 00:00:00',
            'tanggal_selesai' => '2026-11-20 00:00:00',
            'status' => 'ACTIVE',
        ]);
        $orderedLink = $batch->batchProduk()->create([
            'id_produk' => $orderedProduct->id_produk,
            'kuota' => 40,
            'ketersediaan' => true,
        ]);
        $batch->batchProduk()->create([
            'id_produk' => $freeProduct->id_produk,
            'kuota' => 20,
            'ketersediaan' => true,
        ]);

        $order = Pesanan::create([
            'kode_pesanan' => 'ORD-C03-001',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 50000,
            'status' => 'DIPROSES',
            'id_pengguna' => $customer->id_pengguna,
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $orderedProduct->nama,
            'jumlah' => 1,
            'harga_satuan' => 50000,
            'subtotal' => 50000,
            'id_pesanan' => $order->id_pesanan,
            'id_batch_produk' => $orderedLink->id_batch_produk,
        ]);

        $detachResponse = $this->actingAs($admin)
            ->from(route('admin.batch.edit', $batch))
            ->put(route('admin.batch.update', $batch), [
                'nama' => 'Batch Pesanan Berubah',
                'tanggal_mulai' => '2026-11-01',
                'tanggal_selesai' => '2026-11-20',
                'status' => 'ACTIVE',
                'products' => [
                    $freeProduct->id_produk => ['included' => '1', 'kuota' => 20, 'ketersediaan' => '1'],
                ],
            ]);

        $detachResponse->assertRedirect(route('admin.batch.edit', $batch));
        $detachResponse->assertSessionHasErrors(['products']);
        $this->assertSame('Batch Pesanan Terpakai', $batch->fresh()->nama);
        $this->assertModelExists($orderedLink);

        $deleteResponse = $this->actingAs($admin)
            ->from(route('admin.batch.index'))
            ->delete(route('admin.batch.destroy', $batch));

        $deleteResponse->assertRedirect(route('admin.batch.index'));
        $deleteResponse->assertSessionHas('error', 'Batch tidak dapat dihapus karena produknya sudah masuk keranjang atau pesanan.');
        $this->assertModelExists($batch);
        $this->assertModelExists($orderedLink);
    }

    public function test_sprint6_seeder_creates_idempotent_batch_and_product_relations(): void
    {
        $this->seed(Sprint2CatalogSeeder::class);
        $this->seed(Sprint6CustomerSeeder::class);
        $this->seed(Sprint6CustomerSeeder::class);

        $this->assertDatabaseCount('kategori', 4);
        $this->assertSame(17, Produk::query()->where('status', 'AKTIF')->count());
        $this->assertDatabaseCount('batch', 1);

        $batch = Batch::query()
            ->with(['batchProduk.produk.kategori'])
            ->where('nama', 'Batch Demo Pembelian Sprint 6')
            ->firstOrFail();

        $this->assertSame('ACTIVE', $batch->status);
        $this->assertCount(17, $batch->batchProduk);
        $this->assertTrue($batch->batchProduk->every(
            fn (BatchProduk $link) => $link->kuota >= 100
                && $link->ketersediaan === true
                && $link->produk !== null
                && $link->produk->kategori !== null
        ));

        $this->assertDatabaseHas('pengguna', [
            'email' => 'pelanggan.sprint6@temanamerta.test',
            'peran' => 'CUSTOMER',
        ]);
    }

    private function createUser(string $role, string $email = 'admin-c03@example.test'): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Pengguna C03',
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'no_hp' => '081234567890',
            'peran' => $role,
        ]);
    }

    private function createProduct(string $name, string $status = 'AKTIF'): Produk
    {
        $category = Kategori::query()->firstOrCreate(['nama' => 'Kategori Uji Batch']);

        return Produk::create([
            'nama' => $name,
            'deskripsi' => 'Deskripsi uji produk',
            'status' => $status,
            'harga_dasar' => 50000,
            'ketersediaan_dasar' => 100,
            'id_kategori' => $category->id_kategori,
        ]);
    }
}
