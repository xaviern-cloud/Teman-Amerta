<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\VarianProduk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogAndTrackCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_does_not_render_removed_intro_bubbles(): void
    {
        $response = $this->get(route('home'));
        $response->assertOk();
        $response->assertDontSee('Pembayaran manual');
        $response->assertDontSee('Custom ID Card');
        $response->assertDontSee('Verifikasi admin');
    }

    public function test_catalog_variant_choices_are_scoped_to_selected_category(): void
    {
        $catPakaian = Kategori::create(['nama' => 'Pakaian']);
        $catAtribut = Kategori::create(['nama' => 'Atribut']);

        $kaos = Produk::create([
            'nama' => 'Kaos Amerta',
            'deskripsi' => 'Kaos resmi AMERTA',
            'status' => 'AKTIF',
            'harga_dasar' => 50000,
            'ketersediaan_dasar' => 10,
            'id_kategori' => $catPakaian->id_kategori,
        ]);
        VarianProduk::create([
            'id_produk' => $kaos->id_produk,
            'nama' => 'Ukuran XL',
            'harga' => 50000,
            'ketersediaan' => 5,
        ]);

        $sepatu = Produk::create([
            'nama' => 'Pantofel Amerta',
            'deskripsi' => 'Pantofel resmi AMERTA',
            'status' => 'AKTIF',
            'harga_dasar' => 65000,
            'ketersediaan_dasar' => 10,
            'id_kategori' => $catPakaian->id_kategori,
        ]);
        VarianProduk::create([
            'id_produk' => $sepatu->id_produk,
            'nama' => 'Ukuran 42',
            'harga' => 65000,
            'ketersediaan' => 5,
        ]);

        $lanyard = Produk::create([
            'nama' => 'Lanyard Amerta',
            'deskripsi' => 'Lanyard resmi AMERTA',
            'status' => 'AKTIF',
            'harga_dasar' => 15000,
            'ketersediaan_dasar' => 10,
            'id_kategori' => $catAtribut->id_kategori,
        ]);
        VarianProduk::create([
            'id_produk' => $lanyard->id_produk,
            'nama' => 'Tali Biru',
            'harga' => 15000,
            'ketersediaan' => 5,
        ]);

        $this->get(route('pages.catalog.index'))
            ->assertOk()
            ->assertSee('Pilih kategori terlebih dahulu')
            ->assertDontSee('Ukuran XL')
            ->assertDontSee('Ukuran 42')
            ->assertDontSee('Tali Biru');

        $this->get(route('pages.catalog.index', ['kategori' => $catAtribut->id_kategori]))
            ->assertOk()
            ->assertSee('Tali Biru')
            ->assertDontSee('Ukuran XL')
            ->assertDontSee('Ukuran 42');

        $this->get(route('pages.catalog.index', ['kategori' => $catPakaian->id_kategori]))
            ->assertOk()
            ->assertSee('Pilih jenis pakaian terlebih dahulu')
            ->assertDontSee('Ukuran XL')
            ->assertDontSee('Ukuran 42');

        $this->get(route('pages.catalog.index', ['kategori' => $catPakaian->id_kategori, 'jenis' => 'baju']))
            ->assertOk()
            ->assertSee('Ukuran XL')
            ->assertDontSee('Ukuran 42')
            ->assertDontSee('Tali Biru');

        $this->get(route('pages.catalog.index', ['kategori' => $catPakaian->id_kategori, 'jenis' => 'sepatu']))
            ->assertOk()
            ->assertSee('Ukuran 42')
            ->assertDontSee('Ukuran XL')
            ->assertDontSee('Tali Biru');
    }

    public function test_track_page_lists_only_authenticated_users_saved_orders(): void
    {
        $owner = Pengguna::factory()->customer()->create();
        $other = Pengguna::factory()->customer()->create();

        Pesanan::create([
            'kode_pesanan' => 'TA-OWN-001',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 25000,
            'status' => Pesanan::WAITING,
            'id_pengguna' => $owner->id_pengguna,
        ]);
        Pesanan::create([
            'kode_pesanan' => 'TA-OTHER-999',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 30000,
            'status' => Pesanan::WAITING,
            'id_pengguna' => $other->id_pengguna,
        ]);

        $this->actingAs($owner)
            ->get(route('orders.track.form'))
            ->assertOk()
            ->assertSee('TA-OWN-001')
            ->assertDontSee('TA-OTHER-999');
    }
}
