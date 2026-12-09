<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\ItemPesanan;
use App\Models\Kategori;
use App\Models\KolomKustom;
use App\Models\NilaiKustomPesanan;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\TemplateKustom;
use App\Services\Media\PrivateFileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class StorageAndMediaSprint5Test extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_access_own_personalization_file_and_idor_is_blocked(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('custom-order-files/unit1-photo.jpg', 'fake-image-bytes');

        $owner = Pengguna::factory()->customer()->create();
        $stranger = Pengguna::factory()->customer()->create();
        $category = Kategori::firstOrCreate(['nama' => 'ID Card']);
        $product = Produk::create([
            'nama' => 'ID Card Maba',
            'deskripsi' => 'ID Card',
            'status' => 'AKTIF',
            'harga_dasar' => 25000,
            'id_kategori' => $category->id_kategori,
        ]);
        $batch = Batch::create([
            'nama' => 'Batch 1',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(5),
            'status' => 'ACTIVE',
        ]);
        $bp = $batch->batchProduk()->create(['id_produk' => $product->id_produk, 'kuota' => 50, 'ketersediaan' => true]);
        $template = TemplateKustom::create([
            'id_produk' => $product->id_produk,
            'nama_template' => 'Template ID Card',
            'jenis_template' => 'ID_CARD',
            'tahun' => 2026,
            'status' => 'AKTIF',
        ]);
        $field = KolomKustom::create([
            'id_template_kustom' => $template->id_template_kustom,
            'nama_kolom' => 'Pas Foto',
            'tipe_masukan' => 'file',
            'wajib' => true,
            'urutan_tampil' => 1,
        ]);
        $order = Pesanan::create([
            'kode_pesanan' => 'TA-PRIV-01',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 25000,
            'status' => 'DIPROSES',
            'id_pengguna' => $owner->id_pengguna,
        ]);
        $item = ItemPesanan::create([
            'nama_produk_transaksi' => $product->nama,
            'jumlah' => 1,
            'harga_satuan' => 25000,
            'subtotal' => 25000,
            'id_pesanan' => $order->id_pesanan,
            'id_batch_produk' => $bp->id_batch_produk,
            'id_template_kustom' => $template->id_template_kustom,
        ]);
        $nilai = NilaiKustomPesanan::create([
            'nomor_unit' => 1,
            'nama_kolom_transaksi' => 'Pas Foto',
            'referensi_berkas' => 'custom-order-files/unit1-photo.jpg',
            'id_kolom_kustom' => $field->id_kolom_kustom,
            'id_item_pesanan' => $item->id_item_pesanan,
            'tipe_masukan_transaksi' => 'file',
        ]);

        // Owner dapat mengakses berkasnya sendiri.
        $this->actingAs($owner)
            ->get(route('orders.custom-file.download', $nilai))
            ->assertOk();

        // Customer lain ditolak (IDOR protection).
        $this->actingAs($stranger)
            ->get(route('orders.custom-file.download', $nilai))
            ->assertNotFound();

        // Path traversal ditolak oleh PrivateFileService.
        $service = app(PrivateFileService::class);
        $this->assertFalse($service->exists('../.env'));
        $this->assertFalse($service->exists('..\\config\\app.php'));
    }

    public function test_admin_can_store_private_guidebook_and_bulk_download_batch_zip_with_missing_file_report(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Storage::fake('temp');

        $admin = Pengguna::factory()->admin()->create();
        $customer = Pengguna::factory()->customer()->create();
        $category = Kategori::firstOrCreate(['nama' => 'Atribut']);
        $product = Produk::create([
            'nama' => 'Lanyard Custom',
            'deskripsi' => 'Lanyard',
            'status' => 'AKTIF',
            'harga_dasar' => 20000,
            'id_kategori' => $category->id_kategori,
        ]);
        $batch = Batch::create([
            'nama' => 'Batch Produksi 1',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(5),
            'status' => 'ACTIVE',
        ]);
        $bp = $batch->batchProduk()->create(['id_produk' => $product->id_produk, 'kuota' => 30, 'ketersediaan' => true]);

        // Upload guidebook -> tersimpan di private disk (local), bukan public.
        $pdf = UploadedFile::fake()->create('panduan.pdf', 120, 'application/pdf');
        $this->actingAs($admin)->post(route('admin.template-kustom.store'), [
            'id_produk' => $product->id_produk,
            'nama_template' => 'Template Lanyard',
            'jenis_template' => 'ATRIBUT',
            'fakultas' => 'FST',
            'tahun' => 2026,
            'status' => 'AKTIF',
            'guidebook' => $pdf,
            'fields' => [
                ['nama_kolom' => 'Pas Foto', 'tipe_masukan' => 'file', 'wajib' => '1', 'urutan_tampil' => 1],
            ],
        ])->assertRedirect(route('admin.template-kustom.index'));

        $template = TemplateKustom::firstOrFail();
        Storage::disk('local')->assertExists($template->guidebook);
        Storage::disk('public')->assertMissing($template->guidebook);

        $field = $template->kolomKustom()->firstOrFail();
        Storage::disk('local')->put('custom-order-files/ok-foto.jpg', 'jpg-bytes');

        $order = Pesanan::create([
            'kode_pesanan' => 'TA-ZIP-01',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 40000,
            'status' => 'DIPROSES',
            'id_pengguna' => $customer->id_pengguna,
        ]);
        $item = ItemPesanan::create([
            'nama_produk_transaksi' => $product->nama,
            'jumlah' => 2,
            'harga_satuan' => 20000,
            'subtotal' => 40000,
            'id_pesanan' => $order->id_pesanan,
            'id_batch_produk' => $bp->id_batch_produk,
            'id_template_kustom' => $template->id_template_kustom,
        ]);
        NilaiKustomPesanan::create([
            'nomor_unit' => 1,
            'nama_kolom_transaksi' => 'Pas Foto',
            'referensi_berkas' => 'custom-order-files/ok-foto.jpg',
            'id_kolom_kustom' => $field->id_kolom_kustom,
            'id_item_pesanan' => $item->id_item_pesanan,
            'tipe_masukan_transaksi' => 'file',
        ]);
        NilaiKustomPesanan::create([
            'nomor_unit' => 2,
            'nama_kolom_transaksi' => 'Pas Foto',
            'referensi_berkas' => 'custom-order-files/missing-foto.jpg',
            'id_kolom_kustom' => $field->id_kolom_kustom,
            'id_item_pesanan' => $item->id_item_pesanan,
            'tipe_masukan_transaksi' => 'file',
        ]);

        // Customer tidak boleh mengakses bulk download Admin.
        $this->actingAs($customer)
            ->post(route('admin.pesanan.bulk-download'), ['id_batch' => $batch->id_batch])
            ->assertForbidden();

        // Admin mengunduh ZIP produksi per batch.
        $response = $this->actingAs($admin)
            ->post(route('admin.pesanan.bulk-download'), ['id_batch' => $batch->id_batch]);
        $response->assertOk();
        $zipPath = $response->getFile()->getPathname();

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zipPath) === true);
        $this->assertNotFalse($zip->locateName('data-pesanan.csv'));
        $this->assertNotFalse($zip->locateName('missing-files.txt'));
        $itemFolder = sprintf('TA-ZIP-01/item-%02d', $item->id_item_pesanan);
        $this->assertNotFalse($zip->locateName($itemFolder . '/unit-01/Pas-Foto.jpg'));
        $this->assertNotFalse($zip->locateName($itemFolder . '/unit-02/data-personalisasi.txt'));
        $zip->close();
    }

    public function test_media_migrate_public_dry_run_and_media_cleanup_preserve_active_files(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        Storage::fake('temp');

        $category = Kategori::firstOrCreate(['nama' => 'Kit']);
        $product = Produk::create([
            'nama' => 'Kit Ospek',
            'deskripsi' => 'Kit',
            'status' => 'AKTIF',
            'harga_dasar' => 50000,
            'gambar' => 'produk/kit.png',
            'id_kategori' => $category->id_kategori,
        ]);
        Storage::disk('public')->put('produk/kit.png', UploadedFile::fake()->image('kit.png', 400, 400)->getContent());

        // Dry-run tidak mengubah database.
        $this->artisan('media:migrate-public', ['--dry-run' => true, '--limit' => 10])
            ->assertSuccessful();
        $this->assertNull($product->fresh()->gambar_public_id);

        // File aktif di private storage & file temp baru tidak dihapus oleh media:cleanup;
        // File temp lama dihapus.
        Storage::disk('local')->put('custom-order-files/active-order.jpg', 'keep-me');
        Storage::disk('temp')->put('exports/recent.zip', 'keep-recent');
        Storage::disk('temp')->put('exports/expired.zip', 'delete-old');
        touch(Storage::disk('temp')->path('exports/expired.zip'), now()->subHours(48)->getTimestamp());

        $this->artisan('media:cleanup', ['--dry-run' => true])->assertSuccessful();
        Storage::disk('temp')->assertExists('exports/expired.zip');

        $this->artisan('media:cleanup')->assertSuccessful();
        Storage::disk('temp')->assertMissing('exports/expired.zip');
        Storage::disk('temp')->assertExists('exports/recent.zip');
        Storage::disk('local')->assertExists('custom-order-files/active-order.jpg');
    }

    public function test_admin_dashboard_displays_storage_monitoring_without_exposing_secrets(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        config(['catalog-images.cloudinary_url' => 'cloudinary://APIKEY123:SUPERSECRET999@demo-cloud']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Monitoring Storage')
            ->assertDontSee('SUPERSECRET999');
    }
}
