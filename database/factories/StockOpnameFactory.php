<?php

namespace Database\Factories;

use App\Enums\StatusOpname;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockOpname>
 */
class StockOpnameFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tanggal' => today(),
            'id_pengguna' => User::factory(),
            'area' => 'Rak A',
            'status' => StatusOpname::Draf,
        ];
    }
}
