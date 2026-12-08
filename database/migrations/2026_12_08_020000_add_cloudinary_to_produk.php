<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produk', function (Blueprint $table) {
            $table->string('gambar_public_id')->nullable()->unique();
            $table->text('gambar_secure_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('produk', function (Blueprint $table) {
            $table->dropUnique(['gambar_public_id']);
            $table->dropColumn(['gambar_public_id', 'gambar_secure_url']);
        });
    }
};
