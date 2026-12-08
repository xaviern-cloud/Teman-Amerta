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
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransPaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    private function configureMidtransKeys(): void
    {
        config([
            'payment.midtrans.server_key' => 'SB-Mid-server-TESTKEY123',
            'payment.midtrans.client_key' => 'SB-Mid-client-TESTKEY123',
            'payment.midtrans.is_production' => false,
        ]);
    }

    public function test_customer_can_initiate_midtrans_snap_and_webhook_settlement_approves_order(): void
    {
        $this->configureMidtransKeys();
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-abc-123',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-abc-123',
            ], 201),
        ]);

        $customer = Pengguna::factory()->customer()->create();
        $category = Kategori::create(['nama' => 'Atribut']);
        $product = Produk::create([
            'nama' => 'Topi Midtrans',
            'deskripsi' => 'Topi uji',
            'status' => 'AKTIF',
            'harga_dasar' => 30000,
            'ketersediaan_dasar' => 9,
            'id_kategori' => $category->id_kategori,
        ]);
        $batch = Batch::create([
            'nama' => 'Batch Midtrans',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(5),
            'status' => 'ACTIVE',
        ]);
        $bp = $batch->batchProduk()->create(['id_produk' => $product->id_produk, 'kuota' => 20, 'ketersediaan' => true]);

        $order = Pesanan::create([
            'kode_pesanan' => 'TA-MID-01',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 30000,
            'status' => Pesanan::WAITING,
            'batas_pembayaran' => now()->addMinutes(30),
            'tujuan_pembayaran' => ['bank' => 'Bank Simulasi', 'account' => '001', 'recipient' => 'Panitia', 'demo' => true],
            'id_pengguna' => $customer->id_pengguna,
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $product->nama,
            'jumlah' => 1,
            'harga_satuan' => 30000,
            'subtotal' => 30000,
            'id_pesanan' => $order->id_pesanan,
            'id_batch_produk' => $bp->id_batch_produk,
        ]);

        $this->actingAs($customer)
            ->post(route('orders.payment.midtrans', $order))
            ->assertRedirect(route('orders.mine.show', $order))
            ->assertSessionHas('success');

        $payment = Pembayaran::where('id_pesanan', $order->id_pesanan)->firstOrFail();
        $this->assertSame('midtrans', $payment->metode_pembayaran);
        $this->assertSame('snap-token-abc-123', $payment->snap_token);

        $this->actingAs($customer)
            ->get(route('orders.mine.show', $order))
            ->assertOk()
            ->assertSee('Lanjutkan Pembayaran Midtrans');

        // Webhook dengan signature tidak valid ditolak 403.
        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => $payment->gateway_order_id,
            'status_code' => '200',
            'gross_amount' => '30000.00',
            'transaction_status' => 'settlement',
            'signature_key' => 'invalid-signature',
        ])->assertForbidden();

        // Webhook settlement valid memverifikasi pembayaran & memproses pesanan.
        $sig = hash('sha512', $payment->gateway_order_id . '200' . '30000.00' . 'SB-Mid-server-TESTKEY123');
        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => $payment->gateway_order_id,
            'status_code' => '200',
            'gross_amount' => '30000.00',
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'signature_key' => $sig,
        ])->assertOk();

        $this->assertSame('TERVERIFIKASI', $payment->fresh()->status);
        $this->assertSame('DIPROSES', $order->fresh()->status);
        $this->assertSame(9, (int) $product->fresh()->ketersediaan_dasar);
    }

    public function test_webhook_expire_releases_stock_and_marks_order_expired(): void
    {
        $this->configureMidtransKeys();

        $customer = Pengguna::factory()->customer()->create();
        $category = Kategori::create(['nama' => 'Atribut']);
        $product = Produk::create([
            'nama' => 'Lanyard Expire',
            'deskripsi' => 'Lanyard uji',
            'status' => 'AKTIF',
            'harga_dasar' => 15000,
            'ketersediaan_dasar' => 8,
            'id_kategori' => $category->id_kategori,
        ]);
        $batch = Batch::create([
            'nama' => 'Batch Expire',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(5),
            'status' => 'ACTIVE',
        ]);
        $bp = $batch->batchProduk()->create(['id_produk' => $product->id_produk, 'kuota' => 20, 'ketersediaan' => true]);

        $order = Pesanan::create([
            'kode_pesanan' => 'TA-MID-EXP',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 30000,
            'status' => Pesanan::WAITING,
            'batas_pembayaran' => now()->addMinutes(30),
            'id_pengguna' => $customer->id_pengguna,
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $product->nama,
            'jumlah' => 2,
            'harga_satuan' => 15000,
            'subtotal' => 30000,
            'id_pesanan' => $order->id_pesanan,
            'id_batch_produk' => $bp->id_batch_produk,
        ]);
        $payment = Pembayaran::create([
            'id_pesanan' => $order->id_pesanan,
            'jenis_pembayaran' => 'LUNAS',
            'metode_pembayaran' => 'midtrans',
            'gateway_provider' => 'midtrans',
            'gateway_order_id' => 'TA-MID-EXP-999',
            'snap_token' => 'snap-exp',
            'status' => 'MENUNGGU PEMBAYARAN',
            'nominal_pembayaran' => 30000,
            'diunggah_pada' => now(),
        ]);

        $sig = hash('sha512', 'TA-MID-EXP-999' . '202' . '30000.00' . 'SB-Mid-server-TESTKEY123');
        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => 'TA-MID-EXP-999',
            'status_code' => '202',
            'gross_amount' => '30000.00',
            'transaction_status' => 'expire',
            'signature_key' => $sig,
        ])->assertOk();

        $this->assertSame(Pesanan::EXPIRED, $order->fresh()->status);
        $this->assertSame('DITOLAK', $payment->fresh()->status);
        $this->assertSame(10, (int) $product->fresh()->ketersediaan_dasar);
    }

    public function test_admin_can_toggle_gateway_mode_between_manual_midtrans_and_hybrid(): void
    {
        $this->configureMidtransKeys();
        $admin = Pengguna::factory()->admin()->create();
        $customer = Pengguna::factory()->customer()->create();

        $order = Pesanan::create([
            'kode_pesanan' => 'TA-HYBRID-01',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 20000,
            'status' => Pesanan::WAITING,
            'batas_pembayaran' => now()->addMinutes(30),
            'tujuan_pembayaran' => ['bank' => 'BCA', 'account' => '112233', 'recipient' => 'Panitia', 'demo' => false],
            'id_pengguna' => $customer->id_pengguna,
        ]);

        // Set mode = midtrans saja -> form upload manual disembunyikan.
        $this->actingAs($admin)->put(route('admin.pembayaran.method.update'), [
            'bank' => 'BCA',
            'account' => '112233',
            'recipient' => 'Panitia',
            'gateway_mode' => 'midtrans',
        ])->assertRedirect(route('admin.pembayaran.index'));

        $this->actingAs($customer)->get(route('orders.mine.show', $order))
            ->assertOk()
            ->assertSee('Bayar via Midtrans')
            ->assertDontSee('Unggah bukti pembayaran manual');

        // Set mode = manual saja -> tombol Midtrans disembunyikan.
        $this->actingAs($admin)->put(route('admin.pembayaran.method.update'), [
            'bank' => 'BCA',
            'account' => '112233',
            'recipient' => 'Panitia',
            'gateway_mode' => 'manual',
        ])->assertRedirect(route('admin.pembayaran.index'));

        $this->actingAs($customer)->get(route('orders.mine.show', $order))
            ->assertOk()
            ->assertSee('Unggah bukti pembayaran manual')
            ->assertDontSee('Bayar via Midtrans');
    }
}
