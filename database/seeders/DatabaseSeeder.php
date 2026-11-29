<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Akun Owner pertama selalu dibuat; data contoh hanya di luar production.
     */
    public function run(): void
    {
        User::factory()->owner()->create([
            'nama' => 'Budi Santoso',
            'email' => 'owner@healti.id',
            'password' => 'Owner123!',
        ]);

        if (app()->isProduction()) {
            return;
        }

        $this->call([AkunContohSeeder::class, DataApotekSeeder::class]);
    }
}
