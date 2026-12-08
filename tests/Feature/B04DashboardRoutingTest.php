<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Pesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * B04 – Pemetaan Guest dan Dashboard Customer
 *
 * Target verifikasi:
 * 1. Guest GET /dashboard → redirect ke login
 * 2. Customer tanpa pesanan → 200, lihat nama, pintasan katalog
 * 3. Customer berpesanan → 200, lihat kode pesanan
 * 4. Admin GET /dashboard → redirect ke admin.dashboard
 * 5. Guest rute publik (/, /katalog, /lacak_pesanan, /login, /register) → 200/OK
 */
class B04DashboardRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    // ── Helper ────────────────────────────────────────────────────────────────

    private function buatPelanggan(string $suffix = 'b04'): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Pelanggan B04 '.$suffix,
            'email' => "b04pelanggan_{$suffix}@test.local",
            'password' => bcrypt('password'),
            'peran' => 'CUSTOMER',
            'no_hp' => '08100000000'.substr($suffix, 0, 3),
        ]);
    }

    private function buatAdmin(): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Admin B04',
            'email' => 'b04admin@test.local',
            'password' => bcrypt('password'),
            'peran' => 'ADMIN',
            'no_hp' => '081999999999',
        ]);
    }

    private function buatPesanan(Pengguna $pengguna): Pesanan
    {
        return Pesanan::create([
            'kode_pesanan' => 'TST-B04-001',
            'tanggal_pesanan' => now(),
            'total_pembayaran' => 150000,
            'status' => 'MENUNGGU PEMBAYARAN',
            'id_pengguna' => $pengguna->id_pengguna,
            'batas_pembayaran' => now()->addDay(),
            'tujuan_pembayaran' => json_encode(['bank' => 'BCA', 'nomor' => '1234567890']),
        ]);
    }

    // ── 1. Guest redirect ─────────────────────────────────────────────────────

    public function test_guest_dashboard_redirects_to_login(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    // ── 2. Rute publik terbuka untuk guest ────────────────────────────────────

    public function test_guest_can_access_home(): void
    {
        $this->get('/')->assertStatus(200);
    }

    public function test_guest_can_access_katalog(): void
    {
        $this->get(route('pages.catalog.index'))->assertStatus(200);
    }

    public function test_guest_can_access_lacak_pesanan(): void
    {
        $this->get(route('orders.track.form'))->assertStatus(200);
    }

    public function test_guest_can_access_login(): void
    {
        $this->get(route('login'))->assertStatus(200);
    }

    public function test_guest_can_access_register(): void
    {
        $this->get(route('register'))->assertStatus(200);
    }

    // ── 3. Customer tanpa pesanan ─────────────────────────────────────────────

    public function test_customer_dashboard_shows_greeting_without_orders(): void
    {
        $pelanggan = $this->buatPelanggan('nopesanan');

        $this->actingAs($pelanggan)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($pelanggan->nama)
            ->assertSee('Katalog')
            ->assertSee('Pesanan saya')
            ->assertSee('Lacak pesanan')
            ->assertSee('Profil saya')
            ->assertSee('Belum ada pesanan');
    }

    // ── 4. Customer berpesanan ────────────────────────────────────────────────

    public function test_customer_dashboard_shows_recent_orders(): void
    {
        $pelanggan = $this->buatPelanggan('adapesanan');
        $pesanan = $this->buatPesanan($pelanggan);

        $this->actingAs($pelanggan)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($pesanan->kode_pesanan)
            ->assertSee($pelanggan->nama);
    }

    // ── 5. Admin diarahkan ke admin.dashboard ─────────────────────────────────

    public function test_admin_dashboard_redirects_to_admin_dashboard(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.dashboard'));
    }
}
