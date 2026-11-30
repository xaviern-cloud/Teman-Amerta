<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const ADMIN = 'ADMIN';
    public const CUSTOMER = 'CUSTOMER';

    protected $table = 'roles';

    protected $fillable = [
        'kode',
        'nama',
    ];

    public function pengguna(): HasMany
    {
        return $this->hasMany(Pengguna::class, 'role_id', 'id');
    }
}
