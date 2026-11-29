<?php

namespace Database\Seeders;

use App\Enums\Peran;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Akun Apoteker dan Staff untuk demo. Aman dijalankan berulang: email yang sudah ada dilewati.
 */
class AkunContohSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $akunContoh = [
            ['Siti Rahayu', 'apoteker@healti.id', 'Apoteker123!', Peran::Apoteker, StatusAkun::Aktif],
            ['Andi Wijaya', 'staff@healti.id', 'Staff123!', Peran::Staff, StatusAkun::Aktif],
            ['Dewi Lestari', 'dewi@healti.id', 'Staff123!', Peran::Staff, StatusAkun::Menunggu],
            ['Rizky Pratama', 'rizky@healti.id', 'Staff123!', Peran::Apoteker, StatusAkun::Nonaktif],
        ];

        foreach ($akunContoh as [$nama, $email, $password, $peran, $status]) {
            User::query()->firstOrCreate(['email' => $email], User::factory()->raw(compact('nama', 'password', 'peran', 'status')));
        }
    }
}
