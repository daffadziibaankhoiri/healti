<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KelolaAkunTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->owner = User::factory()->owner()->create();
    }

    public function test_owner_melihat_daftar_akun(): void
    {
        $menunggu = User::factory()->menunggu()->create(['nama' => 'Dewi Lestari']);

        $this->actingAs($this->owner)->get('/akun')
            ->assertOk()
            ->assertSee('Dewi Lestari')
            ->assertSee(route('akun.setujui', $menunggu));
    }

    public function test_menyetujui_akun_menunggu_dengan_peran_terpilih(): void
    {
        $akun = User::factory()->menunggu()->create();

        $this->actingAs($this->owner)->patch(route('akun.setujui', $akun), ['peran' => 'apoteker'])->assertRedirect();

        $akun->refresh();
        $this->assertSame(StatusAkun::Aktif, $akun->status);
        $this->assertSame(Peran::Apoteker, $akun->peran);
        $this->assertSame($this->owner->getKey(), $akun->disetujui_oleh);
    }

    public function test_tidak_bisa_menyetujui_sebagai_owner(): void
    {
        $akun = User::factory()->menunggu()->create();

        $this->actingAs($this->owner)->patch(route('akun.setujui', $akun), ['peran' => 'owner'])->assertSessionHasErrors('peran');
        $this->assertSame(StatusAkun::Menunggu, $akun->refresh()->status);
    }

    public function test_menolak_akun_menghapus_datanya(): void
    {
        $akun = User::factory()->menunggu()->create();

        $this->actingAs($this->owner)->delete(route('akun.tolak', $akun))->assertRedirect();

        $this->assertModelMissing($akun);
    }

    public function test_menonaktifkan_dan_mengaktifkan_akun(): void
    {
        $akun = User::factory()->create();

        $this->actingAs($this->owner)->patch(route('akun.status', $akun));
        $this->assertSame(StatusAkun::Nonaktif, $akun->refresh()->status);

        $this->actingAs($this->owner)->patch(route('akun.status', $akun));
        $this->assertSame(StatusAkun::Aktif, $akun->refresh()->status);
    }

    public function test_ubah_peran_dan_reset_password(): void
    {
        $akun = User::factory()->create();

        $this->actingAs($this->owner)->patch(route('akun.peran', $akun), ['peran' => 'apoteker']);
        $this->actingAs($this->owner)->patch(route('akun.password', $akun), [
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ]);

        $akun->refresh();
        $this->assertSame(Peran::Apoteker, $akun->peran);
        $this->assertTrue(Hash::check('baru12345', $akun->password));
    }

    public function test_tambah_akun_langsung_aktif(): void
    {
        $this->actingAs($this->owner)->post(route('akun.store'), [
            'nama' => 'Ratna Kumala',
            'email' => 'ratna@healti.id',
            'peran' => 'staff',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasNoErrors();

        $akun = User::query()->where('email', 'ratna@healti.id')->firstOrFail();
        $this->assertSame(StatusAkun::Aktif, $akun->status);
        $this->assertSame(Peran::Staff, $akun->peran);
    }

    public function test_tambah_akun_gagal_memakai_error_bag_modal(): void
    {
        $this->actingAs($this->owner)->post(route('akun.store'), ['nama' => '', 'peran' => 'owner'])
            ->assertSessionHasErrorsIn('tambahAkun', ['nama', 'peran']);
    }

    public function test_owner_tidak_bisa_mengubah_diri_sendiri_atau_owner_lain(): void
    {
        $ownerLain = User::factory()->owner()->create();

        $this->actingAs($this->owner)->patch(route('akun.status', $this->owner))->assertForbidden();
        $this->actingAs($this->owner)->patch(route('akun.peran', $ownerLain), ['peran' => 'staff'])->assertForbidden();
    }

    public function test_non_owner_tidak_bisa_mengelola_akun(): void
    {
        $akun = User::factory()->menunggu()->create();

        $this->actingAs(User::factory()->apoteker()->create())
            ->patch(route('akun.setujui', $akun), ['peran' => 'staff'])
            ->assertForbidden();
    }
}
