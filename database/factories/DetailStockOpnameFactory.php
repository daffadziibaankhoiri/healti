<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\DetailStockOpname;
use App\Models\StockOpname;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DetailStockOpname>
 */
class DetailStockOpnameFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_opname' => StockOpname::factory(),
            'id_batch' => Batch::factory(),
            'stok_sistem' => 50,
            'stok_fisik' => 50,
            'selisih' => 0,
            'alasan' => null,
        ];
    }
}
