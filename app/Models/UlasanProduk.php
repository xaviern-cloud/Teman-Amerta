<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class UlasanProduk extends Model
{
    use SoftDeletes;

    protected $table = 'ulasan_produk';

    protected $primaryKey = 'id_ulasan';

    protected $fillable = [
        'id_produk',
        'id_pengguna',
        'id_pesanan',
        'id_item_pesanan',
        'rating',
        'komentar',
        'judul',
        'anonim',
        'foto',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'anonim' => 'boolean',
        ];
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'id_produk');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna');
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan');
    }

    public function itemPesanan(): BelongsTo
    {
        return $this->belongsTo(ItemPesanan::class, 'id_item_pesanan');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'PUBLISHED')->whereNotNull('id_item_pesanan')
            ->whereBetween('rating', [1, 5])
            ->whereHas('pesanan', fn (Builder $order) => $order->eligibleForFeedback());
    }
}
