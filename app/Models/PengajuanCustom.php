<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanCustom extends Model
{
    protected $table = 'pengajuan_custom';

    protected $primaryKey = 'id_pengajuan';

    public const STATUSES = ['DIAJUKAN', 'DITINJAU', 'DISETUJUI', 'DITOLAK'];

    protected $fillable = [
        'id_pengguna',
        'nama_produk',
        'kategori_usulan',
        'deskripsi',
        'jumlah_estimasi',
        'referensi_desain',
        'status',
        'estimasi_harga',
        'catatan_admin',
        'ditinjau_oleh',
        'ditinjau_pada',
    ];

    protected function casts(): array
    {
        return [
            'ditinjau_pada' => 'datetime',
            'estimasi_harga' => 'decimal:2',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna');
    }

    public function ditinjauOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'ditinjau_oleh', 'id_pengguna');
    }

    public function pesan(): HasMany
    {
        return $this->hasMany(PesanPengajuan::class, 'id_pengajuan')->orderBy('created_at')->orderBy('id_pesan');
    }
}
