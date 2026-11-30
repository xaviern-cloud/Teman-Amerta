<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * B10 – Keselarasan tampilan & navigasi dengan RBAC final
 *
 * Target verifikasi:
 * 1. Alur berurutan: Guest -> login Customer -> dashboard/pesanan -> logout -> login Admin
 * 2. Navigasi tiap peran menampilkan tautan yang benar-benar bisa diakses peran tersebut
 * 3. Keputusan izin tetap ditegakkan oleh middleware server (403 untuk Customer ke /admin/*, redirect login untuk Guest)
 */
class B10RbacNavigationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_alur_guest_customer_logout_admin_dan_akses_langsung(): void
    {
        $customer = Pengguna::create([
            'nama' => 'Safa Pelanggan',
            'email' => 'safa.customer@test.local',
            'password' => 'secret123',
            'peran' => 'CUSTOMER',
            'no_hp' => '08123450001',
        ]);

        $admin = Pengguna::create([
            'nama' => 'Safa Admin',
            'email' => 'safa.admin@test.local',
            'password' => 'secret123',
            'peran' => 'ADMIN',
            'no_hp' => '08123450002',
        ]);

        // 1. Guest: navigasi publik & proteksi rute privat
        $this->get('/')
            ->assertOk()
            ->assertSee('Masuk')
            ->assertSee('Daftar')
            ->assertDontSee('Pesanan saya')
            ->assertDontSee('Dashboard admin');

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('orders.mine'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.pembayaran.index'))->assertRedirect(route('login'));

        // Bersihkan intended URL dari percobaan akses langsung admin sebelum login normal via halaman /login
        session()->forget('url.intended');

        // 2. Login Customer
        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'secret123',
        ])->assertRedirect(route('pages.catalog.index'));

        // Navbar Customer & Dashboard Customer
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee($customer->nama)
            ->assertSee('Pesanan saya')
            ->assertSee('Katalog')
            ->assertDontSee('Dashboard admin');

        $this->get(route('orders.mine'))->assertOk();

        // Akses langsung Customer ke rute admin ditolak middleware server (403)
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('admin.pembayaran.index'))->assertForbidden();
        $this->get(route('admin.pesanan.index'))->assertForbidden();
        $this->get(route('admin.kategori.index'))->assertForbidden();

        // 3. Logout Customer
        $this->post(route('logout'))->assertRedirect('/');
        $this->assertGuest();
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        // 4. Login Admin
        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'secret123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($admin->nama)
            ->assertSee('Verifikasi pembayaran')
            ->assertSee('Kelola pesanan')
            ->assertSee('Kelola kategori');

        // Storefront navbar untuk Admin menampilkan Dashboard admin, bukan Pesanan saya
        $this->get('/')
            ->assertOk()
            ->assertSee('Dashboard admin')
            ->assertDontSee('Pesanan saya');

        // Akses Admin ke /dashboard diarahkan ke admin.dashboard & antrean kerja dapat dibuka
        $this->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.pembayaran.index'))->assertOk();
        $this->get(route('admin.pesanan.index'))->assertOk();
    }
}
