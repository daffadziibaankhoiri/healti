<?php

namespace Database\Factories;

use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaksi>
 */
class TransaksiFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'no_transaksi' => fake()->unique()->bothify('TRX-########'),
            'tanggal' => now(),
            'id_pengguna' => User::factory(),
            'total' => 15000,
            'bayar' => 20000,
            'kembalian' => 5000,
        ];
    }
}
