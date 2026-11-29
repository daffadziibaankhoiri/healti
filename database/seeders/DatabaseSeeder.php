<?php

namespace Database\Seeders;

use App\Enums\Peran;
use App\Enums\StatusAkun;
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
        // Tanpa factory: di production Faker tidak terpasang (composer --no-dev).
        User::query()->forceCreate([
            'nama' => 'Budi Santoso',
            'email' => 'owner@healti.id',
            'password' => 'Owner123!',
            'peran' => Peran::Owner,
            'status' => StatusAkun::Aktif,
            'email_verified_at' => now(),
        ]);

        if (app()->isProduction()) {
            return;
        }

        $this->call([AkunContohSeeder::class, DataApotekSeeder::class]);
    }
}
