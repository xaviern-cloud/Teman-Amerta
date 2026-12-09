<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class TemplateKustom extends Model
{
    protected $table = 'template_kustom';
    protected $primaryKey = 'id_template_kustom';
    public $timestamps = false;

    protected $fillable = [
        'id_produk',
        'nama_template',
        'jenis_template',
        'fakultas',
        'tahun',
        'guidebook',
        'status',
    ];

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'id_produk');
    }

    public function hasGuidebookFile(): bool
    {
        return is_string($this->guidebook)
            && preg_match('~\Aguidebooks/[^/\\\\]+\.pdf\z~i', $this->guidebook)
            && (Storage::disk((string) config('catalog-images.private_disk', 'local'))->exists($this->guidebook)
                || Storage::disk('public')->exists($this->guidebook));
    }

    public function guidebookDisk(): string
    {
        $privateDisk = (string) config('catalog-images.private_disk', 'local');
        if ($this->guidebook && Storage::disk($privateDisk)->exists($this->guidebook)) {
            return $privateDisk;
        }

        return 'public';
    }

    public function kolomKustom()
    {
        return $this->hasMany(KolomKustom::class, 'id_template_kustom');
    }

    public function itemKeranjang()
    {
        return $this->hasMany(ItemKeranjang::class, 'id_template_kustom');
    }

    public function itemPesanan()
    {
        return $this->hasMany(ItemPesanan::class, 'id_template_kustom');
    }
}
