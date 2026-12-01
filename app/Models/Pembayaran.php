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
        'metode_pembayaran',
        'gateway_provider',
        'gateway_order_id',
        'snap_token',
        'gateway_redirect_url',
        'gateway_status',
        'gateway_payload',
        'nominal_pembayaran',
        'id_pesanan',
        'diunggah_oleh',
        'diverifikasi_oleh',
    ];

    protected function casts(): array
    {
        return [
            'diunggah_pada' => 'datetime',
            'diverifikasi_pada' => 'datetime',
            'gateway_payload' => 'array',
        ];
    }

    /** Pesanan yang terkait dengan pembayaran ini. */
    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan');
    }

    /** Pengguna yang mengunggah bukti pembayaran (T2). */
    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diunggah_oleh', 'id_pengguna');
    }

    /**
     * Admin yang menyetujui atau menolak pembayaran ini (pemeriksa T3).
     * Null jika keputusan dibuat sebelum fitur B05 diaktifkan.
     */
    public function pemeriksa(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diverifikasi_oleh', 'id_pengguna');
    }
}
