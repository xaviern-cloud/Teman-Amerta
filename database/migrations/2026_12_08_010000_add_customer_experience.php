<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ulasan_produk', function (Blueprint $table) {
            $table->unsignedInteger('id_item_pesanan')->nullable()->unique();
            $table->foreign('id_item_pesanan')->references('id_item_pesanan')->on('item_pesanan')->restrictOnDelete();
            $table->string('judul', 100)->nullable();
            $table->string('foto')->nullable();
            $table->boolean('anonim')->default(false);
            $table->string('status', 20)->default('PUBLISHED');
            $table->string('alasan_moderasi', 500)->nullable();
            $table->unsignedInteger('moderator_id')->nullable();
            $table->foreign('moderator_id')->references('id_pengguna')->on('pengguna')->nullOnDelete();
            $table->timestamp('dimoderasi_pada')->nullable();
            $table->softDeletes();
            $table->index(['id_produk', 'status', 'created_at']);
        });

        DB::statement("ALTER TABLE ulasan_produk ADD CONSTRAINT ulasan_rating_check CHECK (rating BETWEEN 1 AND 5) NOT VALID");
        DB::statement("ALTER TABLE ulasan_produk ADD CONSTRAINT ulasan_status_check CHECK (status IN ('PUBLISHED', 'HIDDEN'))");
        DB::statement("UPDATE ulasan_produk AS review SET id_item_pesanan = (
            SELECT MIN(item.id_item_pesanan) FROM item_pesanan AS item
            JOIN batch_produk AS link ON link.id_batch_produk = item.id_batch_produk
            JOIN pesanan AS orders ON orders.id_pesanan = item.id_pesanan
            WHERE item.id_pesanan = review.id_pesanan AND link.id_produk = review.id_produk
            AND orders.id_pengguna = review.id_pengguna
            HAVING COUNT(*) = 1
        )");

        Schema::table('ulasan_produk', function (Blueprint $table) {
            $table->dropUnique('ulasan_produk_order_product_user_unique');
            foreach (['id_produk' => 'produk', 'id_pengguna' => 'pengguna', 'id_pesanan' => 'pesanan'] as $column => $target) {
                $table->dropForeign([$column]);
                $table->foreign($column)->references($column)->on($target)->restrictOnDelete()->cascadeOnUpdate();
            }
        });

        Schema::create('moderasi_ulasan', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('id_ulasan');
            $table->foreign('id_ulasan')->references('id_ulasan')->on('ulasan_produk')->restrictOnDelete();
            $table->unsignedInteger('moderator_id')->nullable();
            $table->foreign('moderator_id')->references('id_pengguna')->on('pengguna')->nullOnDelete();
            $table->string('status', 20);
            $table->string('alasan', 500);
            $table->timestamp('created_at');
            $table->index(['id_ulasan', 'created_at']);
        });

        Schema::create('feedback_layanan', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('id_pesanan')->unique();
            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan')->restrictOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->jsonb('aspek')->nullable();
            $table->text('pengalaman')->nullable();
            $table->text('kritik')->nullable();
            $table->text('saran')->nullable();
            $table->string('status', 20)->default('SUBMITTED');
            $table->text('tanggapan')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
        DB::statement("ALTER TABLE feedback_layanan ADD CONSTRAINT feedback_rating_check CHECK (rating BETWEEN 1 AND 5)");
        DB::statement("ALTER TABLE feedback_layanan ADD CONSTRAINT feedback_status_check CHECK (status IN ('SUBMITTED', 'REVIEWED', 'RESOLVED'))");
    }

    public function down(): void
    {
        if (DB::table('ulasan_produk')->select('id_pesanan', 'id_produk', 'id_pengguna')
            ->groupBy('id_pesanan', 'id_produk', 'id_pengguna')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Ulasan per item tidak dapat dikembalikan ke format lama tanpa kehilangan data.');
        }

        Schema::dropIfExists('feedback_layanan');
        Schema::dropIfExists('moderasi_ulasan');
        DB::statement('ALTER TABLE ulasan_produk DROP CONSTRAINT ulasan_rating_check, DROP CONSTRAINT ulasan_status_check');
        Schema::table('ulasan_produk', function (Blueprint $table) {
            $table->dropForeign(['id_item_pesanan']);
            $table->dropForeign(['moderator_id']);
            $table->dropIndex(['id_produk', 'status', 'created_at']);
            $table->dropColumn(['id_item_pesanan', 'judul', 'foto', 'anonim', 'status', 'alasan_moderasi', 'moderator_id', 'dimoderasi_pada', 'deleted_at']);
            foreach (['id_produk' => 'produk', 'id_pengguna' => 'pengguna', 'id_pesanan' => 'pesanan'] as $column => $target) {
                $table->dropForeign([$column]);
                $table->foreign($column)->references($column)->on($target)->cascadeOnDelete()->cascadeOnUpdate();
            }
            $table->unique(['id_pesanan', 'id_produk', 'id_pengguna'], 'ulasan_produk_order_product_user_unique');
        });
    }
};
