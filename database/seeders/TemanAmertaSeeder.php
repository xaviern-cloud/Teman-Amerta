<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\Pengguna;
use App\Models\Produk;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TemanAmertaSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->call(Sprint2CatalogSeeder::class);
            $adminRoleId = Role::query()->where('kode', Role::ADMIN)->value('id');

            Pengguna::firstOrCreate(['email' => 'Admin123@temanamerta.test'], [
                'nama' => 'Admin TemanAmerta',
                'password' => Hash::make('admin123'),
                'role_id' => $adminRoleId,
                'peran' => Role::ADMIN,
                'no_hp' => '081234567890',
            ]);

            $batch = Batch::firstOrCreate(['nama' => 'PKKMB AMERTA 2026 - Batch Dummy'], [
                'tanggal_mulai' => '2026-09-01',
                'tanggal_selesai' => '2026-10-31',
                'status' => 'ACTIVE',
            ]);
            foreach (Produk::where('status', 'AKTIF')->pluck('id_produk') as $productId) {
                $batch->batchProduk()->firstOrCreate(['id_produk' => $productId], [
                    'kuota' => 100, 'ketersediaan' => true,
                ]);
            }
        });
    }
}
