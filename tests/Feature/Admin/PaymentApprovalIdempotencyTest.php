<?php

namespace Tests\Feature\Admin;

use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Pesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * B06 – Jalur persetujuan pembayaran: idempotency & ringkasan keputusan
 *
 * Target verifikasi:
 * 1. Approve sukses → pembayaran TERVERIFIKASI, pesanan DIPROSES, pemeriksa tercatat
 * 2. Approve kedua kali → abort 422, keputusan pertama tetap utuh
 * 3. Reject kedua kali → abort 422
 * 4. Approve lalu reject → abort 422 (sudah TERVERIFIKASI)
 * 5. View pesanan/show menampilkan ringkasan pemeriksa
 * 6. Stok tidak terkurangi dua kali (diuji secara implisit lewat abort 422)
 */
class PaymentApprovalIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function buatAdmin(string $suffix = 'b06'): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Admin '.$suffix,
            'email' => "admin_{$suffix}@test.local",
            'password' => bcrypt('password'),
            'peran' => 'ADMIN',
            'no_hp' => '081000000'.substr($suffix, 0, 2),
        ]);
    }

    private function buatPelanggan(string $suffix = 'b06'): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Pelanggan '.$suffix,
            'email' => "pelanggan_{$suffix}@test.local",
            'password' => bcrypt('password'),
            'peran' => 'CUSTOMER',
            'no_hp' => '081999999'.substr($suffix, 0, 2),
        ]);
    }

    private function buatPembayaranPending(Pengguna $pelanggan, ?string $kode = null): array
    {
        $pesanan = Pesanan::create([
            'kode_pesanan' => $kode ?? 'TST-B06-'.uniqid(),
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 100000,
            'status' => 'MENUNGGU VERIFIKASI',
            'id_pengguna' => $pelanggan->id_pengguna,
            'batas_pembayaran' => now()->addDay(),
            'tujuan_pembayaran' => json_encode(['bank' => 'BCA', 'nomor' => '1234567890']),
        ]);

        $pembayaran = Pembayaran::create([
            'bukti_pembayaran' => 'bukti/b06-test.jpg',
            'status' => 'MENUNGGU VERIFIKASI',
            'jenis_pembayaran' => 'TRANSFER',
            'nominal_pembayaran' => 100000,
            'id_pesanan' => $pesanan->id_pesanan,
            'diunggah_pada' => now(),
        ]);

        return [$pesanan, $pembayaran];
    }

    // ── 1. Approve pertama berhasil ──────────────────────────────────────────

    public function test_approve_pertama_berhasil_terverifikasi_dan_diproses(): void
    {
        $admin = $this->buatAdmin('pertama');
        $pelanggan = $this->buatPelanggan('pertama');
        [$pesanan, $pembayaran] = $this->buatPembayaranPending($pelanggan);

        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.approve', $pembayaran), [
                'catatan_verifikasi' => 'Nominal dan bukti sesuai.',
            ])
            ->assertRedirect(route('admin.pesanan.show', $pesanan->id_pesanan));

        $pembayaran->refresh();
        $pesanan->refresh();

        $this->assertSame('TERVERIFIKASI', $pembayaran->status);
        $this->assertSame('DIPROSES', $pesanan->status);
        $this->assertSame($admin->id_pengguna, (int) $pembayaran->diverifikasi_oleh);
        $this->assertNotNull($pembayaran->diverifikasi_pada);
        $this->assertSame('Nominal dan bukti sesuai.', $pembayaran->catatan_verifikasi);
    }

    // ── 2. Approve kedua kali → 422, keputusan pertama utuh ──────────────────

    public function test_approve_kedua_kali_abort_422(): void
    {
        $admin = $this->buatAdmin('dua');
        $pelanggan = $this->buatPelanggan('dua');
        [$pesanan, $pembayaran] = $this->buatPembayaranPending($pelanggan);

        // Pertama: sukses
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.approve', $pembayaran), [
                'catatan_verifikasi' => 'Pertama OK',
            ])
            ->assertRedirect();

        $pembayaran->refresh();
        $waktuPertama = $pembayaran->diverifikasi_pada;
        $adminPertama = $pembayaran->diverifikasi_oleh;

        // Kedua: harus 422 — tidak boleh jalan lagi
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.approve', $pembayaran), [
                'catatan_verifikasi' => 'Coba kedua',
            ])
            ->assertStatus(422);

        // Pastikan keputusan pertama tetap utuh
        $pembayaran->refresh();
        $this->assertSame('TERVERIFIKASI', $pembayaran->status);
        $this->assertSame('Pertama OK', $pembayaran->catatan_verifikasi);
        $this->assertEquals($waktuPertama, $pembayaran->diverifikasi_pada);
        $this->assertSame($adminPertama, $pembayaran->diverifikasi_oleh);
    }

    // ── 3. Reject kedua kali → 422 ──────────────────────────────────────────

    public function test_reject_kedua_kali_abort_422(): void
    {
        $admin = $this->buatAdmin('rejtiga');
        $pelanggan = $this->buatPelanggan('rejtiga');
        [$pesanan, $pembayaran] = $this->buatPembayaranPending($pelanggan);

        // Pertama: sukses
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.reject', $pembayaran), [
                'catatan_verifikasi' => 'Bukti tidak terbaca, harap unggah ulang.',
            ])
            ->assertRedirect();

        // Kedua: harus 422
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.reject', $pembayaran), [
                'catatan_verifikasi' => 'Coba tolak kedua kali.',
            ])
            ->assertStatus(422);

        $pembayaran->refresh();
        $this->assertSame('DITOLAK', $pembayaran->status);
        $this->assertSame('Bukti tidak terbaca, harap unggah ulang.', $pembayaran->catatan_verifikasi);
    }

    // ── 4. Approve lalu reject → 422 (sudah bukan MENUNGGU VERIFIKASI) ──────

    public function test_approve_lalu_reject_abort_422(): void
    {
        $admin = $this->buatAdmin('aprej');
        $pelanggan = $this->buatPelanggan('aprej');
        [, $pembayaran] = $this->buatPembayaranPending($pelanggan);

        // Approve pertama
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.approve', $pembayaran), [])
            ->assertRedirect();

        // Reject setelah approve → harus 422
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.reject', $pembayaran), [
                'catatan_verifikasi' => 'Coba tolak setelah approve.',
            ])
            ->assertStatus(422);

        $pembayaran->refresh();
        $this->assertSame('TERVERIFIKASI', $pembayaran->status);
    }

    // ── 5. View pesanan/show menampilkan ringkasan pemeriksa ─────────────────

    public function test_view_pesanan_show_tampilkan_ringkasan_pemeriksa(): void
    {
        $admin = $this->buatAdmin('view');
        $pelanggan = $this->buatPelanggan('view');
        [$pesanan, $pembayaran] = $this->buatPembayaranPending($pelanggan);

        // Approve dulu
        $this->actingAs($admin)
            ->patch(route('admin.pembayaran.approve', $pembayaran), [
                'catatan_verifikasi' => 'Sudah sesuai.',
            ]);

        // Buka halaman rincian pesanan
        $this->actingAs($admin)
            ->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Disetujui')
            ->assertSee($admin->nama)
            ->assertSee('Sudah sesuai.');
    }

    // ── 6. Riwayat lama (null pemeriksa) tampil "—" ──────────────────────────

    public function test_riwayat_lama_null_pemeriksa_tampil_tanda_hubung(): void
    {
        $admin = $this->buatAdmin('lama');
        $pelanggan = $this->buatPelanggan('lama');

        $pesanan = Pesanan::create([
            'kode_pesanan' => 'TST-B06-LAMA',
            'tanggal_pesanan' => now()->subWeek(),
            'total_pembayaran' => 50000,
            'status' => 'DIPROSES',
            'id_pengguna' => $pelanggan->id_pengguna,
            'batas_pembayaran' => now()->subDays(5),
            'tujuan_pembayaran' => json_encode(['bank' => 'BNI', 'nomor' => '0987654321']),
        ]);

        Pembayaran::create([
            'bukti_pembayaran' => 'bukti/lama.jpg',
            'status' => 'TERVERIFIKASI',
            'jenis_pembayaran' => 'TRANSFER',
            'nominal_pembayaran' => 50000,
            'id_pesanan' => $pesanan->id_pesanan,
            'diunggah_pada' => now()->subWeek(),
            'diverifikasi_pada' => now()->subDays(6),
            'diverifikasi_oleh' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Disetujui')
            ->assertSee('—');  // penanda jujur untuk pemeriksa tidak diketahui
    }

    // ── 7. Admin kedua approve → pemeriksa benar ─────────────────────────────

    public function test_admin_berbeda_tercatat_sebagai_pemeriksa(): void
    {
        $admin1 = $this->buatAdmin('satu');
        $admin2 = $this->buatAdmin('kedua');
        $pelanggan = $this->buatPelanggan('beda');
        [, $pembayaran] = $this->buatPembayaranPending($pelanggan);

        // Admin 2 yang melakukan approve (bukan admin 1)
        $this->actingAs($admin2)
            ->patch(route('admin.pembayaran.approve', $pembayaran), [])
            ->assertRedirect();

        $pembayaran->refresh();
        $this->assertSame($admin2->id_pengguna, (int) $pembayaran->diverifikasi_oleh);
        $this->assertNotSame($admin1->id_pengguna, (int) $pembayaran->diverifikasi_oleh);
    }
}
