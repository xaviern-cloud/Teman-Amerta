<?php

namespace Database\Seeders;

use App\Models\Pengguna;
use App\Models\Batch;
use App\Models\BatchProduk;
use App\Models\Produk;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/** Membuat dua akun pelanggan lokal untuk menguji alur dan kepemilikan Sprint 6. */
class Sprint6CustomerSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Akun demo Sprint 6 hanya boleh dibuat di lingkungan non-production.');
        }

        DB::transaction(function () {
            $customerRoleId = Role::query()->where('kode', Role::CUSTOMER)->value('id');

            $demoCustomers = [
                [
                    'email' => 'pelanggan.sprint6@temanamerta.test',
                    'nama' => 'Pelanggan Demo TemanAmerta',
                    'no_hp' => '081234567890',
                ],
                [
                    'email' => 'pelanggan2.sprint6@temanamerta.test',
                    'nama' => 'Pelanggan Kedua TemanAmerta',
                    'no_hp' => '081234567891',
                ],
            ];

            foreach ($demoCustomers as $customer) {
                Pengguna::query()->firstOrCreate(
                    ['email' => $customer['email']],
                    [
                        'nama' => $customer['nama'],
                        'no_hp' => $customer['no_hp'],
                        'role_id' => $customerRoleId,
                        'peran' => Role::CUSTOMER,
                        'password' => Hash::make('AmertaPelanggan#2026'),
                    ],
                );
            }

            $today = now()->startOfDay();
            $batch = Batch::query()->updateOrCreate(
                ['nama' => 'Batch Demo Pembelian Sprint 6'],
                [
                    'tanggal_mulai' => $today,
                    'tanggal_selesai' => $today->copy()->addDays(30)->endOfDay(),
                    'status' => 'ACTIVE',
                ],
            );

            $activeProducts = Produk::query()->where('status', 'AKTIF')->get();
            foreach ($activeProducts as $product) {
                $batchProduct = BatchProduk::query()->firstOrNew([
                    'id_batch' => $batch->id_batch,
                    'id_produk' => $product->id_produk,
                ]);

                $reserved = $batchProduct->exists
                    ? $batchProduct->itemPesanan()
                        ->whereDoesntHave('pesanan', fn ($query) => $query->whereIn('status', \App\Models\Pesanan::RELEASED))
                        ->sum('jumlah')
                    : 0;

                $batchProduct->kuota = max((int) ($batchProduct->kuota ?? 0), $reserved + 100);
                $batchProduct->ketersediaan = true;
                $batchProduct->save();
            }
        });

        $this->command?->info('Akun demo dan batch aktif Sprint 6 siap untuk mencoba pembelian.');
    }
}
