<?php

namespace Tests\Feature\Admin;

use App\Models\Batch;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BatchIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_and_customer_gets_forbidden(): void
    {
        $customer = $this->createUser('CUSTOMER', 'customer@example.test');

        $this->get(route('admin.batch.index'))->assertRedirect(route('login'));

        $this->actingAs($customer)
            ->get(route('admin.batch.index'))
            ->assertForbidden();
    }

    public function test_admin_can_paginate_more_than_twelve_batches_with_stable_order(): void
    {
        $admin = $this->createUser('ADMIN');
        $created = $this->seedMixedBatches();

        $pageOne = $this->actingAs($admin)->get(route('admin.batch.index'));
        $pageOne->assertOk();
        $pageOne->assertViewHas('batchList', fn ($batches) => $batches->total() === 15
            && $batches->count() === 12
            && $batches->pluck('id_batch')->all() === array_slice(array_reverse(array_map(fn ($b) => $b->id_batch, $created)), 0, 12));
        $pageOne->assertSee($created[14]->nama);
        $pageOne->assertSee('Aktif');
        $pageOne->assertSee('01 Nov 2026');

        $pageTwo = $this->actingAs($admin)->get(route('admin.batch.index', ['page' => 2]));
        $pageTwo->assertOk();
        $pageTwo->assertViewHas('batchList', fn ($batches) => $batches->count() === 3
            && $batches->pluck('id_batch')->all() === array_slice(array_reverse(array_map(fn ($b) => $b->id_batch, $created)), 12, 3));
        $pageTwo->assertSee($created[0]->nama);
    }

    public function test_search_across_multiple_pages_preserves_filter_and_finds_matching_batches(): void
    {
        $admin = $this->createUser('ADMIN');
        $this->seedMixedBatches();

        $pageOne = $this->actingAs($admin)->get(route('admin.batch.index', ['q' => 'Gelombang']));
        $pageOne->assertOk();
        $pageOne->assertViewHas('batchList', fn ($batches) => $batches->total() === 14 && $batches->count() === 12);
        $pageOne->assertSee('q=Gelombang', false);
        $pageOne->assertSee('page=2', false);
        $pageOne->assertDontSee('Batch Khusus Tutup');

        $pageTwo = $this->actingAs($admin)->get(route('admin.batch.index', ['q' => 'Gelombang', 'page' => 2]));
        $pageTwo->assertOk();
        $pageTwo->assertViewHas('batchList', fn ($batches) => $batches->total() === 14 && $batches->count() === 2);
        $pageTwo->assertSee('Gelombang 01');
        $pageTwo->assertSee('Reset');
        $pageTwo->assertDontSee('Batch Khusus Tutup');
    }

    public function test_search_finds_single_closed_or_active_batch_case_insensitively(): void
    {
        $admin = $this->createUser('ADMIN');
        $this->seedMixedBatches();

        $closedResponse = $this->actingAs($admin)->get(route('admin.batch.index', ['q' => 'khusus']));

        $closedResponse->assertOk();
        $closedResponse->assertViewHas('batchList', fn ($batches) => $batches->total() === 1 && $batches->count() === 1);
        $closedResponse->assertSee('Batch Khusus Tutup');
        $closedResponse->assertSee('Ditutup');
        $closedResponse->assertSee('05 Oct 2026');
        $closedResponse->assertSee('12 Oct 2026');
        $closedResponse->assertSee(route('admin.batch.index'), false);

        $activeResponse = $this->actingAs($admin)->get(route('admin.batch.index', ['q' => 'gelombang 14']));

        $activeResponse->assertOk();
        $activeResponse->assertViewHas('batchList', fn ($batches) => $batches->total() === 1 && $batches->count() === 1);
        $activeResponse->assertSee('Gelombang 14');
        $activeResponse->assertSee('Aktif');
        $activeResponse->assertSee('01 Nov 2026');
    }

    public function test_search_with_zero_results_shows_relevant_empty_message_and_reset_link(): void
    {
        $admin = $this->createUser('ADMIN');
        $this->seedMixedBatches();

        $response = $this->actingAs($admin)->get(route('admin.batch.index', ['q' => 'TidakAdaBatchXYZ']));

        $response->assertOk();
        $response->assertViewHas('batchList', fn ($batches) => $batches->total() === 0);
        $response->assertSee('Batch tidak ditemukan');
        $response->assertSee('TidakAdaBatchXYZ');
        $response->assertSee('Tampilkan semua batch');
        $response->assertSee(route('admin.batch.index'), false);
    }

    public function test_empty_or_whitespace_query_returns_full_paginated_list(): void
    {
        $admin = $this->createUser('ADMIN');
        $this->seedMixedBatches();

        $response = $this->actingAs($admin)->get(route('admin.batch.index', ['q' => '   ']));

        $response->assertOk();
        $response->assertViewHas('batchList', fn ($batches) => $batches->total() === 15 && $batches->count() === 12);
        $response->assertDontSee('Reset');
        $response->assertDontSee('q=');
    }

    public function test_wildcard_characters_in_search_are_escaped_literally(): void
    {
        $admin = $this->createUser('ADMIN');
        $this->seedMixedBatches();

        $response = $this->actingAs($admin)->get(route('admin.batch.index', ['q' => '%']));

        $response->assertOk();
        $response->assertViewHas('batchList', fn ($batches) => $batches->total() === 0);
        $response->assertSee('Batch tidak ditemukan');
    }

    private function createUser(string $role, string $email = 'admin@example.test'): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Pengguna Uji',
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'no_hp' => '081234567890',
            'peran' => $role,
        ]);
    }

    /** @return list<Batch> */
    private function seedMixedBatches(): array
    {
        $batches = [];

        for ($i = 1; $i <= 14; $i++) {
            $batches[] = Batch::create([
                'nama' => sprintf('Gelombang %02d', $i),
                'tanggal_mulai' => '2026-11-01 08:00:00',
                'tanggal_selesai' => '2026-11-10 17:00:00',
                'status' => $i % 2 === 0 ? 'ACTIVE' : 'UPCOMING',
            ]);
        }

        $batches[] = Batch::create([
            'nama' => 'Batch Khusus Tutup',
            'tanggal_mulai' => '2026-10-05 08:00:00',
            'tanggal_selesai' => '2026-10-12 17:00:00',
            'status' => 'CLOSED',
        ]);

        // Pastikan Batch Khusus Tutup muncul paling awal atau sesuai urutan tanggal saat diuji:
        // semua Gelombang punya tanggal_mulai 2026-11-01 sehingga urutan ditentukan id_batch desc.
        return array_values(collect($batches)->sortBy([
            ['tanggal_mulai', 'asc'],
            ['id_batch', 'asc'],
        ])->all());
    }
}
