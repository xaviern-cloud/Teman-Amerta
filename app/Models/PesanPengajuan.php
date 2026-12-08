<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PesanPengajuan extends Model
{
    protected $table = 'pesan_pengajuan';

    protected $primaryKey = 'id_pesan';

    protected $fillable = [
        'id_pengajuan',
        'id_pengguna',
        'pesan',
        'is_admin',
    ];

    protected function casts(): array
    {
        return [
            'is_admin' => 'boolean',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanCustom::class, 'id_pengajuan');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna');
    }
}
