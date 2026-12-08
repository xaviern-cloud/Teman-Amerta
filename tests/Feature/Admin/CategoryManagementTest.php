<?php

namespace Tests\Feature\Admin;

use App\Models\Kategori;
use App\Models\Pengguna;
use App\Models\Produk;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function createUser(string $role = 'ADMIN'): Pengguna
    {
        return Pengguna::create([
            'nama' => $role === 'ADMIN' ? 'Admin Uji' : 'Pelanggan Uji',
            'email' => strtolower($role).'.'.uniqid().'@temanamerta.test',
            'password' => Hash::make('password123'),
            'no_hp' => '081234567890',
            'peran' => $role,
        ]);
    }

    private function createCategory(string $name, ?string $description = null): Kategori
    {
        return Kategori::create([
            'nama' => $name,
            'deskripsi' => $description,
        ]);
    }

    private function createProduct(Kategori $category, string $name = 'Produk Uji'): Produk
    {
        return Produk::create([
            'nama' => $name,
            'deskripsi' => 'Deskripsi produk uji.',
            'status' => 'AKTIF',
            'harga_dasar' => 25000,
            'ketersediaan_dasar' => 10,
            'id_kategori' => $category->id_kategori,
        ]);
    }

    public function test_guest_is_redirected_to_login_when_accessing_category_index(): void
    {
        $response = $this->get(route('admin.kategori.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_customer_receives_403_when_accessing_category_index(): void
    {
        $customer = $this->createUser('CUSTOMER');

        $response = $this->actingAs($customer)->get(route('admin.kategori.index'));

        $response->assertForbidden();
    }

    public function test_admin_sees_ordered_categories_with_product_counts_and_csrf_forms(): void
    {
        $admin = $this->createUser('ADMIN');
        $zeta = $this->createCategory('Zeta Bebas', 'Kategori tanpa produk');
        $alpha = $this->createCategory('Alpha Terpakai', 'Kategori dengan produk');
        $this->createProduct($alpha, 'Produk Pertama');
        $this->createProduct($alpha, 'Produk Kedua');

        $response = $this->actingAs($admin)->get(route('admin.kategori.index'));

        $response->assertOk();
        $response->assertSeeInOrder(['Alpha Terpakai', '2 produk', 'Zeta Bebas', '0 produk']);
        $response->assertSee('name="csrf-token"', false);
        $response->assertSee('name="_token"', false);
        $response->assertSee(route('admin.kategori.store'), false);
        $response->assertSee(route('admin.kategori.update', $alpha), false);
        $response->assertSee(route('admin.kategori.destroy', $zeta), false);
    }

    public function test_admin_can_search_categories_and_preserve_filter_across_pages(): void
    {
        $admin = $this->createUser('ADMIN');
        for ($i = 1; $i <= 14; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $this->createCategory("Kategori Uji {$num}");
        }
        $this->createCategory('Lainnya Tetap Ada');

        $page1 = $this->actingAs($admin)->get(route('admin.kategori.index', ['q' => 'kategori uji']));

        $page1->assertOk();
        $page1->assertSee('14 kategori ditemukan untuk "kategori uji"', false);
        $page1->assertSee('Halaman 1 dari 2');
        $page1->assertSee('Kategori Uji 01');
        $page1->assertSee('Kategori Uji 10');
        $page1->assertDontSee('Kategori Uji 11');
        $page1->assertDontSee('Lainnya Tetap Ada');
        $page1->assertSee('Hapus filter');
        $page1->assertSee('page=2', false);

        $page2 = $this->actingAs($admin)->get(route('admin.kategori.index', ['q' => 'kategori uji', 'page' => 2]));

        $page2->assertOk();
        $page2->assertSee('Halaman 2 dari 2');
        $page2->assertSee('value="kategori uji"', false);
        $page2->assertSee('Kategori Uji 11');
        $page2->assertSee('Kategori Uji 14');
        $page2->assertDontSee('Kategori Uji 01');
    }

    public function test_search_with_no_match_shows_empty_state_and_blank_input_shows_all(): void
    {
        $admin = $this->createUser('ADMIN');
        $this->createCategory('Pakaian');

        $emptyResult = $this->actingAs($admin)->get(route('admin.kategori.index', ['q' => 'TidakAda999']));

        $emptyResult->assertOk();
        $emptyResult->assertSee('0 kategori ditemukan untuk "TidakAda999"', false);
        $emptyResult->assertSee('Tidak ada kategori yang cocok dengan "TidakAda999".', false);
        $emptyResult->assertSee('Tampilkan semua kategori');

        $blankQuery = $this->actingAs($admin)->get(route('admin.kategori.index', ['q' => '   ']));

        $blankQuery->assertOk();
        $blankQuery->assertSee('1 kategori terdaftar');
        $blankQuery->assertSee('Pakaian');
        $blankQuery->assertDontSee('Hapus filter');
    }

    public function test_admin_can_create_category(): void
    {
        $admin = $this->createUser('ADMIN');

        $response = $this->actingAs($admin)->post(route('admin.kategori.store'), [
            'nama' => 'Merchandise Baru',
            'deskripsi' => 'Kategori atribut tambahan.',
        ]);

        $response->assertRedirect(route('admin.kategori.index'));
        $response->assertSessionHas('success', 'Kategori berhasil ditambahkan.');
        $this->assertDatabaseHas('kategori', [
            'nama' => 'Merchandise Baru',
            'deskripsi' => 'Kategori atribut tambahan.',
        ]);
    }

    public function test_store_rejects_empty_duplicate_and_overlong_names(): void
    {
        $admin = $this->createUser('ADMIN');
        $this->createCategory('Atribut');

        $emptyResponse = $this->actingAs($admin)->from(route('admin.kategori.index'))
            ->post(route('admin.kategori.store'), ['nama' => '   ', 'deskripsi' => null]);

        $emptyResponse->assertRedirect(route('admin.kategori.index'));
        $emptyResponse->assertSessionHasErrors(['nama' => 'Nama kategori wajib diisi.']);

        $duplicateResponse = $this->actingAs($admin)->from(route('admin.kategori.index'))
            ->post(route('admin.kategori.store'), ['nama' => 'Atribut', 'deskripsi' => null]);

        $duplicateResponse->assertRedirect(route('admin.kategori.index'));
        $duplicateResponse->assertSessionHasErrors(['nama' => 'Nama kategori sudah digunakan.']);

        $overlongResponse = $this->actingAs($admin)->from(route('admin.kategori.index'))
            ->post(route('admin.kategori.store'), ['nama' => str_repeat('a', 101), 'deskripsi' => null]);

        $overlongResponse->assertRedirect(route('admin.kategori.index'));
        $overlongResponse->assertSessionHasErrors(['nama' => 'Nama kategori maksimal 100 karakter.']);

        $this->assertSame(1, Kategori::count());
    }

    public function test_admin_can_update_category_and_keep_same_name_for_the_same_record(): void
    {
        $admin = $this->createUser('ADMIN');
        $target = $this->createCategory('Pakaian', 'Deskripsi awal');
        $other = $this->createCategory('Atribut', 'Tetap utuh');

        $sameNameResponse = $this->actingAs($admin)->put(route('admin.kategori.update', $target), [
            'nama' => 'Pakaian',
            'deskripsi' => 'Deskripsi diperbarui tanpa ubah nama',
        ]);

        $sameNameResponse->assertRedirect(route('admin.kategori.index'));
        $sameNameResponse->assertSessionHas('success', 'Kategori berhasil diperbarui.');
        $this->assertSame('Pakaian', $target->fresh()->nama);
        $this->assertSame('Deskripsi diperbarui tanpa ubah nama', $target->fresh()->deskripsi);

        $renameResponse = $this->actingAs($admin)->put(route('admin.kategori.update', $target), [
            'nama' => 'Seragam',
            'deskripsi' => 'Deskripsi baru',
        ]);

        $renameResponse->assertRedirect(route('admin.kategori.index'));
        $this->assertSame('Seragam', $target->fresh()->nama);
        $this->assertSame('Atribut', $other->fresh()->nama);
    }

    public function test_update_rejects_empty_name_and_duplicate_name_from_other_record(): void
    {
        $admin = $this->createUser('ADMIN');
        $first = $this->createCategory('Pakaian');
        $this->createCategory('Atribut');

        $duplicateResponse = $this->actingAs($admin)->from(route('admin.kategori.index'))
            ->put(route('admin.kategori.update', $first), ['nama' => 'Atribut', 'deskripsi' => 'Coba duplikat']);

        $duplicateResponse->assertRedirect(route('admin.kategori.index'));
        $duplicateResponse->assertSessionHasErrors(['nama' => 'Nama kategori sudah digunakan.']);
        $this->assertSame('Pakaian', $first->fresh()->nama);

        $emptyResponse = $this->actingAs($admin)->from(route('admin.kategori.index'))
            ->put(route('admin.kategori.update', $first), ['nama' => '', 'deskripsi' => 'Kosong']);

        $emptyResponse->assertRedirect(route('admin.kategori.index'));
        $emptyResponse->assertSessionHasErrors(['nama' => 'Nama kategori wajib diisi.']);
        $this->assertSame('Pakaian', $first->fresh()->nama);
    }

    public function test_admin_can_delete_free_category(): void
    {
        $admin = $this->createUser('ADMIN');
        $free = $this->createCategory('Kategori Bebas');

        $response = $this->actingAs($admin)->delete(route('admin.kategori.destroy', $free));

        $response->assertRedirect(route('admin.kategori.index'));
        $response->assertSessionHas('success', 'Kategori berhasil dihapus.');
        $this->assertModelMissing($free);
    }

    public function test_admin_cannot_delete_category_with_products_and_sees_reason(): void
    {
        $admin = $this->createUser('ADMIN');
        $used = $this->createCategory('Kategori Berproduk');
        $this->createProduct($used, 'Produk A');
        $this->createProduct($used, 'Produk B');

        $response = $this->actingAs($admin)->from(route('admin.kategori.index'))
            ->followingRedirects()
            ->delete(route('admin.kategori.destroy', $used));

        $response->assertOk();
        $response->assertSee('Gagal menghapus! Kategori &#039;Kategori Berproduk&#039; masih memiliki 2 produk terhubung.', false);
        $this->assertModelExists($used);
    }

    public function test_database_foreign_key_restricts_deleting_category_referenced_by_product(): void
    {
        $used = $this->createCategory('Kategori FK');
        $this->createProduct($used, 'Produk FK');

        $this->expectException(QueryException::class);

        DB::table('kategori')->where('id_kategori', $used->id_kategori)->delete();
    }

    public function test_category_list_escapes_html_in_name_and_description(): void
    {
        $admin = $this->createUser('ADMIN');
        $this->createCategory("<script>alert('xss')</script>", '<img src=x onerror=alert(1)>');

        $response = $this->actingAs($admin)->get(route('admin.kategori.index'));

        $response->assertOk();
        $response->assertSee('&lt;script&gt;', false);
        $response->assertDontSee("<script>alert('xss')</script>", false);
        $response->assertDontSee('<img src=x onerror=alert(1)>', false);
    }
}
