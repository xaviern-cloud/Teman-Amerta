<?php

namespace Tests\Feature\Admin;

use App\Models\Pengguna;
use App\Models\Pesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * B08 – Pencatatan waktu aktual dan petugas T4 pada pesanan
 *
 * Target verifikasi:
 * 1. Pesanan DIPROSES -> atur jadwal SIAP DIAMBIL (lokasi, mulai, akhir, kontak)
 *    tanpa mengisi diserahkan_pada / diserahkan_oleh
 * 2. Tandai SELESAI -> rekam FK petugas (diserahkan_oleh) dan waktu server (diserahkan_pada)
 *    sambil tetap membedakan jadwal pengambilan
 * 3. Admin penyerah != pemilik pesanan (diidentifikasi lewat FK, bukan menebak pemilik)
 * 4. Pembatalan mencatat aktor (dibatalkan_oleh) dan waktu (dibatalkan_pada) sendiri
 * 5. Data historis SELESAI tanpa bukti (null) tetap sah dan tampil dengan penanda jujur
 */
class OrderFulfillmentAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function buatAdmin(string $suffix = 'b08'): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Admin Petugas '.$suffix,
            'email' => "admin_b08_{$suffix}@test.local",
            'password' => bcrypt('password'),
            'peran' => 'ADMIN',
            'no_hp' => '0811111'.str_pad(substr($suffix, 0, 4), 4, '0'),
        ]);
    }

    private function buatPelanggan(string $suffix = 'b08'): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Pemesan '.$suffix,
            'email' => "pelanggan_b08_{$suffix}@test.local",
            'password' => bcrypt('password'),
            'peran' => 'CUSTOMER',
            'no_hp' => '0822222'.str_pad(substr($suffix, 0, 4), 4, '0'),
        ]);
    }

    private function buatPesananDiproses(Pengguna $pelanggan): Pesanan
    {
        return Pesanan::create([
            'kode_pesanan' => 'TST-B08-'.uniqid(),
            'tanggal_pesanan' => now()->subHour(),
            'total_pembayaran' => 125000,
            'status' => 'DIPROSES',
            'id_pengguna' => $pelanggan->id_pengguna,
            'batas_pembayaran' => now()->addDay(),
            'tujuan_pembayaran' => json_encode(['bank' => 'BCA', 'nomor' => '1234567890']),
        ]);
    }

    public function test_atur_jadwal_siap_diambil_lalu_selesai_mencatat_petugas_dan_waktu(): void
    {
        $admin = $this->buatAdmin('serah');
        $pelanggan = $this->buatPelanggan('serah');
        $pesanan = $this->buatPesananDiproses($pelanggan);

        $mulai = now('Asia/Jakarta')->addDay()->format('Y-m-d\TH:i');
        $akhir = now('Asia/Jakarta')->addDay()->addHours(3)->format('Y-m-d\TH:i');

        // 1. Atur jadwal SIAP DIAMBIL
        $this->actingAs($admin)
            ->patch(route('admin.pesanan.status', $pesanan), [
                'status' => 'SIAP DIAMBIL',
                'lokasi_ambil' => 'Sekretariat BEM Kampus B',
                'mulai_ambil' => $mulai,
                'akhir_ambil' => $akhir,
                'kontak_ambil' => '081234567890 (Panitia)',
            ])
            ->assertRedirect(route('admin.pesanan.show', $pesanan));

        $pesanan->refresh();
        $this->assertSame('SIAP DIAMBIL', $pesanan->status);
        $this->assertSame('Sekretariat BEM Kampus B', $pesanan->lokasi_ambil);
        $this->assertSame('081234567890 (Panitia)', $pesanan->kontak_ambil);
        $this->assertNotNull($pesanan->mulai_ambil);
        $this->assertNotNull($pesanan->akhir_ambil);
        $this->assertNull($pesanan->diserahkan_pada);
        $this->assertNull($pesanan->diserahkan_oleh);

        // 2. Tandai SELESAI
        $this->actingAs($admin)
            ->patch(route('admin.pesanan.status', $pesanan), [
                'status' => 'SELESAI',
            ])
            ->assertRedirect(route('admin.pesanan.show', $pesanan));

        $pesanan->refresh();
        $this->assertSame('SELESAI', $pesanan->status);
        $this->assertSame($admin->id_pengguna, (int) $pesanan->diserahkan_oleh);
        $this->assertNotSame((int) $pesanan->id_pengguna, (int) $pesanan->diserahkan_oleh);
        $this->assertNotNull($pesanan->diserahkan_pada);

        // Jadwal tetap tersimpan terpisah dari realisasi
        $this->assertSame('Sekretariat BEM Kampus B', $pesanan->lokasi_ambil);
        $this->assertSame('081234567890 (Panitia)', $pesanan->kontak_ambil);

        // View menampilkan petugas dan realisasi
        $this->actingAs($admin)
            ->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Realisasi serah terima')
            ->assertSee($admin->nama)
            ->assertSee('Sekretariat BEM Kampus B');
    }

    public function test_pembatalan_mencatat_aktor_dan_waktu_sendiri(): void
    {
        $admin = $this->buatAdmin('batal');
        $pelanggan = $this->buatPelanggan('batal');
        $pesanan = $this->buatPesananDiproses($pelanggan);

        $this->actingAs($admin)
            ->patch(route('admin.pesanan.status', $pesanan), [
                'status' => 'DIBATALKAN',
                'alasan_batal' => 'Stok dari vendor mengalami kerusakan.',
            ])
            ->assertRedirect(route('admin.pesanan.show', $pesanan));

        $pesanan->refresh();
        $this->assertSame('DIBATALKAN', $pesanan->status);
        $this->assertSame($admin->id_pengguna, (int) $pesanan->dibatalkan_oleh);
        $this->assertNotNull($pesanan->dibatalkan_pada);
        $this->assertNull($pesanan->diserahkan_oleh);
        $this->assertNull($pesanan->diserahkan_pada);

        $this->actingAs($admin)
            ->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Dibatalkan oleh '.$admin->nama);
    }

    public function test_data_historis_selesai_tanpa_petugas_tetap_valid_dan_jujur(): void
    {
        $admin = $this->buatAdmin('hist');
        $pelanggan = $this->buatPelanggan('hist');

        $pesanan = Pesanan::create([
            'kode_pesanan' => 'TST-B08-HIST',
            'tanggal_pesanan' => now()->subDays(10),
            'total_pembayaran' => 90000,
            'status' => 'SELESAI',
            'id_pengguna' => $pelanggan->id_pengguna,
            'batas_pembayaran' => now()->subDays(9),
            'tujuan_pembayaran' => json_encode(['bank' => 'BNI', 'nomor' => '0987654321']),
            'diserahkan_pada' => null,
            'diserahkan_oleh' => null,
        ]);

        $this->assertNull($pesanan->diserahkan_pada);
        $this->assertNull($pesanan->petugasSerahTerima);

        $this->actingAs($admin)
            ->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Belum tercatat (data historis)')
            ->assertSee('—');
    }
}
