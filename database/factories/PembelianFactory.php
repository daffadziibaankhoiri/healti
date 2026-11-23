<?php

namespace Database\Factories;

use App\Models\Pembelian;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pembelian>
 */
class PembelianFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_supplier' => Supplier::factory(),
            'id_pengguna' => User::factory(),
            'no_faktur' => fake()->unique()->bothify('FKT-#####'),
            'tanggal' => today(),
            'total' => 0,
        ];
    }
}
