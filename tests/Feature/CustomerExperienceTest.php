<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\ItemPesanan;
use App\Models\Kategori;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\UlasanProduk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerExperienceTest extends TestCase
{
    use RefreshDatabase;

    private function purchase(Pengguna $buyer, bool $paid = true): array
    {
        $category = Kategori::firstOrCreate(['nama' => 'Atribut']);
        $product = Produk::create([
            'nama' => 'Pin Amerta', 'deskripsi' => 'Pin kampus', 'status' => 'AKTIF',
            'harga_dasar' => 1000, 'ketersediaan_dasar' => 10, 'id_kategori' => $category->getKey(),
        ]);
        $batch = Batch::create([
            'nama' => 'Batch Uji', 'status' => 'ACTIVE', 'tanggal_mulai' => now()->subDay(), 'tanggal_selesai' => now()->addDay(),
        ]);
        $link = $batch->batchProduk()->create(['id_produk' => $product->getKey(), 'kuota' => 20, 'ketersediaan' => true]);
        $order = Pesanan::create([
            'id_pengguna' => $buyer->getKey(), 'kode_pesanan' => fake()->unique()->uuid(),
            'tanggal_pesanan' => now(), 'status' => 'SELESAI', 'total_pembayaran' => 2000,
        ]);
        $item = ItemPesanan::create([
            'id_pesanan' => $order->getKey(), 'id_batch_produk' => $link->getKey(),
            'nama_produk_transaksi' => $product->nama, 'jumlah' => 2, 'harga_satuan' => 1000, 'subtotal' => 2000,
        ]);
        if ($paid) {
            Pembayaran::create([
                'id_pesanan' => $order->getKey(), 'status' => 'TERVERIFIKASI',
                'nominal_pembayaran' => 2000, 'jenis_pembayaran' => 'LUNAS', 'bukti_pembayaran' => 'bukti.png',
            ]);
        }

        return [$order, $item, $product];
    }

    public function test_verified_item_review_is_editable_private_when_hidden_and_restorable(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        $buyer = Pengguna::factory()->customer()->create(['nama' => 'Nama Privat']);
        $other = Pengguna::factory()->customer()->create();
        $admin = Pengguna::factory()->admin()->create();
        [$order, $item, $product] = $this->purchase($buyer);
        [$unpaid, $unpaidItem] = $this->purchase($buyer, false);
        $action = route('orders.reviews.store', $order);
        $payload = ['id_item_pesanan' => $item->getKey(), 'rating' => 5, 'anonim' => 1, 'komentar' => '<script>test()</script>'];

        $this->post($action, $payload)->assertRedirect(route('login'));
        $this->actingAs($other)->post($action, $payload)->assertNotFound();
        $this->actingAs($buyer)->post(route('orders.reviews.store', $unpaid), [
            'id_item_pesanan' => $unpaidItem->getKey(), 'rating' => 4,
        ])->assertSessionHasErrors('ulasan');
        $this->get(route('orders.mine.show', $order))->assertOk()->assertSee('Kirim ulasan');
        $this->post($action, array_replace($payload, ['rating' => 6]))->assertSessionHasErrors('rating');
        $this->post($action, $payload + ['foto' => UploadedFile::fake()->create('foto.svg', 10, 'image/svg+xml')])->assertSessionHasErrors('foto');
        $this->post($action, $payload + ['foto' => UploadedFile::fake()->image('pin.png')])->assertRedirect(route('orders.mine.show', $order));
        $review = UlasanProduk::firstOrFail();
        Storage::disk('local')->assertExists($review->foto);
        $photo = route('reviews.photo', $review);
        $this->post($action, array_replace($payload, ['rating' => 4, 'verified' => false, 'status' => 'HIDDEN']))->assertRedirect();
        $this->assertDatabaseCount('ulasan_produk', 1);
        $this->assertSame('PUBLISHED', $review->fresh()->status);
        $this->assertSame(4, $review->fresh()->rating);

        $this->actingAs($other)->get(route('pages.catalog.show', $product))->assertOk()
            ->assertSee('Pembelian terverifikasi')->assertSee('Pembeli anonim')->assertSee('4,0 / 5')
            ->assertSee('&lt;script&gt;test()&lt;/script&gt;', false)->assertDontSee('<script>test()</script>', false)
            ->assertDontSee($buyer->email)->assertDontSee('Nama Privat');
        $this->get(route('pages.catalog.show', [$product, 'bintang' => 1]))->assertSee('Tidak ada ulasan yang sesuai');
        $this->get($photo)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get(route('admin.pengalaman.reviews'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.pengalaman.reviews'))->assertOk();
        $this->patch(route('admin.pengalaman.moderate', $review), [
            'status' => 'HIDDEN', 'kategori' => 'privasi', 'alasan' => 'Foto memuat data pribadi.', 'rating' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('moderasi_ulasan', ['id_ulasan' => $review->getKey(), 'moderator_id' => $admin->getKey(), 'status' => 'HIDDEN']);
        $this->assertSame(4, $review->fresh()->rating);
        $this->actingAs($other)->get($photo)->assertNotFound();
        $this->get(route('pages.catalog.show', $product))->assertOk()->assertDontSee('Pembelian terverifikasi')->assertDontSee('4,0 / 5');
        $this->get(route('pages.catalog.index'))->assertOk()->assertDontSee('4,0');

        $this->actingAs($admin)->patch(route('admin.pengalaman.moderate', $review), [
            'status' => 'PUBLISHED', 'kategori' => 'pemulihan', 'alasan' => 'Pemeriksaan konten selesai.',
        ])->assertRedirect();
        $this->assertDatabaseCount('moderasi_ulasan', 2);
        $this->actingAs($other)->get($photo)->assertOk();
        $this->delete(route('orders.reviews.destroy', [$order, $review]))->assertNotFound();
        $this->actingAs($buyer)->delete(route('orders.reviews.destroy', [$order, $review]))->assertRedirect();
        $this->assertSoftDeleted($review);
        Storage::disk('local')->assertMissing($review->foto);
    }

    public function test_second_item_of_same_product_can_be_reviewed_and_refund_excludes_public_rating(): void
    {
        $this->withoutVite();
        $buyer = Pengguna::factory()->customer()->create();
        [$order, $item, $product] = $this->purchase($buyer);
        $second = $item->replicate();
        $second->save();
        $this->actingAs($buyer);
        foreach ([$item, $second] as $line) {
            $this->post(route('orders.reviews.store', $order), ['id_item_pesanan' => $line->getKey(), 'rating' => 3])->assertRedirect();
        }
        $this->assertDatabaseCount('ulasan_produk', 2);
        $this->get(route('pages.catalog.show', $product))->assertSee('2 ulasan');
        $order->update(['status_refund' => 'SUDAH DIKEMBALIKAN']);
        $this->get(route('pages.catalog.show', $product))->assertDontSee('Pembelian terverifikasi');
        $this->post(route('orders.reviews.store', $order), ['id_item_pesanan' => $item->getKey(), 'rating' => 4])->assertSessionHasErrors('ulasan');
    }

    public function test_service_feedback_is_private_and_admin_can_follow_up(): void
    {
        $this->withoutVite();
        $owner = Pengguna::factory()->customer()->create();
        $other = Pengguna::factory()->customer()->create();
        [$order, , $product] = $this->purchase($owner);
        $route = route('orders.feedback.store', $order);
        $this->actingAs($other)->post($route, ['rating' => 2])->assertNotFound();
        $this->actingAs($owner)->post($route, ['rating' => 2, 'kritik' => 'Catatan Internal'])->assertRedirect();
        $this->post($route, ['rating' => 4, 'kritik' => 'Catatan Internal'])->assertRedirect();
        $this->assertDatabaseCount('feedback_layanan', 1);
        $feedback = $order->feedbackLayanan()->firstOrFail();
        $this->assertSame(4, $feedback->rating);
        $this->get(route('orders.feedback.index'))->assertSee('Catatan Internal');
        $this->get(route('pages.catalog.show', $product))->assertDontSee('Catatan Internal')->assertSee('Belum ada feedback pembeli');
        $this->actingAs($other)->get(route('orders.feedback.index'))->assertDontSee('Catatan Internal');
        $this->patch(route('admin.pengalaman.update-feedback', $feedback), ['status' => 'RESOLVED'])->assertForbidden();
        $this->actingAs(Pengguna::factory()->admin()->create())->get(route('admin.pengalaman.overview'))->assertOk()
            ->assertSee('Rata-rata kepuasan layanan');
        $this->get(route('admin.pengalaman.feedback', ['rating' => 4]))->assertOk()->assertSee('Catatan Internal');
        $this->patch(route('admin.pengalaman.update-feedback', $feedback), ['status' => 'RESOLVED', 'tanggapan' => 'Sudah ditindaklanjuti'])->assertRedirect();
        $this->actingAs($owner)->get(route('orders.feedback.index'))->assertSee('Sudah ditindaklanjuti');
    }
}
