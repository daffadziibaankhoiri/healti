<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Obat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HakAksesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Matriks 0.1: halaman => peran yang boleh membuka.
     *
     * @return array<string, array{string, list<Peran>}>
     */
    public static function halaman(): array
    {
        $semua = [Peran::Owner, Peran::Apoteker, Peran::Staff];

        return [
            'dashboard' => ['/dashboard', $semua],
            'obat' => ['/obat', $semua],
            'kategori' => ['/kategori', $semua],
            'kasir' => ['/kasir', $semua],
            'supplier' => ['/supplier', $semua],
            'stock opname' => ['/stock-opname', $semua],
            'notifikasi' => ['/notifikasi', $semua],
            'pengaturan' => ['/pengaturan', [Peran::Owner, Peran::Apoteker]],
            'laporan' => ['/laporan', [Peran::Owner]],
            'kelola akun' => ['/akun', [Peran::Owner]],
        ];
    }

    /**
     * @param  list<Peran>  $diizinkan
     */
    #[DataProvider('halaman')]
    public function test_setiap_peran_hanya_bisa_membuka_halaman_yang_diizinkan(string $url, array $diizinkan): void
    {
        $this->withoutVite();

        foreach (Peran::cases() as $peran) {
            $user = User::factory()->create(['peran' => $peran]);

            $this->actingAs($user)->get($url)->assertStatus(in_array($peran, $diizinkan, true) ? 200 : 403);
        }
    }

    public function test_menu_sidebar_mengikuti_peran(): void
    {
        $this->withoutVite();

        $this->actingAs(User::factory()->create())->get('/dashboard')
            ->assertSee('Kasir / Transaksi')
            ->assertDontSee('Laporan Penjualan')
            ->assertDontSee('Kelola Akun')
            ->assertDontSee('Pengaturan');

        $this->actingAs(User::factory()->owner()->create())->get('/dashboard')
            ->assertSee('Laporan Penjualan')
            ->assertSee('Kelola Akun');
    }

    public function test_hpp_tidak_diambil_dari_database_untuk_non_owner(): void
    {
        Obat::factory()->create(['harga_pokok' => 12000]);

        $apoteker = User::factory()->apoteker()->create();
        $owner = User::factory()->owner()->create();

        $this->assertArrayNotHasKey('harga_pokok', Obat::query()->untukPengguna($apoteker)->firstOrFail()->getAttributes());
        $this->assertEquals(12000, Obat::query()->untukPengguna($owner)->firstOrFail()->harga_pokok);
    }
}
