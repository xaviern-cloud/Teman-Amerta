<?php

namespace Tests\Feature\Admin;

use App\Models\Batch;
use App\Models\Kategori;
use App\Models\Keranjang;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentMethodSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_update_payment_method(): void
    {
        $customer = Pengguna::factory()->customer()->create();

        $this->actingAs($customer)
            ->put(route('admin.pembayaran.method.update'), [
                'bank' => 'BCA',
                'account' => '1234567890',
                'recipient' => 'Bukan Admin',
            ])
            ->assertForbidden();
    }

    public function test_admin_payment_method_update_reflects_on_checkout_and_customer_payment_page(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $customer = Pengguna::factory()->customer()->create();

        $category = Kategori::create(['nama' => 'Atribut']);
        $product = Produk::create([
            'nama' => 'Lanyard Amerta',
            'deskripsi' => 'Lanyard resmi',
            'status' => 'AKTIF',
            'harga_dasar' => 15000,
            'ketersediaan_dasar' => 10,
            'id_kategori' => $category->id_kategori,
        ]);
        $batch = Batch::create([
            'nama' => 'Batch Aktif',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(5),
            'status' => 'ACTIVE',
        ]);
        $bp = $batch->batchProduk()->create([
            'id_produk' => $product->id_produk,
            'kuota' => 20,
            'ketersediaan' => true,
        ]);

        $cart = Keranjang::create(['id_pengguna' => $customer->id_pengguna]);
        $cart->itemKeranjang()->create(['id_batch_produk' => $bp->id_batch_produk, 'jumlah' => 1]);

        $order = Pesanan::create([
            'kode_pesanan' => 'TA-PAY-SET-01',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 15000,
            'status' => Pesanan::WAITING,
            'batas_pembayaran' => now()->addMinutes(30),
            'tujuan_pembayaran' => [
                'bank' => 'Bank Simulasi Amerta',
                'account' => 'DEMO-AMERTA-001',
                'recipient' => 'Panitia Demo TemanAmerta',
                'demo' => true,
            ],
            'id_pengguna' => $customer->id_pengguna,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.pembayaran.method.update'), [
                'bank' => 'Bank Mandiri',
                'account' => '1400099887766',
                'recipient' => 'Panitia Amerta Resmi',
                'instructions' => 'Tulis kode pesanan pada berita transfer',
            ])
            ->assertRedirect(route('admin.pembayaran.index'))
            ->assertSessionHas('success');

        $this->actingAs($customer)
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('Bank Mandiri')
            ->assertSee('1400099887766')
            ->assertSee('Panitia Amerta Resmi');

        $this->actingAs($customer)
            ->get(route('orders.mine.show', $order))
            ->assertOk()
            ->assertSee('Bank Mandiri')
            ->assertSee('1400099887766')
            ->assertSee('Panitia Amerta Resmi')
            ->assertSee('Tulis kode pesanan pada berita transfer');
    }
}
