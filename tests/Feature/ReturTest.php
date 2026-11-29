<?php

namespace Tests\Feature;

use App\Enums\StatusRetur;
use App\Models\Batch;
use App\Models\Retur;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReturTest extends TestCase
{
    use RefreshDatabase;

    private Batch $batch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->batch = Batch::factory()->create(['no_batch' => 'LOT-RTR', 'stok' => 20]);
    }

    private function returDiproses(int $jumlah = 5): Retur
    {
        return Retur::factory()->create([
            'id_batch' => $this->batch->getKey(),
            'id_supplier' => $this->batch->id_supplier,
            'jumlah' => $jumlah,
        ]);
    }

    public function test_pengajuan_retur_berstatus_diproses_dan_tidak_mengubah_stok(): void
    {
        $apoteker = User::factory()->apoteker()->create();

        $this->actingAs($apoteker)->post(route('retur.store'), [
            'id_batch' => $this->batch->getKey(),
            'jumlah' => 5,
            'alasan' => 'rusak',
            'catatan' => 'Kemasan bocor',
        ])->assertSessionHasNoErrors()->assertRedirect(route('stock-opname.index', ['tab' => 'retur']));

        $retur = Retur::query()->sole();
        $this->assertSame(StatusRetur::Diproses, $retur->refresh()->status);
        $this->assertSame($this->batch->id_supplier, $retur->id_supplier);
        $this->assertSame($apoteker->getKey(), $retur->id_pengguna);
        $this->assertSame(20, $this->batch->refresh()->stok);
    }

    public function test_jumlah_retur_tidak_boleh_melebihi_stok_batch(): void
    {
        $this->actingAs(User::factory()->apoteker()->create())->post(route('retur.store'), [
            'id_batch' => $this->batch->getKey(),
            'jumlah' => 21,
            'alasan' => 'kedaluwarsa',
        ])->assertSessionHasErrorsIn('retur', ['jumlah' => 'Jumlah retur tidak boleh melebihi stok batch (20 unit).']);

        $this->assertDatabaseCount('retur', 0);
    }

    public function test_retur_gagal_validasi_membuka_lagi_modal_dengan_pesan_error(): void
    {
        $this->actingAs(User::factory()->apoteker()->create())
            ->from(route('stock-opname.index', ['tab' => 'retur']))
            ->followingRedirects()
            ->post(route('retur.store'), ['id_batch' => $this->batch->getKey(), 'jumlah' => 21, 'alasan' => 'kedaluwarsa'])
            ->assertSee('id="modal-ajukan-retur"', false)
            ->assertSee('data-buka="true"', false)
            ->assertSee('Jumlah retur tidak boleh melebihi stok batch (20 unit).');
    }

    public function test_staff_tidak_bisa_mengajukan_retur(): void
    {
        $this->actingAs(User::factory()->create())->post(route('retur.store'), [
            'id_batch' => $this->batch->getKey(),
            'jumlah' => 1,
            'alasan' => 'rusak',
        ])->assertForbidden();
    }

    public function test_retur_diterima_owner_mengurangi_stok(): void
    {
        $retur = $this->returDiproses();
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->patch(route('retur.setujui', $retur))->assertSessionHasNoErrors();

        $retur->refresh();
        $this->assertSame(StatusRetur::Diterima, $retur->status);
        $this->assertSame($owner->getKey(), $retur->disetujui_oleh);
        $this->assertNotNull($retur->diputuskan_pada);
        $this->assertSame(15, $this->batch->refresh()->stok);
    }

    public function test_retur_ditolak_tidak_mengubah_stok_dan_tidak_bisa_diputuskan_lagi(): void
    {
        $retur = $this->returDiproses();
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->patch(route('retur.tolak', $retur))->assertSessionHasNoErrors();
        $this->actingAs($owner)->patch(route('retur.setujui', $retur))->assertSessionHasErrors('retur');

        $this->assertSame(StatusRetur::Ditolak, $retur->refresh()->status);
        $this->assertSame(20, $this->batch->refresh()->stok);
    }

    public function test_persetujuan_ditolak_bila_stok_sudah_terjual(): void
    {
        $retur = $this->returDiproses(15);
        $this->batch->update(['stok' => 10]);

        $this->actingAs(User::factory()->owner()->create())->patch(route('retur.setujui', $retur))
            ->assertSessionHasErrors(['retur' => 'Stok batch LOT-RTR tinggal 10 unit, kurang dari jumlah retur 15.']);

        $this->assertSame(StatusRetur::Diproses, $retur->refresh()->status);
        $this->assertSame(10, $this->batch->refresh()->stok);
    }

    public function test_hanya_owner_yang_bisa_memutuskan_retur(): void
    {
        $retur = $this->returDiproses();
        $apoteker = User::factory()->apoteker()->create();

        $this->actingAs($apoteker)->patch(route('retur.setujui', $retur))->assertForbidden();
        $this->actingAs($apoteker)->patch(route('retur.tolak', $retur))->assertForbidden();
        $this->assertSame(20, $this->batch->refresh()->stok);
    }

    public function test_tab_retur_menampilkan_riwayat_dan_aksi_sesuai_peran(): void
    {
        $retur = $this->returDiproses();

        $this->actingAs(User::factory()->owner()->create())->get(route('stock-opname.index', ['tab' => 'retur']))
            ->assertOk()
            ->assertSee($retur->nomor_retur)
            ->assertSee('LOT-RTR')
            ->assertSee(route('retur.setujui', $retur));

        $this->actingAs(User::factory()->create())->get(route('stock-opname.index', ['tab' => 'retur']))
            ->assertOk()
            ->assertDontSee(route('retur.setujui', $retur))
            ->assertDontSee('modal-ajukan-retur');
    }

    public function test_non_owner_hanya_melihat_retur_yang_ia_ajukan(): void
    {
        $returOrangLain = $this->returDiproses();
        $apoteker = User::factory()->apoteker()->create();
        $returSendiri = Retur::factory()->for($apoteker, 'pengaju')->create([
            'id_batch' => $this->batch->getKey(),
            'id_supplier' => $this->batch->id_supplier,
        ]);

        $this->actingAs($apoteker)->get(route('stock-opname.index', ['tab' => 'retur']))
            ->assertSee($returSendiri->nomor_retur)
            ->assertDontSee($returOrangLain->nomor_retur);

        $this->actingAs(User::factory()->owner()->create())->get(route('stock-opname.index', ['tab' => 'retur']))
            ->assertSee($returSendiri->nomor_retur)
            ->assertSee($returOrangLain->nomor_retur);
    }
}
