<?php

namespace Database\Factories;

use App\Enums\AlasanRetur;
use App\Models\Batch;
use App\Models\Retur;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Retur>
 */
class ReturFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_supplier' => Supplier::factory(),
            'id_batch' => Batch::factory(),
            'id_pengguna' => User::factory(),
            'jumlah' => 5,
            'alasan' => AlasanRetur::Rusak,
            'catatan' => null,
        ];
    }
}
