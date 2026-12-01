<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Produk extends Model
{
    protected $table = 'produk';
    protected $primaryKey = 'id_produk';

    protected $fillable = [
        'nama',
        'deskripsi',
        'gambar',
        'status',
        'harga_dasar',
        'ketersediaan_dasar',
        'views_count',
        'id_kategori',
    ];

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'id_kategori');
    }

    public function varian()
    {
        return $this->hasMany(VarianProduk::class, 'id_produk');
    }

    public function batchProduk()
    {
        return $this->hasMany(BatchProduk::class, 'id_produk');
    }

    public function templateKustom()
    {
        return $this->hasMany(TemplateKustom::class, 'id_produk');
    }

    public function ulasan()
    {
        return $this->hasMany(UlasanProduk::class, 'id_produk');
    }

    public function batchKatalog()
    {
        return $this->batchProduk()->untukKatalog();
    }

    public function statusKatalog(): string
    {
        if ($this->batchKatalog->isEmpty()) {
            return 'Pre-order tutup';
        }
        if (!$this->batchKatalog->contains(fn ($batch) => $batch->sisaKuota() > 0)) {
            return 'Kuota habis';
        }
        $stock = $this->varian->isEmpty() ? $this->ketersediaan_dasar : $this->varian->sum('ketersediaan');

        return $stock !== null && $stock < 1 ? 'Stok habis' : 'Tersedia';
    }

    public function hargaKatalog(): float
    {
        $available = $this->varian->where('ketersediaan', '>', 0);

        return (float) (($available->isEmpty() ? $this->varian : $available)->min('harga') ?? $this->harga_dasar);
    }
}
