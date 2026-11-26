<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Obat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KategoriTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_apoteker_menambah_mengubah_dan_menghapus_kategori(): void
    {
        $apoteker = User::factory()->apoteker()->create();

        $this->actingAs($apoteker)->post(route('kategori.store'), ['nama_kategori' => 'Antibiotik'])->assertSessionHasNoErrors();
        $kategori = Kategori::query()->where('nama_kategori', 'Antibiotik')->firstOrFail();

        $this->actingAs($apoteker)->put(route('kategori.update', $kategori), ['nama_kategori' => 'Antibiotika', 'deskripsi' => 'Obat infeksi bakteri'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Antibiotika', $kategori->refresh()->nama_kategori);

        $this->actingAs($apoteker)->delete(route('kategori.destroy', $kategori))->assertSessionHas('success');
        $this->assertModelMissing($kategori);
    }

    public function test_kategori_yang_dipakai_obat_nonaktif_pun_tidak_bisa_dihapus(): void
    {
        $obat = Obat::factory()->create();
        $obat->delete();

        $this->actingAs(User::factory()->owner()->create())
            ->delete(route('kategori.destroy', $obat->id_kategori))
            ->assertSessionHas('error');

        $this->assertModelExists($obat->kategori);
    }

    public function test_nama_kategori_harus_unik_dan_modal_terbuka_lagi(): void
    {
        Kategori::factory()->create(['nama_kategori' => 'Vitamin']);
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->from(route('kategori.index'))
            ->post(route('kategori.store'), ['nama_kategori' => 'Vitamin', '_modal' => 'modal-tambah-kategori'])
            ->assertSessionHasErrors(['nama_kategori' => 'Nama kategori sudah ada.']);

        $this->actingAs($owner)->from(route('kategori.index'))->followingRedirects()
            ->post(route('kategori.store'), ['nama_kategori' => 'Vitamin', '_modal' => 'modal-tambah-kategori'])
            ->assertSee('id="modal-tambah-kategori" aria-labelledby="modal-tambah-kategori-title" class="modal" data-buka="true"', false)
            ->assertSee('Nama kategori sudah ada.');
    }

    public function test_staff_hanya_bisa_melihat_kategori(): void
    {
        $staff = User::factory()->create();
        $kategori = Kategori::factory()->create(['nama_kategori' => 'Analgesik']);

        $this->actingAs($staff)->get(route('kategori.index'))
            ->assertOk()
            ->assertSee('Analgesik')
            ->assertDontSee('Tambah Kategori');

        $this->actingAs($staff)->post(route('kategori.store'), ['nama_kategori' => 'Baru'])->assertForbidden();
        $this->actingAs($staff)->delete(route('kategori.destroy', $kategori))->assertForbidden();
    }
}
