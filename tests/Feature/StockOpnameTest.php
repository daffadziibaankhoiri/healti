<?php

namespace Tests\Feature;

use App\Enums\StatusOpname;
use App\Models\Batch;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockOpnameTest extends TestCase
{
    use RefreshDatabase;

    private Batch $batch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->batch = Batch::factory()->create(['no_batch' => 'LOT-OPN', 'stok' => 50]);
    }

    /**
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    private function dataDraf(int $fisik, ?string $alasan = null, array $ubah = []): array
    {
        return [
            'area' => 'Gudang Utama',
            'fisik' => [$this->batch->getKey() => $fisik],
            'alasan' => [$this->batch->getKey() => $alasan],
            ...$ubah,
        ];
    }

    public function test_halaman_opname_menampilkan_batch_berstok_untuk_semua_peran(): void
    {
        Batch::factory()->create(['no_batch' => 'LOT-KOSONG', 'stok' => 0]);

        $this->actingAs(User::factory()->create())->get(route('stock-opname.index'))
            ->assertOk()
            ->assertSee('LOT-OPN')
            ->assertDontSee('LOT-KOSONG')
            ->assertDontSee('Simpan Adjustment');
    }

    public function test_alasan_wajib_diisi_bila_ada_selisih(): void
    {
        $this->actingAs(User::factory()->create())->post(route('stock-opname.store'), $this->dataDraf(45))
            ->assertSessionHasErrorsIn('opname', ["alasan.{$this->batch->getKey()}"]);

        $this->assertDatabaseCount('stock_opname', 0);
    }

    public function test_simpan_draf_mencatat_selisih_tanpa_mengubah_stok(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)->post(route('stock-opname.store'), $this->dataDraf(45, 'Kemasan rusak'))
            ->assertSessionHasNoErrors();
        // Simpan ulang menimpa draf yang sama, bukan membuat draf baru.
        $this->actingAs($staff)->post(route('stock-opname.store'), $this->dataDraf(44, 'Kemasan rusak'));

        $draf = StockOpname::query()->sole();
        $this->assertSame(StatusOpname::Draf, $draf->status);
        $this->assertSame('Gudang Utama', $draf->area);
        $detail = $draf->detail()->sole();
        $this->assertSame([50, 44, -6, 'Kemasan rusak'], [$detail->stok_sistem, $detail->stok_fisik, $detail->selisih, $detail->alasan]);
        $this->assertSame(50, $this->batch->refresh()->stok);
    }

    public function test_finalisasi_opname_mengubah_stok_batch(): void
    {
        $apoteker = User::factory()->apoteker()->create();
        $this->actingAs($apoteker)->post(route('stock-opname.store'), $this->dataDraf(45, 'Hilang'));
        $draf = StockOpname::query()->sole();

        $this->actingAs($apoteker)->patch(route('stock-opname.finalisasi', $draf))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Adjustment stok tersimpan untuk 1 batch.');

        $this->assertSame(45, $this->batch->refresh()->stok);
        $this->assertSame(StatusOpname::Final, $draf->refresh()->status);
    }

    public function test_finalisasi_menerapkan_selisih_ke_stok_terkini(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner)->post(route('stock-opname.store'), $this->dataDraf(45, 'Hilang'));
        // Terjual 10 unit setelah draf disimpan.
        $this->batch->update(['stok' => 40]);

        $this->actingAs($owner)->patch(route('stock-opname.finalisasi', StockOpname::query()->sole()));

        $this->assertSame(35, $this->batch->refresh()->stok);
    }

    public function test_finalisasi_ditolak_bila_stok_jadi_negatif(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner)->post(route('stock-opname.store'), $this->dataDraf(10, 'Hilang'));
        $this->batch->update(['stok' => 30]);
        $draf = StockOpname::query()->sole();

        $this->actingAs($owner)->patch(route('stock-opname.finalisasi', $draf))->assertSessionHasErrors('opname');

        $this->assertSame(30, $this->batch->refresh()->stok);
        $this->assertSame(StatusOpname::Draf, $draf->refresh()->status);
    }

    public function test_staff_tidak_bisa_finalisasi_dan_opname_final_tidak_bisa_diulang(): void
    {
        $draf = StockOpname::factory()->create();
        $this->actingAs(User::factory()->create())->patch(route('stock-opname.finalisasi', $draf))->assertForbidden();

        $final = StockOpname::factory()->create(['status' => StatusOpname::Final]);
        $this->actingAs(User::factory()->owner()->create())->patch(route('stock-opname.finalisasi', $final))
            ->assertSessionHasErrors(['opname' => 'Opname ini sudah difinalisasi.']);
    }

    public function test_riwayat_opname_menampilkan_opname_final(): void
    {
        $final = StockOpname::factory()->create(['status' => StatusOpname::Final, 'area' => 'Kulkas']);
        $final->detail()->create(['id_batch' => $this->batch->getKey(), 'stok_sistem' => 50, 'stok_fisik' => 48, 'selisih' => -2, 'alasan' => 'Pecah']);

        $this->actingAs(User::factory()->create())->get(route('stock-opname.index'))
            ->assertSeeInOrder(['Riwayat Opname', 'Kulkas', $final->pengguna->nama, '1 batch']);
    }
}
