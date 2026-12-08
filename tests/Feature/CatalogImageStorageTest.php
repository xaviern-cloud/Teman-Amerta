<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Pengguna;
use App\Models\Produk;
use App\Services\CloudinaryCatalogClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class CatalogImageStorageTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $media = []): Produk
    {
        return Produk::create([
            'nama' => 'Pin kampus', 'deskripsi' => 'Pin edisi orientasi',
            'status' => 'AKTIF', 'harga_dasar' => 1000, 'ketersediaan_dasar' => 25,
            'id_kategori' => Kategori::create(['nama' => 'Atribut'])->getKey(),
        ] + $media);
    }

    private function attributes(Produk $product): array
    {
        return $product->only(['nama', 'deskripsi', 'status', 'harga_dasar', 'ketersediaan_dasar', 'id_kategori']);
    }

    public function test_local_upload_and_removal_use_the_existing_admin_form(): void
    {
        $this->withoutVite();
        Storage::fake('public');
        config(['catalog-images.provider' => 'local']);
        $product = $this->product();
        $route = route('admin.produk.update', $product);
        $data = $this->attributes($product);

        $this->actingAs(Pengguna::factory()->customer()->create())->put($route, $data)->assertForbidden();
        $this->actingAs(Pengguna::factory()->admin()->create())->put($route, $data + [
            'gambar' => UploadedFile::fake()->image('pin.png'),
        ])->assertRedirect(route('admin.produk.index'));
        $path = $product->fresh()->gambar;
        Storage::disk('public')->assertExists($path);
        $this->get(route('pages.catalog.photo', $product))->assertOk();
        $this->get(route('admin.produk.edit', $product))->assertOk()->assertSee('Hapus foto saat ini');

        $this->put($route, $data + ['hapus_gambar' => 1])->assertRedirect(route('admin.produk.index'));
        $this->assertNull($product->fresh()->imageUrl());
        Storage::disk('public')->assertMissing($path);
    }

    public function test_cloud_replacement_commits_metadata_before_deleting_the_old_asset(): void
    {
        $this->withoutVite();
        config(['catalog-images.provider' => 'cloudinary']);
        $old = 'temanamerta/catalog/old';
        $product = $this->product([
            'gambar_public_id' => $old,
            'gambar_secure_url' => 'https://res.cloudinary.com/demo/image/upload/v1/'.$old.'.png',
        ]);
        $client = $this->mock(CloudinaryCatalogClient::class);
        $uploaded = null;
        $client->shouldReceive('upload')->once()->andReturnUsing(function (string $path, string $id) use (&$uploaded, $product, $old) {
            $this->assertFileExists($path);
            $this->assertSame($old, $product->fresh()->gambar_public_id);
            $uploaded = $id;

            return 'https://res.cloudinary.com/demo/image/upload/v2/'.$id.'.png';
        });
        $client->shouldReceive('destroy')->once()->with($old)->andReturnUsing(function () use ($product, &$uploaded) {
            $this->assertSame($uploaded, $product->fresh()->gambar_public_id);
        });

        $this->actingAs(Pengguna::factory()->admin()->create())->put(route('admin.produk.update', $product), $this->attributes($product) + [
            'gambar' => UploadedFile::fake()->image('baru.png'),
        ])->assertRedirect(route('admin.produk.index'));

        $fresh = $product->fresh();
        $this->assertSame($uploaded, $fresh->gambar_public_id);
        $this->assertStringContainsString('c_limit,w_640,h_640,q_auto,f_auto', $fresh->imageUrl());
        $this->get(route('pages.catalog.photo', $fresh))->assertRedirect($fresh->cloudImageUrl(1400));
        $this->get(route('pages.catalog.index'))->assertOk()->assertSee($fresh->imageUrl());
    }

    public function test_failed_upload_leaves_the_previous_local_image_attached(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('produk/saved.png', 'existing file');
        $product = $this->product(['gambar' => 'produk/saved.png']);
        config(['catalog-images.provider' => 'cloudinary']);
        $client = $this->mock(CloudinaryCatalogClient::class);
        $client->shouldReceive('upload')->once()->andThrow(new RuntimeException('Remote unavailable'));
        $client->shouldReceive('destroy')->once()->withArgs(fn ($id) => str_starts_with($id, 'temanamerta/catalog/'));

        $this->actingAs(Pengguna::factory()->admin()->create())->put(route('admin.produk.update', $product), $this->attributes($product) + [
            'gambar' => UploadedFile::fake()->image('baru.png'),
        ])->assertSessionHasErrors('gambar');
        $this->assertSame('produk/saved.png', $product->fresh()->gambar);
        $this->assertNull($product->fresh()->gambar_public_id);
        Storage::disk('public')->assertExists('produk/saved.png');
    }

    public function test_migration_can_preview_and_copy_without_removing_the_source(): void
    {
        Storage::fake('public');
        $fixture = UploadedFile::fake()->image('lama.png')->store('produk', 'public');
        $product = $this->product(['gambar' => $fixture]);
        $client = $this->mock(CloudinaryCatalogClient::class);
        $client->shouldReceive('upload')->once()->andReturnUsing(
            fn ($path, $id) => 'https://res.cloudinary.com/demo/image/upload/v3/'.$id.'.png'
        );

        $this->artisan('katalog:migrasi-foto', ['--dry-run' => true, '--produk' => (string) $product->getKey()])
            ->expectsOutputToContain('foto siap disalin')->assertSuccessful();
        $this->assertNull($product->fresh()->gambar_public_id);

        config(['catalog-images.provider' => 'cloudinary', 'catalog-images.cloudinary_url' => 'cloudinary://test:test@demo']);
        $this->artisan('katalog:migrasi-foto')->expectsOutputToContain('Disalin: 1')->assertSuccessful();
        $this->artisan('katalog:migrasi-foto')->expectsOutputToContain('Disalin: 0')->assertSuccessful();
        $this->assertNotNull($product->fresh()->gambar_secure_url);
        $this->assertSame($fixture, $product->fresh()->gambar);
        Storage::disk('public')->assertExists($fixture);
    }
}
