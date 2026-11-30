<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_normal_registration_assigns_customer_role_from_server(): void
    {
        $response = $this->post('/register', [
            'nama' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'no_hp' => '081234567890',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ]);

        $response->assertRedirect(route('pages.catalog.index'));

        $user = Pengguna::where('email', 'budi@example.test')->firstOrFail();
        $this->assertTrue($user->isCustomer());
        $this->assertFalse($user->isAdmin());
        $this->assertSame(Role::CUSTOMER, $user->role->kode);
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_ignores_injected_admin_role_fields(): void
    {
        $adminRoleId = Role::where('kode', Role::ADMIN)->value('id');

        $response = $this->post('/register', [
            'nama' => 'Penyerang Role',
            'email' => 'attacker@example.test',
            'no_hp' => '081234567891',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
            'peran' => 'ADMIN',
            'role_id' => $adminRoleId,
        ]);

        $response->assertRedirect(route('pages.catalog.index'));

        $user = Pengguna::where('email', 'attacker@example.test')->firstOrFail();
        $this->assertTrue($user->isCustomer());
        $this->assertFalse($user->isAdmin());
        $this->assertSame(Role::CUSTOMER, $user->role->kode);
    }

    public function test_login_and_logout_redirect_based_on_role(): void
    {
        $adminRole = Role::where('kode', Role::ADMIN)->firstOrFail();
        $customerRole = Role::where('kode', Role::CUSTOMER)->firstOrFail();

        $admin = Pengguna::create([
            'nama' => 'Admin Uji',
            'email' => 'admin.uji@example.test',
            'no_hp' => '08111111111',
            'role_id' => $adminRole->id,
            'password' => Hash::make('Password@123'),
        ]);

        $customer = Pengguna::create([
            'nama' => 'Customer Uji',
            'email' => 'customer.uji@example.test',
            'no_hp' => '08222222222',
            'role_id' => $customerRole->id,
            'password' => Hash::make('Password@123'),
        ]);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'Password@123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'Password@123',
        ])->assertRedirect(route('pages.catalog.index'));
    }

    public function test_admin_routes_and_downloads_enforce_authentication_and_admin_role(): void
    {
        $adminRole = Role::where('kode', Role::ADMIN)->firstOrFail();
        $customerRole = Role::where('kode', Role::CUSTOMER)->firstOrFail();

        $customer = Pengguna::create([
            'nama' => 'Customer Biasa',
            'email' => 'cust@example.test',
            'no_hp' => '08333333333',
            'role_id' => $customerRole->id,
            'password' => Hash::make('Password@123'),
        ]);

        $admin = Pengguna::create([
            'nama' => 'Admin Utama',
            'email' => 'adm@example.test',
            'no_hp' => '08444444444',
            'role_id' => $adminRole->id,
            'password' => Hash::make('Password@123'),
        ]);

        $protectedUrls = [
            route('admin.dashboard'),
            route('admin.pesanan.index'),
            route('admin.pesanan.export'),
            route('admin.pembayaran.index'),
            route('admin.produk.index'),
            route('admin.kategori.index'),
            route('admin.batch.index'),
            route('admin.pengguna.index'),
        ];

        foreach ($protectedUrls as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $this->actingAs($customer);
        foreach ($protectedUrls as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->actingAs($admin);
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.pesanan.export'))->assertOk();
    }
}
