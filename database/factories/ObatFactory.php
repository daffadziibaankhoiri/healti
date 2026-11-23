<?php

namespace Database\Factories;

use App\Models\Kategori;
use App\Models\Obat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Obat>
 */
class ObatFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku' => fake()->unique()->bothify('OBT-???-###'),
            'nama_obat' => ucfirst(fake()->word()).' '.fake()->randomElement([100, 250, 500]).'mg',
            'id_kategori' => Kategori::factory(),
            'satuan' => fake()->randomElement(['strip', 'botol', 'tablet', 'sachet']),
            'stok_minimum' => 10,
            'harga_jual' => 15000,
            'harga_pokok' => 10000,
        ];
    }
}
