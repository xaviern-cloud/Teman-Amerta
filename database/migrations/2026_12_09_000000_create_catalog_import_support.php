<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const REFERENCES = [
        'produk' => ['id_produk', 'PRD'],
        'batch' => ['id_batch', 'BAT'],
        'template_kustom' => ['id_template_kustom', 'TPL'],
        'kolom_kustom' => ['id_kolom_kustom', 'KLM'],
        'faqs' => ['id_faq', 'FAQ'],
    ];

    public function up(): void
    {
        foreach (self::REFERENCES as $name => [$id, $prefix]) {
            Schema::table($name, fn (Blueprint $table) => $table
                ->string('kode_import', 50)->nullable()->unique());
            DB::table($name)->update(['kode_import' => DB::raw("'$prefix-' || $id")]);
            DB::statement("ALTER TABLE $name ALTER COLUMN kode_import SET DEFAULT ('$prefix-' || gen_random_uuid()::text), ALTER COLUMN kode_import SET NOT NULL");
        }

        Schema::create('riwayat_import', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedInteger('id_pengguna')->nullable();
            $table->foreign('id_pengguna')->references('id_pengguna')->on('pengguna')->nullOnDelete();
            $table->string('modul', 30);
            $table->string('nama_file');
            $table->string('strategi', 20);
            $table->string('status', 20);
            $table->unsignedInteger('berhasil')->default(0);
            $table->unsignedInteger('gagal')->default(0);
            $table->unsignedInteger('dilewati')->default(0);
            $table->string('ringkasan_error', 255)->nullable();
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_import');
        foreach (array_keys(self::REFERENCES) as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('kode_import'));
        }
    }
};
