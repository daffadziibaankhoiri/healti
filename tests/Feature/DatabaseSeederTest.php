<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Enums\StatusAkun;
use App\Models\Batch;
use App\Models\Obat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_membuat_owner_dan_data_contoh(): void
    {
        $this->seed();

        $owner = User::query()->where('email', 'owner@healti.id')->firstOrFail();
        $this->assertSame(Peran::Owner, $owner->peran);
        $this->assertSame(StatusAkun::Aktif, $owner->status);
        $this->assertTrue(Hash::check('Owner123!', $owner->password));

        $this->assertSame(9, Obat::query()->count());
        $this->assertSame(20, Batch::query()->count());

        // Tetracycline sengaja hanya punya batch kedaluwarsa (contoh blokir di kasir).
        $tetracycline = Obat::query()->where('sku', 'OBT-TET-009')->firstOrFail();
        $this->assertTrue($tetracycline->batch->every(fn (Batch $batch): bool => $batch->status_fefo === Batch::FEFO_KEDALUWARSA));
    }

    public function test_peran_dan_status_tidak_bisa_diisi_massal(): void
    {
        $user = new User(['nama' => 'A', 'email' => 'a@b.c', 'password' => 'x', 'peran' => 'owner', 'status' => 'aktif']);

        $this->assertNull($user->peran);
        $this->assertNull($user->status);
    }
}
