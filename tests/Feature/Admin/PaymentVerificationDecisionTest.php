<?php

namespace Tests\Feature\Admin;

use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Pesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * B05 – Pencatatan keputusan T3 (pemeriksa FK)
 *
 * Target:
 * - Approve & reject menyimpan diverifikasi_oleh = id admin yang login
 * - diverifikasi_oleh berbeda dari pengunggah (id_pengguna di pesanan)
 * - Riwayat lama (diverifikasi_oleh = null) tidak error saat diakses
 * - FK on-delete SET NULL: hapus admin → kolom menjadi null, bukan cascade
 * - Validasi: reject tanpa catatan ditolak; approve tanpa catatan diterima
 * - Guest dan Customer tidak bisa akses approve/reject (401/403)
 */
class PaymentVerificationDecisionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function buatAdmin(string $suffix = 'pemeriksa'): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Admin '.$suffix,
            'email' => "admin_{$suffix}@test.local",
            'password' => bcrypt('password'),
            'peran' => 'ADMIN',
            'no_hp' => '08100000001',
        ]);
    }

    private function buatPelanggan(string $suffix = 'beli'): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Pelanggan '.$suffix,
            'email' => "pelanggan_{$suffix}@test.local",
            'password' => bcrypt('password'),
            'peran' => 'CUSTOMER',
            'no_hp' => '08199999999',
        ]);
    }

    /**
     * Buat pesanan + pembayaran dalam status MENUNGGU VERIFIKASI.
     * Tidak perlu item_pesanan untuk pengujian keputusan pemeriksa.
     */
    private function buatPembayaranPending(Pengguna $pelanggan): array
    {
        $pesanan = Pesanan::create([
            'kode_pesanan' => 'TST-B05-'.uniqid(),
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 100000,
            'status' => 'MENUNGGU VERIFIKASI',
            'id_pengguna' => $pelanggan->id_pengguna,
            'batas_pembayaran' => now()->addDay(),
            'tujuan_pembayaran' => json_encode(['bank' => 'BCA', 'nomor' => '1234567890']),
        ]);

        $pembayaran = Pembayaran::create([
            'bukti_pembayaran' => 'bukti/test.jpg',
            'status' => 'MENUNGGU VERIFIKASI',
            'jenis_pembayaran' => 'TRANSFER',
            'nominal_pembayaran' => 100000,
            'id_pesanan' => $pesanan->id_pesanan,
            'diunggah_pada' => now(),
        ]);

        return [$pesanan, $pembayaran];
    }

    // ── 1. Approve menyimpan pemeriksa ────────────────────────────────────────

    public function test_approve_menyimpan_diverifikasi_oleh(): void
    {
        $admin = $this->buatAdmin();
        $pelanggan = $this->buatPelanggan();
        [, $pembayaran] = $this->buatPembayaranPending($pelanggan);

        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.approve', $pembayaran), [
                'catatan_verifikasi' => 'Bukti sesuai',
            ])
            ->assertRedirect();

        $pembayaran->refresh();
        $this->assertSame('TERVERIFIKASI', $pembayaran->status);
        $this->assertSame($admin->id_pengguna, (int) $pembayaran->diverifikasi_oleh);
        $this->assertNotNull($pembayaran->diverifikasi_pada);
    }

    // ── 2. Reject menyimpan pemeriksa ────────────────────────────────────────

    public function test_reject_menyimpan_diverifikasi_oleh(): void
    {
        $admin = $this->buatAdmin('penolak');
        $pelanggan = $this->buatPelanggan('ditolak');
        [$pesanan, $pembayaran] = $this->buatPembayaranPending($pelanggan);

        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.reject', $pembayaran), [
                'catatan_verifikasi' => 'Bukti tidak terbaca, harap unggah ulang.',
            ])
            ->assertRedirect();

        $pembayaran->refresh();
        $this->assertSame('DITOLAK', $pembayaran->status);
        $this->assertSame($admin->id_pengguna, (int) $pembayaran->diverifikasi_oleh);
        $this->assertNotNull($pembayaran->diverifikasi_pada);
    }

    // ── 3. Pemeriksa berbeda dari pengunggah (pemesan) ───────────────────────

    public function test_pemeriksa_berbeda_dari_pengunggah(): void
    {
        $admin = $this->buatAdmin('verifikator');
        $pelanggan = $this->buatPelanggan('pemesan');
        [, $pembayaran] = $this->buatPembayaranPending($pelanggan);

        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.approve', $pembayaran), [
                'catatan_verifikasi' => null,
            ]);

        $pembayaran->refresh();
        $pesanan = $pembayaran->pesanan;

        // Admin yang memeriksa ≠ pelanggan yang mengunggah
        $this->assertNotSame((int) $pembayaran->diverifikasi_oleh, (int) $pesanan->id_pengguna);
        $this->assertSame($admin->id_pengguna, (int) $pembayaran->diverifikasi_oleh);
    }

    // ── 4. Riwayat lama (diverifikasi_oleh = null) tidak error ───────────────

    public function test_riwayat_lama_null_tidak_error(): void
    {
        $pelanggan = $this->buatPelanggan('lama');
        $pesanan = Pesanan::create([
            'kode_pesanan' => 'TST-B05-LAMA',
            'tanggal_pesanan' => now()->subWeek(),
            'total_pembayaran' => 50000,
            'status' => 'DIPROSES',
            'id_pengguna' => $pelanggan->id_pengguna,
            'batas_pembayaran' => now()->subDays(5),
            'tujuan_pembayaran' => json_encode(['bank' => 'BNI', 'nomor' => '0987654321']),
        ]);

        // Simulasi record lama: diverifikasi_oleh sengaja dikosongkan
        $pembayaran = Pembayaran::create([
            'bukti_pembayaran' => 'bukti/lama.jpg',
            'status' => 'TERVERIFIKASI',
            'jenis_pembayaran' => 'TRANSFER',
            'nominal_pembayaran' => 50000,
            'id_pesanan' => $pesanan->id_pesanan,
            'diunggah_pada' => now()->subWeek(),
            'diverifikasi_pada' => now()->subDays(6),
            'diverifikasi_oleh' => null,   // sebelum fitur B05
        ]);

        $this->assertNull($pembayaran->diverifikasi_oleh);
        $this->assertNull($pembayaran->pemeriksa);   // relasi null aman
    }

    // ── 5. Reject tanpa catatan → validasi gagal ─────────────────────────────

    public function test_reject_tanpa_catatan_gagal_validasi(): void
    {
        $admin = $this->buatAdmin('validasi');
        $pelanggan = $this->buatPelanggan('valcustomer');
        [, $pembayaran] = $this->buatPembayaranPending($pelanggan);

        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.reject', $pembayaran), [
                'catatan_verifikasi' => '',
            ])
            ->assertSessionHasErrors('catatan_verifikasi');

        $pembayaran->refresh();
        $this->assertSame('MENUNGGU VERIFIKASI', $pembayaran->status);
        $this->assertNull($pembayaran->diverifikasi_oleh);
    }

    // ── 6. Guest tidak bisa approve ──────────────────────────────────────────

    public function test_guest_tidak_bisa_approve(): void
    {
        $pelanggan = $this->buatPelanggan('guesttest');
        [, $pembayaran] = $this->buatPembayaranPending($pelanggan);

        $this->patch(route('admin.pembayaran.approve', $pembayaran), [
            'catatan_verifikasi' => 'coba',
        ])->assertRedirect(route('login'));
    }

    // ── 7. Customer tidak bisa approve (bukan admin) ─────────────────────────

    public function test_customer_tidak_bisa_approve(): void
    {
        $pelanggan = $this->buatPelanggan('cust1');
        $pelanggan2 = $this->buatPelanggan('cust2');
        [, $pembayaran] = $this->buatPembayaranPending($pelanggan);

        $this->actingAs($pelanggan2)
            ->patch(route('admin.pembayaran.approve', $pembayaran), [
                'catatan_verifikasi' => 'coba',
            ])->assertForbidden();
    }

    // ── 8. Relasi pemeriksa() mengembalikan Pengguna yang benar ──────────────

    public function test_relasi_pemeriksa_mengembalikan_pengguna(): void
    {
        $admin = $this->buatAdmin('relasi');
        $pelanggan = $this->buatPelanggan('relasibuyer');
        [, $pembayaran] = $this->buatPembayaranPending($pelanggan);

        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.approve', $pembayaran), []);

        $pembayaran->refresh();
        $pemeriksa = $pembayaran->pemeriksa;

        $this->assertInstanceOf(Pengguna::class, $pemeriksa);
        $this->assertSame($admin->nama, $pemeriksa->nama);
        $this->assertSame('ADMIN', $pemeriksa->peran);
    }
}
