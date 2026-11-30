<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BatchProduk extends Model
{
    protected $table = 'batch_produk';
    protected $primaryKey = 'id_batch_produk';
    public $timestamps = false;

    protected $fillable = [
        'kuota',
        'ketersediaan',
        'id_batch',
        'id_produk',
    ];

    public function batch()
    {
        return $this->belongsTo(Batch::class, 'id_batch');
    }

    public function scopeSedangBuka($query)
    {
        $today = now()->toDateString();

        return $query->where('ketersediaan', true)
            ->whereHas('batch', fn ($batch) => $batch->where('status', 'ACTIVE')
                    ->whereDate('tanggal_mulai', '<=', $today)->whereDate('tanggal_selesai', '>=', $today));
    }

    public function scopeUntukKatalog($query)
    {
        return $query->sedangBuka()->withSum(['itemPesanan as terpesan' => fn ($items) => $items->whereHas('pesanan',
                fn ($orders) => $orders->whereNotIn('status', \App\Models\Pesanan::RELEASED))], 'jumlah');
    }

    public function scopeDenganSisaKuota($query)
    {
        return $query->sedangBuka()->where('batch_produk.kuota', '>', function ($reserved) {
            $reserved->from('item_pesanan')->join('pesanan', 'pesanan.id_pesanan', '=', 'item_pesanan.id_pesanan')
                ->whereColumn('item_pesanan.id_batch_produk', 'batch_produk.id_batch_produk')
                ->whereNotIn('pesanan.status', Pesanan::RELEASED)
                ->selectRaw('coalesce(sum(item_pesanan.jumlah), 0)');
        });
    }

    /** Read the current allocation while the caller holds the batch-product lock. */
    public function reservedForUpdate(): int
    {
        return (int) $this->itemPesanan()->join('pesanan', 'pesanan.id_pesanan', '=', 'item_pesanan.id_pesanan')
            ->whereNotIn('pesanan.status', Pesanan::RELEASED)->lockForUpdate()->pluck('item_pesanan.jumlah')->sum();
    }

    public function sisaKuota(): int
    {
        return max(0, $this->kuota - (int) $this->terpesan);
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'id_produk');
    }

    public function itemKeranjang()
    {
        return $this->hasMany(ItemKeranjang::class, 'id_batch_produk');
    }

    public function itemPesanan()
    {
        return $this->hasMany(ItemPesanan::class, 'id_batch_produk');
    }
}
