<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\DetailTransaksi;
use App\Models\Transaksi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DetailTransaksi>
 */
class DetailTransaksiFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_transaksi' => Transaksi::factory(),
            'id_batch' => Batch::factory(),
            'jumlah' => 1,
            'harga' => 15000,
            'harga_pokok' => 10000,
        ];
    }
}
