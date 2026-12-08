<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedbackLayanan extends Model
{
    protected $table = 'feedback_layanan';

    public const ASPEK = [
        'pemesanan' => 'Kemudahan pemesanan',
        'pelayanan' => 'Kualitas pelayanan',
        'pengerjaan' => 'Kecepatan pengerjaan',
        'pembayaran' => 'Kemudahan pembayaran',
        'pengambilan' => 'Pengambilan barang',
    ];

    protected $fillable = ['rating', 'aspek', 'pengalaman', 'kritik', 'saran'];

    protected function casts(): array
    {
        return ['aspek' => 'array', 'rating' => 'integer'];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan');
    }
}
