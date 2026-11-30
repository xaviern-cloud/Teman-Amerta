<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\BatchProduk;
use App\Models\Kategori;
use App\Models\Pengguna;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): Pengguna
    {
        return Pengguna::factory()->admin()->create();
    }

    public function test_admin_can_create_view_and_update_product_with_category(): void
    {
        $admin = $this->createAdmin();
        $category = Kategori::create(['nama' => 'Atribut PKKMB']);
        $newCategory = Kategori::create(['nama' => 'Merchandise']);

        $this->actingAs($admin)
            ->post(route('admin.produk.store'), [
                'nama' => 'Totebag Amerta',
                'deskripsi' => 'Totebag kanvas resmi',
                'status' => 'AKTIF',
                'harga_dasar' => 35000,
                'ketersediaan_dasar' => 25,
                'id_kategori' => $category->id_kategori,
            ])
            ->assertRedirect(route('admin.produk.index'));

        $product = Produk::where('nama', 'Totebag Amerta')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.produk.index'))
            ->assertOk()
            ->assertSee('Totebag Amerta')
            ->assertSee('Atribut PKKMB');

        $this->actingAs($admin)
            ->put(route('admin.produk.update', $product), [
                'nama' => 'Totebag Amerta Edisi 2',
                'deskripsi' => 'Totebag kanvas tebal',
                'status' => 'AKTIF',
                'harga_dasar' => 40000,
                'ketersediaan_dasar' => 30,
                'id_kategori' => $newCategory->id_kategori,
            ])
            ->assertRedirect(route('admin.produk.index'));

        $product->refresh();
        $this->assertSame('Totebag Amerta Edisi 2', $product->nama);
        $this->assertSame($newCategory->id_kategori, $product->id_kategori);
    }

    public function test_product_validation_rejects_negative_price_and_invalid_category(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('admin.produk.store'), [
                'nama' => 'Produk Tidak Valid',
                'deskripsi' => 'Deskripsi',
                'status' => 'AKTIF',
                'harga_dasar' => -5000,
                'ketersediaan_dasar' => 5,
                'id_kategori' => 999999,
            ])
            ->assertSessionHasErrors(['harga_dasar', 'id_kategori']);
    }

    public function test_search_and_category_filter_persist_on_second_page(): void
    {
        $admin = $this->createAdmin();
        $catA = Kategori::create(['nama' => 'Kategori Alpha']);
        $catB = Kategori::create(['nama' => 'Kategori Beta']);

        for ($i = 1; $i <= 18; $i++) {
            Produk::create([
                'nama' => "Kaos Amerta #{$i}",
                'deskripsi' => 'Deskripsi kaos',
                'status' => 'AKTIF',
                'harga_dasar' => 50000,
                'ketersediaan_dasar' => 10,
                'id_kategori' => $catA->id_kategori,
            ]);
        }

        Produk::create([
            'nama' => 'Topi Lain',
            'deskripsi' => 'Bukan kaos',
            'status' => 'AKTIF',
            'harga_dasar' => 25000,
            'ketersediaan_dasar' => 5,
            'id_kategori' => $catB->id_kategori,
        ]);

        // Pencarian huruf kecil ('kaos') harus tetap cocok di PostgreSQL & SQLite, dan filter bertahan di halaman 2
        $page1 = $this->actingAs($admin)
            ->get(route('admin.produk.index', ['q' => 'kaos', 'kategori' => $catA->id_kategori]));

        $page1->assertOk()
            ->assertSee('Kaos Amerta #18')
            ->assertDontSee('Topi Lain')
            ->assertSee('q=kaos')
            ->assertSee("kategori={$catA->id_kategori}")
            ->assertSee('page=2');

        $page2 = $this->actingAs($admin)
            ->get(route('admin.produk.index', ['q' => 'kaos', 'kategori' => $catA->id_kategori, 'page' => 2]));

        $page2->assertOk()
            ->assertSee('Kaos Amerta #1')
            ->assertDontSee('Topi Lain')
            ->assertSee('q=kaos')
            ->assertSee("kategori={$catA->id_kategori}");
    }

    public function test_admin_can_delete_free_product_but_cannot_delete_product_used_in_batch(): void
    {
        $admin = $this->createAdmin();
        $category = Kategori::create(['nama' => 'Perlengkapan']);

        $freeProduct = Produk::create([
            'nama' => 'Stiker Bebas',
            'deskripsi' => 'Belum masuk batch',
            'status' => 'AKTIF',
            'harga_dasar' => 5000,
            'ketersediaan_dasar' => 50,
            'id_kategori' => $category->id_kategori,
        ]);

        $usedProduct = Produk::create([
            'nama' => 'Jaket Terpakai',
            'deskripsi' => 'Sudah masuk batch',
            'status' => 'AKTIF',
            'harga_dasar' => 120000,
            'ketersediaan_dasar' => 20,
            'id_kategori' => $category->id_kategori,
        ]);

        $batch = Batch::create([
            'nama' => 'Batch Uji Produk',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(7),
            'status' => 'ACTIVE',
        ]);

        BatchProduk::create([
            'id_batch' => $batch->id_batch,
            'id_produk' => $usedProduct->id_produk,
            'kuota' => 20,
            'ketersediaan' => true,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.produk.destroy', $freeProduct))
            ->assertRedirect(route('admin.produk.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('produk', ['id_produk' => $freeProduct->id_produk]);

        $this->actingAs($admin)
            ->from(route('admin.produk.index'))
            ->delete(route('admin.produk.destroy', $usedProduct))
            ->assertRedirect(route('admin.produk.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('produk', ['id_produk' => $usedProduct->id_produk]);
    }
}
