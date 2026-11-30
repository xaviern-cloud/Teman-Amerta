<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Batch extends Model
{
    protected $table = 'batch';
    protected $primaryKey = 'id_batch';
    protected $fillable = [
        'nama',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
    ];

    protected $casts = [
        'tanggal_mulai' => 'datetime',
        'tanggal_selesai' => 'datetime',
    ];

    /** Filter batch berdasarkan potongan nama secara case-insensitive. */
    public function scopeSearchName(Builder $query, string $search): Builder
    {
        $term = mb_substr(trim($search), 0, 100);
        if ($term === '') {
            return $query;
        }

        $literal = strtr(mb_strtolower($term), ['!' => '!!', '%' => '!%', '_' => '!_']);

        return $query->whereRaw("lower(nama) like ? escape '!'", ["%{$literal}%"]);
    }

    public function batchProduk()
    {
        return $this->hasMany(BatchProduk::class, 'id_batch');
    }
}
