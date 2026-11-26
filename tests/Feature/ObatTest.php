<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Kategori;
use App\Models\Obat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ObatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /**
     * @return array<string, mixed>
     */
    private function dataObat(array $ubah = []): array
    {
        return [
            'sku' => 'OBT-PAR-500',
            'nama_obat' => 'Paracetamol 500mg',
            'id_kategori' => Kategori::factory()->create()->getKey(),
            'satuan' => 'strip',
            'stok_minimum' => 10,
            'harga_jual' => 5000,
            'harga_pokok' => 3500,
            ...$ubah,
        ];
    }

    public function test_owner_menambah_obat_beserta_hpp(): void
    {
        $this->actingAs(User::factory()->owner()->create())->post(route('obat.store'), $this->dataObat())->assertSessionHasNoErrors();

        $this->assertEquals(3500, Obat::query()->where('sku', 'OBT-PAR-500')->value('harga_pokok'));
    }

    public function test_apoteker_tidak_bisa_mengisi_atau_mengubah_hpp(): void
    {
        $apoteker = User::factory()->apoteker()->create();

        $this->actingAs($apoteker)->post(route('obat.store'), $this->dataObat())->assertSessionHasNoErrors();
        $obat = Obat::query()->where('sku', 'OBT-PAR-500')->firstOrFail();
        $this->assertEquals(0, $obat->harga_pokok);

        $obat->update(['harga_pokok' => 4000]);
        $this->actingAs($apoteker)->put(route('obat.update', $obat), $this->dataObat(['harga_pokok' => 1]))->assertSessionHasNoErrors();
        $this->assertEquals(4000, $obat->refresh()->harga_pokok);

        $this->actingAs($apoteker)->get(route('obat.edit', $obat))->assertOk()->assertDontSee('name="harga_pokok"', false);
    }

    public function test_sku_harus_unik_termasuk_obat_nonaktif(): void
    {
        Obat::factory()->create(['sku' => 'OBT-PAR-500'])->delete();

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('obat.store'), $this->dataObat())
            ->assertSessionHasErrors(['sku' => 'SKU sudah dipakai obat lain.']);
    }

    public function test_ubah_obat_boleh_memakai_sku_sendiri(): void
    {
        $obat = Obat::factory()->create(['sku' => 'OBT-PAR-500']);

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('obat.update', $obat), $this->dataObat(['nama_obat' => 'Paracetamol Baru']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Paracetamol Baru', $obat->refresh()->nama_obat);
    }

    public function test_cari_dan_filter_kategori_serta_status(): void
    {
        $vitamin = Kategori::factory()->create();
        Obat::factory()->create(['nama_obat' => 'Amoxicillin 500mg', 'sku' => 'OBT-AMX-500']);
        Obat::factory()->for($vitamin)->create(['nama_obat' => 'Vitamin C 100mg', 'sku' => 'OBT-VTC-100']);
        Obat::factory()->create(['nama_obat' => 'Ibuprofen 400mg', 'sku' => 'OBT-IBU-400'])->delete();
        $staff = User::factory()->create();

        $this->actingAs($staff)->get(route('obat.index', ['cari' => 'AMX']))
            ->assertSee('Amoxicillin 500mg')->assertDontSee('Vitamin C 100mg');

        $this->actingAs($staff)->get(route('obat.index', ['kategori' => $vitamin->getKey()]))
            ->assertSee('Vitamin C 100mg')->assertDontSee('Amoxicillin 500mg');

        $this->actingAs($staff)->get(route('obat.index'))->assertDontSee('Ibuprofen 400mg');
        $this->actingAs($staff)->get(route('obat.index', ['status' => 'nonaktif']))
            ->assertSee('Ibuprofen 400mg')->assertDontSee('Amoxicillin 500mg');
    }

    public function test_daftar_obat_dipaginasi(): void
    {
        Obat::factory()->count(12)->create();

        $this->actingAs(User::factory()->create())->get(route('obat.index'))
            ->assertOk()
            ->assertViewHas('daftarObat', fn ($daftar) => $daftar->count() === 10 && $daftar->total() === 12);
    }

    public function test_hapus_obat_menonaktifkan_lalu_bisa_dipulihkan(): void
    {
        $owner = User::factory()->owner()->create();
        $obat = Obat::factory()->create();

        $this->actingAs($owner)->delete(route('obat.destroy', $obat))->assertSessionHas('success');
        $this->assertSoftDeleted($obat);

        $this->actingAs($owner)->patch(route('obat.pulihkan', $obat))->assertSessionHas('success');
        $this->assertNotSoftDeleted($obat);
    }

    public function test_detail_obat_menampilkan_batch_urut_fefo_dengan_status(): void
    {
        $obat = Obat::factory()->create();
        Batch::factory()->for($obat)->create(['no_batch' => 'LOT-AMAN', 'tgl_kedaluwarsa' => today()->addYear()]);
        Batch::factory()->for($obat)->create(['no_batch' => 'LOT-LEWAT', 'tgl_kedaluwarsa' => today()->subDay()]);
        Batch::factory()->for($obat)->create(['no_batch' => 'LOT-SEGERA', 'tgl_kedaluwarsa' => today()->addDays(10)]);

        $this->actingAs(User::factory()->create())->get(route('obat.show', $obat))
            ->assertOk()
            ->assertSeeInOrder(['LOT-LEWAT', 'Kedaluwarsa', 'LOT-SEGERA', 'Segera', 'LOT-AMAN', 'Aman']);
    }

    public function test_hpp_tidak_tampil_untuk_non_owner(): void
    {
        $obat = Obat::factory()->create(['harga_pokok' => 12345]);

        foreach ([route('obat.index'), route('obat.show', $obat)] as $url) {
            $this->actingAs(User::factory()->apoteker()->create())->get($url)->assertOk()->assertDontSee('12.345');
            $this->actingAs(User::factory()->owner()->create())->get($url)->assertOk()->assertSee('Rp 12.345');
        }
    }

    public function test_staff_tidak_bisa_mengelola_obat(): void
    {
        $staff = User::factory()->create();
        $obat = Obat::factory()->create();

        $this->actingAs($staff)->get(route('obat.create'))->assertForbidden();
        $this->actingAs($staff)->post(route('obat.store'), $this->dataObat())->assertForbidden();
        $this->actingAs($staff)->delete(route('obat.destroy', $obat))->assertForbidden();
    }
}
