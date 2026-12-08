<?php

namespace Tests\Feature\Admin;

use App\Models\Batch;
use App\Models\BatchProduk;
use App\Models\ItemPesanan;
use App\Models\Kategori;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * B09 – Uji transisi dan tampilan serah terima T4
 *
 * Target verifikasi:
 * 1. Urutan DIPROSES → SIAP DIAMBIL → SELESAI konsisten di tampilan admin & pemilik
 * 2. Status lintas tahap (DIPROSES → SELESAI langsung, dll.) ditolak
 * 3. Jadwal akhir lebih awal dari mulai atau sudah lewat ditolak
 * 4. Perubahan ulang setelah SELESAI ditolak & tidak menimpa petugas/waktu pertama
 * 5. Pelanggan lain tidak bisa membaca detail/lokasi pesanan milik pemesan (404)
 * 6. Pelacakan Guest menampilkan ringkasan status tanpa membocorkan lokasi/kontak privat
 */
class OrderFulfillmentTransitionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function buatAdmin(string $suffix = 'b09'): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Admin B09 '.$suffix,
            'email' => "admin_b09_{$suffix}@test.local",
            'password' => bcrypt('password'),
            'peran' => 'ADMIN',
            'no_hp' => '0813333'.str_pad(substr($suffix, 0, 4), 4, '0'),
        ]);
    }

    private function buatPelanggan(string $suffix = 'b09'): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Pelanggan B09 '.$suffix,
            'email' => "pelanggan_b09_{$suffix}@test.local",
            'password' => bcrypt('password'),
            'peran' => 'CUSTOMER',
            'no_hp' => '0824444'.str_pad(substr($suffix, 0, 4), 4, '0'),
        ]);
    }

    private function buatPesanan(Pengguna $pelanggan, string $status = 'DIPROSES'): Pesanan
    {
        $kategori = Kategori::create(['nama' => 'Kat B09 '.uniqid()]);
        $produk = Produk::create([
            'nama' => 'Jaket Amerta '.uniqid(),
            'deskripsi' => 'Produk uji B09',
            'harga_dasar' => 150000,
            'ketersediaan_dasar' => 10,
            'status' => 'AKTIF',
            'id_kategori' => $kategori->id_kategori,
        ]);
        $batch = Batch::create([
            'nama' => 'Batch B09',
            'status' => 'ACTIVE',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addMonth(),
        ]);
        $batchProduk = BatchProduk::create([
            'id_produk' => $produk->id_produk,
            'id_batch' => $batch->id_batch,
            'ketersediaan' => true,
            'kuota' => 50,
        ]);

        $pesanan = Pesanan::create([
            'kode_pesanan' => 'TA-B09-'.strtoupper(substr(uniqid(), -6)),
            'tanggal_pesanan' => now()->subHours(2),
            'total_pembayaran' => 150000,
            'status' => $status,
            'id_pengguna' => $pelanggan->id_pengguna,
            'batas_pembayaran' => now()->addDay(),
            'tujuan_pembayaran' => json_encode(['bank' => 'BCA', 'nomor' => '1234567890']),
        ]);

        ItemPesanan::create([
            'nama_produk_transaksi' => $produk->nama,
            'harga_satuan' => 150000,
            'jumlah' => 1,
            'subtotal' => 150000,
            'id_pesanan' => $pesanan->id_pesanan,
            'id_batch_produk' => $batchProduk->id_batch_produk,
        ]);

        return $pesanan;
    }

    public function test_urutan_diproses_siap_diambil_selesai_konsisten_di_admin_dan_pemilik(): void
    {
        $admin = $this->buatAdmin('urut');
        $pemilik = $this->buatPelanggan('pemilik');
        $pesanan = $this->buatPesanan($pemilik, 'DIPROSES');

        $mulai = now('Asia/Jakarta')->addDay()->format('Y-m-d\TH:i');
        $akhir = now('Asia/Jakarta')->addDay()->addHours(4)->format('Y-m-d\TH:i');

        // Tahap 1: DIPROSES -> SIAP DIAMBIL
        $this->actingAs($admin)
            ->patch(route('admin.pesanan.status', $pesanan), [
                'status' => 'SIAP DIAMBIL',
                'lokasi_ambil' => 'Booth TemanAmerta Kampus C',
                'mulai_ambil' => $mulai,
                'akhir_ambil' => $akhir,
                'kontak_ambil' => '081234567899 (Safa)',
            ])
            ->assertRedirect(route('admin.pesanan.show', $pesanan));

        // Tampilan pemilik menampilkan lokasi, jadwal, dan kontak
        $this->actingAs($pemilik)
            ->get(route('orders.mine.show', $pesanan))
            ->assertOk()
            ->assertSee('SIAP DIAMBIL')
            ->assertSee('Booth TemanAmerta Kampus C')
            ->assertSee('081234567899 (Safa)');

        // Tampilan admin konsisten
        $this->actingAs($admin)
            ->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('SIAP DIAMBIL')
            ->assertSee('Booth TemanAmerta Kampus C');

        // Tahap 2: SIAP DIAMBIL -> SELESAI
        $this->actingAs($admin)
            ->patch(route('admin.pesanan.status', $pesanan), [
                'status' => 'SELESAI',
            ])
            ->assertRedirect(route('admin.pesanan.show', $pesanan));

        // Tampilan pemilik & admin konsisten pada SELESAI
        $this->actingAs($pemilik)
            ->get(route('orders.mine.show', $pesanan))
            ->assertOk()
            ->assertSee('SELESAI')
            ->assertSee('Panitia telah mengonfirmasi barang sudah diambil');

        $this->actingAs($admin)
            ->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('SELESAI')
            ->assertSee('Realisasi serah terima')
            ->assertSee($admin->nama);
    }

    public function test_status_lintas_tahap_ditolak(): void
    {
        $admin = $this->buatAdmin('lintas');
        $pemilik = $this->buatPelanggan('lintas');
        $pesanan = $this->buatPesanan($pemilik, 'DIPROSES');

        // DIPROSES langsung ke SELESAI tanpa melalui SIAP DIAMBIL harus ditolak
        $this->actingAs($admin)
            ->patch(route('admin.pesanan.status', $pesanan), [
                'status' => 'SELESAI',
            ])
            ->assertSessionHasErrors('status');

        $pesanan->refresh();
        $this->assertSame('DIPROSES', $pesanan->status);
        $this->assertNull($pesanan->diserahkan_oleh);
        $this->assertNull($pesanan->diserahkan_pada);
    }

    public function test_jadwal_akhir_lebih_awal_atau_lewat_ditolak(): void
    {
        $admin = $this->buatAdmin('jadwal');
        $pemilik = $this->buatPelanggan('jadwal');
        $pesanan = $this->buatPesanan($pemilik, 'DIPROSES');

        $mulai = now('Asia/Jakarta')->addDays(2)->format('Y-m-d\TH:i');
        $akhirLebihAwal = now('Asia/Jakarta')->addDay()->format('Y-m-d\TH:i');

        // Akhir lebih awal dari mulai
        $this->actingAs($admin)
            ->patch(route('admin.pesanan.status', $pesanan), [
                'status' => 'SIAP DIAMBIL',
                'lokasi_ambil' => 'Sekretariat',
                'mulai_ambil' => $mulai,
                'akhir_ambil' => $akhirLebihAwal,
                'kontak_ambil' => '0812000000',
            ])
            ->assertSessionHasErrors('akhir_ambil');

        $this->assertSame('DIPROSES', $pesanan->fresh()->status);

        // Akhir sudah lewat (isPast)
        $mulaiLampau = now('Asia/Jakarta')->subDays(2)->format('Y-m-d\TH:i');
        $akhirLampau = now('Asia/Jakarta')->subDay()->format('Y-m-d\TH:i');

        $this->actingAs($admin)
            ->patch(route('admin.pesanan.status', $pesanan), [
                'status' => 'SIAP DIAMBIL',
                'lokasi_ambil' => 'Sekretariat',
                'mulai_ambil' => $mulaiLampau,
                'akhir_ambil' => $akhirLampau,
                'kontak_ambil' => '0812000000',
            ])
            ->assertSessionHasErrors('akhir_ambil');

        $this->assertSame('DIPROSES', $pesanan->fresh()->status);
    }

    public function test_perubahan_ulang_setelah_selesai_ditolak_dan_tidak_menimpa_petugas_waktu_pertama(): void
    {
        $admin1 = $this->buatAdmin('pertama');
        $admin2 = $this->buatAdmin('kedua');
        $pemilik = $this->buatPelanggan('ulang');
        $pesanan = $this->buatPesanan($pemilik, 'SIAP DIAMBIL');

        // Admin 1 menandai SELESAI pertama kali
        $this->actingAs($admin1)
            ->patch(route('admin.pesanan.status', $pesanan), [
                'status' => 'SELESAI',
            ])
            ->assertRedirect();

        $pesanan->refresh();
        $petugasPertama = $pesanan->diserahkan_oleh;
        $waktuPertama = $pesanan->diserahkan_pada;
        $this->assertSame($admin1->id_pengguna, (int) $petugasPertama);
        $this->assertNotNull($waktuPertama);

        // Admin 2 mencoba mengulang SELESAI
        $this->actingAs($admin2)
            ->patch(route('admin.pesanan.status', $pesanan), [
                'status' => 'SELESAI',
            ])
            ->assertSessionHasErrors('status');

        // Admin 2 mencoba membatalkan pesanan yang sudah SELESAI
        $this->actingAs($admin2)
            ->patch(route('admin.pesanan.status', $pesanan), [
                'status' => 'DIBATALKAN',
                'alasan_batal' => 'Percobaan pembatalan setelah selesai.',
            ])
            ->assertSessionHasErrors('status');

        $pesanan->refresh();
        $this->assertSame('SELESAI', $pesanan->status);
        $this->assertSame($petugasPertama, $pesanan->diserahkan_oleh);
        $this->assertEquals($waktuPertama, $pesanan->diserahkan_pada);
        $this->assertNull($pesanan->dibatalkan_oleh);
    }

    public function test_hak_baca_pelanggan_lain_dan_ringkasan_pelacakan_guest(): void
    {
        $admin = $this->buatAdmin('akses');
        $pemilik = $this->buatPelanggan('owner');
        $pelangganLain = $this->buatPelanggan('other');
        $pesanan = $this->buatPesanan($pemilik, 'DIPROSES');

        $mulai = now('Asia/Jakarta')->addDay()->format('Y-m-d\TH:i');
        $akhir = now('Asia/Jakarta')->addDay()->addHours(2)->format('Y-m-d\TH:i');

        $this->actingAs($admin)
            ->patch(route('admin.pesanan.status', $pesanan), [
                'status' => 'SIAP DIAMBIL',
                'lokasi_ambil' => 'Ruang Rahasia Panitia 101',
                'mulai_ambil' => $mulai,
                'akhir_ambil' => $akhir,
                'kontak_ambil' => '081999888777',
            ]);

        // Pelanggan lain tidak dapat melihat detail/lokasi pesanan milik pemilik
        $this->actingAs($pelangganLain)
            ->get(route('orders.mine.show', $pesanan))
            ->assertNotFound();

        // Guest melacak pesanan melihat status & ringkasan barang, tanpa lokasi/kontak privat
        $this->post(route('orders.track'), [
            'kode_pesanan' => $pesanan->kode_pesanan,
        ])
            ->assertOk()
            ->assertSee($pesanan->kode_pesanan)
            ->assertSee('SIAP DIAMBIL')
            ->assertSee('Buka Pesanan saya dengan akun pemesan untuk melihat rincian pengambilan.')
            ->assertDontSee('Ruang Rahasia Panitia 101')
            ->assertDontSee('081999888777');
    }
}
