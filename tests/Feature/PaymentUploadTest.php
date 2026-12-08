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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentUploadTest extends TestCase
{
    use RefreshDatabase;

    private function createOrderFor(Pengguna $owner, string $status = Pesanan::WAITING, ?int $minutesLeft = 60): array
    {
        $kategori = Kategori::firstOrCreate(['nama' => 'Atribut']);
        $produk = Produk::create([
            'nama' => 'Produk Bayar',
            'deskripsi' => 'Deskripsi',
            'status' => 'AKTIF',
            'harga_dasar' => 25000,
            'ketersediaan_dasar' => 10,
            'id_kategori' => $kategori->id_kategori,
        ]);
        $batch = Batch::create([
            'nama' => 'Batch Bayar',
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

        $order = Pesanan::create([
            'kode_pesanan' => 'TA-PAY-' . fake()->unique()->numerify('####'),
            'status' => $status,
            'total_pembayaran' => 50000,
            'tanggal_pesanan' => now(),
            'batas_pembayaran' => $minutesLeft !== null ? now()->addMinutes($minutesLeft) : null,
            'tujuan_pembayaran' => ['demo' => true, 'bank' => 'BCA', 'account' => '123', 'recipient' => 'Panitia'],
            'id_pengguna' => $owner->id_pengguna,
        ]);

        ItemPesanan::create([
            'id_pesanan' => $order->id_pesanan,
            'id_batch_produk' => $bp->id_batch_produk,
            'nama_produk_transaksi' => $produk->nama,
            'harga_satuan' => 25000,
            'jumlah' => 2,
            'subtotal' => 50000,
        ]);

        return [$order, $produk, $bp];
    }

    public function test_valid_upload_records_uploader_timestamp_amount_order_and_private_file(): void
    {
        Storage::fake('local');
        $owner = Pengguna::factory()->customer()->create(['nama' => 'Budi Pengunggah']);
        [$order] = $this->createOrderFor($owner);

        $this->actingAs($owner)
            ->post(route('orders.payment.resubmit', $order), [
                'payment_proof' => UploadedFile::fake()->image('bukti-valid.png'),
            ])
            ->assertRedirect(route('orders.mine.show', $order))
            ->assertSessionHas('success');

        $payment = Pembayaran::firstOrFail();
        $this->assertSame('MENUNGGU VERIFIKASI', $payment->status);
        $this->assertSame($owner->id_pengguna, $payment->diunggah_oleh);
        $this->assertSame($owner->id_pengguna, $payment->pengunggah->id_pengguna);
        $this->assertNotNull($payment->diunggah_pada);
        $this->assertEquals(50000.00, (float) $payment->nominal_pembayaran);
        $this->assertSame($order->id_pesanan, $payment->id_pesanan);
        $this->assertSame('MENUNGGU VERIFIKASI', $order->fresh()->status);
        Storage::disk('local')->assertExists($payment->bukti_pembayaran);
    }

    public function test_legacy_payment_without_uploader_is_still_readable(): void
    {
        $owner = Pengguna::factory()->customer()->create();
        [$order] = $this->createOrderFor($owner, 'MENUNGGU VERIFIKASI');

        Pembayaran::create([
            'bukti_pembayaran' => 'payment-proofs/legacy.jpg',
            'status' => 'MENUNGGU VERIFIKASI',
            'jenis_pembayaran' => 'LUNAS',
            'nominal_pembayaran' => 50000,
            'id_pesanan' => $order->id_pesanan,
            'diunggah_oleh' => null,
            'diunggah_pada' => now()->subDays(2),
        ]);

        $this->actingAs($owner)
            ->get(route('orders.mine.show', $order))
            ->assertOk()
            ->assertSee('Pengunggah tidak tercatat (data lama)');
    }

    public function test_invalid_format_oversize_expired_and_cross_owner_uploads_leave_no_orphan_record_or_file(): void
    {
        Storage::fake('local');
        $owner = Pengguna::factory()->customer()->create();
        $other = Pengguna::factory()->customer()->create();

        [$activeOrder] = $this->createOrderFor($owner, Pesanan::WAITING, 30);
        [$expiredOrder] = $this->createOrderFor($owner, Pesanan::WAITING, -10);

        // 1. Format ditolak (.pdf)
        $this->actingAs($owner)
            ->from(route('orders.mine.show', $activeOrder))
            ->post(route('orders.payment.resubmit', $activeOrder), [
                'payment_proof' => UploadedFile::fake()->create('bukan-gambar.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('payment_proof');

        // 2. Ukuran ditolak (> 5120 KB)
        $this->actingAs($owner)
            ->from(route('orders.mine.show', $activeOrder))
            ->post(route('orders.payment.resubmit', $activeOrder), [
                'payment_proof' => UploadedFile::fake()->image('terlalu-besar.jpg')->size(6000),
            ])
            ->assertSessionHasErrors('payment_proof');

        // 3. Pesanan kedaluwarsa (batas_pembayaran lewat)
        $this->actingAs($owner)
            ->from(route('orders.mine.show', $expiredOrder))
            ->post(route('orders.payment.resubmit', $expiredOrder), [
                'payment_proof' => UploadedFile::fake()->image('telat.jpg'),
            ])
            ->assertSessionHasErrors('payment_proof');

        // 4. Pesanan pelanggan lain -> 404
        $this->actingAs($other)
            ->post(route('orders.payment.resubmit', $activeOrder), [
                'payment_proof' => UploadedFile::fake()->image('orang-lain.jpg'),
            ])
            ->assertNotFound();

        $this->assertSame(0, Pembayaran::count());
        $this->assertSame([], Storage::disk('local')->allFiles('payment-proofs'));
    }

    public function test_replacement_upload_after_rejection_reserves_stock_and_records_uploader(): void
    {
        Storage::fake('local');
        $owner = Pengguna::factory()->customer()->create();
        [$order, $produk] = $this->createOrderFor($owner, 'PEMBAYARAN DITOLAK');

        $rejected = Pembayaran::create([
            'bukti_pembayaran' => 'payment-proofs/old-rejected.jpg',
            'status' => 'DITOLAK',
            'jenis_pembayaran' => 'LUNAS',
            'nominal_pembayaran' => 50000,
            'id_pesanan' => $order->id_pesanan,
            'diunggah_oleh' => $owner->id_pengguna,
            'diunggah_pada' => now()->subHour(),
            'catatan_verifikasi' => 'Nominal buram',
        ]);

        $this->actingAs($owner)
            ->post(route('orders.payment.resubmit', $order), [
                'payment_proof' => UploadedFile::fake()->image('pengganti.webp'),
            ])
            ->assertRedirect(route('orders.mine.show', $order))
            ->assertSessionHas('success');

        $this->assertSame(2, Pembayaran::count());
        $latest = Pembayaran::orderByDesc('id_pembayaran')->firstOrFail();
        $this->assertNotSame($rejected->id_pembayaran, $latest->id_pembayaran);
        $this->assertSame('MENUNGGU VERIFIKASI', $latest->status);
        $this->assertSame($owner->id_pengguna, $latest->diunggah_oleh);
        $this->assertSame(8, (int) $produk->fresh()->ketersediaan_dasar);
        $this->assertSame('MENUNGGU VERIFIKASI', $order->fresh()->status);
    }
}
