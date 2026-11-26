<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Obat;
use App\Models\Pembelian;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarangMasukTest extends TestCase
{
    use RefreshDatabase;

    private Supplier $supplier;

    private Obat $paracetamol;

    private Obat $amoxicillin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->supplier = Supplier::factory()->create();
        $this->paracetamol = Obat::factory()->create(['harga_pokok' => 0]);
        $this->amoxicillin = Obat::factory()->create(['harga_pokok' => 0]);
    }

    /**
     * @param  array<string, mixed>  $ubah
     * @param  list<array<string, mixed>>|null  $items
     * @return array<string, mixed>
     */
    private function dataFaktur(array $ubah = [], ?array $items = null): array
    {
        return [
            'id_supplier' => $this->supplier->getKey(),
            'no_faktur' => 'FKT-0001',
            'tanggal' => today()->toDateString(),
            'items' => $items ?? [
                ['id_obat' => $this->paracetamol->getKey(), 'no_batch' => 'LOT-A', 'tgl_kedaluwarsa' => today()->addYear()->toDateString(), 'jumlah' => 20, 'harga_beli' => 3000],
                ['id_obat' => $this->amoxicillin->getKey(), 'no_batch' => 'LOT-B', 'tgl_kedaluwarsa' => today()->addMonths(6)->toDateString(), 'jumlah' => 10, 'harga_beli' => 7500],
            ],
            ...$ubah,
        ];
    }

    public function test_penerimaan_barang_menambah_pembelian_batch_dan_stok(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)->post(route('barang-masuk.store'), $this->dataFaktur())
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Faktur FKT-0001 diterima: 2 batch, 30 unit.');

        $pembelian = Pembelian::query()->sole();
        $this->assertEquals(20 * 3000 + 10 * 7500, $pembelian->total);
        $this->assertSame($staff->getKey(), $pembelian->id_pengguna);
        $this->assertSame(2, $pembelian->detail()->count());

        $batch = Batch::query()->where('no_batch', 'LOT-A')->sole();
        $this->assertSame($this->paracetamol->getKey(), $batch->id_obat);
        $this->assertSame($this->supplier->getKey(), $batch->id_supplier);
        $this->assertSame($pembelian->getKey(), $batch->id_pembelian);
        $this->assertSame(20, $batch->stok_awal);
        $this->assertSame(20, $batch->stok);
        $this->assertTrue($batch->tgl_masuk->isToday());

        $this->assertSame(20, (int) $this->paracetamol->batch()->sum('stok'));
        $this->assertSame(10, (int) $this->amoxicillin->batch()->sum('stok'));
    }

    public function test_hpp_obat_diperbarui_dari_harga_beli_terakhir(): void
    {
        $this->actingAs(User::factory()->apoteker()->create())->post(route('barang-masuk.store'), $this->dataFaktur());

        $this->assertEquals(3000, $this->paracetamol->refresh()->harga_pokok);
        $this->assertEquals(7500, $this->amoxicillin->refresh()->harga_pokok);
    }

    public function test_tanggal_kedaluwarsa_harus_setelah_hari_ini_dan_jumlah_lebih_dari_nol(): void
    {
        $items = [['id_obat' => $this->paracetamol->getKey(), 'no_batch' => 'LOT-A', 'tgl_kedaluwarsa' => today()->toDateString(), 'jumlah' => 0, 'harga_beli' => 3000]];

        $this->actingAs(User::factory()->create())->post(route('barang-masuk.store'), $this->dataFaktur(items: $items))
            ->assertSessionHasErrorsIn('barangMasuk', [
                'items.0.tgl_kedaluwarsa' => 'Baris 1: tanggal kedaluwarsa harus setelah hari ini.',
                'items.0.jumlah' => 'Baris 1: jumlah harus lebih dari 0.',
            ]);

        $this->assertDatabaseCount('pembelian', 0);
    }

    public function test_no_batch_tidak_boleh_duplikat_untuk_obat_yang_sama(): void
    {
        Batch::factory()->for($this->paracetamol)->create(['no_batch' => 'LOT-LAMA']);
        $user = User::factory()->create();
        $baris = fn (string $noBatch): array => ['id_obat' => $this->paracetamol->getKey(), 'no_batch' => $noBatch, 'tgl_kedaluwarsa' => today()->addYear()->toDateString(), 'jumlah' => 5, 'harga_beli' => 3000];

        $this->actingAs($user)->post(route('barang-masuk.store'), $this->dataFaktur(items: [$baris('LOT-LAMA')]))
            ->assertSessionHasErrorsIn('barangMasuk', ['items.0.no_batch']);

        $this->actingAs($user)->post(route('barang-masuk.store'), $this->dataFaktur(items: [$baris('LOT-BARU'), $baris('LOT-BARU')]))
            ->assertSessionHasErrorsIn('barangMasuk', ['items.1.no_batch' => 'Baris 2: no batch LOT-BARU sudah tercatat untuk obat ini.']);

        // No batch yang sama boleh untuk obat yang berbeda.
        $this->actingAs($user)->post(route('barang-masuk.store'), $this->dataFaktur(items: [
            ['id_obat' => $this->amoxicillin->getKey()] + $baris('LOT-LAMA'),
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('pembelian', 1);
    }

    public function test_no_faktur_tidak_boleh_dobel_untuk_supplier_yang_sama(): void
    {
        Pembelian::factory()->for($this->supplier)->create(['no_faktur' => 'FKT-0001']);

        $this->actingAs(User::factory()->create())->post(route('barang-masuk.store'), $this->dataFaktur())
            ->assertSessionHasErrorsIn('barangMasuk', ['no_faktur' => 'No faktur ini sudah dicatat untuk supplier tersebut.']);
    }

    public function test_obat_nonaktif_tidak_bisa_diterima(): void
    {
        $this->paracetamol->delete();

        $this->actingAs(User::factory()->create())->post(route('barang-masuk.store'), $this->dataFaktur())
            ->assertSessionHasErrorsIn('barangMasuk', ['items.0.id_obat']);
    }

    public function test_validasi_gagal_membuka_lagi_popup_dengan_isian_sebelumnya(): void
    {
        $items = [['id_obat' => $this->paracetamol->getKey(), 'no_batch' => 'LOT-ISIAN', 'tgl_kedaluwarsa' => '', 'jumlah' => 5, 'harga_beli' => 3000]];

        $this->actingAs(User::factory()->create())->from(route('obat.index'))->followingRedirects()
            ->post(route('barang-masuk.store'), $this->dataFaktur(items: $items))
            ->assertSee('data-buka="true"', false)
            ->assertSee('value="LOT-ISIAN"', false)
            ->assertSee('Baris 1: tanggal kedaluwarsa wajib diisi.');
    }

    public function test_tombol_terima_barang_masuk_tampil_untuk_semua_peran(): void
    {
        $this->actingAs(User::factory()->create())->get(route('obat.index'))
            ->assertSee('Terima Barang Masuk')
            ->assertSee(route('barang-masuk.store'));
    }
}
