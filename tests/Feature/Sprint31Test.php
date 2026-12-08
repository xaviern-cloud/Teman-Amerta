<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class Sprint31Test extends TestCase
{
    use RefreshDatabase;

    public function test_preview_is_admin_owned_and_confirmation_is_atomic_and_idempotent(): void
    {
        $this->withoutVite();
        $customer = Pengguna::factory()->customer()->create();
        $admin = Pengguna::factory()->admin()->create();
        $other = Pengguna::factory()->admin()->create();
        $data = ['modul' => 'kategori', 'berkas' => UploadedFile::fake()->createWithContent(
            'kategori.csv', "nama,deskripsi\nPin Orientasi,Keterangan\nPin Orientasi,Duplikat\n",
        )];

        $this->actingAs($customer)->post(route('admin.import.upload'), $data)->assertForbidden();
        $preview = $this->actingAs($admin)->post(route('admin.import.upload'), $data)->assertRedirect()->headers->get('Location');
        $token = basename($preview);

        $this->assertDatabaseMissing('kategori', ['nama' => 'Pin Orientasi']);
        $this->actingAs($other)->get($preview)->assertNotFound();
        $this->actingAs($admin)->get($preview)->assertOk()->assertSee('Konfirmasi impor')->assertSee('Duplikat di file');
        $this->get(route('admin.import.errors', $token))->assertDownload('laporan-error-import.csv');
        $this->from($preview)->post(route('admin.import.confirm', $token), ['konfirmasi' => 1, 'strategi' => 'baru'])
            ->assertSessionHasErrors('import');
        $this->assertDatabaseMissing('kategori', ['nama' => 'Pin Orientasi']);

        $this->post(route('admin.import.confirm', $token), ['konfirmasi' => 1, 'strategi' => 'lewati'])->assertSessionHas('success');
        $this->assertDatabaseHas('kategori', ['nama' => 'Pin Orientasi', 'deskripsi' => 'Keterangan']);
        $this->assertDatabaseHas('riwayat_import', ['id' => $token, 'berhasil' => 1, 'dilewati' => 1]);
        $this->post(route('admin.import.confirm', $token), ['konfirmasi' => 1, 'strategi' => 'lewati'])->assertSessionHas('import_error');
        $this->assertDatabaseCount('riwayat_import', 1);
    }

    public function test_xlsx_template_and_values_round_trip(): void
    {
        $this->withoutVite();
        $this->actingAs(Pengguna::factory()->admin()->create());
        $this->get(route('admin.import.download', ['kategori', 'csv']))->assertDownload('template-kategori.csv');
        $template = $this->get(route('admin.import.download', ['kategori', 'xlsx']))->assertDownload('template-kategori.xlsx')->streamedContent();
        $this->assertStringStartsWith('PK', $template);

        $path = tempnam(sys_get_temp_dir(), 'amerta-xlsx');
        try {
            $writer = new Writer;
            $writer->openToFile($path);
            $writer->addRow(Row::fromValues(['nama', 'deskripsi']));
            $writer->addRow(Row::fromValues(['Kategori Excel', 'Hasil impor XLSX']));
            $writer->close();
            $preview = $this->post(route('admin.import.upload'), [
                'modul' => 'kategori', 'berkas' => new UploadedFile($path, 'kategori.xlsx', null, null, true),
            ])->assertSessionHasNoErrors()->assertRedirect()->headers->get('Location');
            $this->post(route('admin.import.confirm', basename($preview)), ['konfirmasi' => 1, 'strategi' => 'baru'])
                ->assertSessionHas('success');
            $this->assertDatabaseHas('kategori', ['nama' => 'Kategori Excel']);
        } finally {
            unlink($path);
        }
    }

    public function test_related_modules_import_with_external_codes_and_reject_invalid_references_atomically(): void
    {
        $this->actingAs(Pengguna::factory()->admin()->create());
        $upload = function (string $module, string $csv): string {
            return basename($this->post(route('admin.import.upload'), [
                'modul' => $module, 'berkas' => UploadedFile::fake()->createWithContent("$module.csv", $csv),
            ])->assertSessionHasNoErrors()->assertRedirect()->headers->get('Location'));
        };
        $confirm = function (string $token, string $strategy = 'baru') {
            return $this->from(route('admin.import.preview', $token))
                ->post(route('admin.import.confirm', $token), ['konfirmasi' => 1, 'strategi' => $strategy]);
        };

        $confirm($upload('kategori', "nama,deskripsi\nPerlengkapan S31,Umum\n"))->assertSessionHas('success');
        $products = "kode,kategori,nama,deskripsi,harga_dasar,ketersediaan_dasar,status\n";
        $confirm($upload('produk', $products."S31-A,Perlengkapan S31,Pin,Pin logam,2000.25,12,AKTIF\nS31-B,Perlengkapan S31,Tali,Tali biru,3000,20,AKTIF\n"))
            ->assertSessionHas('success');
        $confirm($upload('produk', $products."S31-A,Perlengkapan S31,Pin,Ubah deskripsi,2000.25,12,AKTIF\n"), 'perbarui')
            ->assertSessionHas('success');
        $this->assertDatabaseHas('produk', ['kode_import' => 'S31-A', 'deskripsi' => 'Ubah deskripsi']);

        $variants = "kode_produk,nama,harga,ketersediaan\n";
        $confirm($upload('varian', $variants."S31-A,Ukuran M,2250,10\nTidakAda,Ukuran L,2300,8\n"))->assertSessionHasErrors('import');
        $this->assertDatabaseMissing('varian_produk', ['nama' => 'Ukuran M']);
        $confirm($upload('varian', $variants."S31-A,Ukuran M,2250,10\n"))->assertSessionHas('success');
        $confirm($upload('batch', "kode,nama,tanggal_mulai,tanggal_selesai,status,kode_produk,kuota,ketersediaan\nS31-BAT,Batch S31,2027-01-05,2027-01-15,UPCOMING,S31-A,30,1\n"))
            ->assertSessionHas('success');
        $confirm($upload('batch-produk', "kode_batch,kode_produk,kuota,ketersediaan\nS31-BAT,S31-B,10,1\n"))->assertSessionHas('success');
        $confirm($upload('template', "kode,kode_produk,nama_template,jenis_template,fakultas,tahun,status,nama_kolom_awal,tipe_masukan,wajib,opsi\nS31-TPL,S31-A,Identitas,ID CARD,,2027,NONAKTIF,Nama,text,1,\n"))
            ->assertSessionHas('success');
        $confirm($upload('kolom', "kode,kode_template,nama_kolom,tipe_masukan,wajib,urutan_tampil,petunjuk,opsi\nS31-KLM,S31-TPL,Ukuran,select,1,2,Pilih ukuran,S|M|L\n"))->assertSessionHas('success');
        $confirm($upload('faq', "kode,pertanyaan,jawaban,kategori,urutan,aktif\nS31-FAQ,Kapan tersedia?,Besok,Katalog,10,0\n"))->assertSessionHas('success');
        $this->assertDatabaseHas('faqs', ['kode_import' => 'S31-FAQ', 'aktif' => false]);
    }

    public function test_catalog_preferences_are_whitelisted_and_global_search_respects_access_and_faq_visibility(): void
    {
        $this->withoutVite();
        $catalog = route('pages.catalog.index');
        $this->get($catalog.'?tampilan=list&jumlah=24&q=TidakAdaYa')->assertOk()
            ->assertViewHas('viewMode', 'list')->assertViewHas('perPage', 24)->assertSee('0 produk ditemukan');
        $this->get($catalog.'?tampilan=admin&jumlah=100000')->assertOk()
            ->assertViewHas('viewMode', 'list')->assertViewHas('perPage', 24);

        $faq = Faq::create(['pertanyaan' => 'Kapan pengambilan pin?', 'jawaban' => 'Besok pagi.', 'kategori' => 'pengambilan', 'aktif' => true, 'urutan' => 1]);
        Faq::create(['pertanyaan' => 'Pengambilan internal', 'jawaban' => 'Internal', 'kategori' => 'pengambilan', 'aktif' => false, 'urutan' => 2]);
        $this->getJson(route('website.search', ['q' => 'pengambilan']))
            ->assertOk()->assertJsonFragment(['url' => route('custom-requests.index').'#faq-'.$faq->getKey()])
            ->assertJsonMissing(['title' => 'Pengambilan internal']);
        $this->getJson(route('website.search', ['q' => 'profil']))->assertExactJson(['results' => []]);
        $this->actingAs(Pengguna::factory()->customer()->create())->getJson(route('website.search', ['q' => 'profil']))
            ->assertJsonFragment(['url' => route('profile.edit')]);
    }
}
