<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use Database\Seeders\DemoScenariosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoScenariosSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_scenarios_seeder_creates_all_five_paths_idempotently_and_matches_recap(): void
    {
        $this->seed(DemoScenariosSeeder::class);
        $this->seed(DemoScenariosSeeder::class);

        // Identitas demo tidak tergandakan.
        $this->assertSame(1, Pengguna::where('email', 'Admin123@temanamerta.test')->count());
        $this->assertSame(1, Pengguna::where('email', 'pelanggan.sprint6@temanamerta.test')->count());
        $this->assertSame(1, Pengguna::where('email', 'pelanggan2.sprint6@temanamerta.test')->count());

        // Batch demo terbuka pada tanggal demo.
        $alfa = Batch::where('nama', 'Batch Alfa Demo')->firstOrFail();
        $beta = Batch::where('nama', 'Batch Beta Demo')->firstOrFail();
        $this->assertSame('ACTIVE', $alfa->status);
        $this->assertSame('ACTIVE', $beta->status);
        $this->assertTrue($alfa->tanggal_mulai->lte(now()) && $alfa->tanggal_selesai->gte(now()));
        $this->assertTrue($beta->tanggal_mulai->lte(now()) && $beta->tanggal_selesai->gte(now()));

        // Stok awal 50 dikurangi 4 unit Alfa (2 checkout + 2 pickup) dan 2 unit Beta (1 checkout + 1 pickup).
        $this->assertSame(46, (int) Produk::where('nama', 'Kemeja Demo Alfa')->value('ketersediaan_dasar'));
        $this->assertSame(48, (int) Produk::where('nama', 'Totebag Demo Beta')->value('ketersediaan_dasar'));

        // Masing-masing jalur punya kode pesanan sendiri dengan status & nominal yang diharapkan.
        $this->assertSame(Pesanan::WAITING, Pesanan::where('kode_pesanan', DemoScenariosSeeder::CODE_CHECKOUT)->value('status'));
        $this->assertSame('PEMBAYARAN DITOLAK', Pesanan::where('kode_pesanan', DemoScenariosSeeder::CODE_REJECT)->value('status'));
        $this->assertSame('SIAP DIAMBIL', Pesanan::where('kode_pesanan', DemoScenariosSeeder::CODE_PICKUP)->value('status'));

        $refundOrder = Pesanan::where('kode_pesanan', DemoScenariosSeeder::CODE_REFUND)->firstOrFail();
        $this->assertSame('DIBATALKAN', $refundOrder->status);
        $this->assertSame('MENUNGGU PENGEMBALIAN', $refundOrder->status_refund);
        $this->assertSame('20000.00', number_format((float) $refundOrder->nominal_refund, 2, '.', ''));

        $this->assertSame(Pesanan::EXPIRED, Pesanan::where('kode_pesanan', DemoScenariosSeeder::CODE_EXPIRED)->value('status'));
        $this->assertSame(5, Pesanan::count());

        // Rekap C07 hanya menghitung pesanan berbayar aktif (TA-DEMO-PICKUP: Alfa 2x15rb + Beta 1x20rb = Rp50.000).
        $admin = Pengguna::where('email', 'Admin123@temanamerta.test')->firstOrFail();
        $recap = $this->actingAs($admin)->get(route('admin.pesanan.rekap'));
        $recap->assertOk();
        $recap->assertViewHas('summary', fn (array $summary) => $summary['total_batch'] === 2
            && $summary['total_unit'] === 3
            && $summary['total_subtotal'] === 50000.0);
    }
}
