<?php

namespace Database\Factories;

use App\Models\Pengguna;

/**
 * Alias factory agar pemanggil lama yang merujuk UserFactory tetap menghasilkan Pengguna yang valid.
 */
class UserFactory extends PenggunaFactory
{
    protected $model = Pengguna::class;

    public function unverified(): static
    {
        return $this->state(fn () => []);
    }
}
