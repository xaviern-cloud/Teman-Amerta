<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Role;
use Database\Factories\UserFactory;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeederAndFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_is_idempotent_and_hashes_passwords(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, Pengguna::where('email', 'Admin123@temanamerta.test')->count());
        $this->assertSame(1, Pengguna::where('email', 'pelanggan.sprint6@temanamerta.test')->count());
        $this->assertSame(1, Pengguna::where('email', 'pelanggan2.sprint6@temanamerta.test')->count());

        $admin = Pengguna::where('email', 'Admin123@temanamerta.test')->firstOrFail();
        $cust1 = Pengguna::where('email', 'pelanggan.sprint6@temanamerta.test')->firstOrFail();
        $cust2 = Pengguna::where('email', 'pelanggan2.sprint6@temanamerta.test')->firstOrFail();

        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($cust1->isCustomer());
        $this->assertTrue($cust2->isCustomer());

        $this->assertNotSame('admin123', $admin->password);
        $this->assertTrue(Hash::check('admin123', $admin->password));
        $this->assertNotSame('AmertaPelanggan#2026', $cust1->password);
        $this->assertTrue(Hash::check('AmertaPelanggan#2026', $cust1->password));
        $this->assertTrue(Hash::check('AmertaPelanggan#2026', $cust2->password));
    }

    public function test_seeded_admin_and_customers_can_login_with_expected_roles(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post('/login', [
            'email' => 'Admin123@temanamerta.test',
            'password' => 'admin123',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertTrue(auth()->user()->isAdmin());

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'pelanggan.sprint6@temanamerta.test',
            'password' => 'AmertaPelanggan#2026',
        ])->assertRedirect(route('pages.catalog.index'));
        $this->assertTrue(auth()->user()->isCustomer());

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'pelanggan2.sprint6@temanamerta.test',
            'password' => 'AmertaPelanggan#2026',
        ])->assertRedirect(route('pages.catalog.index'));
        $this->assertTrue(auth()->user()->isCustomer());
    }

    public function test_pengguna_factory_and_user_factory_assign_requested_roles(): void
    {
        $defaultCustomer = Pengguna::factory()->create();
        $admin = Pengguna::factory()->admin()->create();
        $explicitCustomer = Pengguna::factory()->withRole(Role::CUSTOMER)->create();
        $viaUserFactory = UserFactory::new()->admin()->create();

        $this->assertTrue($defaultCustomer->isCustomer());
        $this->assertSame(Role::CUSTOMER, $defaultCustomer->role->kode);

        $this->assertTrue($admin->isAdmin());
        $this->assertSame(Role::ADMIN, $admin->role->kode);

        $this->assertTrue($explicitCustomer->isCustomer());
        $this->assertSame(Role::CUSTOMER, $explicitCustomer->role->kode);

        $this->assertInstanceOf(Pengguna::class, $viaUserFactory);
        $this->assertTrue($viaUserFactory->isAdmin());
    }
}
