<?php

namespace Database\Factories;

use App\Enums\StatusKirim;
use App\Models\Batch;
use App\Models\Notifikasi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notifikasi>
 */
class NotifikasiFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_batch' => Batch::factory(),
            'tanggal' => today(),
            'pesan' => fake()->sentence(),
            'kanal' => 'email',
            'status_kirim' => StatusKirim::Menunggu,
            'status_baca' => false,
        ];
    }
}
