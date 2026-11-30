<?php

namespace Database\Factories;

use App\Models\Pengguna;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Pengguna>
 */
class PenggunaFactory extends Factory
{
    protected $model = Pengguna::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'no_hp' => fake()->numerify('08##########'),
            'password' => static::$password ??= Hash::make('password'),
            'role_id' => fn () => Role::query()->where('kode', Role::CUSTOMER)->value('id'),
            'peran' => Role::CUSTOMER,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->withRole(Role::ADMIN);
    }

    public function customer(): static
    {
        return $this->withRole(Role::CUSTOMER);
    }

    public function withRole(string $kode): static
    {
        $normalized = strtoupper(trim($kode));

        return $this->state(fn () => [
            'role_id' => Role::query()->where('kode', $normalized)->value('id'),
            'peran' => $normalized,
        ]);
    }
}
