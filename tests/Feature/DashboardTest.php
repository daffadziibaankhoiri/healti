<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\DetailTransaksi;
use App\Models\Obat;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_dashboard_renders_inside_app_shell(): void
    {
        $this->actingAs(User::factory()->create(['nama' => 'Andi Wijaya']))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Navigasi utama')
            ->assertSee('Andi Wijaya')
            ->assertSee('<title>Dashboard | HealTI</title>', false);
    }

    public function test_kartu_ringkasan_dihitung_dari_stok_dan_transaksi_hari_ini(): void
    {
        Batch::factory()->kedaluwarsa()->create();
        Batch::factory()->segeraKedaluwarsa()->create();
        Batch::factory()->for(Obat::factory()->create(['stok_minimum' => 100]))->create(['stok' => 50]);
        $transaksi = Transaksi::factory()->create(['tanggal' => now(), 'total' => 25000]);
        DetailTransaksi::factory()->for($transaksi)->create(['jumlah' => 1, 'harga' => 25000, 'harga_pokok' => 18000]);
        Transaksi::factory()->create(['tanggal' => now()->subDays(2), 'total' => 99000]);

        $this->actingAs(User::factory()->create())->get(route('dashboard'))
            ->assertViewHas('ringkasan', fn (array $ringkasan): bool => $ringkasan['kedaluwarsa'] === 1
                && $ringkasan['segera'] === 1
                && $ringkasan['menipis'] === 1
                && $ringkasan['transaksi_hari_ini'] === 1
                && $ringkasan['penjualan_hari_ini'] === 25000.0
                && $ringkasan['laba_hari_ini'] === null)
            ->assertSee('Rp 25.000')
            ->assertDontSee('laba Rp');

        $this->actingAs(User::factory()->owner()->create())->get(route('dashboard'))
            ->assertSee('laba Rp 7.000');
    }

    public function test_grafik_penjualan_harian_dan_bulanan(): void
    {
        Transaksi::factory()->create(['tanggal' => now(), 'total' => 10000]);
        Transaksi::factory()->create(['tanggal' => now()->subDays(40), 'total' => 5000]);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard', ['periode' => 'harian']))
            ->assertViewHas('grafik', fn (array $grafik): bool => count($grafik['nilai']) === 30 && $grafik['total'] === 10000.0 && $grafik['sebelumnya'] === 5000.0);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertViewHas('grafik', fn (array $grafik): bool => count($grafik['nilai']) === 6 && $grafik['total'] === 15000.0);
    }

    public function test_flash_message_is_shown_as_alert(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['success' => 'Data tersimpan.'])
            ->get('/dashboard')
            ->assertSee('alert-toast-success', false)
            ->assertSee('Data tersimpan.');
    }
}
