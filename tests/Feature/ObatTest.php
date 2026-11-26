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

    public function test_cari_nama_sku_kategori_dan_filter_kategori(): void
    {
        $vitamin = Kategori::factory()->create(['nama_kategori' => 'Suplemen']);
        Obat::factory()->create(['nama_obat' => 'Amoxicillin 500mg', 'sku' => 'OBT-AMX-500']);
        Obat::factory()->for($vitamin)->create(['nama_obat' => 'Vitamin C 100mg', 'sku' => 'OBT-VTC-100']);
        $staff = User::factory()->create();

        // Dropdown pop-up barang masuk memuat semua obat, jadi yang dicek isi tabel, bukan seluruh HTML.
        $namaDiTabel = fn (array $query): array => $this->actingAs($staff)->get(route('obat.index', $query))
            ->viewData('daftarObat')->pluck('nama_obat')->all();

        $this->assertSame(['Amoxicillin 500mg'], $namaDiTabel(['cari' => 'AMX']));
        $this->assertSame(['Vitamin C 100mg'], $namaDiTabel(['cari' => 'suplemen']));
        $this->assertSame(['Vitamin C 100mg'], $namaDiTabel(['kategori' => $vitamin->getKey()]));
    }

    public function test_filter_status_fefo_dan_nonaktif(): void
    {
        $aman = Obat::factory()->create(['nama_obat' => 'Obat Aman']);
        Batch::factory()->for($aman)->create(['tgl_kedaluwarsa' => today()->addYear()]);
        // Batch kedaluwarsa yang stoknya habis tidak ikut menentukan status.
        Batch::factory()->for($aman)->create(['tgl_kedaluwarsa' => today()->subDay(), 'stok' => 0]);

        $segera = Obat::factory()->create(['nama_obat' => 'Obat Segera']);
        Batch::factory()->for($segera)->create(['tgl_kedaluwarsa' => today()->addDays(10)]);
        Batch::factory()->for($segera)->create(['tgl_kedaluwarsa' => today()->addYear()]);

        $lewat = Obat::factory()->create(['nama_obat' => 'Obat Lewat']);
        Batch::factory()->for($lewat)->create(['tgl_kedaluwarsa' => today()->subDay()]);

        Obat::factory()->create(['nama_obat' => 'Obat Tanpa Batch']);
        Obat::factory()->create(['nama_obat' => 'Obat Nonaktif'])->delete();

        $harapan = [
            Batch::FEFO_AMAN => ['Obat Aman'],
            Batch::FEFO_SEGERA => ['Obat Segera'],
            Batch::FEFO_KEDALUWARSA => ['Obat Lewat', 'Obat Tanpa Batch'],
            'nonaktif' => ['Obat Nonaktif'],
            '' => ['Obat Aman', 'Obat Lewat', 'Obat Segera', 'Obat Tanpa Batch'],
        ];
        $staff = User::factory()->create();

        foreach ($harapan as $status => $tampil) {
            $nama = $this->actingAs($staff)->get(route('obat.index', ['status' => $status]))
                ->viewData('daftarObat')->pluck('nama_obat')->all();

            $this->assertSame($tampil, $nama, "Filter status '{$status}'");
        }
    }

    public function test_status_fefo_obat_mengikuti_batch_berstok_terdekat(): void
    {
        $obat = Obat::factory()->create();
        $this->assertSame(Batch::FEFO_KEDALUWARSA, $obat->status_fefo);

        Batch::factory()->for($obat)->create(['tgl_kedaluwarsa' => today()->addDays(10), 'stok' => 0]);
        Batch::factory()->for($obat)->create(['tgl_kedaluwarsa' => today()->addYear()]);

        $this->assertSame(Batch::FEFO_AMAN, $obat->refresh()->status_fefo);
    }

    public function test_daftar_obat_dipaginasi_lima_per_halaman(): void
    {
        Obat::factory()->count(7)->create();

        $this->actingAs(User::factory()->create())->get(route('obat.index'))
            ->assertOk()
            ->assertSee('Menampilkan 1 sampai 5 dari 7 obat')
            ->assertViewHas('daftarObat', fn ($daftar) => $daftar->count() === 5 && $daftar->total() === 7);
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

    public function test_baris_batch_obat_urut_fefo_dengan_status(): void
    {
        $obat = Obat::factory()->create();
        Batch::factory()->for($obat)->create(['no_batch' => 'LOT-AMAN', 'tgl_kedaluwarsa' => today()->addYear()]);
        Batch::factory()->for($obat)->create(['no_batch' => 'LOT-LEWAT', 'tgl_kedaluwarsa' => today()->subDay()]);
        Batch::factory()->for($obat)->create(['no_batch' => 'LOT-SEGERA', 'tgl_kedaluwarsa' => today()->addDays(10)]);

        $this->actingAs(User::factory()->create())->get(route('obat.index'))
            ->assertOk()
            ->assertSee('data-expand="batch-obat-'.$obat->getKey().'"', false)
            ->assertSeeInOrder(['Detail batch', 'LOT-LEWAT', 'lewat 1 hari', 'Kedaluwarsa', 'LOT-SEGERA', '10 hari lagi', 'Segera', 'LOT-AMAN', 'Aman']);
    }

    public function test_hpp_tidak_tampil_untuk_non_owner(): void
    {
        Obat::factory()->create(['harga_pokok' => 12345]);

        $this->actingAs(User::factory()->apoteker()->create())->get(route('obat.index'))
            ->assertOk()->assertDontSee('Harga Pokok')->assertDontSee('12.345');
        $this->actingAs(User::factory()->owner()->create())->get(route('obat.index'))
            ->assertOk()->assertSee('Harga Pokok')->assertSee('Rp 12.345');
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
