<?php

namespace Database\Factories;

use App\Models\DetailPembelian;
use App\Models\Obat;
use App\Models\Pembelian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DetailPembelian>
 */
class DetailPembelianFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_pembelian' => Pembelian::factory(),
            'id_obat' => Obat::factory(),
            'jumlah' => 10,
            'harga_beli' => 10000,
        ];
    }
}
