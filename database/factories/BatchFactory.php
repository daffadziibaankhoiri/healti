<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\Obat;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Batch>
 */
class BatchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_obat' => Obat::factory(),
            'id_supplier' => Supplier::factory(),
            'no_batch' => fake()->unique()->bothify('LOT-####-?'),
            'tgl_masuk' => today()->subMonth(),
            'tgl_kedaluwarsa' => today()->addYear(),
            'harga_beli' => 10000,
            'stok_awal' => 50,
            'stok' => 50,
        ];
    }

    public function kedaluwarsa(): static
    {
        return $this->state(fn (): array => ['tgl_kedaluwarsa' => today()->subDay()]);
    }

    public function segeraKedaluwarsa(): static
    {
        return $this->state(fn (): array => ['tgl_kedaluwarsa' => today()->addDays(30)]);
    }
}
