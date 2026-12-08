<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Pesanan extends Model
{
    public function scopeEligibleForFeedback(Builder $query): Builder
    {
        return $query->where('status', 'SELESAI')->whereNull('status_refund')
            ->whereHas('pembayaran', fn (Builder $payment) => $payment->where('status', 'TERVERIFIKASI'));
    }

    public function feedbackLayanan(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(FeedbackLayanan::class, 'id_pesanan');
    }

    protected $table = 'pesanan';

    protected $primaryKey = 'id_pesanan';

    public $timestamps = false;

    protected $fillable = [
        'kode_pesanan',
        'tanggal_pesanan',
        'total_pembayaran',
        'status',
        'id_pengguna',
        'batas_pembayaran',
        'tujuan_pembayaran',
        'lokasi_ambil', 'mulai_ambil', 'akhir_ambil', 'kontak_ambil',
        'diserahkan_pada', 'diserahkan_oleh',
        'alasan_batal', 'dibatalkan_pada', 'dibatalkan_oleh',
        'status_refund', 'nominal_refund', 'referensi_refund', 'refund_dicatat_pada', 'refund_dicatat_oleh',
    ];

    protected $casts = [
        'batas_pembayaran' => 'datetime',
        'tujuan_pembayaran' => 'array',
        'mulai_ambil' => 'datetime',
        'akhir_ambil' => 'datetime',
        'diserahkan_pada' => 'datetime',
        'dibatalkan_pada' => 'datetime',
        'refund_dicatat_pada' => 'datetime',
    ];

    public const WAITING = 'MENUNGGU PEMBAYARAN';

    public const EXPIRED = 'KEDALUWARSA';

    public const RELEASED = ['PEMBAYARAN DITOLAK', 'DIBATALKAN', self::EXPIRED];

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna');
    }

    public function refundDicatatOleh()
    {
        return $this->belongsTo(Pengguna::class, 'refund_dicatat_oleh');
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'id_pesanan');
    }

    public function itemPesanan()
    {
        return $this->hasMany(ItemPesanan::class, 'id_pesanan');
    }

    /** Admin yang menyerahkan barang saat pesanan selesai. */
    public function petugasSerahTerima()
    {
        return $this->belongsTo(Pengguna::class, 'diserahkan_oleh', 'id_pengguna');
    }

    /** Admin yang mencatat pembatalan pesanan. */
    public function petugasPembatalan()
    {
        return $this->belongsTo(Pengguna::class, 'dibatalkan_oleh', 'id_pengguna');
    }
}
