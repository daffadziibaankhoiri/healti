<?php

namespace Tests\Feature;

use App\Models\DetailPembelian;
use App\Models\Pembelian;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_apoteker_menambah_dan_mengubah_supplier(): void
    {
        $apoteker = User::factory()->apoteker()->create();

        $this->actingAs($apoteker)->post(route('supplier.store'), ['nama' => 'PT Sehat Abadi', 'kontak' => '0812000111'])
            ->assertSessionHasNoErrors();
        $supplier = Supplier::query()->where('nama', 'PT Sehat Abadi')->firstOrFail();

        $this->actingAs($apoteker)->put(route('supplier.update', $supplier), ['nama' => 'PT Sehat Abadi Jaya', 'kontak' => '0812000222', 'alamat' => 'Bandung'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Bandung', $supplier->refresh()->alamat);
    }

    public function test_tambah_supplier_tanpa_kontak_ditolak(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('supplier.store'), ['nama' => 'PT Tanpa Kontak'])
            ->assertSessionHasErrors(['kontak' => 'Kontak supplier wajib diisi.']);
    }

    public function test_supplier_dengan_riwayat_pembelian_tidak_bisa_dihapus(): void
    {
        $owner = User::factory()->owner()->create();
        $pembelian = Pembelian::factory()->create();
        $kosong = Supplier::factory()->create();

        $this->actingAs($owner)->delete(route('supplier.destroy', $pembelian->id_supplier))->assertSessionHas('error');
        $this->assertModelExists($pembelian->supplier);

        $this->actingAs($owner)->delete(route('supplier.destroy', $kosong))->assertSessionHas('success');
        $this->assertModelMissing($kosong);
    }

    public function test_riwayat_restock_menampilkan_pembelian_supplier_itu_saja(): void
    {
        $supplier = Supplier::factory()->create();
        $pembelian = Pembelian::factory()->for($supplier)->create(['no_faktur' => 'FKT-11111', 'total' => 250000]);
        DetailPembelian::factory()->for($pembelian)->create(['jumlah' => 30]);
        Pembelian::factory()->create(['no_faktur' => 'FKT-99999']);

        $this->actingAs(User::factory()->create())->get(route('supplier.show', $supplier))
            ->assertOk()
            ->assertSee('FKT-11111')
            ->assertSee('Rp 250.000')
            ->assertDontSee('FKT-99999');
    }

    public function test_daftar_supplier_menampilkan_nilai_pembelian_dan_restock_terbaru(): void
    {
        $supplier = Supplier::factory()->create(['nama' => 'PT Sehat Farma']);
        Pembelian::factory()->for($supplier)->create(['no_faktur' => 'FKT-00001', 'total' => 100000]);
        Pembelian::factory()->for($supplier)->create(['no_faktur' => 'FKT-00002', 'total' => 50000]);

        $this->actingAs(User::factory()->create())->get(route('supplier.index'))
            ->assertOk()
            ->assertSee('2 transaksi')
            ->assertSee('Rp 150.000')
            ->assertSeeInOrder(['Riwayat Pembelian / Restock', 'FKT-00002']);
    }

    public function test_staff_tidak_bisa_mengubah_supplier(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('supplier.store'), ['nama' => 'PT X', 'kontak' => '1'])
            ->assertForbidden();
    }
}
