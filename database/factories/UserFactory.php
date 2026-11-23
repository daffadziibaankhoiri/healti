<?php

namespace Database\Factories;

use App\Enums\Peran;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Default: Staff aktif.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'peran' => Peran::Staff,
            'status' => StatusAkun::Aktif,
            'remember_token' => Str::random(10),
        ];
    }

    public function owner(): static
    {
        return $this->state(fn (): array => ['peran' => Peran::Owner]);
    }

    public function apoteker(): static
    {
        return $this->state(fn (): array => ['peran' => Peran::Apoteker]);
    }

    public function menunggu(): static
    {
        return $this->state(fn (): array => ['status' => StatusAkun::Menunggu]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn (): array => ['status' => StatusAkun::Nonaktif]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
