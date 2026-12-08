<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\ItemPesanan;
use App\Models\Kategori;
use App\Models\PaymentWebhookLog;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Services\PaymentReservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransPaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    private function configureMidtransKeys(): void
    {
        config([
            'payment.midtrans.merchant_id' => 'G123456789',
            'payment.midtrans.server_key' => 'SB-Mid-server-TESTKEY123',
            'payment.midtrans.client_key' => 'SB-Mid-client-TESTKEY123',
            'payment.midtrans.signature_secret_key' => 'SB-Mid-sig-SECRETKEY999',
            'payment.midtrans.is_production' => false,
        ]);
    }

    private function makeOrder(Pengguna $customer, int $qty = 1, int $stock = 9, string $code = 'TA-MID-01'): array
    {
        $category = Kategori::firstOrCreate(['nama' => 'Atribut']);
        $product = Produk::create([
            'nama' => 'Topi Midtrans',
            'deskripsi' => 'Topi uji',
            'status' => 'AKTIF',
            'harga_dasar' => 30000,
            'ketersediaan_dasar' => $stock,
            'id_kategori' => $category->id_kategori,
        ]);
        $batch = Batch::create([
            'nama' => 'Batch Midtrans',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(5),
            'status' => 'ACTIVE',
        ]);
        $bp = $batch->batchProduk()->create(['id_produk' => $product->id_produk, 'kuota' => 20, 'ketersediaan' => true]);

        $total = 30000 * $qty;
        $order = Pesanan::create([
            'kode_pesanan' => $code,
            'tanggal_pesanan' => now(),
            'total_pembayaran' => $total,
            'status' => Pesanan::WAITING,
            'batas_pembayaran' => now()->addMinutes(30),
            'tujuan_pembayaran' => ['bank' => 'Bank Simulasi', 'account' => '001', 'recipient' => 'Panitia', 'demo' => true],
            'id_pengguna' => $customer->id_pengguna,
        ]);
        ItemPesanan::create([
            'nama_produk_transaksi' => $product->nama,
            'jumlah' => $qty,
            'harga_satuan' => 30000,
            'subtotal' => $total,
            'id_pesanan' => $order->id_pesanan,
            'id_batch_produk' => $bp->id_batch_produk,
        ]);

        return [$order, $product, $bp];
    }

    private function signature(string $orderId, string $statusCode, string $grossAmount): string
    {
        return hash('sha512', $orderId . $statusCode . $grossAmount . 'SB-Mid-sig-SECRETKEY999');
    }

    public function test_customer_can_initiate_midtrans_snap_reuse_active_token_and_webhook_settlement_verifies_via_get_status(): void
    {
        $this->configureMidtransKeys();
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-abc-123',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-abc-123',
            ], 201),
            'https://api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'order_id' => 'TA-MID-01-STATIC',
                'transaction_id' => 'tx-mid-001',
                'status_code' => '200',
                'transaction_status' => 'settlement',
                'payment_type' => 'qris',
                'gross_amount' => '30000.00',
                'currency' => 'IDR',
                'settlement_time' => now()->toDateTimeString(),
            ], 200),
        ]);

        $customer = Pengguna::factory()->customer()->create();
        $otherCustomer = Pengguna::factory()->customer()->create();
        [$order, $product] = $this->makeOrder($customer);

        // Pelanggan lain tidak dapat membayar pesanan milik orang lain.
        $this->actingAs($otherCustomer)
            ->post(route('orders.payment.midtrans', $order))
            ->assertNotFound();

        // Inisiasi pertama membuat 1 payment attempt.
        $this->actingAs($customer)
            ->post(route('orders.payment.midtrans', $order), ['channel' => 'qris'])
            ->assertRedirect(route('orders.mine.show', $order))
            ->assertSessionHas('success');

        // Inisiasi kedua menggunakan kembali snap_token yang masih aktif (tidak membuat tagihan ganda).
        $this->actingAs($customer)
            ->post(route('orders.payment.midtrans', $order))
            ->assertRedirect(route('orders.mine.show', $order));

        $this->assertSame(1, Pembayaran::where('id_pesanan', $order->id_pesanan)->count());
        $payment = Pembayaran::where('id_pesanan', $order->id_pesanan)->firstOrFail();
        $this->assertSame('midtrans', $payment->metode_pembayaran);
        $this->assertSame('snap-token-abc-123', $payment->snap_token);

        $this->actingAs($customer)
            ->get(route('orders.mine.show', $order))
            ->assertOk()
            ->assertSee('Lanjutkan Pembayaran Midtrans');

        // Signature dengan server_key lama (bukan signature_secret_key) ditolak 403.
        $wrongSig = hash('sha512', $payment->gateway_order_id . '200' . '30000.00' . 'SB-Mid-server-TESTKEY123');
        $this->postJson(route('api.webhooks.midtrans'), [
            'order_id' => $payment->gateway_order_id,
            'status_code' => '200',
            'gross_amount' => '30000.00',
            'transaction_status' => 'settlement',
            'signature_key' => $wrongSig,
        ])->assertForbidden();

        // Webhook settlement valid diverifikasi melalui GET Status API & memproses pesanan.
        $sig = $this->signature($payment->gateway_order_id, '200', '30000.00');
        $this->postJson(route('api.webhooks.midtrans'), [
            'order_id' => $payment->gateway_order_id,
            'status_code' => '200',
            'gross_amount' => '30000.00',
            'currency' => 'IDR',
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'signature_key' => $sig,
        ])->assertOk();

        $freshPayment = $payment->fresh();
        $this->assertSame('TERVERIFIKASI', $freshPayment->status);
        $this->assertSame('qris', $freshPayment->payment_method);
        $this->assertSame('tx-mid-001', $freshPayment->gateway_transaction_id);
        $this->assertNotNull($freshPayment->paid_at);
        $this->assertSame('DIPROSES', $order->fresh()->status);
        $this->assertSame(9, (int) $product->fresh()->ketersediaan_dasar);

        // Out-of-order pending webhook tidak menurunkan status yang sudah TERVERIFIKASI.
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'order_id' => $payment->gateway_order_id,
                'transaction_id' => 'tx-mid-001',
                'status_code' => '201',
                'transaction_status' => 'pending',
                'payment_type' => 'qris',
                'gross_amount' => '30000.00',
                'currency' => 'IDR',
            ], 200),
        ]);
        $pendingSig = $this->signature($payment->gateway_order_id, '201', '30000.00');
        $this->postJson(route('api.webhooks.midtrans'), [
            'order_id' => $payment->gateway_order_id,
            'status_code' => '201',
            'gross_amount' => '30000.00',
            'transaction_status' => 'pending',
            'signature_key' => $pendingSig,
        ])->assertOk();

        $this->assertSame('TERVERIFIKASI', $payment->fresh()->status);
        $this->assertGreaterThanOrEqual(2, PaymentWebhookLog::count());
    }

    public function test_webhook_rejects_mismatched_gross_amount_currency_and_unknown_order(): void
    {
        $this->configureMidtransKeys();
        $customer = Pengguna::factory()->customer()->create();
        [$order] = $this->makeOrder($customer);

        $payment = Pembayaran::create([
            'id_pesanan' => $order->id_pesanan,
            'jenis_pembayaran' => 'LUNAS',
            'metode_pembayaran' => 'midtrans',
            'gateway_provider' => 'midtrans',
            'gateway_order_id' => 'TA-MISMATCH-1',
            'status' => 'MENUNGGU PEMBAYARAN',
            'nominal_pembayaran' => 30000,
            'diunggah_pada' => now(),
        ]);

        // Unknown order ID -> 404.
        $this->postJson(route('api.webhooks.midtrans'), [
            'order_id' => 'TA-UNKNOWN-999',
            'status_code' => '200',
            'gross_amount' => '30000.00',
            'transaction_status' => 'settlement',
            'signature_key' => $this->signature('TA-UNKNOWN-999', '200', '30000.00'),
        ])->assertNotFound();

        // Mismatched currency -> 422.
        $this->postJson(route('api.webhooks.midtrans'), [
            'order_id' => 'TA-MISMATCH-1',
            'status_code' => '200',
            'gross_amount' => '30000.00',
            'currency' => 'USD',
            'transaction_status' => 'settlement',
            'signature_key' => $this->signature('TA-MISMATCH-1', '200', '30000.00'),
        ])->assertUnprocessable();

        // Mismatched gross_amount -> 422 + needs_reconciliation.
        $this->postJson(route('api.webhooks.midtrans'), [
            'order_id' => 'TA-MISMATCH-1',
            'status_code' => '200',
            'gross_amount' => '10000.00',
            'currency' => 'IDR',
            'transaction_status' => 'settlement',
            'signature_key' => $this->signature('TA-MISMATCH-1', '200', '10000.00'),
        ])->assertUnprocessable();

        $this->assertTrue($payment->fresh()->needs_reconciliation);
        $this->assertSame('MENUNGGU PEMBAYARAN', $payment->fresh()->status);
    }

    public function test_webhook_expire_releases_stock_and_marks_order_expired(): void
    {
        $this->configureMidtransKeys();
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/TA-MID-EXP-999/status' => Http::response([
                'order_id' => 'TA-MID-EXP-999',
                'transaction_id' => 'tx-exp-999',
                'status_code' => '202',
                'transaction_status' => 'expire',
                'gross_amount' => '60000.00',
                'currency' => 'IDR',
            ], 200),
        ]);

        $customer = Pengguna::factory()->customer()->create();
        [$order, $product] = $this->makeOrder($customer, qty: 2, stock: 8, code: 'TA-MID-EXP');

        $payment = Pembayaran::create([
            'id_pesanan' => $order->id_pesanan,
            'jenis_pembayaran' => 'LUNAS',
            'metode_pembayaran' => 'midtrans',
            'gateway_provider' => 'midtrans',
            'gateway_order_id' => 'TA-MID-EXP-999',
            'snap_token' => 'snap-exp',
            'status' => 'MENUNGGU PEMBAYARAN',
            'nominal_pembayaran' => 60000,
            'diunggah_pada' => now(),
        ]);

        $sig = $this->signature('TA-MID-EXP-999', '202', '60000.00');
        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => 'TA-MID-EXP-999',
            'status_code' => '202',
            'gross_amount' => '60000.00',
            'transaction_status' => 'expire',
            'signature_key' => $sig,
        ])->assertOk();

        $this->assertSame(Pesanan::EXPIRED, $order->fresh()->status);
        $this->assertSame('DITOLAK', $payment->fresh()->status);
        $this->assertSame(10, (int) $product->fresh()->ketersediaan_dasar);
    }

    public function test_expire_due_checks_midtrans_status_handles_404_and_protects_paid_or_timeout_orders(): void
    {
        $this->configureMidtransKeys();

        // Case 1: GET Status 404 (Snap belum dipilih) & batas waktu lewat -> expire & release stock.
        $customer = Pengguna::factory()->customer()->create();
        [$order404, $product404] = $this->makeOrder($customer, qty: 2, stock: 8, code: 'TA-EXP-404');
        $order404->update(['batas_pembayaran' => now()->subMinutes(5)]);
        Pembayaran::create([
            'id_pesanan' => $order404->id_pesanan,
            'jenis_pembayaran' => 'LUNAS',
            'metode_pembayaran' => 'midtrans',
            'gateway_provider' => 'midtrans',
            'gateway_order_id' => 'TA-EXP-404-1',
            'snap_token' => 'snap-404',
            'status' => 'MENUNGGU PEMBAYARAN',
            'nominal_pembayaran' => 60000,
            'diunggah_pada' => now()->subMinutes(35),
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/TA-EXP-404-1/status' => Http::response(['status_code' => '404'], 404),
            'https://api.sandbox.midtrans.com/v2/TA-EXP-404-1/expire' => Http::response(['status_code' => '404'], 404),
        ]);

        PaymentReservation::expireDue();

        $this->assertSame(Pesanan::EXPIRED, $order404->fresh()->status);
        $this->assertSame(10, (int) $product404->fresh()->ketersediaan_dasar);

        // Case 2: API timeout -> JANGAN lepaskan stok secara tidak aman, tandai needs_reconciliation.
        [$orderTimeout, $productTimeout] = $this->makeOrder($customer, qty: 1, stock: 5, code: 'TA-EXP-TMO');
        $orderTimeout->update(['batas_pembayaran' => now()->subMinutes(5)]);
        $payTimeout = Pembayaran::create([
            'id_pesanan' => $orderTimeout->id_pesanan,
            'jenis_pembayaran' => 'LUNAS',
            'metode_pembayaran' => 'midtrans',
            'gateway_provider' => 'midtrans',
            'gateway_order_id' => 'TA-EXP-TMO-1',
            'snap_token' => 'snap-tmo',
            'status' => 'MENUNGGU PEMBAYARAN',
            'nominal_pembayaran' => 30000,
            'diunggah_pada' => now()->subMinutes(35),
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/TA-EXP-TMO-1/status' => function () {
                throw new ConnectionException('Connection timed out');
            },
        ]);

        PaymentReservation::expireDue();

        $this->assertSame(Pesanan::WAITING, $orderTimeout->fresh()->status);
        $this->assertSame(5, (int) $productTimeout->fresh()->ketersediaan_dasar);
        $this->assertTrue($payTimeout->fresh()->needs_reconciliation);
    }

    public function test_late_payment_after_expired_order_flags_reconciliation_instead_of_corrupting_stock(): void
    {
        $this->configureMidtransKeys();
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/TA-LATE-1/status' => Http::response([
                'order_id' => 'TA-LATE-1',
                'transaction_id' => 'tx-late-1',
                'status_code' => '200',
                'transaction_status' => 'settlement',
                'payment_type' => 'qris',
                'gross_amount' => '30000.00',
                'currency' => 'IDR',
            ], 200),
        ]);

        $customer = Pengguna::factory()->customer()->create();
        [$order, $product] = $this->makeOrder($customer, qty: 1, stock: 10, code: 'TA-LATE');
        $order->update(['status' => Pesanan::EXPIRED]);

        $payment = Pembayaran::create([
            'id_pesanan' => $order->id_pesanan,
            'jenis_pembayaran' => 'LUNAS',
            'metode_pembayaran' => 'midtrans',
            'gateway_provider' => 'midtrans',
            'gateway_order_id' => 'TA-LATE-1',
            'status' => 'DITOLAK',
            'nominal_pembayaran' => 30000,
            'diunggah_pada' => now()->subHour(),
        ]);

        $sig = $this->signature('TA-LATE-1', '200', '30000.00');
        $this->postJson(route('api.webhooks.midtrans'), [
            'order_id' => 'TA-LATE-1',
            'status_code' => '200',
            'gross_amount' => '30000.00',
            'transaction_status' => 'settlement',
            'signature_key' => $sig,
        ])->assertOk();

        $this->assertTrue($payment->fresh()->needs_reconciliation);
        $this->assertSame(Pesanan::EXPIRED, $order->fresh()->status);
        $this->assertSame(10, (int) $product->fresh()->ketersediaan_dasar);
    }

    public function test_admin_monitoring_sync_reconcile_and_customer_refresh_work_and_manual_approve_is_blocked_for_midtrans(): void
    {
        $this->configureMidtransKeys();
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/TA-SYNC-1/status' => Http::response([
                'order_id' => 'TA-SYNC-1',
                'transaction_id' => 'tx-sync-1',
                'status_code' => '200',
                'transaction_status' => 'settlement',
                'payment_type' => 'qris',
                'gross_amount' => '30000.00',
                'currency' => 'IDR',
            ], 200),
        ]);

        $admin = Pengguna::factory()->admin()->create();
        $customer = Pengguna::factory()->customer()->create();
        [$order] = $this->makeOrder($customer, qty: 1, stock: 9, code: 'TA-SYNC');

        $payment = Pembayaran::create([
            'id_pesanan' => $order->id_pesanan,
            'jenis_pembayaran' => 'LUNAS',
            'metode_pembayaran' => 'midtrans',
            'gateway_provider' => 'midtrans',
            'gateway_order_id' => 'TA-SYNC-1',
            'snap_token' => 'snap-sync-1',
            'status' => 'MENUNGGU PEMBAYARAN',
            'nominal_pembayaran' => 30000,
            'diunggah_pada' => now(),
        ]);

        // Customer tidak bisa akses monitoring admin.
        $this->actingAs($customer)
            ->get(route('admin.pembayaran.index'))
            ->assertForbidden();

        // Admin tidak boleh approve pembayaran Midtrans secara manual.
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.approve', $payment))
            ->assertStatus(422);

        // Customer bisa refresh status ke Midtrans API.
        $this->actingAs($customer)
            ->post(route('orders.payment.midtrans.refresh', $order))
            ->assertRedirect(route('orders.mine.show', $order))
            ->assertSessionHas('success');

        $this->assertSame('TERVERIFIKASI', $payment->fresh()->status);
        $this->assertSame('DIPROSES', $order->fresh()->status);

        // Admin bisa lihat di halaman monitoring dan resolve rekonsiliasi.
        $payment->update(['needs_reconciliation' => true, 'reconciliation_note' => 'Uji rekonsiliasi']);
        $this->actingAs($admin)
            ->get(route('admin.pembayaran.index', ['provider' => 'midtrans', 'status' => 'reconciliation']))
            ->assertOk()
            ->assertSee('TA-SYNC-1');

        $this->actingAs($admin)
            ->post(route('admin.pembayaran.reconcile', $payment), ['reconciliation_note' => 'Sudah dicek di Midtrans'])
            ->assertRedirect(route('admin.pembayaran.index'));

        $this->assertFalse($payment->fresh()->needs_reconciliation);
    }

    public function test_admin_can_toggle_gateway_mode_between_manual_midtrans_and_hybrid(): void
    {
        $this->configureMidtransKeys();
        $admin = Pengguna::factory()->admin()->create();
        $customer = Pengguna::factory()->customer()->create();

        [$order] = $this->makeOrder($customer, code: 'TA-HYBRID-01');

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
