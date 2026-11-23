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
        User::factory()->owner()->create([
            'nama' => 'Budi Santoso',
            'email' => 'owner@healti.id',
            'password' => 'Owner123!',
        ]);

        if (app()->isProduction()) {
            return;
        }

        $akunContoh = [
            ['Siti Rahayu', 'apoteker@healti.id', 'Apoteker123!', Peran::Apoteker, StatusAkun::Aktif],
            ['Andi Wijaya', 'staff@healti.id', 'Staff123!', Peran::Staff, StatusAkun::Aktif],
            ['Dewi Lestari', 'dewi@healti.id', 'Staff123!', Peran::Staff, StatusAkun::Menunggu],
            ['Rizky Pratama', 'rizky@healti.id', 'Staff123!', Peran::Apoteker, StatusAkun::Nonaktif],
        ];

        foreach ($akunContoh as [$nama, $email, $password, $peran, $status]) {
            User::factory()->create(compact('nama', 'email', 'password', 'peran', 'status'));
        }

        $this->call(DataApotekSeeder::class);
    }
}
