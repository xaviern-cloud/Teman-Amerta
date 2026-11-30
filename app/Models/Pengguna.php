<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Pengguna extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'pengguna';
    protected $primaryKey = 'id_pengguna';

    /**
     * Kolom yang diizinkan untuk mass-assignment
     */
    protected $fillable = [
        'nama',
        'email',
        'password',
        'no_hp',
        'peran',
        'role_id',
    ];

    /**
     * Sinkronkan role_id dan peran selama masa peralihan agar pemanggil lama dan baru tetap kompatibel.
     */
    protected static function booted(): void
    {
        static::saving(function (self $pengguna): void {
            if (! $pengguna->role_id) {
                $targetCode = strtoupper(trim((string) ($pengguna->peran ?? ''))) === Role::ADMIN
                    ? Role::ADMIN
                    : Role::CUSTOMER;

                $pengguna->role_id = Role::query()->where('kode', $targetCode)->value('id');
                if (blank($pengguna->peran)) {
                    $pengguna->peran = $targetCode;
                }
            } elseif (blank($pengguna->peran)) {
                $pengguna->peran = Role::query()->whereKey($pengguna->role_id)->value('kode') ?? Role::CUSTOMER;
            }
        });
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id', 'id');
    }

    public function roleCode(): string
    {
        if ($this->role_id) {
            $kode = $this->relationLoaded('role')
                ? $this->role?->kode
                : $this->role()->value('kode');

            if (is_string($kode) && $kode !== '') {
                return strtoupper($kode);
            }
        }

        return strtoupper(trim((string) ($this->peran ?? '')));
    }

    public function hasRole(string $role): bool
    {
        return $this->roleCode() === strtoupper(trim($role));
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::ADMIN);
    }

    public function isCustomer(): bool
    {
        return $this->hasRole(Role::CUSTOMER);
    }

    /**
     * Kolom yang disembunyikan saat dikonversi ke Array/JSON
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Casts tipe data
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function getAuthPasswordName()
{
    return 'password';
}
}

