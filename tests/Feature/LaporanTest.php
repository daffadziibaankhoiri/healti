<?php

namespace Tests\Feature;

use App\Exports\LaporanPenjualanExport;
use App\Models\Batch;
use App\Models\DetailTransaksi;
use App\Models\Obat;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private Obat $paracetamol;

    private Obat $tidakLaku;

    /**
     * @var array{dari: string, sampai: string}
     */
    private array $rentang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->paracetamol = Obat::factory()->create(['nama_obat' => 'Paracetamol 500mg']);
        $this->tidakLaku = Obat::factory()->create(['nama_obat' => 'Obat Tidak Laku']);
        Batch::factory()->for($this->tidakLaku)->create(['stok' => 7]);
        $batch = Batch::factory()->for($this->paracetamol)->create();

        $bulanIni = today()->startOfMonth();
        $this->rentang = ['dari' => $bulanIni->copy()->subMonth()->toDateString(), 'sampai' => today()->toDateString()];

        $this->jual($batch, $bulanIni->copy()->subMonth()->addDays(3), jumlah: 1, harga: 8000, hargaPokok: 5000);
        $this->jual($batch, today(), jumlah: 2, harga: 15000, hargaPokok: 10000);
        // Di luar rentang: tidak boleh ikut dihitung.
        $this->jual($batch, $bulanIni->copy()->subMonths(3), jumlah: 9, harga: 15000, hargaPokok: 10000);
    }

    private function jual(Batch $batch, CarbonInterface $tanggal, int $jumlah, int $harga, int $hargaPokok): void
    {
        $transaksi = Transaksi::factory()->create(['tanggal' => $tanggal->copy()->setTime(10, 0), 'total' => $jumlah * $harga]);
        DetailTransaksi::factory()->for($transaksi)->for($batch)->create(['jumlah' => $jumlah, 'harga' => $harga, 'harga_pokok' => $hargaPokok]);
    }

    public function test_apoteker_dan_staff_ditolak_membuka_dan_mengekspor_laporan(): void
    {
        foreach ([User::factory()->apoteker()->create(), User::factory()->create()] as $user) {
            $this->actingAs($user)->get(route('laporan.index'))->assertForbidden();
            $this->actingAs($user)->get(route('laporan.ekspor', ['format' => 'pdf']))->assertForbidden();
        }
    }

    public function test_angka_laporan_sesuai_data_transaksi(): void
    {
        $response = $this->actingAs(User::factory()->owner()->create())->get(route('laporan.index', $this->rentang))->assertOk();

        $response->assertViewHas('total', ['transaksi' => 2, 'item' => 3, 'pendapatan' => 38000.0, 'laba' => 13000.0]);
        $response->assertViewHas('bulanan', fn ($bulanan): bool => $bulanan->count() === 2
            && $bulanan[0]['pendapatan'] === 8000.0 && $bulanan[0]['laba'] === 3000.0 && $bulanan[0]['pertumbuhan'] === null
            && $bulanan[1]['pendapatan'] === 30000.0 && $bulanan[1]['pertumbuhan'] === 275.0);
        $response->assertViewHas('terlaris', fn ($terlaris): bool => $terlaris->count() === 1 && $terlaris[0]['terjual'] === 3);
        $response->assertViewHas('deadStock', fn ($deadStock): bool => $deadStock->pluck('nama_obat')->all() === ['Obat Tidak Laku']);
        $response->assertSee('Rp 38.000')->assertSee('Paracetamol 500mg');
    }

    public function test_rentang_tanggal_terbalik_ditolak(): void
    {
        $this->actingAs(User::factory()->owner()->create())->get(route('laporan.index', ['dari' => '2026-05-10', 'sampai' => '2026-05-01']))
            ->assertSessionHasErrors(['sampai' => 'Tanggal akhir tidak boleh sebelum tanggal awal.']);
    }

    public function test_ekspor_xlsx_memakai_data_rentang_yang_dipilih(): void
    {
        Excel::fake();
        $nama = 'laporan-penjualan-'.str_replace('-', '', $this->rentang['dari']).'-'.str_replace('-', '', $this->rentang['sampai']).'.xlsx';

        $this->actingAs(User::factory()->owner()->create())->get(route('laporan.ekspor', [...$this->rentang, 'format' => 'xlsx']))->assertOk();

        Excel::assertDownloaded($nama, fn (LaporanPenjualanExport $export): bool => $export->view()->getData()['total']['pendapatan'] === 38000.0
            && $export->view()->getData()['excel'] === true);
    }

    public function test_ekspor_pdf_mengunduh_file_pdf(): void
    {
        $response = $this->actingAs(User::factory()->owner()->create())->get(route('laporan.ekspor', [...$this->rentang, 'format' => 'pdf']));

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_format_ekspor_wajib_xlsx_atau_pdf(): void
    {
        $this->actingAs(User::factory()->owner()->create())->get(route('laporan.ekspor', ['format' => 'csv']))
            ->assertSessionHasErrors(['format' => 'Format ekspor harus XLSX atau PDF.']);
    }
}
