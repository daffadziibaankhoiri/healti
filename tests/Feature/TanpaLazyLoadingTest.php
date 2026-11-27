<?php

namespace Tests\Feature;

use App\Enums\StatusOpname;
use App\Models\Batch;
use App\Models\DetailPembelian;
use App\Models\DetailStockOpname;
use App\Models\DetailTransaksi;
use App\Models\Retur;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Model::preventLazyLoading() aktif di luar produksi (AppServiceProvider), jadi relasi yang lupa
 * di-eager-load (N+1) membuat halaman error. Test ini membuka setiap halaman dengan banyak baris data.
 */
class TanpaLazyLoadingTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_halaman_dengan_banyak_baris_tanpa_n_plus_1(): void
    {
        $this->withoutVite();
        $this->seed();
        $owner = User::query()->where('email', 'owner@healti.id')->sole();
        $batch = Batch::query()->where('stok', '>', 0)->get();

        foreach ($batch->take(3) as $item) {
            DetailTransaksi::factory()->count(2)->for(Transaksi::factory()->for($owner, 'pengguna'))->for($item)->create();
            Retur::factory()->for($item)->create(['id_supplier' => $item->id_supplier]);
            DetailPembelian::factory()->create(['id_obat' => $item->id_obat]);
        }
        $opname = StockOpname::factory()->count(3)->create(['status' => StatusOpname::Final]);
        $opname->each(fn (StockOpname $baris) => DetailStockOpname::factory()->for($baris)->for($batch->first())->create());
        StockOpname::factory()->has(DetailStockOpname::factory()->for($batch->first())->state(['selisih' => -1, 'stok_fisik' => 1]), 'detail')->create();

        $halaman = [
            route('dashboard'), route('dashboard', ['periode' => 'harian']), route('obat.index'), route('kategori.index'),
            route('supplier.index'), route('supplier.show', Supplier::query()->first()), route('kasir.index'),
            route('stock-opname.index'), route('stock-opname.index', ['tab' => 'retur']), route('laporan.index'), route('akun.index'),
            route('kasir.struk', Transaksi::query()->first()),
        ];
        foreach ($halaman as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }
    }
}
