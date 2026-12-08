<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\PengajuanCustom;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomRequestAndFaqTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_faqs_and_cannot_submit_custom_request(): void
    {
        $this->get(route('custom-requests.index'))
            ->assertOk()
            ->assertSee('FAQ (Pertanyaan Umum)')
            ->assertSee('Bagaimana cara mengajukan produk custom');

        $this->post(route('custom-requests.store'), [
            'nama_produk' => 'Totebag Fakultas',
            'deskripsi' => 'Totebag kanvas tebal sablon 2 sisi',
            'jumlah_estimasi' => 50,
        ])->assertRedirect(route('login'));
    }

    public function test_customer_can_submit_custom_request_and_chat_with_admin_with_ownership_guard(): void
    {
        Storage::fake('local');

        $owner = Pengguna::factory()->customer()->create(['nama' => 'Maba Pengaju']);
        $other = Pengguna::factory()->customer()->create();
        $admin = Pengguna::factory()->admin()->create(['nama' => 'Panitia Admin']);

        $this->actingAs($owner)
            ->post(route('custom-requests.store'), [
                'nama_produk' => 'Lanyard Vokasi Custom',
                'kategori_usulan' => 'Atribut',
                'deskripsi' => 'Lanyard tisu lebar 2cm cetak full color bolak-balik.',
                'jumlah_estimasi' => 30,
                'referensi_desain' => UploadedFile::fake()->image('desain.png'),
            ])
            ->assertRedirect();

        $pengajuan = PengajuanCustom::firstOrFail();
        $this->assertSame('DIAJUKAN', $pengajuan->status);
        Storage::disk('local')->assertExists($pengajuan->referensi_desain);

        // Pemilik dapat membuka detail & mengirim pesan chat.
        $this->actingAs($owner)
            ->post(route('custom-requests.messages.store', $pengajuan), [
                'pesan' => 'Apakah bisa selesai sebelum hari H?',
            ])
            ->assertRedirect(route('custom-requests.show', $pengajuan));

        // Pelanggan lain ditolak 404 & dilarang akses halaman admin (403).
        $this->actingAs($other)->get(route('custom-requests.show', $pengajuan))->assertNotFound();
        $this->actingAs($other)->get(route('admin.pengajuan-custom.index'))->assertForbidden();

        // Admin meninjau, memberi estimasi, dan membalas chat.
        $this->actingAs($admin)
            ->patch(route('admin.pengajuan-custom.update', $pengajuan), [
                'status' => 'DISETUJUI',
                'estimasi_harga' => 18000,
                'catatan_admin' => 'Disetujui untuk produksi batch berikutnya.',
            ])
            ->assertRedirect(route('admin.pengajuan-custom.show', $pengajuan));

        $this->actingAs($admin)
            ->post(route('admin.pengajuan-custom.messages.store', $pengajuan), [
                'pesan' => 'Bisa kak, estimasi 5 hari kerja.',
            ])
            ->assertRedirect(route('admin.pengajuan-custom.show', $pengajuan));

        $this->actingAs($owner)
            ->get(route('custom-requests.show', $pengajuan))
            ->assertOk()
            ->assertSee('DISETUJUI')
            ->assertSee('Rp 18.000')
            ->assertSee('Apakah bisa selesai sebelum hari H?')
            ->assertSee('Bisa kak, estimasi 5 hari kerja.');
    }

    public function test_admin_can_manage_faqs(): void
    {
        $admin = Pengguna::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.faq.store'), [
                'kategori' => 'Custom',
                'pertanyaan' => 'Minimal order custom berapa unit?',
                'jawaban' => 'Minimal 20 unit per desain.',
                'urutan' => 5,
            ])
            ->assertRedirect(route('admin.pengajuan-custom.index'));

        $faq = Faq::where('pertanyaan', 'Minimal order custom berapa unit?')->firstOrFail();

        $this->get(route('custom-requests.index'))
            ->assertOk()
            ->assertSee('Minimal order custom berapa unit?')
            ->assertSee('Minimal 20 unit per desain.');

        $this->actingAs($admin)
            ->delete(route('admin.faq.destroy', $faq))
            ->assertRedirect(route('admin.pengajuan-custom.index'));

        $this->assertDatabaseMissing('faqs', ['id_faq' => $faq->id_faq]);
    }
}
