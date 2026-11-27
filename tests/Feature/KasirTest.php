<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Obat;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class KasirTest extends TestCase
{
    use RefreshDatabase;

    private Obat $obat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->obat = Obat::factory()->create(['nama_obat' => 'Paracetamol 500mg', 'harga_jual' => 5000]);
    }

    private function batch(string $noBatch, int $stok, int $hariLagi, int $hargaBeli = 3000): Batch
    {
        return Batch::factory()->for($this->obat)->create([
            'no_batch' => $noBatch, 'stok' => $stok, 'tgl_kedaluwarsa' => today()->addDays($hariLagi), 'harga_beli' => $hargaBeli,
        ]);
    }

    /**
     * @param  array<int, int>|null  $items
     */
    private function jual(?array $items = null, int $bayar = 100000): TestResponse
    {
        return $this->actingAs(User::factory()->create())->post(route('kasir.store'), [
            'items' => $items ?? [$this->obat->getKey() => 3],
            'bayar' => $bayar,
        ]);
    }

    public function test_fefo_memilih_batch_dengan_kedaluwarsa_terdekat(): void
    {
        $jauh = $this->batch('LOT-JAUH', 10, 300);
        $dekat = $this->batch('LOT-DEKAT', 10, 30);

        $this->jual()->assertSessionHasNoErrors()->assertRedirect(route('kasir.index'));

        $this->assertSame(7, $dekat->refresh()->stok);
        $this->assertSame(10, $jauh->refresh()->stok);
        $transaksi = Transaksi::query()->sole();
        $this->assertEquals(15000, $transaksi->total);
        $this->assertEquals(85000, $transaksi->kembalian);
        $this->assertMatchesRegularExpression('/^TRX-\d{8}-\d{5}$/', $transaksi->no_transaksi);
    }

    public function test_jumlah_dipecah_ke_dua_batch_bila_satu_batch_kurang(): void
    {
        $dekat = $this->batch('LOT-DEKAT', 2, 30, hargaBeli: 3000);
        $jauh = $this->batch('LOT-JAUH', 10, 300, hargaBeli: 3500);

        $this->jual([$this->obat->getKey() => 5])->assertSessionHasNoErrors();

        $this->assertSame(0, $dekat->refresh()->stok);
        $this->assertSame(7, $jauh->refresh()->stok);
        $detail = Transaksi::query()->sole()->detail()->orderBy('id_detail')->get();
        $this->assertSame([[$dekat->getKey(), 2], [$jauh->getKey(), 3]], $detail->map(fn ($baris) => [$baris->id_batch, $baris->jumlah])->all());
        $this->assertEquals([3000, 3500], $detail->pluck('harga_pokok')->map(fn ($nilai) => (float) $nilai)->all());
    }

    public function test_batch_kedaluwarsa_dilewati_dan_obat_yang_hanya_punya_batch_kedaluwarsa_ditolak(): void
    {
        $kedaluwarsa = $this->batch('LOT-LEWAT', 50, -1);

        $this->jual()->assertSessionHasErrors(['items' => 'Paracetamol 500mg tidak dapat dijual: seluruh batch berstok sudah kedaluwarsa.']);
        $this->assertSame(50, $kedaluwarsa->refresh()->stok);
        $this->assertDatabaseCount('transaksi', 0);

        // Begitu ada batch layak jual, batch kedaluwarsa tetap tidak tersentuh.
        $layak = $this->batch('LOT-BARU', 10, 100);
        $this->jual()->assertSessionHasNoErrors();
        $this->assertSame(50, $kedaluwarsa->refresh()->stok);
        $this->assertSame(7, $layak->refresh()->stok);
    }

    public function test_stok_kurang_ditolak_tanpa_mengubah_stok_apa_pun(): void
    {
        $lain = Obat::factory()->create(['harga_jual' => 1000]);
        $batchLain = Batch::factory()->for($lain)->create(['stok' => 10]);
        $batch = $this->batch('LOT-A', 2, 30);

        // Obat pertama cukup, obat kedua kurang: seluruh transaksi batal (atomik).
        $this->jual([$lain->getKey() => 4, $this->obat->getKey() => 3])
            ->assertSessionHasErrors(['items' => 'Stok Paracetamol 500mg tidak cukup: tersedia 2 (batch belum kedaluwarsa), diminta 3.']);

        $this->assertSame(10, $batchLain->refresh()->stok);
        $this->assertSame(2, $batch->refresh()->stok);
        $this->assertDatabaseCount('transaksi', 0);
    }

    public function test_uang_bayar_kurang_dan_obat_nonaktif_ditolak(): void
    {
        $this->batch('LOT-A', 10, 30);

        $this->jual(bayar: 14999)->assertSessionHasErrors(['bayar' => 'Uang bayar kurang dari total Rp 15.000.']);

        $this->obat->delete();
        $this->jual()->assertSessionHasErrors('items');
        $this->assertDatabaseCount('transaksi', 0);
    }

    public function test_popup_berhasil_dan_struk_siap_cetak(): void
    {
        $this->batch('LOT-A', 10, 30);
        $kasir = User::factory()->create();
        $this->actingAs($kasir)->post(route('kasir.store'), ['items' => [$this->obat->getKey() => 3], 'bayar' => 100000])
            ->assertSessionHas('transaksi_baru');
        $transaksi = Transaksi::query()->sole();

        $this->actingAs($kasir)->withSession(['transaksi_baru' => $transaksi->getKey()])->get(route('kasir.index'))
            ->assertSee('Transaksi Berhasil')
            ->assertSee($transaksi->no_transaksi)
            ->assertSee(route('kasir.struk', $transaksi));

        $this->actingAs($kasir)->get(route('kasir.struk', [$transaksi, 'lebar' => 58]))
            ->assertOk()
            ->assertSee('size: 58mm auto', false)
            ->assertSee('window.print()', false)
            ->assertSee('15.000');
    }

    public function test_struk_hanya_bisa_dibuka_kasirnya_sendiri_atau_owner(): void
    {
        $transaksi = Transaksi::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('kasir.struk', $transaksi))->assertForbidden();
        $this->actingAs(User::factory()->apoteker()->create())->get(route('kasir.struk', $transaksi))->assertForbidden();
        $this->actingAs($transaksi->pengguna)->get(route('kasir.struk', $transaksi))->assertOk();
        $this->actingAs(User::factory()->owner()->create())->get(route('kasir.struk', $transaksi))->assertOk();

        // Pop-up berhasil juga tidak bisa dipakai untuk mengintip transaksi orang lain.
        $this->actingAs(User::factory()->create())->withSession(['transaksi_baru' => $transaksi->getKey()])->get(route('kasir.index'))
            ->assertDontSee($transaksi->no_transaksi);
    }

    public function test_halaman_kasir_menandai_obat_kedaluwarsa_dan_tidak_memuat_hpp(): void
    {
        $this->batch('LOT-LEWAT', 5, -10);

        $this->actingAs(User::factory()->create())->get(route('kasir.index'))
            ->assertOk()
            ->assertSee('data-kedaluwarsa="1"', false)
            ->assertSee('tidak ada batch layak jual')
            ->assertViewHas('daftarObat', fn ($daftarObat): bool => ! array_key_exists('harga_pokok', $daftarObat->first()->getAttributes()));
    }
}
