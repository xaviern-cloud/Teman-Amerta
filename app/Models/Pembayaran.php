<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';
    protected $primaryKey = 'id_pembayaran';
    public $timestamps = false;

    protected $fillable = [
        'bukti_pembayaran',
        'status',
        'diunggah_pada',
        'diverifikasi_pada',
        'catatan_verifikasi',
        'jenis_pembayaran',
        'nominal_pembayaran',
        'id_pesanan',
        'diunggah_oleh',
    ];

    protected function casts(): array
    {
        return [
            'diunggah_pada' => 'datetime',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan');
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diunggah_oleh', 'id_pengguna');
    }
}
