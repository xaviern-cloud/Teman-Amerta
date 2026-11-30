<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 100);
            $table->timestamps();
        });

        $now = now();

        DB::table('roles')->insert([
            [
                'kode' => 'ADMIN',
                'nama' => 'Admin',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kode' => 'CUSTOMER',
                'nama' => 'Customer',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        Schema::table('pengguna', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('peran');
        });

        $adminRoleId = DB::table('roles')->where('kode', 'ADMIN')->value('id');
        $customerRoleId = DB::table('roles')->where('kode', 'CUSTOMER')->value('id');

        // Petakan varian kapital ADMIN -> role ADMIN, dan selainnya (CUSTOMER, variasi kapital, atau nilai tak dikenal) -> CUSTOMER.
        DB::table('pengguna')
            ->whereRaw("UPPER(TRIM(COALESCE(peran, ''))) = 'ADMIN'")
            ->update([
                'role_id' => $adminRoleId,
                'peran' => 'ADMIN',
            ]);

        DB::table('pengguna')
            ->whereNull('role_id')
            ->update([
                'role_id' => $customerRoleId,
                'peran' => 'CUSTOMER',
            ]);

        Schema::table('pengguna', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable(false)->change();
            $table->foreign('role_id')
                ->references('id')
                ->on('roles')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropColumn('role_id');
        });

        Schema::dropIfExists('roles');
    }
};
