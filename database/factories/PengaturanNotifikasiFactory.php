<?php

namespace Database\Factories;

use App\Models\PengaturanNotifikasi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PengaturanNotifikasi>
 */
class PengaturanNotifikasiFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ambang_hari' => 90,
            'kanal' => 'email',
            'tujuan' => fake()->safeEmail(),
            'jadwal' => '08:00:00',
            'aktif' => true,
        ];
    }
}
